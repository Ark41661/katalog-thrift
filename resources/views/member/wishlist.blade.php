@php
    $products = $wishlists->map(fn($w) => $w->product)->filter()->values();
    $wishlistIds = $products->pluck('id')->toArray();
@endphp
<x-layouts.public title="Wishlist Saya">
    <section class="container-editorial py-8 lg:py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold tracking-widest text-ink-muted uppercase">Koleksi Tersimpan</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Wishlist Saya ({{ $products->count() }})</h1>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn-secondary text-xs">← Jelajahi Katalog</a>
        </div>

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
    </section>
</x-layouts.public>
