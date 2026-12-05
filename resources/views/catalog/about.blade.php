<x-layouts.public
    title="Tentang Kami"
    :description="$storeTagline ?? config('catalog.store_tagline')"
    active-nav="tentang"
    :store-name="$storeName"
>
    {{-- Hero --}}
    <section class="border-b border-charcoal-soft bg-charcoal py-14 text-white">
        <div class="container-editorial max-w-4xl text-center">
            <p class="text-[11px] font-bold tracking-[0.25em] text-[#A8A29E] uppercase">Sejak {{ $storeSince }} · {{ $storeLocation }}</p>
            <h1 class="mt-3 font-serif text-4xl font-normal tracking-tight sm:text-5xl">{{ $storeName }}</h1>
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
                    <p class="text-xs text-[#A8A29E]">Slow Fashion</p>
                </div>
            </div>
        </div>
    </section>

    <section class="container-editorial max-w-4xl space-y-10 py-12">
        {{-- Mission --}}
        <div class="card-surface p-6 sm:p-8">
            <p class="text-xs font-bold tracking-widest text-accent uppercase">Misi Kami</p>
            <h2 class="mt-1 text-xl font-extrabold text-ink sm:text-2xl">Fashion yang Bermakna & Berkelanjutan</h2>
            <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                {{ $brandStory['mission'] ?? config('catalog.store_about') }}
            </p>
            @if(!empty($brandStory['slow_fashion']))
                <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                    {{ $brandStory['slow_fashion'] }}
                </p>
            @endif
        </div>

        {{-- Values --}}
        @if(!empty($brandStory['values']))
            <div>
                <h2 class="mb-4 text-lg font-extrabold tracking-tight text-ink">Nilai Utama Kami</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach($brandStory['values'] as $val)
                        <div class="card-surface flex items-start gap-3.5 p-5">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-canvas text-xl">{{ $val['icon'] ?? '✨' }}</span>
                            <div>
                                <h3 class="text-sm font-extrabold text-ink">{{ $val['title'] ?? '' }}</h3>
                                <p class="mt-1 text-xs leading-relaxed text-ink-muted">{{ $val['desc'] ?? '' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Timeline --}}
        @if(!empty($brandStory['timeline']))
            <div class="card-surface p-6 sm:p-8">
                <h2 class="mb-5 text-lg font-extrabold tracking-tight text-ink">Perjalanan Kami</h2>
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
                <p class="mt-1 text-xs text-[#D6D3D1]">Jelajahi ratusan item kurasi atau gabung sebagai toko mitra resmi.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('catalog.index') }}" class="btn-primary text-xs">Lihat Katalog</a>
                <a href="{{ route('partner.register') }}" class="rounded-lg border border-white/25 px-4 py-2.5 text-xs font-bold text-white hover:bg-white/10">Jadi Mitra</a>
            </div>
        </div>
    </section>
</x-layouts.public>
