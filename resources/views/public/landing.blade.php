<x-layouts.public
    :title="$heroTitle"
    :description="$heroSubtitle"
    active-nav="home"
    :store-name="$storeName"
    :og-image="$heroImage"
>
    {{-- EDITORIAL HERO --}}
    <section class="bg-charcoal text-[#FAFAF9]">
        <div class="container-editorial grid min-h-[540px] items-center gap-8 py-12 lg:grid-cols-12 lg:py-16">
            <div class="lg:col-span-6">
                <p class="text-xs font-bold tracking-[0.24em] text-[#D6D3D1] uppercase">
                    {{ config('catalog.catalog_season') }}
                </p>
                <h1 class="mt-3 text-4xl font-extrabold leading-[1.02] tracking-tight text-white sm:text-5xl lg:text-6xl">
                    {!! nl2br(e($heroTitle)) !!}
                </h1>
                <p class="mt-5 max-w-lg text-base leading-relaxed text-[#E7E5E4]">
                    {{ $heroSubtitle }}
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('catalog.index') }}" class="btn-primary px-6">
                        {{ $heroCtaText }} <span aria-hidden="true">→</span>
                    </a>
                    <a href="{{ route('catalog.about') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-lg border border-[#57534E] px-6 py-2.5 text-sm font-semibold text-[#FAFAF9] transition-colors hover:border-[#A8A29E] hover:bg-charcoal-soft">
                        Cerita Brand <span aria-hidden="true" class="ml-1.5">→</span>
                    </a>
                </div>

                <dl class="mt-10 grid max-w-sm grid-cols-2 gap-6 border-t border-charcoal-soft pt-6">
                    <div>
                        <dt class="text-xs font-medium text-[#D6D3D1]">Toko Mitra Terkurasi</dt>
                        <dd class="mt-1 text-3xl font-extrabold text-white tabular-nums">{{ $totalPartners }}+</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-[#D6D3D1]">Produk Preloved Aktif</dt>
                        <dd class="mt-1 text-3xl font-extrabold text-white tabular-nums">{{ $totalProducts }}+</dd>
                    </div>
                </dl>
            </div>

            <div class="lg:col-span-6">
                <div class="relative aspect-[4/3] overflow-hidden rounded-2xl border border-charcoal-soft bg-charcoal-soft shadow-2xl lg:aspect-[5/4]">
                    <img
                        src="{{ $heroImage }}"
                        alt="{{ $storeName }} Editorial Collection"
                        fetchpriority="high"
                        decoding="async"
                        width="960"
                        height="768"
                        class="h-full w-full object-cover"
                    >
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-charcoal/40 via-transparent to-transparent"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- FITUR PLATFORM --}}
    <section class="container-editorial py-14 sm:py-16">
        <div class="max-w-2xl">
            <p class="text-xs font-bold tracking-[0.22em] text-accent uppercase">Kenapa {{ $storeName }}</p>
            <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                Platform <span class="text-accent">Thrift & Preloved</span> yang Nyaman & Transparan
            </h2>
        </div>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @php
                $features = [
                    ['icon' => '🏪', 'title' => 'Multi-Mitra Terkurasi', 'desc' => 'Produk preloved pilihan dari berbagai toko thrift terpercaya dalam satu katalog rapi.'],
                    ['icon' => '✦',  'title' => 'Lookbook Interaktif',   'desc' => 'Inspirasi mix & match dengan hotspot — sentuh item untuk langsung lihat harga & ukuran.'],
                    ['icon' => '📖', 'title' => 'Editorial Fashion',     'desc' => 'Panduan gaya, tips perawatan kain vintage, dan cerita tren berkelanjutan.'],
                    ['icon' => '👥', 'title' => 'Komunitas Nyata',       'desc' => 'Referensi outfit asli dari pelanggan yang memakai produk dari toko mitra kami.'],
                    ['icon' => '⭐', 'title' => 'Review Jujur',          'desc' => 'Rating dan ulasan transparan dari pembeli yang benar-benar telah bertransaksi.'],
                    ['icon' => '🔗', 'title' => 'Checkout & Chat Cepat', 'desc' => 'Belanja langsung lewat keranjang platform atau terhubung ke WhatsApp & Shopee mitra.'],
                ];
            @endphp
            @foreach($features as $feat)
                <div class="card-surface p-6 transition-shadow hover:shadow-sm">
                    <div class="inline-flex h-11 w-11 items-center justify-center rounded-xl bg-surface-muted text-xl" aria-hidden="true">{{ $feat['icon'] }}</div>
                    <h3 class="mt-4 text-base font-bold text-ink">{{ $feat['title'] }}</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-muted">{{ $feat['desc'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- NEW ARRIVALS --}}
    @if($featuredProducts->isNotEmpty())
        <section class="border-y border-border bg-surface py-14 sm:py-16">
            <div class="container-editorial">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold tracking-[0.22em] text-ink-muted uppercase">Baru Masuk</p>
                        <h2 class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                            New <span class="text-accent">Arrivals</span>
                        </h2>
                    </div>
                    <a href="{{ route('catalog.index', ['new_arrival' => 1]) }}" class="inline-flex items-center gap-1 text-sm font-bold text-accent hover:text-accent-hover hover:underline">
                        Lihat Semua <span aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($featuredProducts as $p)
                        <x-product-card :product="$p" :compact="true" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- EDITORIAL --}}
    @if($latestArticles->isNotEmpty())
        <section class="container-editorial py-14 sm:py-16">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-bold tracking-[0.22em] text-ink-muted uppercase">Editorial</p>
                    <h2 class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                        Fashion <span class="text-accent">Stories</span>
                    </h2>
                </div>
                <a href="{{ route('articles.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-accent hover:text-accent-hover hover:underline">
                    Semua Artikel <span aria-hidden="true">→</span>
                </a>
            </div>

            <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($latestArticles as $a)
                    <a href="{{ route('articles.show', $a->slug) }}" class="group card-surface flex flex-col overflow-hidden transition-shadow hover:shadow-md">
                        <div class="aspect-video w-full overflow-hidden bg-surface-muted">
                            @if($a->cover_image_url)
                                <img src="{{ $a->cover_image_url }}" alt="{{ $a->title }}" loading="lazy" decoding="async" width="640" height="360" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]">
                            @else
                                <div class="flex h-full w-full items-center justify-center bg-charcoal text-3xl text-white" aria-hidden="true">📖</div>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="text-[11px] font-bold tracking-widest text-accent uppercase">
                                {{ ['mix-match' => 'Mix & Match', 'tips-perawatan' => 'Tips Perawatan', 'tren' => 'Tren Fashion', 'panduan' => 'Panduan'][$a->category] ?? $a->category }}
                            </p>
                            <h3 class="mt-2 line-clamp-2 text-base font-bold leading-snug text-ink group-hover:text-accent">{{ $a->title }}</h3>
                            @if($a->excerpt)
                                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-ink-muted">{{ Str::limit($a->excerpt, 100) }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- UGC KOMUNITAS --}}
    @if($featuredUgc->isNotEmpty())
        <section class="border-t border-border bg-surface py-14 sm:py-16">
            <div class="container-editorial">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="text-xs font-bold tracking-[0.22em] text-ink-muted uppercase">Komunitas</p>
                        <h2 class="mt-1.5 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                            Mereka <span class="text-accent">Pakai</span> Ini
                        </h2>
                    </div>
                    <a href="{{ route('community.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-accent hover:text-accent-hover hover:underline">
                        Lihat Semua <span aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach($featuredUgc as $ugc)
                        <div class="group relative aspect-square overflow-hidden rounded-xl border border-border bg-surface-muted">
                            <img src="{{ $ugc->photo_url }}" alt="Outfit komunitas oleh {{ $ugc->submitter_name }}" loading="lazy" decoding="async" width="320" height="320" class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                            <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-charcoal/80 via-charcoal/30 to-transparent p-3">
                                <span class="block truncate text-xs font-bold text-white">
                                    {{ $ugc->submitter_instagram ? '@' . ltrim($ugc->submitter_instagram, '@') : $ugc->submitter_name }}
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-layouts.public>
