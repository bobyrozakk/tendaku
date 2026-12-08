<?php

namespace App\Services;

use App\Services\Weather\MetNorwayWeatherProvider;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Service prakiraan cuaca spot camping (Open-Meteo — gratis, tanpa API key).
 *
 * Kontrak keluaran JSON-nya ada di `docs/contract.md` §7 dan dipakai langsung oleh
 * panel cuaca halaman Booking (`BookingWeather`) + banner peringatan.
 */
class WeatherService
{
    public function __construct(
        protected WeatherFormatter $formatter,
        protected ?MetNorwayWeatherProvider $fallbackProvider = null,
    ) {}

    /**
     * Ambil prakiraan cuaca untuk spot dan rentang tanggal tertentu.
     *
     * Tidak pernah melempar exception: bila layanan cuaca gagal, dikembalikan
     * struktur kosong dengan `error = true` supaya UI tetap berjalan.
     *
     * @return array{spot: string, label: string, generated_at: string, error: bool, error_message: ?string, days: array<int, array<string, mixed>>}
     */
    public function forecast(string $spot, Carbon $start, Carbon $end): array
    {
        $spotKey = $this->normalizeSpot($spot);
        $spotConfig = config("weather.spots.{$spotKey}");

        if (! is_array($spotConfig)) {
            return $this->formatter->error($spotKey, $spot, "Spot '{$spot}' tidak terdaftar.");
        }

        $label = (string) ($spotConfig['label'] ?? $spotKey);

        $startDate = $start->copy()->startOfDay();
        $endDate = $end->copy()->startOfDay();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        $cacheKey = $this->cacheKey($spotKey, $startDate, $endDate);
        $staleKey = $cacheKey.':stale';

        $cached = $this->cacheGet($cacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $result = $this->request($spotKey, $spotConfig, $label, $startDate, $endDate);

        if (! ($result['error'] ?? false)) {
            // Sukses: cache normal + salinan "basi" yang lebih lama sebagai cadangan.
            $this->cachePut($cacheKey, $result, now()->addMinutes((int) config('weather.cache_ttl_minutes', 30)));
            $this->cachePut($staleKey, $result, now()->addHours(12));
            $this->storeSpotDays($spotKey, (array) ($result['days'] ?? []));

            return $result;
        }

        // Gagal: JANGAN simpan error selama 30 menit (dulu memakai Cache::remember sehingga
        // satu kegagalan sesaat membuat cuaca "hilang" untuk semua orang). Pakai data lama
        // bila ada; kalau tidak, coba irisan cache per-spot atau cache error singkat.
        $stale = $this->cacheGet($staleKey);

        if (is_array($stale)) {
            return $stale;
        }

        $spotFallback = $this->fromSpotDaysCache($spotKey, $label, $startDate, $endDate);

        if (is_array($spotFallback)) {
            return $spotFallback;
        }

        $this->cachePut($cacheKey, $result, now()->addSeconds(20));

        return $result;
    }

    protected function cacheGet(string $key): mixed
    {
        try {
            return Cache::get($key);
        } catch (Throwable $exception) {
            Log::warning('WeatherService: cache tidak bisa dibaca.', ['exception' => $exception->getMessage()]);

            return null;
        }
    }

    /**
     * Tulis cache tanpa pernah melempar exception (lihat cacheGet()).
     */
    protected function cachePut(string $key, mixed $value, \DateTimeInterface|int $ttl): void
    {
        try {
            Cache::put($key, $value, $ttl);
        } catch (Throwable $exception) {
            Log::warning('WeatherService: cache tidak bisa ditulis.', ['exception' => $exception->getMessage()]);
        }
    }

    /**
     * Buang cache forecast untuk spot + rentang tanggal tertentu.
     *
     * Dipakai tombol "Perbarui" pada UI customer agar data tidak menunggu
     * berakhirnya masa cache.
     */
    public function forget(string $spot, Carbon $start, Carbon $end): void
    {
        $spotKey = $this->normalizeSpot($spot);

        $startDate = $start->copy()->startOfDay();
        $endDate = $end->copy()->startOfDay();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }

        try {
            Cache::forget($this->cacheKey($spotKey, $startDate, $endDate));
        } catch (Throwable $exception) {
            Log::warning('WeatherService: cache tidak bisa dihapus.', ['exception' => $exception->getMessage()]);
        }
    }

    /**
     * Daftar spot yang tersedia beserta koordinatnya.
     *
     * @return array<string, array{label: string, latitude: float, longitude: float}>
     */
    public function availableSpots(): array
    {
        return (array) config('weather.spots', []);
    }

