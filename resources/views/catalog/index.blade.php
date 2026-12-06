@php
    $activeQ            = trim((string) ($filters['q'] ?? ''));
    $activeCategory     = $filters['category'] ?? '';
    $activeBrand        = $filters['brand'] ?? '';
    $activeSize         = $filters['size'] ?? '';
    $activeCondition    = $filters['condition'] ?? '';
    $activePartner      = $filters['partner'] ?? '';
    $activeAvailability = $filters['availability'] ?? '';
    $activeMinPrice     = $filters['min_price'] ?? '';
    $activeMaxPrice     = $filters['max_price'] ?? '';
    $activeNewArrival   = !empty($filters['new_arrival']);
    $activeWashed       = !empty($filters['washed']);
    $activeSort         = $filters['sort'] ?? 'newest';

    $activeCatLabel = $activeCategory && isset($productTypes[$activeCategory])
        ? $productTypes[$activeCategory]['label']
        : 'Semua Produk';

    $baseParams = collect($filters)
        ->except(['page'])
        ->filter(fn($v) => $v !== null && $v !== '')
        ->all();

    $removeUrl = function (array $keys) use ($baseParams): string {
        return route('catalog.index', collect($baseParams)->except($keys)->all());
    };

    $activeChips = [];
    if ($activeQ !== '') {
        $activeChips[] = ['label' => 'Cari: "' . $activeQ . '"', 'url' => $removeUrl(['q'])];
    }
    if ($activeCategory !== '' && isset($productTypes[$activeCategory])) {
        $activeChips[] = ['label' => 'Kategori: ' . $productTypes[$activeCategory]['label'], 'url' => $removeUrl(['category'])];
    }
    if ($activeBrand !== '') {
        $activeChips[] = ['label' => 'Brand: ' . $activeBrand, 'url' => $removeUrl(['brand'])];
    }
    if ($activeSize !== '') {
        $activeChips[] = ['label' => 'Ukuran: ' . $activeSize, 'url' => $removeUrl(['size'])];
    }
    if ($activeMinPrice !== '' || $activeMaxPrice !== '') {
        $priceText = ($activeMinPrice !== '' ? 'Rp ' . number_format((int) $activeMinPrice, 0, ',', '.') : 'Rp 0')
            . ' – '
            . ($activeMaxPrice !== '' ? 'Rp ' . number_format((int) $activeMaxPrice, 0, ',', '.') : 'Maks');
        $activeChips[] = ['label' => 'Harga: ' . $priceText, 'url' => $removeUrl(['min_price', 'max_price'])];
    }
    if ($activeCondition !== '') {
        $activeChips[] = ['label' => 'Kondisi: ' . $activeCondition, 'url' => $removeUrl(['condition'])];
    }
    if ($activeWashed) {
        $activeChips[] = ['label' => 'Sudah Dicuci', 'url' => $removeUrl(['washed'])];
    }
    if ($activeNewArrival) {
        $activeChips[] = ['label' => 'New Arrival', 'url' => $removeUrl(['new_arrival'])];
    }
    if ($activeAvailability !== '') {
        $activeChips[] = ['label' => 'Status: ' . ($activeAvailability === 'sold' ? 'Terjual' : 'Tersedia'), 'url' => $removeUrl(['availability'])];
    }
    if ($activePartner !== '') {
        $partnerObj = $allPartners->firstWhere('id', (int) $activePartner);
        $activeChips[] = ['label' => 'Toko: ' . ($partnerObj?->store_name ?? '#' . $activePartner), 'url' => $removeUrl(['partner'])];
    }

    $activeFilterCount = count($activeChips);
@endphp
<x-layouts.public
    :title="$catalogTitle"
    :description="$storeTagline"
    active-nav="katalog"
    :store-name="$storeName"
    :og-image="$coverImage"
