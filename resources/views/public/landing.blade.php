<x-layouts.public
    :title="$heroTitle"
    :description="$heroSubtitle"
    active-nav="home"
    :store-name="$storeName"
    :og-image="$heroImage"
>
    {{-- EDITORIAL HERO (Local Asset — Zero Broken Image) --}}
    <section class="bg-charcoal text-[#FAFAF9]">
        <div class="container-editorial grid min-h-[520px] items-center gap-8 py-12 lg:grid-cols-12 lg:py-16">
            <div class="lg:col-span-6">
                <p class="text-xs font-bold tracking-[0.24em] text-[#D6D3D1] uppercase">
                    {{ config('catalog.catalog_season') }}
                </p>
                <h1 class="mt-3 text-4xl font-extrabold leading-[1.04] tracking-tight text-white sm:text-5xl lg:text-6xl">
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
                        Tentang {{ $storeName }} <span aria-hidden="true" class="ml-1.5">→</span>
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
                <div class="relative aspect-[4/3] overflow-hidden rounded-2xl border border-charcoal-soft bg-charcoal-soft shadow-2xl">
                    <img
                        src="{{ $heroImage }}"
                        onerror="this.onerror=null;this.src='{{ asset('images/thrifthub-hero.jpg') }}';"
                        alt="Koleksi Kurasi {{ $storeName }}"
                        fetchpriority="high"
                        decoding="async"
                        width="960"
                        height="720"
                        class="h-full w-full object-cover"
                    >
                    <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-charcoal/35 via-transparent to-transparent"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- PENJELASAN WEB: TUJUAN, KELEBIHAN & ANALISA KETERBATASAN --}}
    <section class="container-editorial py-14 sm:py-16">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-start">
            <div class="lg:col-span-5">
                <p class="text-xs font-bold tracking-[0.22em] text-accent uppercase">Tentang Platform</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
                    Tujuan Hadirnya <span class="text-accent">{{ $storeName }}</span>
                </h2>
                <p class="mt-4 text-sm leading-relaxed text-ink-muted sm:text-base">
                    {{ $storeName }} adalah platform katalog & transaksi <strong>thrift multi-mitra</strong> yang mempertemukan toko baju preloved lokal terpercaya dengan pembeli di seluruh Indonesia dalam satu tempat yang rapi, jujur, dan mudah digunakan.
                </p>
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    Tujuannya sederhana: membantu pembeli menemukan pakaian berkualitas dengan harga lebih hemat tanpa takut salah ukuran atau tertipu kondisi, sekaligus membantu UMKM toko thrift lokal naik kelas lewat manajemen katalog, pesanan, dan pencairan dana yang teratur.
                </p>

                <div class="mt-6 flex flex-wrap gap-2.5">
                    <a href="{{ route('partners.index') }}" class="btn-secondary text-xs">Lihat Toko Mitra</a>
                    <a href="{{ route('partner.register') }}" class="btn-charcoal text-xs">Daftar Jadi Mitra</a>
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
                {{-- Kelebihan --}}
                <div class="card-surface p-6">
                    <p class="text-[11px] font-extrabold tracking-widest text-sage uppercase">Kelebihan Platform</p>
                    <h3 class="mt-1.5 text-lg font-extrabold text-ink">Kenapa Nyaman di {{ $storeName }}</h3>
                    <ul class="mt-4 space-y-3 text-xs leading-relaxed text-ink-muted">
                        <li class="border-l-2 border-sage pl-3">
                            <strong class="block text-ink">Transparansi Kondisi & Ukuran Nyata</strong>
                            Dilengkapi ukuran lingkar dada/panjang (cm), status <em>Sudah Dicuci</em>, foto detail, serta catatan minus jujur di tiap produk.
                        </li>
                        <li class="border-l-2 border-sage pl-3">
                            <strong class="block text-ink">Belanja Fleksibel + Tawar Harga</strong>
                            Bisa langsung checkout lewat keranjang, pakai kode voucher promo, atau nego harga lewat chat bersama penjual.
                        </li>
                        <li class="border-l-2 border-sage pl-3">
                            <strong class="block text-ink">Filter Katalog Modern & Cepat</strong>
                            Cari berdasarkan kategori, rentang harga, ukuran, brand, status cuci, hingga toko mitra tanpa pusing.
                        </li>
                        <li class="border-l-2 border-sage pl-3">
                            <strong class="block text-ink">Alur Transaksi & Komplain Jelas</strong>
                            Lacak resi pengiriman, konfirmasi barang diterima, hingga pengajuan komplain/retur yang diawasi admin.
                        </li>
                    </ul>
                </div>

                {{-- Analisa Kekurangan & Solusinya --}}
                <div class="card-surface p-6">
                    <p class="text-[11px] font-extrabold tracking-widest text-accent uppercase">Analisa Keterbatasan & Solusi</p>
                    <h3 class="mt-1.5 text-lg font-extrabold text-ink">Hal yang Perlu Dipahami Pembeli</h3>
                    <ul class="mt-4 space-y-3 text-xs leading-relaxed text-ink-muted">
                        <li class="border-l-2 border-accent pl-3">
                            <strong class="block text-ink">Stok Unik (Umumnya 1 Barang 1 Ukuran)</strong>
                            Karena barang preloved tidak diproduksi massal, stok cepat habis. Kami sediakan filter ukuran cepat & rekomendasi produk serupa.
                        </li>
                        <li class="border-l-2 border-accent pl-3">
                            <strong class="block text-ink">Tanda Pakai Wajar pada Barang Bekas</strong>
                            Tidak 100% seperti barang baru pabrik. Penjual wajib menuliskan catatan minus apa adanya agar ekspektasi pembeli sesuai.
                        </li>
                        <li class="border-l-2 border-accent pl-3">
                            <strong class="block text-ink">Ongkir Terpisah Tiap Kota Mitra</strong>
                            Jika belanja dari dua toko beda kota, pengiriman dipisah otomatis oleh sistem agar estimasi ongkir dan nomor resi tetap akurat.
                        </li>
                        <li class="border-l-2 border-accent pl-3">
                            <strong class="block text-ink">Verifikasi Transfer Manual & Gateway</strong>
                            Mendukung transfer bank dengan unggah bukti bayar, serta siap diaktifkan otomatis melalui Midtrans Snap.
                        </li>
                    </ul>
                </div>
            </div>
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
                            Koleksi <span class="text-accent">Terbaru</span>
                        </h2>
                    </div>
                    <a href="{{ route('catalog.index', ['new_arrival' => 1]) }}" class="inline-flex items-center gap-1 text-sm font-bold text-accent hover:text-accent-hover hover:underline">
                        Lihat Semua <span aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-4 sm:grid-cols-2 lg:grid-cols-4">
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
                        Panduan & <span class="text-accent">Cerita Gaya</span>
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
                            <img
                                src="{{ $a->cover_image_url ?: asset('images/thrifthub-hero.jpg') }}"
                                onerror="this.onerror=null;this.src='{{ asset('images/thrifthub-hero.jpg') }}';"
                                alt="{{ $a->title }}"
                                loading="lazy"
                                decoding="async"
                                width="640"
                                height="360"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
                            >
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
                            Inspirasi <span class="text-accent">Pembeli</span>
                        </h2>
                    </div>
                    <a href="{{ route('community.index') }}" class="inline-flex items-center gap-1 text-sm font-bold text-accent hover:text-accent-hover hover:underline">
                        Lihat Semua <span aria-hidden="true">→</span>
                    </a>
                </div>

                <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach($featuredUgc as $ugc)
                        <div class="group relative aspect-square overflow-hidden rounded-xl border border-border bg-surface-muted">
                            <img
                                src="{{ $ugc->photo_url }}"
                                onerror="this.onerror=null;this.src='{{ asset('images/thrifthub-hero.jpg') }}';"
                                alt="Outfit komunitas oleh {{ $ugc->submitter_name }}"
                                loading="lazy"
                                decoding="async"
                                width="320"
                                height="320"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                            >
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
