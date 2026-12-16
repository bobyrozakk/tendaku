<x-layouts.customer>
    <x-slot name="title">Keranjang Sewa — Tendaku</x-slot>

    {{-- Custom Confirm Dialog --}}
    <div
        x-data="confirmDialog()"
        x-cloak
        @open-confirm.window="open($event.detail)"
        role="dialog"
        aria-modal="true"
        :aria-label="title"
    >
        {{-- Backdrop --}}
        <div
            x-show="visible"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-40 bg-darkbrown-900/40 backdrop-blur-[2px]"
            @click="cancel()"
        ></div>

        {{-- Dialog Panel --}}
        <div
            x-show="visible"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                class="bg-white rounded-2xl shadow-tendaku-lg border border-wheat-200 w-full max-w-sm overflow-hidden"
                @click.stop
            >
                {{-- Icon area --}}
                <div class="flex items-center justify-center pt-7 pb-4">
                    <div class="w-14 h-14 rounded-full flex items-center justify-center"
                         :class="type === 'danger' ? 'bg-red-50 border border-red-100' : 'bg-wheat-100 border border-wheat-200'">
                        <i data-lucide="trash-2" class="w-6 h-6 text-red-500" x-show="type === 'danger'" aria-hidden="true"></i>
                        <i data-lucide="alert-circle" class="w-6 h-6 text-goldenrod-600" x-show="type !== 'danger'" aria-hidden="true"></i>
                    </div>
                </div>

                {{-- Content --}}
                <div class="px-6 pb-6 text-center space-y-1.5">
                    <h3 class="font-extrabold text-base text-darkbrown-900" x-text="title"></h3>
                    <p class="text-sm text-darkbrown-600 leading-relaxed" x-text="message"></p>
                </div>

                {{-- Actions --}}
                <div class="flex border-t border-wheat-100">
                    <button
                        type="button"
                        @click="cancel()"
                        class="flex-1 py-3.5 text-sm font-semibold text-darkbrown-600 hover:bg-wheat-50 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-avocado-500"
                    >
                        Batal
                    </button>
                    <div class="w-px bg-wheat-100"></div>
                    <button
                        type="button"
                        @click="confirm()"
                        x-ref="confirmBtn"
                        class="flex-1 py-3.5 text-sm font-extrabold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-red-400"
                        :class="type === 'danger' ? 'text-red-600 hover:bg-red-50' : 'text-avocado-700 hover:bg-avocado-50'"
                        x-text="confirmLabel"
                    ></button>
                </div>
            </div>
        </div>
    </div>

    <div class="py-6 min-h-[65vh]">
        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs text-darkbrown-500 mb-3" aria-label="Breadcrumb">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] sm:min-h-0 items-center hover:text-avocado-700 transition">Beranda</a>
            <span>/</span>
            <span class="font-semibold text-darkbrown-800">Keranjang Sewa</span>
        </nav>

        {{-- Header Halaman --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-5 sm:mb-6">
            <div>
                <h1 class="font-display font-normal tracking-tight text-2xl sm:text-4xl text-darkbrown-900">
                    Keranjang Sewa
                </h1>
                <p class="text-xs sm:text-sm text-darkbrown-600 mt-1">
                    Kelola perlengkapan camping dari vendor pilihan Anda sebelum melanjutkan ke pembayaran.
                </p>
            </div>
            @if (!empty($items))
                <span class="inline-flex self-start sm:self-auto items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-avocado-100 text-avocado-800 border border-avocado-200 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-avocado-500 animate-pulse" aria-hidden="true"></span>
                    <span>{{ count($items) }} Jenis Alat ({{ $cartSummary['total_qty'] ?? count($items) }} Unit)</span>
                </span>
            @endif
        </div>

        {{-- Flash Messages --}}
        @if (session('warning'))
            <div class="mb-5 p-4 rounded-xl bg-sunglow-50 border border-goldenrod-300 text-darkbrown-900 text-xs sm:text-sm flex items-center gap-3 shadow-sm" role="alert">
                <i data-lucide="alert-circle" class="w-5 h-5 text-goldenrod-700 shrink-0" aria-hidden="true"></i>
                <div class="font-medium">{{ session('warning') }}</div>
            </div>
        @endif

        @if (session('success'))
            <div class="mb-5 p-4 rounded-xl bg-avocado-50 border border-avocado-200 text-darkbrown-900 text-xs sm:text-sm flex items-center gap-3 shadow-sm" role="status">
                <i data-lucide="check-circle-2" class="w-5 h-5 text-avocado-600 shrink-0" aria-hidden="true"></i>
                <div class="font-medium">{{ session('success') }}</div>
            </div>
        @endif

        @if (empty($items))
            {{-- State Keranjang Kosong --}}
            <div class="bg-white rounded-2xl border border-wheat-200 shadow-tendaku flex flex-col items-center justify-center py-20 px-4 text-center space-y-5">
                <div class="w-20 h-20 rounded-full bg-wheat-100 border border-wheat-200 flex items-center justify-center text-darkbrown-400">
                    <i data-lucide="shopping-cart" class="w-10 h-10" aria-hidden="true"></i>
                </div>
                <div class="max-w-md space-y-1">
                    <h3 class="text-lg font-bold text-darkbrown-900">Keranjang Sewamu Masih Kosong</h3>
                    <p class="text-xs sm:text-sm text-darkbrown-600 leading-relaxed">
                        Belum ada perlengkapan camping yang dipilih. Jelajahi katalog alat Tendaku dan masukkan perlengkapan yang Anda butuhkan ke keranjang!
                    </p>
                </div>
                <div class="pt-2">
                    <a href="{{ route('customer.catalog.index') }}" class="btn-tendaku-primary inline-flex items-center gap-2 text-sm px-6 py-3">
                        <i data-lucide="tent" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Jelajahi Katalog Alat</span>
                    </a>
                </div>
            </div>
        @else
            {{-- Konten Keranjang Ada Isi --}}
            <div class="space-y-4">
                {{-- Header Kolom Desktop --}}
                <div class="hidden md:grid grid-cols-12 gap-4 bg-wheat-50/70 border border-wheat-200 rounded-xl px-5 py-3 text-xs font-bold text-darkbrown-600 uppercase tracking-wider">
                    <div class="col-span-5">Produk Alat Camping</div>
                    <div class="col-span-2 text-center">Tarif / Hari</div>
                    <div class="col-span-2 text-center">Kuantitas</div>
                    <div class="col-span-2 text-right">Subtotal</div>
                    <div class="col-span-1 text-center">Aksi</div>
                </div>

                {{-- Card Toko Vendor --}}
                <div class="bg-white rounded-2xl border border-wheat-200 shadow-tendaku overflow-hidden">
                    {{-- Header Vendor --}}
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between px-4 sm:px-5 py-3.5 border-b border-wheat-100 bg-wheat-50/50">
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-[11px] font-extrabold text-white uppercase tracking-wider bg-avocado-700">
                                Official Partner
                            </span>
                            <span class="font-extrabold text-darkbrown-900 text-sm">
                                {{ $vendor['name'] ?? 'Tendaku Vendor' }}
                            </span>
                            <span class="text-darkbrown-300 hidden sm:inline" aria-hidden="true">·</span>
                            <span class="inline-flex items-center gap-1 text-xs text-darkbrown-600">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-goldenrod-600" aria-hidden="true"></i>
                                {{ $vendor['city'] ?? 'Malang' }}
                            </span>
                        </div>
                        @if (!empty($vendor['id']))
                            <a href="{{ route('customer.catalog.index', ['vendor_id' => $vendor['id']]) }}" class="inline-flex min-h-[44px] sm:min-h-0 items-center gap-1 text-xs font-bold text-avocado-700 hover:text-avocado-800 transition shrink-0">
                                Tambah Alat Dari Toko Ini
                                <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                            </a>
                        @endif
                    </div>

                    {{-- Daftar Baris Barang --}}
                    <div class="divide-y divide-wheat-100">
                        @foreach ($items as $item)
                            <div class="p-4 sm:p-5 hover:bg-wheat-50/30 transition group">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 md:gap-5 items-center">
                                    {{-- Info Produk --}}
                                    <div class="col-span-1 md:col-span-5 flex gap-10 sm:gap-10">
                                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden bg-wheat-100 border border-wheat-200 shrink-0">
                                            <img src="{{ $item['image'] }}"
                                                 alt="{{ $item['name'] }}"
                                                 width="96" height="96"
                                                 class="w-full h-full object-cover"
                                                 loading="lazy">
                                        </div>
                                        <div class="min-w-0 flex-1 space-y-1.5">
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider bg-wheat-100 text-darkbrown-700 px-2 py-0.5 rounded border border-wheat-200">
                                                {{ $item['category'] }}
                                            </span>
                                            <h4 class="font-extrabold text-sm sm:text-base text-darkbrown-900 leading-snug line-clamp-2">
                                                {{ $item['name'] }}
                                            </h4>
                                            <div class="inline-flex items-center gap-1 text-xs text-darkbrown-600 bg-wheat-50 px-2 py-0.5 rounded border border-wheat-200/80">
                                                <i data-lucide="calendar" class="w-3 h-3 text-avocado-700 shrink-0" aria-hidden="true"></i>
                                                <span class="text-[11px]">
                                                    {{ \Carbon\Carbon::parse($item['pickup_date'])->format('d M') }} – {{ \Carbon\Carbon::parse($item['return_date'])->format('d M Y') }}
                                                    <span class="text-darkbrown-400">({{ $item['duration_days'] }} hari)</span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Mobile: tarif, subtotal, stepper, hapus tersusun 2 kolom. Desktop: tetap kolom tabel (md:contents). --}}
                                    <div class="grid grid-cols-2 items-center gap-x-4 gap-y-3 rounded-xl border border-wheat-100 bg-wheat-50/60 p-3 md:contents">
                                    {{-- Tarif per Hari --}}
                                    <div class="order-1 md:order-none col-span-1 md:col-span-2 text-left md:text-center">
                                        <span class="md:hidden text-[10px] font-bold uppercase tracking-wider text-darkbrown-400 block mb-0.5">Tarif / Hari</span>
                                        <span class="text-sm font-semibold text-darkbrown-800">
                                            Rp {{ number_format($item['price_per_day'], 0, ',', '.') }}
                                        </span>
                                    </div>

                                    {{-- Stepper Kuantitas (AJAX) --}}
                                    <div class="order-3 md:order-none col-span-1 md:col-span-2 flex flex-col md:items-center"
                                         x-data="cartStepper({
                                             itemId: {{ $item['master_item_id'] }},
                                             initialQty: {{ $item['qty'] }},
                                             maxQty: {{ $item['max_qty'] }},
                                             pricePerDay: {{ $item['price_per_day'] }},
                                             durationDays: {{ $item['duration_days'] }}
                                         })">
                                        <span class="md:hidden text-[10px] font-bold uppercase tracking-wider text-darkbrown-400 block mb-1">Jumlah Unit</span>
                                        <div class="flex items-center rounded-lg overflow-hidden bg-white w-fit shadow-sm border border-wheat-300 focus-within:border-avocado-400 transition">
                                            <button type="button"
                                                    @click="decrement"
                                                    :disabled="loading || qty <= 0"
                                                    class="w-11 h-11 sm:w-9 sm:h-9 md:w-8 md:h-8 flex items-center justify-center font-bold text-darkbrown-700 hover:bg-wheat-100 transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                                                    :aria-label="'Kurangi ' + '{{ $item['name'] }}'">
                                                <i data-lucide="minus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                            </button>
                                            <span class="w-10 text-center font-bold text-sm text-darkbrown-900"
                                                  x-text="qty"
                                                  aria-live="polite"
                                                  :aria-label="'Jumlah: ' + qty"></span>
                                            <button type="button"
                                                    @click="increment"
                                                    :disabled="loading || qty >= maxQty"
                                                    class="w-11 h-11 sm:w-9 sm:h-9 md:w-8 md:h-8 flex items-center justify-center font-bold text-darkbrown-700 hover:bg-wheat-100 transition disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                                                    :aria-label="'Tambah ' + '{{ $item['name'] }}'">
                                                <i data-lucide="plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
                                            </button>
                                        </div>
                                        <span x-show="loading" class="text-[10px] text-darkbrown-400 mt-1" role="status">Menyimpan…</span>
                                    </div>

                                    {{-- Subtotal --}}
                                    <div class="order-2 md:order-none col-span-1 md:col-span-2 text-right"
                                         x-data="{ total: {{ $item['total_price'] }} }"
                                         @item-total-updated-{{ $item['master_item_id'] }}.window="total = $event.detail.total">
                                        <span class="md:hidden text-[10px] font-bold uppercase tracking-wider text-darkbrown-400 block">Subtotal</span>
                                        <span class="text-base sm:text-lg font-extrabold text-goldenrod-700 font-heading"
                                              x-text="'Rp ' + total.toLocaleString('id-ID')"></span>
                                    </div>

                                    {{-- Aksi Hapus --}}
                                    <div class="order-4 md:order-none col-span-1 md:col-span-1 flex items-center justify-end md:justify-center">
                                        <form method="POST" action="{{ route('customer.cart.remove') }}"
                                              @submit.prevent="$dispatch('open-confirm', {
                                                  title: 'Hapus alat ini?',
                                                  message: 'Hapus {{ addslashes($item['name']) }} dari keranjang sewa.',
                                                  confirmLabel: 'Ya, Hapus',
                                                  type: 'danger',
                                                  onConfirm: () => $el.submit()
                                              })">
                                            @csrf
                                            <input type="hidden" name="master_item_id" value="{{ $item['master_item_id'] }}">
                                            <button type="submit"
                                                    class="inline-flex h-11 w-11 sm:h-9 sm:w-9 items-center justify-center text-darkbrown-300 hover:text-red-600 rounded-lg hover:bg-red-50 transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400"
                                                    aria-label="Hapus {{ $item['name'] }} dari keranjang">
                                                <i data-lucide="trash-2" class="w-4 h-4" aria-hidden="true"></i>
                                            </button>
                                        </form>
                                    </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Panel Cuaca --}}
                @auth
                    <livewire:customer.booking-weather
                        :vendor-city="$vendor['city'] ?? ''"
                        :pickup-date="$cartSummary['pickup_date'] ?? ''"
                        :return-date="$cartSummary['return_date'] ?? ''"
                        lazy="on-load"
                        key="cart-booking-weather"
                    />
                @else
                    <div class="rounded-2xl border border-wheat-200 bg-gradient-to-r from-wheat-50/80 to-white p-5 shadow-tendaku-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                        <div class="flex min-w-0 items-start sm:items-center gap-3.5">
                            <div class="w-11 h-11 rounded-2xl bg-wheat-200/60 border border-wheat-300/80 text-darkbrown-600 flex items-center justify-center shrink-0">
                                <x-icon name="cloud-sun" class="w-6 h-6" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h3 class="text-sm sm:text-base font-extrabold text-darkbrown-900">Prakiraan Cuaca Masa Sewa</h3>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        <x-icon name="lock" class="w-3 h-3" />
                                        Khusus Member
                                    </span>
                                </div>
                                <p class="text-xs text-darkbrown-600 mt-1">
                                    Prakiraan cuaca harian dan peringatan cuaca ekstrem di lokasi camping hanya dapat diakses oleh akun terdaftar.
                                </p>
                            </div>
                        </div>
                        <a href="{{ route('login') }}" class="btn-tendaku-secondary min-h-[44px] sm:min-h-0 inline-flex w-full sm:w-auto items-center justify-center text-xs font-bold px-4 py-2 shrink-0">
                            Masuk Akun
                        </a>
                    </div>
                @endauth

                {{-- Bar Checkout & Ringkasan Total --}}
                <div class="bg-white rounded-2xl border border-wheat-200 shadow-tendaku p-4 sm:p-6 flex flex-col sm:flex-row items-stretch sm:items-start justify-between gap-4 sm:gap-6">
                    {{-- Kiri: aksi sekunder --}}
                    <div class="order-2 sm:order-1 flex flex-wrap items-center justify-between sm:justify-start gap-3 border-t border-wheat-100 pt-3 sm:border-0 sm:pt-0">
                        <a href="{{ route('customer.catalog.index', !empty($vendor['id']) ? ['vendor_id' => $vendor['id']] : []) }}"
                           class="btn-tendaku-secondary text-xs sm:text-sm py-2.5 px-4 inline-flex items-center gap-1.5">
                            <i data-lucide="plus" class="w-4 h-4" aria-hidden="true"></i>
                            <span>Tambah Alat Lain</span>
                        </a>
                        <form method="POST" action="{{ route('customer.cart.clear') }}"
                              @submit.prevent="$dispatch('open-confirm', {
                                  title: 'Kosongkan keranjang?',
                                  message: 'Semua alat di keranjang sewa akan dihapus.',
                                  confirmLabel: 'Ya, Kosongkan',
                                  type: 'danger',
                                  onConfirm: () => $el.submit()
                              })">
                            @csrf
                            <button type="submit"
                                    class="inline-flex min-h-[44px] sm:min-h-0 items-center text-xs text-darkbrown-400 hover:text-red-600 font-semibold transition px-2 py-1 rounded cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-400">
                                Kosongkan Keranjang
                            </button>
                        </form>
                    </div>

                    {{-- Kanan: total + checkout --}}
                    <div class="order-1 sm:order-2 flex flex-col sm:items-end gap-4"
                         x-data="{ cartTotal: {{ $cartSummary['total_price'] ?? 0 }}, cartQty: {{ $cartSummary['total_qty'] ?? count($items) }} }"
                         @cart-total-updated.window="cartTotal = $event.detail.total; cartQty = $event.detail.count">

                        {{-- Ringkasan Total --}}
                        <div class="flex items-baseline justify-between gap-3 sm:justify-end">
                            <span class="text-xs text-darkbrown-500">
                                Total Sewa (<span x-text="cartQty" aria-live="polite"></span> Unit):
                            </span>
                            <span class="text-xl sm:text-2xl font-extrabold text-goldenrod-700 font-heading"
                                  x-text="'Rp ' + cartTotal.toLocaleString('id-ID')"
                                  aria-live="polite"></span>
                        </div>

                        {{-- Form Tanggal + Tombol Checkout --}}
                        <form method="POST" action="{{ route('customer.cart.checkout') }}"
                              class="w-full sm:w-auto"
                              x-data="{
                                  syncWeather() {
                                      const detail = {
                                          pickupDate: this.$refs.pickupDate?.value ?? '',
                                          returnDate: this.$refs.returnDate?.value ?? '',
                                      };
                                      if (typeof window !== 'undefined' && window.Livewire?.dispatch) {
                                          window.Livewire.dispatch('booking-weather-updated', detail);
                                      }
                                      window.dispatchEvent(new CustomEvent('booking-weather-updated', { detail }));
                                  },
                              }">
                            @csrf
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                                <label class="block text-xs font-semibold text-darkbrown-700">
                                    Tanggal mulai sewa
                                    <input type="date" name="pickup_date" required
                                           min="{{ now()->toDateString() }}"
                                           x-ref="pickupDate"
                                           @change="syncWeather()"
                                           value="{{ old('pickup_date', $cartSummary['pickup_date']) }}"
                                           class="block w-full min-h-[44px] sm:min-h-0 mt-1.5 rounded-xl border-wheat-300 text-sm focus:border-avocado-600 focus:ring-avocado-500 cursor-pointer">
                                    <x-input-error :messages="$errors->get('pickup_date')" class="mt-1" />
                                </label>
                                <label class="block text-xs font-semibold text-darkbrown-700">
                                    Tanggal pengembalian
                                    <input type="date" name="return_date" required
                                           min="{{ now()->toDateString() }}"
                                           x-ref="returnDate"
                                           @change="syncWeather()"
                                           value="{{ old('return_date', $cartSummary['return_date']) }}"
                                           class="block w-full min-h-[44px] sm:min-h-0 mt-1.5 rounded-xl border-wheat-300 text-sm focus:border-avocado-600 focus:ring-avocado-500 cursor-pointer">
                                    <x-input-error :messages="$errors->get('return_date')" class="mt-1" />
                                </label>
                            </div>
                            <button type="submit"
                                    class="btn-tendaku-primary w-full sm:w-auto !py-3.5 !px-10 text-sm font-extrabold shadow-md hover:shadow-lg inline-flex items-center justify-center gap-2 cursor-pointer">
                                <span>Lanjut ke Checkout</span>
                                <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
    <script>
    document.addEventListener('alpine:init', () => {
        // ─── Custom Confirm Dialog ───────────────────────────────────────────
        Alpine.data('confirmDialog', () => ({
            visible: false,
            title: '',
            message: '',
            confirmLabel: 'Konfirmasi',
            type: 'danger',
            _onConfirm: null,

            open({ title, message, confirmLabel = 'Konfirmasi', type = 'danger', onConfirm }) {
                this.title        = title;
                this.message      = message;
                this.confirmLabel = confirmLabel;
                this.type         = type;
                this._onConfirm   = onConfirm ?? null;
                this.visible      = true;
                this.$nextTick(() => this.$refs.confirmBtn?.focus());
            },

            confirm() {
                this.visible = false;
                if (typeof this._onConfirm === 'function') { this._onConfirm(); }
            },

            cancel() {
                this.visible = false;
                this._onConfirm = null;
            },
        }));

        // ─── Cart Stepper ────────────────────────────────────────────────────
        Alpine.data('cartStepper', ({ itemId, initialQty, maxQty, pricePerDay, durationDays }) => ({
            qty: initialQty,
            maxQty: maxQty,
            loading: false,
            updateUrl: '{{ route('customer.cart.update') }}',
            csrfToken: document.querySelector('meta[name="csrf-token"]')?.content ?? '',

            async sendUpdate(newQty) {
                if (this.loading) { return; }
                this.loading = true;
                try {
                    const res = await fetch(this.updateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ master_item_id: itemId, qty: newQty }),
                    });

                    if (!res.ok) { throw new Error('Server error'); }

                    const data = await res.json();
                    if (data.ok) {
                        if (data.removed) {
                            window.location.reload();
                            return;
                        }
                        this.qty = data.qty;

                        window.dispatchEvent(new CustomEvent('item-total-updated-' + itemId, {
                            detail: { total: data.item_total }
                        }));
                        window.dispatchEvent(new CustomEvent('cart-total-updated', {
                            detail: { total: data.cart_total, count: data.cart_count }
                        }));
                        window.dispatchEvent(new CustomEvent('cart-updated', {
                            detail: { count: data.cart_count }
                        }));
                    }
                } catch (e) {
                    window.location.reload();
                } finally {
                    this.loading = false;
                }
            },

            increment() {
                if (this.qty < this.maxQty) { this.sendUpdate(this.qty + 1); }
            },

            decrement() {
                this.sendUpdate(this.qty - 1);
            },
        }));
    });
    </script>
    @endpush
</x-layouts.customer>
