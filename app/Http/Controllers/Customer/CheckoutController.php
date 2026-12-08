<?php

namespace App\Http\Controllers\Customer;

use App\Exceptions\InsufficientStockException;
use App\Exceptions\ShippingPreviewException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\StoreCheckoutRequest;
use App\Models\MasterItem;
use App\Models\Rental;
use App\Services\Booking\CartService;
use App\Services\Booking\CheckoutService;
use App\Services\Booking\CheckoutShippingService;
use App\Services\Booking\CheckoutSummaryBuilder;
use App\Services\Booking\RentalAccessGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutSummaryBuilder $summary,
        private readonly RentalAccessGuard $accessGuard,
    ) {}

    /**
     * Halaman checkout.
     * Data keranjang dibaca dari session('booking_cart').
     */
    public function index(Request $request): View|RedirectResponse
    {
        $cartService = app(CartService::class);
        $isDirectCheckout = $request->boolean('direct')
            && $cartService->getDirect() !== null;

        // Checkout biasa tidak boleh memakai sisa pilihan "Sewa Sekarang".
        if (! $isDirectCheckout) {
            $cartService->clearDirect();
        }

        if ($request->hasAny(['pickup_date', 'return_date'])) {
            try {
                $cartService->validateRentalDates($request->only(['pickup_date', 'return_date']));
            } catch (ValidationException $exception) {
                return redirect()->route('customer.cart.index')->withErrors($exception->errors())
                    ->with('warning', 'Periksa dan perbarui jadwal sewa sebelum melanjutkan checkout.');
            }
        }
        // Mendukung parameter langsung produk/alat jika diarahkan langsung dari profil toko atau katalog
        if (! $isDirectCheckout && ($request->filled('item_id') || $request->filled('product_id'))) {
            $itemId = (int) ($request->query('item_id') ?: $request->query('product_id'));
            $masterItem = MasterItem::with('vendor', 'category')->find($itemId);
            if ($masterItem) {
                $cartService->addItem([
                    'master_item_id' => $masterItem->id,
                    'product_id' => $masterItem->id,
                    'product_name' => $masterItem->name,
                    'product_image' => $masterItem->image_url,
                    'daily_rate' => (int) $masterItem->daily_rate,
                    'quantity' => max(1, (int) $request->query('qty', 1)),
                    'qty' => max(1, (int) $request->query('qty', 1)),
                    ...$request->only(['pickup_date', 'return_date']),
                    'vendor_id' => $masterItem->vendor_id,
                    'vendor_name' => $masterItem->vendor?->name ?? 'Vendor',
                    'category_name' => $masterItem->category?->name,
                ], Auth::user());
            }
        }

        $cart = $isDirectCheckout
            ? $cartService->getDirect()
            : $this->cart();

        if ($cart === null) {
            return redirect()
                ->route('customer.catalog.index')
                ->with(
                    'warning',
                    'Silakan pilih alat camping yang ingin disewa terlebih dahulu.'
                );
        }

        if ($request->has(['pickup_date', 'return_date'])) {
            $dates = $request->only(['pickup_date', 'return_date']);

            if ($isDirectCheckout) {
                $cartService->updateCheckoutDates($dates, Auth::user());
                $cart = $cartService->getDirect();
            } else {
                $cartService->updateDates($dates, Auth::user());
                $cart = $this->cart();
            }
        }

        if ($cart === null) {
            return redirect()
                ->route('customer.catalog.index')
                ->with(
                    'warning',
                    'Silakan pilih alat camping yang ingin disewa terlebih dahulu.'
                );
        }

        try {
            $cartService->validateRentalDates([
                'pickup_date' => $cart['pickup_date'] ?? null,
                'return_date' => $cart['return_date'] ?? null,
            ]);
        } catch (ValidationException $exception) {
            return redirect()->route('customer.cart.index')->withErrors($exception->errors())
                ->with('warning', 'Jadwal sewa di keranjang tidak valid atau sudah lewat. Silakan perbarui tanggal sewa.');
        }

        $booking = $this->summary->build(
            $cart,
            Auth::user(),
            $request->query('pickup_method')
        );

        $isLoggedIn = Auth::check();
        $user = Auth::user();
        // Gagal membaca alamat (mis. tabel/kolom belum termigrasi) tidak boleh menjatuhkan
        // seluruh halaman checkout dengan HTTP 500; penyebab asli tetap dicatat di log.
        try {
            $addresses = $user ? $user->addresses()->orderByDesc('is_default')->latest('id')->get() : collect();
            $defaultAddress = $user ? $user->defaultAddress() : null;
        } catch (\Throwable $exception) {
            report($exception);
            $addresses = collect();
            $defaultAddress = null;
        }

        return view(
            'customer.booking.create',
            compact('booking', 'isLoggedIn', 'addresses', 'defaultAddress')
        );
    }

    /**
     * Membuat rental; payment dibuat setelah pelanggan memilih bank/QRIS.
     * Nilai transaksi harus dihitung dan divalidasi di server.
     */
    public function store(
        StoreCheckoutRequest $request,
        CheckoutService $checkout,
        CheckoutShippingService $shipping,
    ): JsonResponse|RedirectResponse {
        $cartService = app(CartService::class);
        $directCheckout = $cartService->getDirect() !== null;
        $cart = $cartService->checkoutCart(Auth::user());

        if ($cart === null) {
            return $this->failure(
                $request,
                'Sesi booking tidak ditemukan. Mulai ulang dari halaman produk.',
                422,
                'customer.catalog.index',
            );
        }

        $pickupMethod = $request->validated('pickup_method');

        // Pertahankan aturan dari versi anggota tim:
        // delivery hanya diperbolehkan bagi pengguna yang login.
        if (
            $pickupMethod === CheckoutSummaryBuilder::PICKUP_DELIVERY
            && ! Auth::check()
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Layanan delivery mengharuskan Anda masuk atau mendaftar akun terlebih dahulu.',
                    'redirect_url' => route('login'),
                ], 403);
            }

            return redirect()
                ->route('login')
                ->with(
                    'warning',
                    'Layanan pengantaran (delivery) mengharuskan Anda memiliki akun terverifikasi. Silakan masuk atau daftar akun terlebih dahulu.'
                );
        }

        $user = $request->user();

        if ($user === null) {
            $request->validate([
                'guest_name' => ['required', 'string', 'max:100'],
                'guest_phone' => ['required', 'string', 'max:20'],
                'guest_id_number' => ['required', 'string', 'max:30'],
            ], [
                'guest_name.required' => 'Nama lengkap wajib diisi untuk pemesanan tanpa akun.',
                'guest_phone.required' => 'Nomor telepon wajib diisi untuk pemesanan tanpa akun.',
                'guest_id_number.required' => 'Nomor KTP wajib diisi untuk pemesanan tanpa akun.',
            ]);
        } else {
            $missingIdentityRules = [];

            if (blank($user->phone)) {
                $missingIdentityRules['phone'] = ['required'];
            }

            if (blank($user->nik)) {
                $missingIdentityRules['nik'] = ['required'];
            }

            if ($missingIdentityRules !== []) {
                $request->validate($missingIdentityRules, [
                    'phone.required' => 'Nomor ponsel wajib diisi.',
                    'nik.required' => 'NIK wajib diisi.',
                ]);
            }
        }

        try {
            $shippingInput = ['checkout_type' => 'regular', 'pickup_method' => $pickupMethod];
            foreach (['customer_address_id', 'items', 'pickup_date', 'return_date', 'pickup_time'] as $field) {
                if ($request->validated($field) !== null) {
                    $shippingInput[$field] = $request->validated($field);
                }
            }
            $preview = $shipping->preview($shippingInput, $request->user());
            $expectedContext = $request->validated('expected_shipping_context');
            if (($pickupMethod === 'delivery' && (
                $request->validated('expected_delivery_fee') === null
                || (int) $request->validated('expected_delivery_fee') !== $preview['delivery_fee']
                || $expectedContext === null
            )) || ($expectedContext !== null && ! hash_equals($preview['shipping_context'], $expectedContext))) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false, 'status' => 'shipping_changed',
                        'message' => 'Ongkir atau rincian pesanan berubah. Periksa total terbaru dan setujui sebelum melanjutkan.',
                        'shipping' => $preview,
                    ], 409);
                }

                return back()->with('warning', 'Rincian pesanan berubah. Muat ulang checkout dan periksa total terbaru.');
            }
            $firstCartItem = $cart['items'][0] ?? $cart;

            $masterItemId = (int) (
                $firstCartItem['master_item_id'] ?? 0
            );

            $masterItem = MasterItem::with('vendor')
                ->findOrFail($masterItemId);

            $bookingData = $this->bookingData(
                $request,
                $cart,
                $masterItem,
                $preview,
            );

            $paymentOption = $request->validated('payment_option') ?: 'full';
            $result = $checkout->checkout(
                $bookingData,
                $paymentOption,
                null,
                false,
                $request->input('booking_code'),
                true,
            );

            $rental = $result['rental'];
            $guestAccessToken = null;

            // Pertahankan akses status booking untuk guest.
            if ($request->user() === null) {
                $guestAccessToken = Str::random(64);
                $rental->guest_access_token_hash = hash('sha256', $guestAccessToken);
                $rental->save();
                $this->accessGuard->grantGuest($rental);
            }

            // Pilihan "Sewa Sekarang" dibersihkan tanpa menghapus keranjang biasa.
            if ($directCheckout) {
                $cartService->clearDirect();
            } else {
                $cartService->clear(Auth::user());
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'snap_token' => null,
                    'booking_code' => $rental->booking_code,
                    'redirect_url' => $this->statusUrl($rental, $guestAccessToken),
                    'payment_type' => $paymentOption,
                    'payment_amount' => $paymentOption === 'dp'
                        ? (int) $rental->dp_amount
                        : (int) $rental->grand_total,
                ]);
            }

            $methodLabel = $pickupMethod === CheckoutSummaryBuilder::PICKUP_DELIVERY
                ? 'Diantar ke Lokasi (Kurir Vendor)'
                : 'Ambil di Tempat (Self-Pickup)';

            $isGuest = $request->user() === null;
            $successMessage = $isGuest
                ? "Booking #{$rental->booking_code} ({$methodLabel}) berhasil dibuat. Tunjukkan kode booking saat pengambilan; pembayaran diselesaikan di outlet vendor."
                : "Booking #{$rental->booking_code} ({$methodLabel}) berhasil dibuat. Selesaikan pembayaran sebelum batas waktu.";

            return redirect()->to($this->statusUrl($rental, $guestAccessToken))
                ->with('success', $successMessage);
        } catch (ShippingPreviewException $e) {
            return $this->failure($request, $e->getMessage(), $e->httpStatus);
        } catch (InsufficientStockException $e) {
            return $this->failure(
                $request,
                'Stok tidak tersedia: '.$e->getMessage()
            );
        } catch (\InvalidArgumentException $e) {
            return $this->failure($request, $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return $this->failure(
                $request,
                'Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.',
                500,
            );
        }
    }

    /**
     * Menyusun data yang dibutuhkan RentalService.
     */
    private function bookingData(
        StoreCheckoutRequest $request,
        array $cart,
        MasterItem $masterItem,
        array $shipping,
    ): array {
        $user = $request->user();
        $pickupMethod = $request->validated('pickup_method');
        $pickupDate = $request->validated('pickup_date') ?: ($cart['pickup_date'] ?? null);
        $returnDate = $request->validated('return_date') ?: ($cart['return_date'] ?? null);

        // jam balik = jam ambil
        $pickupTime = $request->validated('pickup_time')
            ?: ($masterItem->vendor->pickup_time ?: config('booking.default_pickup_time'));

        $itemsList = array_map(fn (array $item): array => [
            'master_item_id' => $item['id'],
            'quantity' => $item['qty'],
        ], $shipping['items']);

        $data = [
            'vendor_id' => $masterItem->vendor_id,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $pickupTime,
            'expires_in_minutes' => (int) config('booking.payment_expiry_minutes'),
            'pickup_method' => $pickupMethod,
            'delivery_fee' => $shipping['delivery_fee'],
            'notes' => $request->validated('notes'),
            'items' => $itemsList,
        ];

        if ($user === null) {
            return $data + [
                'guest_name' => $request->validated('guest_name'),
                'guest_phone' => $request->validated('guest_phone'),
                'guest_id_number' => $request->validated('guest_id_number') ?? '',
            ];
        }

        $data['user_id'] = $user->id;

        // Lengkapi profil user jika ada data yang dikirim dan belum tersimpan di akun
        $userUpdates = [];
        if ($request->filled('name') && blank($user->name)) {
            $userUpdates['name'] = $request->validated('name');
        }
        if ($request->filled('phone') && blank($user->phone)) {
            $userUpdates['phone'] = $request->validated('phone');
        }
        if ($request->filled('nik') && blank($user->nik)) {
            $userUpdates['nik'] = $request->validated('nik');
        }
        if (! empty($userUpdates)) {
            $user->update($userUpdates);
        }

        if (
            $pickupMethod === CheckoutSummaryBuilder::PICKUP_DELIVERY
        ) {
            $data['customer_address_id'] = $shipping['customer_address_id'];
            $data['delivery_address'] = $shipping['delivery_address'];
        }

        return $data;
    }

    /**
     * URL halaman status booking dengan token akses guest yang bisa dibagikan.
     */
    private function statusUrl(Rental $rental, ?string $guestAccessToken): string
    {
        $parameters = ['code' => $rental->booking_code];

        if ($guestAccessToken !== null) {
            $parameters['token'] = $guestAccessToken;
        }

        return route('booking.status', $parameters, false);
    }

    /**
     * Membaca keranjang booking dari CartService (session atau database user).
     */
    private function cart(): ?array
    {
        return app(CartService::class)->get(Auth::user());
    }

    /**
     * JSON untuk AJAX, redirect untuk form biasa.
     */
    private function failure(
        Request $request,
        string $message,
        int $status = 422,
        ?string $redirectRoute = null,
    ): JsonResponse|RedirectResponse {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ], $status);
        }

        return $redirectRoute
            ? redirect()
                ->route($redirectRoute)
                ->with('warning', $message)
            : redirect()
                ->back()
                ->with('error', $message);
    }
}
