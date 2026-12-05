<x-layouts.public
    title="Lookbook Interaktif"
    description="Eksplorasi kurasi outfit thrift dengan hotspot produk interaktif."
    active-nav="lookbook"
    :store-name="$storeName"
>
    @push('head')
        <style>
            .hotspot-dot { animation: hsPulse 2s infinite; }
            @keyframes hsPulse {
                0% { box-shadow: 0 0 0 0 rgba(255,255,255,.65); }
                70% { box-shadow: 0 0 0 10px rgba(255,255,255,0); }
                100% { box-shadow: 0 0 0 0 rgba(255,255,255,0); }
            }
        </style>
    @endpush

    {{-- Editorial Dark Hero --}}
    <section class="border-b border-charcoal-soft bg-charcoal py-12 text-center text-white">
        <div class="container-editorial">
            <p class="text-[11px] font-bold tracking-[0.25em] text-[#A8A29E] uppercase">{{ $catalogSeason }}</p>
            <h1 class="mt-3 font-serif text-4xl font-normal tracking-tight sm:text-6xl">Cinematic Lookbook</h1>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-relaxed text-[#D6D3D1]">
                Eksplorasi kurasi gaya thrift dari admin dan toko mitra. Sentuh titik interaktif pada foto outfit untuk langsung melihat detail produknya.
            </p>
        </div>
    </section>

    <section class="container-editorial py-10">
        @if($curatedOutfits->isEmpty())
            <x-empty-state icon="📸" title="Lookbook Belum Tersedia" description="Admin atau mitra belum menambahkan kurasi outfit." />
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach($curatedOutfits as $outfit)
                    @php
                        $isSaved = in_array($outfit->id, $savedOutfitIds ?? [], true);
                        $validItems = $outfit->items->filter(fn($item) => $item->product !== null);
                        $totalPrice = $validItems->sum(fn($item) => (int) $item->product->price);
                        $availProds = $validItems->filter(fn($item) => !$item->product->is_sold)->pluck('product');
                        $bundleMsg = "Halo, saya tertarik outfit \"{$outfit->title}\": " . $availProds->pluck('name')->implode(', ') . ". Apakah semua tersedia?";
                        $bundleWa = "https://wa.me/" . preg_replace('/[^0-9]/', '', (string) $whatsappNumber) . "?text=" . urlencode($bundleMsg);
                        $shareUrl = $outfit->share_token ? route('outfit.share', $outfit->share_token) : url()->current();
                    @endphp
                    <article class="card-surface flex flex-col overflow-hidden">
                        {{-- Media + Interactive Hotspots --}}
                        <div class="relative aspect-[4/5] w-full overflow-hidden bg-charcoal">
                            @if($outfit->cover_image || $outfit->cover_video)
                                @if($outfit->cover_video)
                                    <span class="absolute top-3 left-3 z-10 rounded-full bg-charcoal/80 px-2.5 py-1 text-[10px] font-extrabold tracking-wider text-white">▶ VIDEO</span>
                                    @if(str_contains($outfit->cover_video, 'youtube.com') || str_contains($outfit->cover_video, 'youtu.be'))
                                        @php
                                            preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_-]+)/', $outfit->cover_video, $ytMatch);
                                            $ytId = $ytMatch[1] ?? null;
                                        @endphp
                                        @if($ytId)
                                            <iframe src="https://www.youtube.com/embed/{{ $ytId }}?autoplay=0&mute=1&loop=1&playlist={{ $ytId }}" class="absolute inset-0 h-full w-full border-0" allow="autoplay" title="{{ $outfit->title }}"></iframe>
                                        @endif
                                    @else
                                        <video src="{{ $outfit->cover_video }}" muted loop playsinline autoplay class="absolute inset-0 h-full w-full object-cover"></video>
                                    @endif
                                @endif
                                @if($outfit->cover_image)
                                    <img
                                        src="{{ \Illuminate\Support\Str::startsWith($outfit->cover_image, 'http') ? $outfit->cover_image : asset('storage/' . $outfit->cover_image) }}"
                                        alt="{{ $outfit->title }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover {{ $outfit->cover_video ? 'opacity-0' : '' }}"
                                    >
                                @endif

                                @foreach($validItems as $item)
                                    @if($item->hotspot_x !== null && $item->hotspot_y !== null)
                                        <a
                                            href="{{ route('catalog.show', $item->product->slug) }}"
                                            style="left: {{ $item->hotspot_x }}%; top: {{ $item->hotspot_y }}%;"
                                            class="group hotspot-dot absolute z-20 flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white/95 shadow-md"
                                            aria-label="{{ $item->product->name }}"
                                        >
                                            <span class="h-2.5 w-2.5 rounded-full bg-charcoal"></span>
                                            <span class="pointer-events-none invisible absolute bottom-full left-1/2 mb-2 w-40 -translate-x-1/2 rounded-lg bg-surface p-2 text-center opacity-0 shadow-xl transition-all group-hover:visible group-hover:opacity-100">
                                                <span class="block truncate text-[11px] font-bold text-ink">{{ $item->product->name }}</span>
                                                <span class="block text-xs font-extrabold text-accent tabular-nums">Rp {{ number_format((int) $item->product->price, 0, ',', '.') }}</span>
                                            </span>
                                        </a>
                                    @endif
                                @endforeach
                            @else
                                <div class="grid h-full w-full grid-cols-2 gap-0.5 bg-surface-muted">
                                    @foreach($validItems->take(4) as $item)
                                        <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" loading="lazy" class="h-full w-full object-cover">
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Info --}}
                        <div class="border-b border-border p-5">
                            <h2 class="text-base font-extrabold text-ink">{{ $outfit->title }}</h2>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                @if($outfit->style_type)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 font-bold text-amber-800">{{ ucfirst($outfit->style_type) }}</span>
                                @endif
                                <span class="font-extrabold text-accent tabular-nums">Total Rp {{ number_format($totalPrice, 0, ',', '.') }}</span>
                                @if($outfit->partner)
                                    <span class="text-ink-muted">oleh {{ $outfit->partner->store_name }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Items --}}
                        <div class="flex-1 divide-y divide-border px-5 py-2">
                            @foreach($validItems as $item)
                                <a href="{{ route('catalog.show', $item->product->slug) }}" class="flex items-center gap-3 py-2.5 hover:opacity-80">
                                    <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" loading="lazy" width="44" height="44" class="h-11 w-11 shrink-0 rounded-lg border border-border object-cover">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-xs font-bold text-ink">{{ $item->product->name }}</p>
                                        <p class="text-[11px] text-ink-muted">{{ $item->product->brand }} · Size {{ $item->product->size }}</p>
                                    </div>
                                    <span class="shrink-0 text-xs font-extrabold text-accent tabular-nums">Rp {{ number_format((int) $item->product->price, 0, ',', '.') }}</span>
                                </a>
                            @endforeach
                        </div>

                        {{-- Actions --}}
                        <div class="grid border-t border-border text-xs font-bold {{ auth()->check() ? 'grid-cols-3' : 'grid-cols-2' }}">
                            @auth
                                <form method="POST" action="{{ route('outfit.save.toggle', $outfit) }}" class="flex border-r border-border">
                                    @csrf
                                    <button type="submit" class="w-full py-3 transition-colors {{ $isSaved ? 'bg-accent-tint text-accent' : 'bg-canvas text-ink-muted hover:bg-surface-muted hover:text-ink' }}">
                                        {{ $isSaved ? '♥ Tersimpan' : '♡ Simpan' }}
                                    </button>
                                </form>
                            @endauth
                            <button
                                type="button"
                                onclick="shareOutfit('{{ $shareUrl }}', '{{ addslashes($outfit->title) }}')"
                                class="border-r border-border bg-canvas py-3 text-ink-muted transition-colors hover:bg-surface-muted hover:text-ink"
                            >
                                🔗 Share
                            </button>
                            @if($availProds->isNotEmpty())
                                <a href="{{ $bundleWa }}" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center bg-sage py-3 text-white transition-opacity hover:opacity-90">
                                    💬 Bundle
                                </a>
                            @else
                                <span class="flex items-center justify-center bg-surface-muted py-3 text-ink-muted">Habis</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <div id="share-toast" class="fixed right-5 bottom-5 z-50 hidden rounded-xl bg-charcoal px-4 py-3 text-xs font-bold text-white shadow-xl">
        ✓ Link lookbook disalin!
    </div>

    @push('scripts')
        <script>
            function shareOutfit(url, title) {
                if (navigator.share) {
                    navigator.share({ title: title, url: url }).catch(() => {});
                    return;
                }
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(url).then(() => {
                        const t = document.getElementById('share-toast');
                        t.classList.remove('hidden');
                        setTimeout(() => t.classList.add('hidden'), 2200);
                    });
                }
            }
        </script>
    @endpush
</x-layouts.public>