>
    {{-- COMPACT EDITORIAL HEADER + INLINE CATALOG SEARCH --}}
    <section class="border-b border-border bg-surface">
        <div class="container-editorial py-6 sm:py-8">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <p class="text-[11px] font-bold tracking-[0.22em] text-ink-muted uppercase">{{ $catalogSeason }}</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">
                        {{ $activeCatLabel }}
                        @if($activeBrand !== '')
                            <span class="text-accent">· {{ $activeBrand }}</span>
                        @endif
                    </h1>
                    <p class="mt-1 text-xs text-ink-muted sm:text-sm">{{ $storeTagline }}</p>
                </div>

                {{-- Inline Catalog Search (preserves active filters) --}}
                <form action="{{ route('catalog.index') }}" method="GET" role="search" class="flex w-full max-w-md overflow-hidden rounded-xl border border-border-strong bg-canvas">
                    @foreach(collect($baseParams)->except(['q']) as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <label for="catalog-search-input" class="sr-only">Cari produk di katalog</label>
                    <input
                        id="catalog-search-input"
                        type="search"
                        name="q"
                        value="{{ $activeQ }}"
                        placeholder="Cari hoodie, jaket, brand Nike, Carhartt..."
                        autocomplete="off"
                        class="min-h-[42px] flex-1 bg-transparent px-4 text-sm text-ink placeholder:text-ink-muted focus:outline-none"
                    >
                    <button type="submit" class="min-h-[42px] bg-charcoal px-5 text-xs font-bold text-white transition-colors hover:bg-charcoal-soft">
                        Cari
                    </button>
                </form>
            </div>
        </div>
    </section>

    <div class="container-editorial py-6 lg:py-8">
        {{-- NEW ARRIVALS STRIP (only on page 1 without active filters) --}}
        @if($newArrivals->isNotEmpty() && $products->onFirstPage() && $activeFilterCount === 0 && $activeSort === 'newest')
            <section class="mb-8">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-xs font-extrabold tracking-[0.2em] text-ink-muted uppercase">New Arrivals</h2>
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

        {{-- MOBILE QUICK CATEGORY PILLS (text-only) --}}
        <nav aria-label="Kategori cepat" class="no-scrollbar mb-4 flex gap-2 overflow-x-auto pb-1 lg:hidden">
            <a
                href="{{ $removeUrl(['category']) }}"
                class="inline-flex min-h-[36px] shrink-0 items-center rounded-full px-3.5 text-xs font-semibold transition-colors {{ $activeCategory === '' ? 'bg-charcoal text-white' : 'border border-border bg-surface text-ink-muted' }}"
            >
                Semua
            </a>
            @foreach($productTypes as $typeKey => $type)
                @if(($categoryCounts[$typeKey] ?? 0) > 0)
                    @php $isCat = $activeCategory === $typeKey; @endphp
                    <a
                        href="{{ route('catalog.index', array_merge($baseParams, ['category' => $typeKey])) }}"
                        class="inline-flex min-h-[36px] shrink-0 items-center rounded-full px-3.5 text-xs font-semibold transition-colors {{ $isCat ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted' }}"
                    >
                        {{ $type['label'] }}
                    </a>
                @endif
            @endforeach
        </nav>

        {{-- E-COMMERCE TWO-COLUMN LAYOUT: STICKY SIDEBAR FILTER + PRODUCT GRID --}}
        <div class="grid gap-7 lg:grid-cols-[260px_1fr] lg:items-start">
            {{-- DESKTOP STICKY FILTER SIDEBAR (independently scrollable, isolated from catalog scroll) --}}
            <aside aria-label="Filter produk" data-catalog-sidebar class="card-surface hidden lg:sticky lg:top-20 lg:flex lg:max-h-[calc(100vh-6rem)] lg:flex-col lg:overflow-hidden">
                <div class="flex shrink-0 items-center justify-between border-b border-border px-5 py-3.5">
                    <div class="flex items-center gap-2">
                        <h2 class="text-sm font-extrabold tracking-tight text-ink">Filter</h2>
                        @if($activeFilterCount > 0)
                            <span class="rounded-full bg-accent px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $activeFilterCount }}</span>
                        @endif
                    </div>
                    @if($activeFilterCount > 0)
                        <a href="{{ route('catalog.index') }}" class="text-xs font-semibold text-accent hover:underline">Reset</a>
                    @endif
                </div>

                <div data-catalog-sidebar-scroll class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-3.5">
                    @include('catalog.partials.filter-fields', ['idPrefix' => 'desk'])
                </div>
            </aside>

            {{-- MAIN PRODUCT COLUMN --}}
            <div class="min-w-0">
                {{-- TOP TOOLBAR: MOBILE FILTER BUTTON + COUNT + SORT DROPDOWN --}}
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-border bg-surface px-4 py-3">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            data-drawer-open="catalog-filter-drawer"
                            class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg border border-border-strong bg-canvas px-3 text-xs font-bold text-ink transition-colors hover:bg-surface-muted lg:hidden"
                        >
                            <span>Filter</span>
                            @if($activeFilterCount > 0)
                                <span class="rounded-full bg-accent px-1.5 py-0.5 text-[10px] font-extrabold text-white tabular-nums">{{ $activeFilterCount }}</span>
                            @endif
                        </button>

                        <p class="text-xs text-ink-muted tabular-nums">
                            Menampilkan <strong class="text-ink">{{ $products->count() }}</strong> dari <strong class="text-ink">{{ $products->total() }}</strong> produk
                            <span class="hidden sm:inline">· Halaman {{ $products->currentPage() }} dari {{ max(1, $products->lastPage()) }}</span>
                        </p>
                    </div>

                    {{-- Auto-Submit Sort Dropdown --}}
                    <form method="GET" action="{{ route('catalog.index') }}" class="flex items-center gap-2">
                        @foreach(collect($baseParams)->except(['sort']) as $k => $v)
                            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                        @endforeach
                        <label for="catalog-sort" class="text-xs font-semibold text-ink-muted">Urutkan</label>
                        <select
                            id="catalog-sort"
                            name="sort"
                            onchange="this.form.submit()"
                            class="rounded-lg border border-border-strong bg-canvas px-3 py-1.5 text-xs font-semibold text-ink focus:border-ink focus:outline-none"
                        >
                            <option value="newest" @selected($activeSort === 'newest')>Terbaru</option>
                            <option value="price_asc" @selected($activeSort === 'price_asc')>Harga Terendah</option>
                            <option value="price_desc" @selected($activeSort === 'price_desc')>Harga Tertinggi</option>
                            <option value="views" @selected($activeSort === 'views')>Terpopuler</option>
                        </select>
                    </form>
                </div>

                {{-- ACTIVE FILTER CHIPS (Removable 1-Click Pills) --}}
                @if($activeFilterCount > 0)
                    <div data-active-filter-chips class="mb-5 flex flex-wrap items-center gap-2">
                        @foreach($activeChips as $chip)
                            <a
                                href="{{ $chip['url'] }}"
                                title="Hapus filter {{ $chip['label'] }}"
                                class="inline-flex items-center gap-1.5 rounded-full border border-border-strong bg-surface px-3 py-1 text-xs font-semibold text-ink transition-colors hover:border-accent hover:bg-accent-tint hover:text-accent"
                            >
                                <span>{{ $chip['label'] }}</span>
                                <span aria-hidden="true" class="font-bold">×</span>
                            </a>
                        @endforeach
                        <a href="{{ route('catalog.index') }}" class="px-2 py-1 text-xs font-bold text-accent hover:underline">
                            Reset Semua
                        </a>
                    </div>
                @endif

                {{-- PRODUCT GRID --}}
                @if($products->isEmpty())
                    <x-empty-state
                        title="Tidak ada produk yang cocok"
                        description="Coba ubah atau hapus sebagian filter ukuran, harga, atau brand untuk melihat koleksi lainnya."
                    >
                        <a href="{{ route('catalog.index') }}" class="btn-primary">Reset Semua Filter</a>
                    </x-empty-state>
                @else
                    <section aria-label="Daftar produk" class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                        @foreach($products as $product)
                            <x-product-card
                                :product="$product"
                                :wishlist-ids="$wishlistIds ?? []"
                                :whatsapp-number="$whatsappNumber"
                            />
                        @endforeach
                    </section>

                    {{-- STANDARDIZED EDITORIAL PAGINATION --}}
                    {{ $products->links() }}
                @endif
            </div>
        </div>
    </div>

    {{-- MOBILE SLIDE-OVER FILTER DRAWER --}}
    <div id="catalog-filter-drawer" data-drawer data-drawer-side="right" aria-hidden="true" class="fixed inset-0 z-50 hidden lg:hidden">
        <div data-drawer-backdrop class="fixed inset-0 bg-charcoal/55 backdrop-blur-xs"></div>
        <div data-drawer-panel class="fixed inset-y-0 right-0 flex w-80 max-w-[88vw] translate-x-full flex-col bg-surface shadow-2xl transition-transform duration-200">
            <div class="flex items-center justify-between border-b border-border px-4 py-3.5">
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-ink">Filter Katalog</h2>
                    @if($activeFilterCount > 0)
                        <span class="rounded-full bg-accent px-2 py-0.5 text-[10px] font-bold text-white tabular-nums">{{ $activeFilterCount }}</span>
                    @endif
                </div>
                <button type="button" data-drawer-close class="rounded-lg border border-border px-2.5 py-1 text-xs font-semibold text-ink-muted hover:bg-surface-muted hover:text-ink">
                    Tutup
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 py-4">
                @include('catalog.partials.filter-fields', ['idPrefix' => 'mob'])
            </div>

            <div class="flex items-center gap-2 border-t border-border bg-surface p-3.5">
                <a href="{{ route('catalog.index') }}" class="btn-secondary flex-1 text-center text-xs">Reset</a>
                <button type="button" data-drawer-close class="btn-charcoal flex-1 text-xs">
                    Lihat {{ $products->total() }} Produk
                </button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            window.filterBrandList = function (input, listId) {
                const q = (input.value || '').trim().toLowerCase();
                const list = document.getElementById(listId);
                if (!list) return;
                list.querySelectorAll('[data-brand-item]').forEach(el => {
                    const name = el.getAttribute('data-brand-item') || '';
                    el.classList.toggle('hidden', q !== '' && !name.includes(q));
                });
            };
        </script>
    @endpush
</x-layouts.public>
