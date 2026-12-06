@php
    $idPrefix = $idPrefix ?? 'desk';
    $baseParams = collect($filters)
        ->except(['page'])
        ->filter(fn($v) => $v !== null && $v !== '')
        ->all();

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

    $filterUrl = function (array $merge = [], array $remove = []) use ($baseParams): string {
        $params = collect($baseParams)->except($remove)->all();
        foreach ($merge as $k => $v) {
            if ($v === null || $v === '') {
                unset($params[$k]);
            } else {
                $params[$k] = $v;
            }
        }
        return route('catalog.index', $params);
    };

    $pricePresets = [
        ['label' => 'Di bawah Rp 150rb', 'min' => '',       'max' => '150000'],
        ['label' => 'Rp 150rb – 300rb',  'min' => '150000', 'max' => '300000'],
        ['label' => 'Di atas Rp 300rb',  'min' => '300000', 'max' => ''],
    ];
    $totalAllCats = array_sum($categoryCounts->toArray());
@endphp

<div class="divide-y divide-border text-sm">
    {{-- 1. KATEGORI --}}
    <details open class="py-3.5 first:pt-0">
        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
            <span>Kategori</span>
            <span class="text-[10px] text-ink-muted">▾</span>
        </summary>
        <div class="mt-2.5 space-y-0.5">
            <a
                href="{{ $filterUrl([], ['category']) }}"
                class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition-colors {{ $activeCategory === '' ? 'bg-charcoal font-bold text-white' : 'font-medium text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
            >
                <span>Semua Kategori</span>
                <span class="tabular-nums {{ $activeCategory === '' ? 'text-white/80' : 'text-ink-muted' }}">{{ $totalAllCats }}</span>
            </a>
            @foreach($productTypes as $typeKey => $type)
                @if(($categoryCounts[$typeKey] ?? 0) > 0)
                    @php $isCat = $activeCategory === $typeKey; @endphp
                    <a
                        href="{{ $isCat ? $filterUrl([], ['category']) : $filterUrl(['category' => $typeKey]) }}"
                        class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition-colors {{ $isCat ? 'bg-accent font-bold text-white' : 'font-medium text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
                    >
                        <span>{{ $type['label'] }}</span>
                        <span class="tabular-nums {{ $isCat ? 'text-white/80' : 'text-ink-muted' }}">{{ $categoryCounts[$typeKey] }}</span>
                    </a>
                @endif
            @endforeach
        </div>
    </details>

    {{-- 2. RENTANG HARGA --}}
    <details open class="py-3.5">
        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
            <span>Harga</span>
            <span class="text-[10px] text-ink-muted">▾</span>
        </summary>
        <div class="mt-2.5 space-y-2.5">
            <div class="flex flex-wrap gap-1.5">
                @foreach($pricePresets as $preset)
                    @php
                        $isPresetActive = (string) $activeMinPrice === $preset['min'] && (string) $activeMaxPrice === $preset['max'];
                    @endphp
                    <a
                        href="{{ $isPresetActive ? $filterUrl([], ['min_price', 'max_price']) : $filterUrl(['min_price' => $preset['min'], 'max_price' => $preset['max']]) }}"
                        class="rounded-md border px-2.5 py-1 text-[11px] font-semibold transition-colors {{ $isPresetActive ? 'border-accent bg-accent text-white' : 'border-border bg-surface text-ink-muted hover:border-ink hover:text-ink' }}"
                    >
                        {{ $preset['label'] }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('catalog.index') }}" class="space-y-2">
                @foreach(collect($baseParams)->except(['min_price', 'max_price']) as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="{{ $idPrefix }}-min" class="sr-only">Harga Minimum</label>
                        <input
                            id="{{ $idPrefix }}-min"
                            type="number"
                            name="min_price"
                            value="{{ $activeMinPrice }}"
                            min="0"
                            step="10000"
                            placeholder="Min Rp"
                            class="w-full rounded-lg border border-border-strong bg-surface px-2.5 py-1.5 text-xs text-ink tabular-nums placeholder:text-ink-muted focus:border-ink focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="{{ $idPrefix }}-max" class="sr-only">Harga Maksimum</label>
                        <input
                            id="{{ $idPrefix }}-max"
                            type="number"
                            name="max_price"
                            value="{{ $activeMaxPrice }}"
                            min="0"
                            step="10000"
                            placeholder="Max Rp"
                            class="w-full rounded-lg border border-border-strong bg-surface px-2.5 py-1.5 text-xs text-ink tabular-nums placeholder:text-ink-muted focus:border-ink focus:outline-none"
                        >
                    </div>
                </div>
                <button type="submit" class="w-full rounded-lg border border-charcoal bg-charcoal py-1.5 text-xs font-semibold text-white transition-colors hover:bg-charcoal-soft">
                    Terapkan Harga
                </button>
            </form>
        </div>
    </details>

    {{-- 3. UKURAN (Size Grid) --}}
    @if($allSizes->isNotEmpty())
        <details open class="py-3.5">
            <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
                <span>Ukuran</span>
                <span class="text-[10px] text-ink-muted">▾</span>
            </summary>
            <div class="mt-2.5 grid grid-cols-3 gap-1.5">
                @foreach($allSizes as $size)
                    @php $isSize = $activeSize === $size; @endphp
                    <a
                        href="{{ $isSize ? $filterUrl([], ['size']) : $filterUrl(['size' => $size]) }}"
                        class="flex min-h-[34px] items-center justify-center rounded-lg border px-2 text-xs font-bold transition-colors {{ $isSize ? 'border-accent bg-accent text-white' : 'border-border bg-surface text-ink hover:border-ink' }}"
                    >
                        {{ $size }}
                    </a>
                @endforeach
            </div>
        </details>
    @endif

    {{-- 4. BRAND (Searchable List) --}}
    @if($allBrands->isNotEmpty())
        <details open class="py-3.5">
            <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
                <span>Brand</span>
                <span class="text-[10px] text-ink-muted">▾</span>
            </summary>
            <div class="mt-2.5 space-y-2">
                @if($allBrands->count() > 6)
                    <input
                        type="search"
                        placeholder="Cari brand..."
                        aria-label="Cari nama brand"
                        oninput="filterBrandList(this, '{{ $idPrefix }}-brand-list')"
                        class="w-full rounded-lg border border-border bg-canvas px-2.5 py-1.5 text-xs text-ink placeholder:text-ink-muted focus:border-ink focus:outline-none"
                    >
                @endif
                <div id="{{ $idPrefix }}-brand-list" class="max-h-48 space-y-0.5 overflow-y-auto overscroll-contain pr-1">
                    @foreach($allBrands as $brand)
                        @php $isBrand = $activeBrand === $brand; @endphp
                        <a
                            href="{{ $isBrand ? $filterUrl([], ['brand']) : $filterUrl(['brand' => $brand]) }}"
                            data-brand-item="{{ strtolower($brand) }}"
                            class="flex items-center justify-between rounded-lg px-2.5 py-1.5 text-xs transition-colors {{ $isBrand ? 'bg-accent font-bold text-white' : 'font-medium text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
                        >
                            <span class="truncate">{{ $brand }}</span>
                            <span class="tabular-nums {{ $isBrand ? 'text-white/80' : 'text-ink-muted' }}">{{ $brandCounts[$brand] ?? '' }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </details>
    @endif

    {{-- 5. KONDISI & KURASI THRIFT --}}
    <details @open($activeCondition !== '' || $activeWashed || $activeNewArrival) class="py-3.5">
        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
            <span>Kondisi & Kurasi</span>
            <span class="text-[10px] text-ink-muted">▾</span>
        </summary>
        <div class="mt-2.5 space-y-3">
            @if($allConditions->isNotEmpty())
                <div class="flex flex-wrap gap-1.5">
                    @foreach($allConditions as $cond)
                        @php $isCond = $activeCondition === $cond; @endphp
                        <a
                            href="{{ $isCond ? $filterUrl([], ['condition']) : $filterUrl(['condition' => $cond]) }}"
                            class="rounded-md border px-2.5 py-1 text-xs font-semibold transition-colors {{ $isCond ? 'border-accent bg-accent text-white' : 'border-border bg-surface text-ink hover:border-ink' }}"
                        >
                            {{ $cond }}
                        </a>
                    @endforeach
                </div>
            @endif

            <div class="space-y-1.5 pt-1">
                <a
                    href="{{ $activeWashed ? $filterUrl([], ['washed']) : $filterUrl(['washed' => 1]) }}"
                    class="flex items-center justify-between rounded-lg border px-2.5 py-2 text-xs font-semibold transition-colors {{ $activeWashed ? 'border-sage bg-sage-tint/70 text-sage' : 'border-border bg-surface text-ink-muted hover:border-ink hover:text-ink' }}"
                >
                    <span>Sudah Dicuci (Siap Pakai)</span>
                    <span>{{ $activeWashed ? 'Aktif' : '' }}</span>
                </a>
                <a
                    href="{{ $activeNewArrival ? $filterUrl([], ['new_arrival']) : $filterUrl(['new_arrival' => 1]) }}"
                    class="flex items-center justify-between rounded-lg border px-2.5 py-2 text-xs font-semibold transition-colors {{ $activeNewArrival ? 'border-accent bg-accent-tint text-accent' : 'border-border bg-surface text-ink-muted hover:border-ink hover:text-ink' }}"
                >
                    <span>New Arrival</span>
                    <span>{{ $activeNewArrival ? 'Aktif' : '' }}</span>
                </a>
            </div>
        </div>
    </details>

    {{-- 6. STATUS STOK --}}
    <details @open($activeAvailability !== '') class="py-3.5">
        <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
            <span>Status Stok</span>
            <span class="text-[10px] text-ink-muted">▾</span>
        </summary>
        <div class="mt-2.5 grid grid-cols-3 gap-1.5">
            @foreach(['' => 'Semua', 'available' => 'Tersedia', 'sold' => 'Terjual'] as $val => $lbl)
                @php $isAvail = $activeAvailability === $val; @endphp
                <a
                    href="{{ $val === '' ? $filterUrl([], ['availability']) : $filterUrl(['availability' => $val]) }}"
                    class="flex min-h-[34px] items-center justify-center rounded-lg border px-2 text-xs font-semibold transition-colors {{ $isAvail ? 'border-charcoal bg-charcoal text-white' : 'border-border bg-surface text-ink-muted hover:border-ink hover:text-ink' }}"
                >
                    {{ $lbl }}
                </a>
            @endforeach
        </div>
    </details>

    {{-- 7. TOKO MITRA --}}
    @if($allPartners->isNotEmpty())
        <details @open($activePartner !== '') class="py-3.5 last:pb-0">
            <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-bold tracking-wider text-ink uppercase">
                <span>Toko Mitra</span>
                <span class="text-[10px] text-ink-muted">▾</span>
            </summary>
            <div class="mt-2.5 max-h-44 space-y-0.5 overflow-y-auto overscroll-contain pr-1">
                <a
                    href="{{ $filterUrl([], ['partner']) }}"
                    class="block rounded-lg px-2.5 py-1.5 text-xs transition-colors {{ $activePartner === '' ? 'bg-charcoal font-bold text-white' : 'font-medium text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
                >
                    Semua Toko
                </a>
                @foreach($allPartners as $p)
                    @php $isPart = (string) $activePartner === (string) $p->id; @endphp
                    <a
                        href="{{ $isPart ? $filterUrl([], ['partner']) : $filterUrl(['partner' => $p->id]) }}"
                        class="block truncate rounded-lg px-2.5 py-1.5 text-xs transition-colors {{ $isPart ? 'bg-accent font-bold text-white' : 'font-medium text-ink-muted hover:bg-surface-muted hover:text-ink' }}"
                    >
                        {{ $p->store_name }}
                    </a>
                @endforeach
            </div>
        </details>
    @endif
</div>
