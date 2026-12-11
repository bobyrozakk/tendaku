@if ($landingCategories->isNotEmpty())
    @php
        $featuredCategories = $landingCategories->take(3);
        $moreCategories = $landingCategories->slice(3)->take(3);
        $fallbackImage = asset('images/forest_summer.jpeg');
        $iconMap = ['bag' => 'backpack', 'box' => 'package'];
    @endphp

    <section class="py-12 sm:py-20 lg:py-24 w-full" style="background:#EDEEE8" id="kategori" aria-labelledby="cat-heading">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-8 sm:mb-12" data-sr>
                <h2 id="cat-heading" class="font-display text-3xl sm:text-5xl text-darkbrown-900 mt-2">
                    Temukan Peralatan<br>yang Tepat untuk Anda
                </h2>
                <p class="text-sm text-darkbrown-600 mt-2.5 max-w-lg mx-auto">Pilih kebutuhan camping Anda berdasarkan kategori terlaris</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
                @foreach ($featuredCategories as $i => $cat)
                    <a href="{{ route('customer.catalog.index', ['category_id' => $cat->id]) }}"
                       class="ld-cat-card"
                       data-sr data-sr-delay="{{ $i * 120 }}"
                       aria-label="Kategori {{ $cat->name }}">
                        <img src="{{ $cat->image_url ?: $fallbackImage }}"
                             alt="{{ $cat->name }}"
                             loading="{{ $i === 0 ? 'eager' : 'lazy' }}"
                             decoding="async"
                             width="800" height="1067"
                             onerror="this.onerror=null;this.src='{{ $fallbackImage }}';">
                        <div class="ld-cat-overlay"></div>
                        <div class="absolute inset-x-0 bottom-0 p-5 sm:p-6 lg:p-7 z-10">
                            <h3 class="font-display text-2xl lg:text-3xl text-white leading-tight line-clamp-2">{{ $cat->name }}</h3>
                            <p class="text-sm mt-1 line-clamp-2" style="color:#D9C9A0">{{ $cat->description ?: 'Koleksi perlengkapan pilihan untuk petualanganmu.' }}</p>
                            <div class="ld-cat-cta mt-4 inline-flex items-center gap-2 text-xs font-bold text-white px-4 py-2 rounded-full"
                                 style="border:1px solid rgba(255,255,255,.5)">
                                Lihat Koleksi
                                <i data-lucide="arrow-right" class="w-3 h-3" aria-hidden="true"></i>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8 flex flex-wrap justify-center gap-3" data-sr data-sr-delay="420">
                @foreach ($moreCategories as $cat)
                    @php $icon = $iconMap[$cat->icon ?? ''] ?? ($cat->icon ?: 'tag'); @endphp
                    <a href="{{ route('customer.catalog.index', ['category_id' => $cat->id]) }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full bg-white border border-wheat-300 text-sm font-semibold text-darkbrown-700 hover:border-avocado-400 hover:text-avocado-700 hover:bg-avocado-50 transition-all duration-200">
                        <i data-lucide="{{ $icon }}" class="w-4 h-4" aria-hidden="true"></i>
                        {{ $cat->name }}
                    </a>
                @endforeach

                <a href="{{ route('customer.catalog.index') }}"
                   class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full text-white text-sm font-bold transition-colors duration-200"
                   style="background:#546E06;hover:background:#3F5306">
                    Semua Kategori
                    <i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </section>
@endif
