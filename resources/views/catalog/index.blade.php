@php
    $brandLogos = config('brands', []);
    $activeCategory = $filters['category'] ?? '';
    $activeBrand = $filters['brand'] ?? '';
    $activeCatLabel = $activeCategory && isset($productTypes[$activeCategory])
        ? $productTypes[$activeCategory]['label']
        : 'Semua Produk';
    $activeFilterCount = count(array_filter($filters, fn($v) => $v !== null && $v !== '' && $v !== 'newest'));
@endphp
<x-layouts.public
    :title="$catalogTitle"
    :description="$storeTagline"
    active-nav="katalog"
    :store-name="$storeName"
    :og-image="$coverImage"
>
    {{-- CATALOG HERO --}}
    <section class="bg-charcoal text-[#FAFAF9]">
        <div class="container-editorial grid items-center gap-8 py-10 lg:grid-cols-12 lg:py-12">
            <div class="lg:col-span-7">
                <p class="text-xs font-bold tracking-[0.24em] text-[#D6D3D1] uppercase">{{ $catalogSeason }}</p>
                <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-5xl">{{ $catalogTitle }}</h1>
                <p class="mt-3 max-w-xl text-sm leading-relaxed text-[#E7E5E4] sm:text-base">{{ $storeTagline }}</p>

                <form action="{{ route('search.index') }}" method="GET" role="search" class="mt-6 flex max-w-xl overflow-hidden rounded-full border border-charcoal-soft bg-surface shadow-sm">
                    <label for="catalog-search-input" class="sr-only">Cari produk thrift</label>
                    <input
                        id="catalog-search-input"
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari hoodie, jaket, brand Nike, Carhartt..."
                        autocomplete="off"
                        class="min-h-[48px] flex-1 bg-transparent px-5 text-sm text-ink placeholder:text-ink-muted focus:outline-none"
                    >
                    <button type="submit" class="min-h-[48px] bg-accent px-6 text-sm font-bold text-white transition-colors hover:bg-accent-hover">
                        Cari
                    </button>
                </form>

                <div class="mt-4 flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('partner.register') }}" class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full bg-charcoal-soft px-4 text-xs font-semibold text-[#FAFAF9] transition-colors hover:bg-accent">
                        <span aria-hidden="true">🏪</span> Jadi Mitra Toko
                    </a>
                    <span class="text-xs text-[#D6D3D1] tabular-nums">{{ $products->total() }} produk ditemukan</span>
                </div>
            </div>

            <div class="hidden lg:col-span-5 lg:block">
                <div class="aspect-[16/10] overflow-hidden rounded-2xl border border-charcoal-soft bg-charcoal-soft">
                    <img src="{{ $coverImage }}" alt="{{ $storeName }}" fetchpriority="high" decoding="async" width="640" height="400" class="h-full w-full object-cover">
                </div>
            </div>
        </div>
    </section>

    <div class="container-editorial py-8">
        {{-- NEW ARRIVALS STRIP (only on page 1 without active filters) --}}
        @if($newArrivals->isNotEmpty() && $products->onFirstPage() && $activeFilterCount === 0)
            <section class="mb-10">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-xs font-extrabold tracking-[0.22em] text-ink-muted uppercase">New Arrivals</h2>
                    <a href="{{ route('catalog.index', ['new_arrival' => 1]) }}" class="text-xs font-bold text-accent hover:underline">Lihat semua →</a>
                </div>
                <div class="grid grid-cols-2 gap-3.5 sm:grid-cols-4">
                    @foreach($newArrivals as $item)
                        <a href="{{ route('catalog.show', $item->slug) }}" class="group card-surface overflow-hidden transition-shadow hover:shadow-md">
                            <div class="relative aspect-square overflow-hidden bg-surface-muted">
                                <span class="absolute top-2 left-2 z-10 rounded-full bg-accent px-2 py-0.5 text-[10px] font-extrabold tracking-widest text-white uppercase">New</span>
                                <img src="{{ $item->image_url }}" alt="{{ $item->name }}" loading="lazy" decoding="async" width="320" height="320" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                            </div>
                            <div class="p-3">
                                <p class="truncate text-xs font-bold text-ink group-hover:text-accent">{{ $item->name }}</p>
                                <p class="mt-0.5 truncate text-xs text-ink-muted tabular-nums">
                                    Rp {{ number_format((float) $item->price, 0, ',', '.') }} · {{ $item->partner?->store_name }}
                                </p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- CATEGORY TABS --}}
        <nav aria-label="Kategori produk" class="no-scrollbar flex gap-2 overflow-x-auto border-b border-border pb-3">
            @php $baseWithoutPage = collect($filters)->except(['page'])->filter(fn($v) => $v !== null && $v !== '')->all(); @endphp
            <a
                href="{{ route('catalog.index', collect($baseWithoutPage)->except(['category'])->all()) }}"
                class="inline-flex min-h-[40px] shrink-0 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors {{ $activeCategory === '' ? 'bg-charcoal text-white' : 'bg-surface border border-border text-ink-muted hover:text-ink' }}"
            >
                <span>Semua</span>
                <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $activeCategory === '' ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-muted' }}">
                    {{ array_sum($categoryCounts->toArray()) }}
                </span>
            </a>

            @foreach($productTypes as $typeKey => $type)
                @if(($categoryCounts[$typeKey] ?? 0) > 0)
                    @php $isActiveCat = $activeCategory === $typeKey; @endphp
                    <a
                        href="{{ route('catalog.index', array_merge($baseWithoutPage, ['category' => $typeKey])) }}"
                        class="inline-flex min-h-[40px] shrink-0 items-center gap-2 rounded-full px-4 text-sm font-semibold transition-colors {{ $isActiveCat ? 'bg-accent text-white' : 'bg-surface border border-border text-ink-muted hover:text-ink' }}"
                    >
                        <span aria-hidden="true">{{ $type['emoji'] }}</span>
                        <span>{{ $type['label'] }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold tabular-nums {{ $isActiveCat ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink-muted' }}">
                            {{ $categoryCounts[$typeKey] }}
                        </span>
                    </a>
                @endif
            @endforeach
        </nav>

        {{-- FILTER BAR --}}
        <section aria-label="Filter produk" class="card-surface mt-4 p-4 sm:p-5">
            <form method="GET" action="{{ route('catalog.index') }}" class="grid gap-3 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8">
                @if($activeCategory !== '')
                    <input type="hidden" name="category" value="{{ $activeCategory }}">
                @endif
                @if($activeBrand !== '')
                    <input type="hidden" name="brand" value="{{ $activeBrand }}">
                @endif

                <div>
                    <label for="f-partner" class="label-editorial">Toko</label>
                    <select id="f-partner" name="partner" class="input-editorial">
                        <option value="">Semua Toko</option>
                        @foreach($allPartners as $p)
                            <option value="{{ $p->id }}" @selected(($filters['partner'] ?? '') == $p->id)>{{ $p->store_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f-size" class="label-editorial">Ukuran</label>
                    <select id="f-size" name="size" class="input-editorial">
                        <option value="">Semua</option>
                        @foreach($allSizes as $s)
                            <option value="{{ $s }}" @selected(($filters['size'] ?? '') === $s)>{{ $s }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f-min-price" class="label-editorial">Harga Min</label>
                    <input id="f-min-price" type="number" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="0" min="0" step="10000" class="input-editorial tabular-nums">
                </div>

                <div>
                    <label for="f-max-price" class="label-editorial">Harga Max</label>
                    <input id="f-max-price" type="number" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="500000" min="0" step="10000" class="input-editorial tabular-nums">
                </div>

                <div>
                    <label for="f-condition" class="label-editorial">Kondisi</label>
                    <select id="f-condition" name="condition" class="input-editorial">
                        <option value="">Semua</option>
                        @foreach($allConditions as $c)
                            <option value="{{ $c }}" @selected(($filters['condition'] ?? '') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="f-availability" class="label-editorial">Status</label>
                    <select id="f-availability" name="availability" class="input-editorial">
                        <option value="">Semua</option>
                        <option value="available" @selected(($filters['availability'] ?? '') === 'available')>Tersedia</option>
                        <option value="sold" @selected(($filters['availability'] ?? '') === 'sold')>Terjual</option>
                    </select>
                </div>

                <div>
                    <label for="f-sort" class="label-editorial">Urutkan</label>
                    <select id="f-sort" name="sort" class="input-editorial">
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Terbaru</option>
                        <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Harga Termurah</option>
                        <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Harga Tertinggi</option>
                        <option value="views" @selected(($filters['sort'] ?? '') === 'views')>Terpopuler</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button type="submit" class="btn-charcoal flex-1">Terapkan</button>
                    @if($activeFilterCount > 0)
                        <a href="{{ route('catalog.index') }}" class="btn-secondary px-3" title="Reset semua filter">Reset</a>
                    @endif
                </div>
            </form>

            {{-- SERVER-SIDE BRAND CHIPS (always accurate across Page 1, Page 2, ...) --}}
            @if(($allBrands ?? collect())->isNotEmpty())
                <div class="mt-4 border-t border-border pt-4">
                    <p class="label-editorial">Filter Brand</p>
                    <div class="flex flex-wrap gap-2">
                        <a
                            href="{{ route('catalog.index', collect($baseWithoutPage)->except(['brand'])->all()) }}"
                            class="inline-flex min-h-[38px] items-center gap-1.5 rounded-full border px-3.5 text-xs font-bold transition-colors {{ $activeBrand === '' ? 'border-charcoal bg-charcoal text-white' : 'border-border-strong bg-surface text-ink hover:bg-surface-muted' }}"
                        >
                            Semua Brand
                        </a>
                        @foreach($allBrands as $brand)
                            @php $isBrandActive = $activeBrand === $brand; @endphp
                            <a
                                href="{{ route('catalog.index', array_merge($baseWithoutPage, ['brand' => $brand])) }}"
                                class="inline-flex min-h-[38px] items-center gap-2 rounded-full border px-3.5 text-xs font-bold transition-colors {{ $isBrandActive ? 'border-accent bg-accent text-white' : 'border-border-strong bg-surface text-ink hover:bg-surface-muted' }}"
                            >
                                @if(!empty($brandLogos[$brand]) && file_exists(public_path($brandLogos[$brand])))
                                    <img src="{{ $brandLogos[$brand] }}" alt="" aria-hidden="true" class="h-4 w-5 object-contain {{ $isBrandActive ? 'brightness-0 invert' : '' }}">
                                @endif
                                <span>{{ $brand }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        {{-- CATALOG HEADING --}}
        <div class="mt-8 mb-5 flex flex-wrap items-baseline justify-between gap-2">
            <div>
                <h2 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                    {{ $activeCatLabel }}
                    @if($activeBrand !== '')
                        <span class="text-accent">· {{ $activeBrand }}</span>
                    @endif
                </h2>
                <p class="mt-1 text-sm text-ink-muted tabular-nums">
                    Halaman {{ $products->currentPage() }} dari {{ max(1, $products->lastPage()) }} · {{ $products->total() }} produk
                </p>
            </div>
        </div>

        {{-- PRODUCT GRID --}}
        @if($products->isEmpty())
            <x-empty-state
                icon="🧥"
                title="Tidak ada produk yang cocok"
                description="Coba ubah filter ukuran, harga, atau brand yang dipilih untuk melihat koleksi lainnya."
            >
                <a href="{{ route('catalog.index') }}" class="btn-primary">Reset Semua Filter</a>
            </x-empty-state>
        @else
            <section aria-label="Daftar produk" class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach($products as $product)
                    <x-product-card
                        :product="$product"
                        :wishlist-ids="$wishlistIds ?? []"
                        :whatsapp-number="$whatsappNumber"
                    />
                @endforeach
            </section>

            {{-- STANDARDIZED EDITORIAL PAGINATION (Page 1, Page 2, ...) --}}
            {{ $products->links() }}
        @endif
    </div>
</x-layouts.public>
