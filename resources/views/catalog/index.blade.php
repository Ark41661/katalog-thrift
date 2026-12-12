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
        {{-- AI ASSISTANT BAR: AI STYLIST + VISUAL SEARCH (Collapsible, Minimalist) --}}
        <details id="ai-stylist-panel" class="card-surface mb-6 overflow-hidden">
            <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-2 bg-charcoal px-5 py-3.5 text-white transition-colors hover:bg-charcoal-soft">
                <div>
                    <span class="rounded bg-accent px-2 py-0.5 text-[10px] font-extrabold tracking-widest uppercase">AI ThriftHub</span>
                    <span class="ml-2 text-sm font-bold">AI Stylist, Visual Search & Asisten Belanja 24 Jam</span>
                </div>
                <span class="text-xs font-semibold text-[#D6D3D1]">Buka / Tutup ▾</span>
            </summary>

            <div class="p-5">
                <div class="mb-4 flex flex-wrap gap-2 border-b border-border pb-3">
                    <button type="button" id="ai-tab-stylist" onclick="switchAiCatalogTab('stylist')" class="btn-editorial-sm bg-charcoal text-white">
                        AI Stylist (Teks)
                    </button>
                    <button type="button" id="ai-tab-visual" onclick="switchAiCatalogTab('visual')" class="btn-editorial-sm border border-border-strong bg-surface text-ink-muted hover:text-ink">
                        Visual Search (Cari dari Foto)
                    </button>
                    <button type="button" id="ai-tab-assistant" onclick="switchAiCatalogTab('assistant')" class="btn-editorial-sm border border-border-strong bg-surface text-ink-muted hover:text-ink">
                        Tanya Asisten (FAQ 24 Jam)
                    </button>
                </div>

                {{-- TAB 1: AI STYLIST --}}
                <div id="ai-pane-stylist">
                    <form id="ai-stylist-form" onsubmit="runAiStylist(event)" class="flex flex-col gap-2.5 sm:flex-row">
                        <label for="ai-stylist-input" class="sr-only">Ceritakan outfit yang dicari</label>
                        <input
                            id="ai-stylist-input"
                            type="text"
                            required
                            minlength="3"
                            maxlength="300"
                            placeholder="Contoh: Cariin outfit kuliah santai ukuran L budget maksimal 400rb yang sudah dicuci"
                            class="input-editorial flex-1"
                        >
                        <button type="submit" id="ai-stylist-btn" class="btn-primary shrink-0 px-5 text-xs">
                            Carikan Outfit
                        </button>
                    </form>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="font-semibold text-ink-muted">Coba cepat:</span>
                        <button type="button" onclick="quickStylist('Outfit kuliah santai ukuran L budget 450rb yang sudah dicuci')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            Kuliah santai L ≤ 450rb
                        </button>
                        <button type="button" onclick="quickStylist('Gaya rapi buat ngantor atau wawancara budget 500rb')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            Ngantor rapi ≤ 500rb
                        </button>
                        <button type="button" onclick="quickStylist('Streetwear harian untuk nongkrong budget 600rb')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            Streetwear harian
                        </button>
                    </div>

                    <div id="ai-stylist-result" class="mt-4 hidden space-y-4 border-t border-border pt-4"></div>
                </div>

                {{-- TAB 2: VISUAL SEARCH --}}
                <div id="ai-pane-visual" class="hidden">
                    <form id="ai-visual-form" onsubmit="runAiVisualSearch(event)" class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                        <label for="ai-visual-file" class="sr-only">Unggah foto referensi baju</label>
                        <input
                            id="ai-visual-file"
                            type="file"
                            accept=".jpg,.jpeg,.png,.webp"
                            required
                            class="input-editorial flex-1 file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white"
                        >
                        <button type="submit" id="ai-visual-btn" class="btn-primary shrink-0 px-5 text-xs">
                            Cari Produk Mirip
                        </button>
                    </form>
                    <p class="mt-2 text-[11px] text-ink-muted">Unggah foto inspirasi outfit dari galeri atau Pinterest — AI mencocokkan jenis, warna, dan gaya dengan stok aktif ThriftHub.</p>
                    <div id="ai-visual-result" class="mt-4 hidden space-y-4 border-t border-border pt-4"></div>
                </div>

                {{-- TAB 3: ASISTEN BELANJA & FAQ 24 JAM --}}
                <div id="ai-pane-assistant" class="hidden">
                    <form id="ai-assistant-form" onsubmit="runAiAssistant(event)" class="flex flex-col gap-2.5 sm:flex-row">
                        <label for="ai-assistant-input" class="sr-only">Tanyakan seputar belanja di ThriftHub</label>
                        <input
                            id="ai-assistant-input"
                            type="text"
                            required
                            minlength="3"
                            maxlength="300"
                            placeholder="Contoh: Gimana cara tawar harga (nego) atau apakah bisa COD?"
                            class="input-editorial flex-1"
                        >
                        <button type="submit" id="ai-assistant-btn" class="btn-primary shrink-0 px-5 text-xs">
                            Tanya Asisten
                        </button>
                    </form>
                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="font-semibold text-ink-muted">FAQ cepat:</span>
                        <button type="button" onclick="quickAssistant('Bagaimana cara tawar harga atau nego di ThriftHub?')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            Cara tawar harga?
                        </button>
                        <button type="button" onclick="quickAssistant('Apakah bisa COD dan bagaimana perhitungan ongkirnya?')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            COD &amp; Ongkir
                        </button>
                        <button type="button" onclick="quickAssistant('Apakah pakaian thrift di sini sudah dicuci dan bersih?')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            Status cuci &amp; kondisi
                        </button>
                        <button type="button" onclick="quickAssistant('Bagaimana kalau barang tidak sesuai atau ingin komplain?')" class="rounded-full border border-border bg-canvas px-2.5 py-1 font-semibold text-ink hover:border-ink">
                            Komplain &amp; Refund
                        </button>
                    </div>
                    <div id="ai-assistant-result" class="mt-4 hidden border-t border-border pt-4"></div>
                </div>
            </div>
        </details>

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

            window.switchAiCatalogTab = function (tab) {
                ['stylist', 'visual', 'assistant'].forEach(t => {
                    const active = tab === t;
                    document.getElementById('ai-pane-' + t)?.classList.toggle('hidden', !active);
                    const btn = document.getElementById('ai-tab-' + t);
                    if (btn) btn.className = 'btn-editorial-sm ' + (active ? 'bg-charcoal text-white' : 'border border-border-strong bg-surface text-ink-muted hover:text-ink');
                });
            };

            window.quickAssistant = function (q) {
                const input = document.getElementById('ai-assistant-input');
                if (!input) return;
                input.value = q;
                document.getElementById('ai-assistant-form').requestSubmit();
            };

            window.runAiAssistant = async function (e) {
                e.preventDefault();
                const input = document.getElementById('ai-assistant-input');
                const btn = document.getElementById('ai-assistant-btn');
                const box = document.getElementById('ai-assistant-result');
                const question = (input.value || '').trim();
                if (question.length < 3) return;

                btn.disabled = true;
                btn.textContent = 'Menjawab...';
                box.classList.remove('hidden');
                box.innerHTML = '<p class="text-xs font-semibold text-ink-muted">Asisten ThriftHub sedang menyiapkan jawaban...</p>';

                try {
                    const res = await fetch('{{ route("ai.assistant") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ question }),
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menghubungi Asisten.');

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const links = (d.quick_links || []).map(l => `<a href="${esc(l.url)}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">${esc(l.label)} →</a>`).join('');
                    const stylistBtn = d.suggest_stylist
                        ? '<button type="button" onclick="switchAiCatalogTab(\'stylist\')" class="btn-editorial-sm bg-accent text-white">Buka AI Stylist</button>'
                        : '';

                    box.innerHTML = `
                        <div class="rounded-xl border border-border bg-canvas p-4 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-extrabold tracking-widest text-accent uppercase">${esc(d.topic)}</span>
                                <span class="rounded-full bg-sage-tint px-2 py-0.5 text-[10px] font-bold text-sage">${d.engine === 'gemini' ? 'Gemini CS 24 Jam' : 'Asisten Instan 24 Jam'}</span>
                            </div>
                            <p class="mt-2 leading-relaxed text-ink">${esc(d.answer)}</p>
                            <div class="mt-3 flex flex-wrap gap-2">${links}${stylistBtn}</div>
                        </div>
                    `;
                } catch (err) {
                    box.innerHTML = `<p class="rounded-lg border border-accent/30 bg-accent-tint px-3 py-2 text-xs font-semibold text-accent">${err.message || 'Gagal memuat jawaban.'}</p>`;
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Tanya Asisten';
                }
            };

            window.runAiVisualSearch = async function (e) {
                e.preventDefault();
                const fileInput = document.getElementById('ai-visual-file');
                const btn = document.getElementById('ai-visual-btn');
                const box = document.getElementById('ai-visual-result');
                if (!fileInput.files || !fileInput.files[0]) return;

                btn.disabled = true;
                btn.textContent = 'Mencocokkan foto...';
                box.classList.remove('hidden');
                box.innerHTML = '<p class="text-xs font-semibold text-ink-muted">Sedang menganalisa warna, potongan, dan gaya dari foto referensi...</p>';

                try {
                    const fd = new FormData();
                    fd.append('image', fileInput.files[0]);
                    const res = await fetch('{{ route("ai.visual-search") }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: fd,
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal melakukan Visual Search.');

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const cards = (d.products || []).map(p => `
                        <a href="${esc(p.url)}" class="group flex gap-3 rounded-xl border border-border bg-canvas p-3 transition-colors hover:border-ink">
                            <img src="${esc(p.image_url)}" alt="${esc(p.name)}" class="h-18 w-18 shrink-0 rounded-lg object-cover bg-surface-muted">
                            <div class="min-w-0 flex-1 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate font-bold text-ink group-hover:text-accent">${esc(p.name)}</p>
                                    <span class="shrink-0 rounded-full bg-sage-tint px-2 py-0.5 text-[10px] font-extrabold text-sage">${esc(p.similarity)}% mirip</span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-ink-muted">${esc(p.brand)} · Ukuran ${esc(p.size)} · ${esc(p.condition)}</p>
                                <p class="mt-1 font-extrabold text-accent tabular-nums">${esc(p.price_fmt)}</p>
                            </div>
                        </a>
                    `).join('');

                    const engineBadge = d.engine === 'gemini_vision'
                        ? '<span class="rounded-full bg-sage-tint px-2.5 py-0.5 text-[10px] font-extrabold text-sage">Gemini Vision Fusion</span>'
                        : '<span class="rounded-full bg-amber-tint px-2.5 py-0.5 text-[10px] font-extrabold text-amber">Pixel CV Offline</span>';

                    box.innerHTML = `
                        <div class="rounded-xl border border-border bg-canvas p-4 text-xs">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-extrabold tracking-widest text-accent uppercase">Visual Search</span>
                                ${engineBadge}
                                <span class="rounded-full bg-surface px-2.5 py-0.5 font-semibold text-ink border border-border">${esc(d.detected?.product_type)}</span>
                                <span class="rounded-full bg-surface px-2.5 py-0.5 font-semibold text-ink border border-border">${esc(d.detected?.color)}</span>
                                <span class="rounded-full bg-surface px-2.5 py-0.5 font-semibold text-ink border border-border">${esc(d.detected?.style_type)}</span>
                            </div>
                            <p class="mt-2 leading-relaxed text-ink">${esc(d.summary)}</p>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">${cards}</div>
                    `;
                } catch (err) {
                    box.innerHTML = `<p class="rounded-lg border border-accent/30 bg-accent-tint px-3 py-2 text-xs font-semibold text-accent">${err.message || 'Gagal memproses foto.'}</p>`;
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Cari Produk Mirip';
                }
            };

            window.quickStylist = function (text) {
                const input = document.getElementById('ai-stylist-input');
                if (!input) return;
                input.value = text;
                document.getElementById('ai-stylist-form').requestSubmit();
            };

            window.runAiStylist = async function (e) {
                e.preventDefault();
                const input = document.getElementById('ai-stylist-input');
                const btn = document.getElementById('ai-stylist-btn');
                const box = document.getElementById('ai-stylist-result');
                const prompt = (input.value || '').trim();
                if (prompt.length < 3) return;

                btn.disabled = true;
                btn.textContent = 'Mencari kombinasi...';
                box.classList.remove('hidden');
                box.innerHTML = '<p class="text-xs font-semibold text-ink-muted">AI Stylist sedang memeriksa stok katalog ThriftHub...</p>';

                try {
                    const res = await fetch('{{ route("ai.stylist") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ prompt }),
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        throw new Error(json.message || 'Gagal meminta rekomendasi AI Stylist.');
                    }

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const totalFmt = 'Rp ' + Number(d.total_price || 0).toLocaleString('id-ID');
                    const engineTag = d.engine === 'gemini' ? 'Gemini AI' : 'Smart Stylist';

                    const cards = (d.products || []).map(p => `
                        <a href="${esc(p.url)}" class="group flex gap-3 rounded-xl border border-border bg-canvas p-3 transition-colors hover:border-ink">
                            <img src="${esc(p.image_url)}" alt="${esc(p.name)}" class="h-18 w-18 shrink-0 rounded-lg object-cover bg-surface-muted">
                            <div class="min-w-0 flex-1 text-xs">
                                <p class="truncate font-bold text-ink group-hover:text-accent">${esc(p.name)}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted">${esc(p.brand)} · Ukuran ${esc(p.size)} · ${esc(p.condition)}</p>
                                <p class="mt-1 font-extrabold text-accent tabular-nums">${esc(p.price_fmt)}</p>
                                <p class="truncate text-[10px] text-ink-muted">${esc(p.store)}${p.is_washed ? ' · Sudah Dicuci' : ''}</p>
                            </div>
                        </a>
                    `).join('');

                    box.innerHTML = `
                        <div class="flex flex-wrap items-start justify-between gap-3 rounded-xl border border-border bg-canvas p-4">
                            <div class="max-w-2xl">
                                <span class="text-[10px] font-extrabold tracking-widest text-accent uppercase">${esc(engineTag)}</span>
                                <p class="mt-1 text-xs leading-relaxed text-ink">${esc(d.stylist_note)}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] font-bold tracking-wider text-ink-muted uppercase">Total Kombinasi</p>
                                <p class="text-base font-extrabold text-ink tabular-nums">${totalFmt}</p>
                            </div>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">${cards}</div>
                    `;
                } catch (err) {
                    box.innerHTML = `<p class="rounded-lg border border-accent/30 bg-accent-tint px-3 py-2 text-xs font-semibold text-accent">${err.message || 'Gagal memuat rekomendasi.'}</p>`;
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Carikan Outfit';
                }
            };
        </script>
    @endpush
</x-layouts.public>