    /**
     * Tebak spot cuaca dari nama kota vendor.
     *
     * Dipakai sebagai lokasi default panel cuaca pada halaman Booking.
     * Pelanggan tetap dapat mengganti spot lewat dropdown di panel tersebut.
     */
    public function spotForCity(?string $city): string
    {
        $spots = (array) config('weather.spots', []);
        $default = (string) config('weather.default_spot', 'gunung_bromo');

        if (! array_key_exists($default, $spots)) {
            $default = (string) (array_key_first($spots) ?? 'gunung_bromo');
        }

        $normalizedCity = $this->normalizeLabel((string) $city);

        if ($normalizedCity === '') {
            return $default;
        }

        foreach ($spots as $key => $spot) {
            $label = $this->normalizeLabel((string) ($spot['label'] ?? $key));

            if ($label === $normalizedCity || $this->shortLocationName($label) === $normalizedCity) {
                return (string) $key;
            }
        }

        foreach ($spots as $key => $spot) {
            $label = $this->shortLocationName(
                $this->normalizeLabel((string) ($spot['label'] ?? $key))
            );

            if ($label !== '' && (
                str_contains($normalizedCity, $label)
                || str_contains($label, $normalizedCity)
            )) {
                return (string) $key;
            }
        }

        return $default;
    }

    /**
     * Ambil data mentah Open-Meteo untuk spot + rentang tanggal.
     *
     * @param  array<string, mixed>  $spotConfig
     * @return array<string, mixed>
     */
    protected function request(
        string $spotKey,
        array $spotConfig,
        string $label,
        Carbon $start,
        Carbon $end
    ): array {
        $errorMessage = 'Layanan cuaca merespons error.';

        try {
            $response = $this->httpClient()->get((string) config('weather.endpoint'), [
                'latitude' => $spotConfig['latitude'],
                'longitude' => $spotConfig['longitude'],
                'daily' => implode(',', WeatherFormatter::DAILY_FIELDS),
                'timezone' => (string) config('weather.timezone', 'Asia/Jakarta'),
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ]);

            if ($response->successful()) {
                $daily = data_get($response->json(), 'daily');

                if (is_array($daily)) {
                    return $this->formatter->format($spotKey, $label, $daily);
                }

                $errorMessage = 'Format respons cuaca tidak dikenali.';
            } else {
                Log::warning('WeatherService: Open-Meteo merespons HTTP error.', [
                    'spot' => $spotKey,
                    'status' => $response->status(),
                    'body' => mb_substr(trim($response->body()), 0, 300),
                ]);

                if ($response->status() === 400) {
                    $retried = $this->retryWithForecastDays($spotKey, $spotConfig, $label, $start, $end);
                    if ($retried !== null) {
                        return $retried;
                    }
                }
            }
        } catch (Throwable $exception) {
            Log::warning('WeatherService: permintaan ke Open-Meteo gagal.', [
                'spot' => $spotKey,
                'exception' => $exception->getMessage(),
            ]);

            $errorMessage = 'Gagal menghubungi layanan cuaca.';
        }

        $fallbackResult = $this->requestFallbackProvider($spotKey, $spotConfig, $label, $start, $end);
        if ($fallbackResult !== null) {
            return $fallbackResult;
        }

        return $this->formatter->error($spotKey, $label, $errorMessage);
    }

    /**
     * Klien HTTP standar dengan User-Agent dan retry untuk Open-Meteo.
     */
    protected function httpClient(): PendingRequest
    {
        return Http::withHeaders([
            'User-Agent' => (string) config('weather.user_agent', 'Tendaku/1.0 (+https://tendaku.app)'),
        ])
            ->connectTimeout(4)
            ->timeout((int) config('weather.timeout', 6))
            ->retry(
                (int) config('weather.retry_times', 2),
                (int) config('weather.retry_sleep_ms', 200),
                throw: false,
            );
    }

    /**
     * Ulangi permintaan Open-Meteo memakai `forecast_days` bila `start_date`/`end_date`
     * ditolak dengan HTTP 400 (mis. akibat selisih batas hari UTC vs Asia/Jakarta).
     *
     * @param  array<string, mixed>  $spotConfig
     * @return array<string, mixed>|null
     */
    protected function retryWithForecastDays(
        string $spotKey,
        array $spotConfig,
        string $label,
        Carbon $start,
        Carbon $end
    ): ?array {
        $timezone = (string) config('weather.timezone', 'Asia/Jakarta');
        $horizonDays = min(16, max(1, (int) config('weather.forecast_horizon_days', 16)));
        $horizonEnd = Carbon::today($timezone)->addDays($horizonDays);

        if ($start->gt($horizonEnd)) {
            return null;
        }

        try {
            $response = $this->httpClient()->get((string) config('weather.endpoint'), [
                'latitude' => $spotConfig['latitude'],
                'longitude' => $spotConfig['longitude'],
                'daily' => implode(',', WeatherFormatter::DAILY_FIELDS),
                'timezone' => $timezone,
                'forecast_days' => $horizonDays,
            ]);
        } catch (Throwable) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $daily = data_get($response->json(), 'daily');
        if (! is_array($daily)) {
            return null;
        }

        $filtered = $this->filterDailyByRange($daily, $start, $end);
        if (empty($filtered['time'])) {
            return null;
        }

        return $this->formatter->format($spotKey, $label, $filtered);
    }

