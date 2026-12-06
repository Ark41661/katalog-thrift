<x-layouts.public
    title="Tentang Kami"
    :description="$storeTagline ?? config('catalog.store_tagline')"
    active-nav="tentang"
    :store-name="$storeName"
>
    {{-- Hero dengan Logo Resmi ThriftHub --}}
    <section class="border-b border-charcoal-soft bg-charcoal py-14 text-white">
        <div class="container-editorial max-w-4xl text-center">
            <img
                src="{{ asset('images/thrifthub-logo.jpg') }}"
                alt="Logo {{ $storeName }}"
                width="88"
                height="88"
                class="mx-auto mb-5 h-22 w-22 rounded-2xl border border-white/15 object-cover shadow-lg"
            >
            <p class="text-[11px] font-bold tracking-[0.25em] text-[#A8A29E] uppercase">Sejak {{ $storeSince }} · {{ $storeLocation }}</p>
            <h1 class="mt-2 font-serif text-4xl font-normal tracking-tight sm:text-5xl">{{ $storeName }}</h1>
            <p class="mx-auto mt-4 max-w-2xl text-sm leading-relaxed text-[#D6D3D1] sm:text-base">
                {{ $brandStory['tagline'] ?? $storeTagline }}
            </p>

            <div class="mt-8 flex flex-wrap justify-center gap-8 border-t border-white/10 pt-6">
                <div>
                    <p class="text-2xl font-extrabold text-white tabular-nums">{{ number_format($totalProducts ?? 0) }}+</p>
                    <p class="text-xs text-[#A8A29E]">Produk Terkurasi</p>
                </div>
                <div>
                    <p class="text-2xl font-extrabold text-white tabular-nums">{{ number_format($totalPartners ?? 0) }}+</p>
                    <p class="text-xs text-[#A8A29E]">Toko Mitra Terverifikasi</p>
                </div>
                <div>
                    <p class="text-2xl font-extrabold text-white tabular-nums">100%</p>
                    <p class="text-xs text-[#A8A29E]">Transparan Kondisi</p>
                </div>
            </div>
        </div>
    </section>

    <section class="container-editorial max-w-4xl space-y-8 py-12">
        {{-- Tujuan Platform --}}
        <div class="card-surface p-6 sm:p-8">
            <p class="text-xs font-bold tracking-widest text-accent uppercase">Tujuan Platform</p>
            <h2 class="mt-1 text-xl font-extrabold text-ink sm:text-2xl">Belanja Baju Preloved yang Rapi, Jujur, dan Berkelanjutan</h2>
            <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                {{ $brandStory['mission'] ?? config('catalog.store_about') }}
            </p>
            @if(!empty($brandStory['slow_fashion']))
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    {{ $brandStory['slow_fashion'] }}
                </p>
            @endif
        </div>

        {{-- Analisa Kelebihan & Keterbatasan --}}
        <div class="grid gap-5 md:grid-cols-2">
            <div class="card-surface p-6">
                <p class="text-[11px] font-extrabold tracking-widest text-sage uppercase">Kelebihan {{ $storeName }}</p>
                <h2 class="mt-1 text-lg font-extrabold text-ink">Keunggulan untuk Pembeli & Mitra</h2>
                <ul class="mt-4 space-y-3 text-xs leading-relaxed text-ink-muted">
                    <li><strong class="text-ink">Kurasi Multi-Mitra:</strong> Banyak toko thrift lokal terverifikasi dalam satu pencarian & filter yang seragam.</li>
                    <li><strong class="text-ink">Detail Ukuran & Kebersihan:</strong> Info lingkar dada/panjang (cm), label <em>Sudah Dicuci</em>, dan catatan minus jujur.</li>
                    <li><strong class="text-ink">Nego & Voucher Promo:</strong> Pembeli bisa langsung menawar harga di chat atau memakai kode diskon saat checkout.</li>
                    <li><strong class="text-ink">Panel Mitra & Admin Terintegrasi:</strong> Mulai dari stok, resi pengiriman, pencairan dana, sampai log aktivitas tercatat rapi.</li>
                </ul>
            </div>

            <div class="card-surface p-6">
                <p class="text-[11px] font-extrabold tracking-widest text-accent uppercase">Keterbatasan & Mitigasi</p>
                <h2 class="mt-1 text-lg font-extrabold text-ink">Transparansi Tantangan Thrift</h2>
                <ul class="mt-4 space-y-3 text-xs leading-relaxed text-ink-muted">
                    <li><strong class="text-ink">Stok Sangat Terbatas:</strong> Mayoritas item hanya tersedia 1 buah per ukuran — ditangani dengan pemotongan stok otomatis saat checkout agar tidak bentrok.</li>
                    <li><strong class="text-ink">Kondisi Preloved Beragam:</strong> Tidak selalu mulus 100% seperti baru — diatasi dengan standar multi-foto detail dan kolom catatan minus wajib.</li>
                    <li><strong class="text-ink">Kota Asal Berbeda:</strong> Tiap mitra mengirim dari kotanya sendiri — sistem memecah pesanan per toko dan menghitung ongkir otomatis dari kota asal mitra.</li>
                    <li><strong class="text-ink">Ketergantungan Verifikasi Transfer:</strong> Pembayaran manual butuh unggah bukti bayar, namun arsitektur sudah siap diaktifkan dengan Midtrans Snap otomatis.</li>
                </ul>
            </div>
        </div>

        {{-- Perjalanan --}}
        @if(!empty($brandStory['timeline']))
            <div class="card-surface p-6 sm:p-8">
                <h2 class="mb-5 text-lg font-extrabold tracking-tight text-ink">Perjalanan {{ $storeName }}</h2>
                <ol class="space-y-4 border-l-2 border-border pl-5">
                    @foreach($brandStory['timeline'] as $item)
                        <li class="relative">
                            <span class="absolute -left-[27px] top-1 h-3 w-3 rounded-full bg-accent"></span>
                            <p class="text-xs font-extrabold tracking-wider text-accent uppercase">{{ $item['year'] ?? '' }}</p>
                            <h3 class="mt-0.5 text-sm font-bold text-ink">{{ $item['title'] ?? '' }}</h3>
                            <p class="mt-0.5 text-xs leading-relaxed text-ink-muted">{{ $item['desc'] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endif

        {{-- CTA --}}
        <div class="card-surface flex flex-col items-center justify-between gap-4 bg-charcoal p-6 text-center text-white sm:flex-row sm:text-left">
            <div>
                <h2 class="text-lg font-extrabold">Siap Temukan Gaya Thrift Favoritmu?</h2>
                <p class="mt-1 text-xs text-[#D6D3D1]">Jelajahi koleksi kurasi dari mitra lokal atau bergabung sebagai penjual resmi {{ $storeName }}.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('catalog.index') }}" class="btn-primary text-xs">Lihat Katalog</a>
                <a href="{{ route('partner.register') }}" class="rounded-lg border border-white/25 px-4 py-2.5 text-xs font-bold text-white hover:bg-white/10">Jadi Mitra</a>
            </div>
        </div>
    </section>
</x-layouts.public>
