@php
    $products = $wishlists->map(fn($w) => $w->product)->filter()->values();
    $wishlistIds = $products->pluck('id')->toArray();
    $savedOutfits = $savedOutfits ?? collect();
    $tab = ($activeTab ?? 'products') === 'outfits' ? 'outfits' : 'products';
@endphp
<x-layouts.public title="Wishlist & Outfit Tersimpan">
    <section class="container-editorial py-8 lg:py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold tracking-widest text-ink-muted uppercase">Koleksi Tersimpan</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Wishlist Saya</h1>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn-secondary text-xs">← Jelajahi Katalog</a>
        </div>

        {{-- Tabs: Produk Wishlist | Outfit Tersimpan --}}
        <nav aria-label="Tab wishlist" class="mb-6 flex gap-2 border-b border-border pb-3">
            <a
                href="{{ route('wishlist.index', ['tab' => 'products']) }}"
                class="inline-flex min-h-[40px] items-center gap-2 rounded-full px-4 text-xs font-bold transition-colors {{ $tab === 'products' ? 'bg-charcoal text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}"
            >
                <span>♡ Produk Wishlist</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] {{ $tab === 'products' ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink' }}">{{ $products->count() }}</span>
            </a>
            <a
                href="{{ route('wishlist.index', ['tab' => 'outfits']) }}"
                class="inline-flex min-h-[40px] items-center gap-2 rounded-full px-4 text-xs font-bold transition-colors {{ $tab === 'outfits' ? 'bg-charcoal text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}"
            >
                <span>✨ Outfit Tersimpan</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] {{ $tab === 'outfits' ? 'bg-white/20 text-white' : 'bg-surface-muted text-ink' }}">{{ $savedOutfits->count() }}</span>
            </a>
        </nav>

        @if($tab === 'outfits')
            @if($savedOutfits->isEmpty())
                <x-empty-state
                    icon="✨"
                    title="Belum ada outfit tersimpan"
                    description="Simpan inspirasi outfit favoritmu dari Lookbook agar mudah dilihat lagi."
                >
                    <a href="{{ route('catalog.lookbook') }}" class="btn-charcoal mt-2">Jelajahi Lookbook</a>
                </x-empty-state>
            @else
                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($savedOutfits as $save)
                        @php
                            $outfit = $save->outfit;
                            $validItems = $outfit->items->filter(fn($i) => $i->product !== null);
                            $totalPrice = $validItems->sum(fn($i) => (int) $i->product->price);
                        @endphp
                        <article class="card-surface flex flex-col overflow-hidden">
                            <div class="aspect-[4/3] w-full overflow-hidden bg-surface-muted">
                                @if($outfit->cover_image)
                                    <img
                                        src="{{ \Illuminate\Support\Str::startsWith($outfit->cover_image, 'http') ? $outfit->cover_image : asset('storage/' . $outfit->cover_image) }}"
                                        alt="{{ $outfit->title }}"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                @else
                                    <div class="grid h-full w-full grid-cols-2 gap-0.5">
                                        @foreach($validItems->take(4) as $item)
                                            <img src="{{ $item->product->image_url }}" alt="{{ $item->product->name }}" loading="lazy" class="h-full w-full object-cover">
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                            <div class="flex-1 p-4">
                                <h2 class="text-sm font-extrabold text-ink">{{ $outfit->title }}</h2>
                                <p class="mt-1 text-xs font-bold text-accent tabular-nums">
                                    {{ $validItems->count() }} item · Total Rp {{ number_format($totalPrice, 0, ',', '.') }}
                                </p>
                            </div>
                            <div class="flex items-center justify-between gap-2 border-t border-border bg-canvas px-4 py-3 text-xs">
                                <a href="{{ route('catalog.lookbook') }}" class="font-bold text-ink hover:text-accent">Lihat Lookbook →</a>
                                <form method="POST" action="{{ route('outfit.save.toggle', $outfit) }}">
                                    @csrf
                                    <button type="submit" class="font-bold text-accent hover:underline">Hapus</button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        @else
            @if($products->isEmpty())
                <x-empty-state
                    icon="♡"
                    title="Wishlist masih kosong"
                    description="Simpan produk thrift favoritmu agar mudah ditemukan lagi sebelum terjual."
                >
                    <a href="{{ route('catalog.index') }}" class="btn-charcoal mt-2">Lihat Katalog</a>
                </x-empty-state>
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($products as $product)
                        <x-product-card :product="$product" :wishlist-ids="$wishlistIds" />
                    @endforeach
                </div>
            @endif
        @endif
    </section>
</x-layouts.public>