    /**
     * Saring array `daily` Open-Meteo agar hanya memuat tanggal dalam rentang `$start..$end`.
     *
     * @param  array<string, mixed>  $daily
     * @return array<string, array<int, mixed>>
     */
    protected function filterDailyByRange(array $daily, Carbon $start, Carbon $end): array
    {
        $times = is_array($daily['time'] ?? null) ? array_values($daily['time']) : [];
        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $filtered = [];
        foreach (array_keys($daily) as $field) {
            $filtered[$field] = [];
        }

        foreach ($times as $index => $date) {
            $dateStr = (string) $date;
            if ($dateStr < $startStr || $dateStr > $endStr) {
                continue;
            }

            foreach (array_keys($daily) as $field) {
                $filtered[$field][] = $daily[$field][$index] ?? null;
            }
        }

        return $filtered;
    }

    /**
     * Gunakan provider cadangan (MET Norway) bila diaktifkan saat Open-Meteo bermasalah.
     *
     * @param  array<string, mixed>  $spotConfig
     * @return array<string, mixed>|null
     */
    protected function requestFallbackProvider(
        string $spotKey,
        array $spotConfig,
        string $label,
        Carbon $start,
        Carbon $end
    ): ?array {
        if (! config('weather.fallback.enabled', true)) {
            return null;
        }

        $provider = $this->fallbackProvider ??= new MetNorwayWeatherProvider;
        $daily = $provider->fetchDaily(
            (float) $spotConfig['latitude'],
            (float) $spotConfig['longitude'],
            $start,
            $end,
        );

        if (! is_array($daily) || empty($daily['time'])) {
            return null;
        }

        return $this->formatter->format($spotKey, $label, $daily);
    }

    /**
     * Gabungkan hasil prakiraan harian ke cache per-spot untuk fallback lintas rentang tanggal.
     *
     * @param  array<int, array<string, mixed>>  $days
     */
    protected function storeSpotDays(string $spotKey, array $days): void
    {
        if ($days === []) {
            return;
        }

        $key = "weather:spot_days:{$spotKey}";
        $existing = $this->cacheGet($key);
        $map = is_array($existing) ? $existing : [];

        foreach ($days as $day) {
            if (is_array($day) && isset($day['date'])) {
                $map[(string) $day['date']] = $day;
            }
        }

        ksort($map);
        $this->cachePut($key, $map, now()->addHours(12));
    }

    /**
     * Ambil irisan data dari cache per-spot saat semua provider gagal.
     *
     * @return array<string, mixed>|null
     */
    protected function fromSpotDaysCache(string $spotKey, string $label, Carbon $start, Carbon $end): ?array
    {
        $map = $this->cacheGet("weather:spot_days:{$spotKey}");
        if (! is_array($map) || $map === []) {
            return null;
        }

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();
        $days = [];

        foreach ($map as $date => $day) {
            if ((string) $date >= $startStr && (string) $date <= $endStr && is_array($day)) {
                $days[] = $day;
            }
        }

        if ($days === []) {
            return null;
        }

        return [
            'spot' => $spotKey,
            'label' => $label,
            'generated_at' => now((string) config('weather.timezone', 'Asia/Jakarta'))->toIso8601String(),
            'error' => false,
            'error_message' => null,
            'days' => $days,
        ];
    }

    /**
     * Kunci cache forecast untuk spot + rentang tanggal tertentu.
     */
    protected function cacheKey(string $spotKey, Carbon $start, Carbon $end): string
    {
        return sprintf(
            'weather:forecast:%s:%s:%s',
            $spotKey,
            $start->toDateString(),
            $end->toDateString()
        );
    }

    /**
     * Normalisasi nama spot menjadi kunci config (lowercase, spasi → underscore).
     */
    protected function normalizeSpot(string $spot): string
    {
        return str_replace([' ', '-', '/'], '_', strtolower(trim($spot)));
    }

    /**
     * Normalisasi nama lokasi untuk pencocokan kota vendor.
     */
    protected function normalizeLabel(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', mb_strtolower($value)));
    }

    /**
     * Hapus prefiks "Kota"/"Kabupaten" agar nama lokasi mudah dicocokkan.
     */
    protected function shortLocationName(string $label): string
    {
        return trim((string) preg_replace('/^(kota|kabupaten)\s+/', '', $label));
    }
}
