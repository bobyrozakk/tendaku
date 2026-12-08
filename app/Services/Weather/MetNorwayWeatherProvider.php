<?php

namespace App\Services\Weather;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Provider cadangan prakiraan cuaca menggunakan MET Norway Locationforecast 2.0.
 *
 * Gratis tanpa API key dan mengonversi timeseries ke struktur `daily` Open-Meteo
 * agar langsung dapat diproses oleh `WeatherFormatter`.
 */
class MetNorwayWeatherProvider
{
    /**
     * Ambil prakiraan harian dari MET Norway untuk rentang tanggal lokal tertentu.
     *
     * @return array<string, array<int, mixed>>|null
     */
    public function fetchDaily(float $latitude, float $longitude, Carbon $start, Carbon $end): ?array
    {
        $endpoint = (string) config(
            'weather.fallback.endpoint',
            'https://api.met.no/weatherapi/locationforecast/2.0/compact'
        );

        if (trim($endpoint) === '') {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'User-Agent' => (string) config('weather.user_agent', 'Tendaku/1.0 (+https://tendaku.app)'),
            ])
                ->acceptJson()
                ->connectTimeout(4)
                ->timeout((int) config('weather.fallback.timeout', 6))
                ->get($endpoint, [
                    'lat' => round($latitude, 4),
                    'lon' => round($longitude, 4),
                ]);
        } catch (Throwable $exception) {
            Log::warning('MetNorwayWeatherProvider: gagal menghubungi MET Norway.', [
                'exception' => $exception->getMessage(),
            ]);

            return null;
        }

        if (! $response->successful()) {
            Log::warning('MetNorwayWeatherProvider: MET Norway merespons HTTP error.', [
                'status' => $response->status(),
            ]);

            return null;
        }

        $timeseries = data_get($response->json(), 'properties.timeseries');

        if (! is_array($timeseries) || $timeseries === []) {
            return null;
        }

        return $this->aggregateDaily($timeseries, $start, $end);
    }

    /**
     * Agregasi data per-jam/6-jam MET Norway menjadi ringkasan harian dalam zona waktu aplikasi.
     *
     * @param  array<int, mixed>  $timeseries
     * @return array<string, array<int, mixed>>|null
     */
    protected function aggregateDaily(array $timeseries, Carbon $start, Carbon $end): ?array
    {
        $timezone = (string) config('weather.timezone', 'Asia/Jakarta');
        $startKey = $start->copy()->startOfDay()->toDateString();
        $endKey = $end->copy()->startOfDay()->toDateString();

        $buckets = [];

        foreach ($timeseries as $entry) {
            if (! is_array($entry) || ! isset($entry['time'])) {
                continue;
            }

            try {
                $localTime = Carbon::parse((string) $entry['time'])->timezone($timezone);
            } catch (Throwable) {
                continue;
            }

            $dateKey = $localTime->toDateString();

            if ($dateKey < $startKey || $dateKey > $endKey) {
                continue;
            }

            $instant = data_get($entry, 'data.instant.details', []);
            if (! is_array($instant)) {
                continue;
            }

            if (! isset($buckets[$dateKey])) {
                $buckets[$dateKey] = [
                    'temps' => [],
                    'winds_kmh' => [],
                    'precip_1h' => 0.0,
                    'precip_6h' => 0.0,
                    'has_1h' => false,
                    'codes' => [],
                ];
            }

            if (isset($instant['air_temperature'])) {
                $buckets[$dateKey]['temps'][] = (float) $instant['air_temperature'];
            }

            if (isset($instant['wind_speed'])) {
                $buckets[$dateKey]['winds_kmh'][] = round(((float) $instant['wind_speed']) * 3.6, 1);
            }

            $precip1h = data_get($entry, 'data.next_1_hours.details.precipitation_amount');
            if ($precip1h !== null) {
                $buckets[$dateKey]['precip_1h'] += (float) $precip1h;
                $buckets[$dateKey]['has_1h'] = true;
            } else {
                $precip6h = data_get($entry, 'data.next_6_hours.details.precipitation_amount');
                if ($precip6h !== null && ($localTime->hour % 6) === 0) {
                    $buckets[$dateKey]['precip_6h'] += (float) $precip6h;
                }
            }

            $symbol = data_get($entry, 'data.next_6_hours.summary.symbol_code')
                ?? data_get($entry, 'data.next_1_hours.summary.symbol_code')
                ?? data_get($entry, 'data.next_12_hours.summary.symbol_code');

            if (is_string($symbol) && $symbol !== '') {
                $buckets[$dateKey]['codes'][] = $this->symbolToWmoCode($symbol);
            }
        }

        if ($buckets === []) {
            return null;
        }

        ksort($buckets);

        $daily = [
            'time' => [],
            'weather_code' => [],
            'temperature_2m_max' => [],
            'temperature_2m_min' => [],
            'precipitation_sum' => [],
            'precipitation_probability_max' => [],
            'wind_speed_10m_max' => [],
        ];

        foreach ($buckets as $dateKey => $bucket) {
            if ($bucket['temps'] === []) {
                continue;
            }

            $code = $this->pickDominantWmoCode($bucket['codes']);
            $precip = $bucket['has_1h'] ? $bucket['precip_1h'] : $bucket['precip_6h'];

            $daily['time'][] = $dateKey;
            $daily['weather_code'][] = $code;
            $daily['temperature_2m_max'][] = round(max($bucket['temps']), 1);
            $daily['temperature_2m_min'][] = round(min($bucket['temps']), 1);
            $daily['precipitation_sum'][] = round($precip, 1);
            $daily['precipitation_probability_max'][] = $this->estimatePrecipitationProbability($code, $precip);
            $daily['wind_speed_10m_max'][] = $bucket['winds_kmh'] !== [] ? max($bucket['winds_kmh']) : 0.0;
        }

        return $daily['time'] !== [] ? $daily : null;
    }

    /**
     * Petakan `symbol_code` MET Norway menjadi kode WMO yang dikenali `WeatherFormatter`.
     */
    protected function symbolToWmoCode(string $symbol): int
    {
        $base = preg_replace('/_(day|night|polartwilight)$/', '', strtolower(trim($symbol))) ?? '';

        return match (true) {
            str_contains($base, 'thunder') => 95,
            str_contains($base, 'heavyrain') => 65,
            str_contains($base, 'rain') && str_contains($base, 'showers') => 80,
            str_contains($base, 'lightrain') => 61,
            str_contains($base, 'rain') => 63,
            str_contains($base, 'sleet') => 66,
            str_contains($base, 'snow') => 73,
            str_contains($base, 'fog') => 45,
            $base === 'cloudy' => 3,
            $base === 'partlycloudy' => 2,
            $base === 'fair' => 1,
            $base === 'clearsky' => 0,
            default => 2,
        };
    }

    /**
     * Pilih kode cuaca paling signifikan (prioritas kondisi terburuk dalam sehari).
     *
     * @param  array<int, int>  $codes
     */
    protected function pickDominantWmoCode(array $codes): int
    {
        if ($codes === []) {
            return 2;
        }

        return max($codes);
    }

    /**
     * Estimasi probabilitas hujan (%) karena MET Norway compact tidak mengirim metrik probabilitas.
     */
    protected function estimatePrecipitationProbability(int $wmoCode, float $precipitationMm): int
    {
        if ($wmoCode >= 95 || $precipitationMm >= 20) {
            return 85;
        }

        if (in_array($wmoCode, [63, 65, 80, 81, 82], true) || $precipitationMm >= 5) {
            return 70;
        }

        if (in_array($wmoCode, [51, 53, 55, 61, 66, 73], true) || $precipitationMm > 0) {
            return 45;
        }

        if (in_array($wmoCode, [2, 3, 45], true)) {
            return 15;
        }

        return 5;
    }
}
