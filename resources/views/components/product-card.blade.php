@props([
    'product',
    'wishlistIds' => [],
    'whatsappNumber' => null,
    'compact' => false,
])
@php
    $waNum = $product->partner?->whatsapp ?: ($whatsappNumber ?: config('catalog.whatsapp_number'));
    $msg = "Halo, saya tertarik dengan {$product->name} (Size {$product->size}). Apakah masih tersedia?";
    $waLink = "https://wa.me/{$waNum}?text=" . urlencode($msg);
    $inWishlist = in_array($product->id, $wishlistIds, true);
    $isAuthenticated = auth('member')->check() || auth()->check();
@endphp
<article class="group flex h-full flex-col overflow-hidden rounded-xl border border-border bg-surface transition-shadow duration-200 hover:shadow-md">
    <div class="relative aspect-[3/4] w-full overflow-hidden bg-surface-muted">
        <a href="{{ route('catalog.show', $product->slug) }}" class="block h-full w-full">
            <img
                src="{{ $product->image_url }}"
                alt="{{ $product->name }}"
                loading="lazy"
                decoding="async"
                width="480"
                height="640"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.03]"
            >
        </a>

        @if($product->is_sold)
            <div class="pointer-events-none absolute inset-0 flex items-center justify-center bg-charcoal/55">
                <span class="-rotate-6 rounded-md border-2 border-white bg-charcoal px-4 py-1.5 text-sm font-extrabold tracking-[0.25em] text-white">SOLD</span>
            </div>
        @elseif($product->is_new_arrival)
            <span class="absolute top-2.5 right-2.5 rounded-full bg-accent px-2.5 py-1 text-[10px] font-extrabold tracking-widest text-white uppercase shadow-xs">New</span>
        @endif

        @if(!empty($product->size_chart))
            <span class="absolute top-2.5 left-2.5 rounded-full bg-charcoal/90 px-2.5 py-1 text-[10px] font-bold tracking-wide text-white">Size Chart</span>
        @endif

        @if($isAuthenticated && !$product->is_sold && !$compact)
            <form method="POST" action="{{ route('wishlist.toggle', $product->slug) }}" class="absolute right-2.5 bottom-2.5">
                @csrf
                <button
                    type="submit"
                    aria-label="{{ $inWishlist ? 'Hapus dari wishlist' : 'Simpan ke wishlist' }}"
                    title="{{ $inWishlist ? 'Hapus dari wishlist' : 'Simpan ke wishlist' }}"
                    class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-border bg-surface/95 text-base shadow-xs transition-colors hover:bg-accent-tint {{ $inWishlist ? 'text-accent' : 'text-ink-muted hover:text-accent' }}"
                >
                    <span aria-hidden="true">{{ $inWishlist ? '♥' : '♡' }}</span>
                </button>
            </form>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-2 p-3.5 sm:p-4">
        <div class="flex flex-wrap items-center gap-1.5">
            @if($product->brand)
                <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[11px] font-bold text-ink">{{ $product->brand }}</span>
            @endif
            @if($product->partner)
                <a href="{{ route('partners.show', $product->partner->store_slug) }}" class="inline-flex items-center gap-1 rounded-full bg-cobalt-tint px-2.5 py-0.5 text-[11px] font-semibold text-cobalt hover:underline">
                    @if($product->partner->is_verified)
                        <span aria-hidden="true">✓</span>
                    @endif
                    <span class="max-w-[130px] truncate">{{ $product->partner->store_name }}</span>
                </a>
            @endif
        </div>

        <h3 class="line-clamp-2 text-sm font-bold leading-snug text-ink">
            <a href="{{ route('catalog.show', $product->slug) }}" class="hover:text-accent">
                {{ $product->name }}
            </a>
        </h3>

        <p class="text-base font-extrabold tabular-nums {{ $product->is_sold ? 'text-ink-muted line-through' : 'text-accent' }}">
            Rp {{ number_format((float) $product->price, 0, ',', '.') }}
        </p>

        <p class="text-xs text-ink-muted">
            Size <strong class="font-semibold text-ink">{{ $product->size }}</strong>
            @if($product->condition)
                · Kondisi {{ $product->condition }}
            @endif
            @if($product->is_sold)
                · <span class="font-bold text-accent">Terjual</span>
            @elseif(($product->stock ?? 0) > 0 && ($product->stock ?? 0) <= 3)
                · <span class="font-bold text-amber">Sisa {{ $product->stock }}</span>
            @elseif(($product->stock ?? 0) > 0)
                · <span class="font-bold text-sage">Stok {{ $product->stock }}</span>
            @endif
        </p>

        @if(!$compact)
            <div class="mt-auto flex flex-wrap gap-2 pt-2">
                @if(!$product->is_sold)
                    <a href="{{ route('catalog.show', $product->slug) }}" class="btn-editorial-sm flex-1 border border-border-strong bg-surface text-ink hover:bg-surface-muted">
                        Detail
                    </a>
                    @if($isAuthenticated)
                        <form method="POST" action="{{ route('cart.store', $product->slug) }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="quantity" value="1">
                            <button type="submit" class="btn-editorial-sm w-full bg-accent text-white hover:bg-accent-hover">
                                + Keranjang
                            </button>
                        </form>
                    @else
                        <a href="{{ $waLink }}" target="_blank" rel="noopener noreferrer" class="btn-editorial-sm flex-1 bg-charcoal text-white hover:bg-charcoal-soft">
                            Chat WA
                        </a>
                    @endif
                @else
                    <a href="{{ route('catalog.show', $product->slug) }}" class="btn-editorial-sm w-full border border-border bg-surface-muted text-ink-muted hover:text-ink">
                        Lihat Detail (Terjual)
                    </a>
                @endif
            </div>
        @endif
    </div>
</article>
