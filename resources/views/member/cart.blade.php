<x-layouts.public title="Keranjang Belanja" :store-name="$storeName">
    <section class="container-editorial py-8 lg:py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold tracking-widest text-ink-muted uppercase">Belanja</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Keranjang Belanja</h1>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn-secondary text-xs">← Lanjut Belanja</a>
        </div>

        @if($cartItems->isEmpty())
            <x-empty-state
                icon="🛒"
                title="Keranjang belanja masih kosong"
                description="Yuk jelajahi katalog pilihan thrift terbaik dan tambahkan ke keranjang."
            >
                <a href="{{ route('catalog.index') }}" class="btn-charcoal mt-2">Lihat Katalog</a>
            </x-empty-state>
        @else
            <div class="grid items-start gap-6 lg:grid-cols-[1fr_360px]">
                <div class="space-y-3">
                    @foreach($cartItems as $item)
                        @php
                            $p = $item->product;
                            $price = (int) ($item->variant?->price ?? $p->price);
                            $maxStock = (int) ($item->variant?->stock ?? $p->stock ?? 1);
                        @endphp
                        <article class="card-surface flex gap-4 p-4">
                            <a href="{{ route('catalog.show', $p->slug) }}" class="shrink-0">
                                <img
                                    src="{{ $p->image_url }}"
                                    alt="{{ $p->name }}"
                                    width="84"
                                    height="104"
                                    class="h-26 w-21 rounded-lg border border-border bg-surface-muted object-cover"
                                >
                            </a>
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-bold tracking-widest text-ink-muted uppercase">{{ $p->brand }}</p>
                                <a href="{{ route('catalog.show', $p->slug) }}" class="mt-0.5 block truncate text-sm font-extrabold text-ink hover:text-accent">
                                    {{ $p->name }}
                                </a>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Size {{ $item->variant?->size ?? $p->size }} · {{ $p->condition }}
                                    @if($p->partner)
                                        · <span class="font-semibold text-ink">🏪 {{ $p->partner->store_name }}</span>
                                    @endif
                                </p>
                                <p class="mt-2 text-base font-extrabold text-accent tabular-nums">
                                    Rp {{ number_format($price, 0, ',', '.') }}
                                </p>

                                <div class="mt-3 flex flex-wrap items-center gap-2.5">
                                    <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PUT')
                                        <label for="qty-{{ $item->id }}" class="text-xs font-semibold text-ink-muted">Qty</label>
                                        <input
                                            id="qty-{{ $item->id }}"
                                            type="number"
                                            name="quantity"
                                            value="{{ $item->quantity }}"
                                            min="1"
                                            max="{{ max(1, $maxStock) }}"
                                            onchange="this.form.submit()"
                                            class="input-editorial w-16 py-1 text-center text-xs"
                                        >
                                    </form>
                                    <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-accent/25 bg-accent-tint px-3 py-1.5 text-xs font-bold text-accent transition-colors hover:bg-accent hover:text-white">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <aside class="card-surface p-5 sm:p-6 lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:overscroll-contain">
                    <h2 class="border-b border-border pb-3 text-sm font-extrabold tracking-wider text-ink uppercase">Ringkasan Belanja</h2>
                    <div class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between text-ink-muted">
                            <span>Total Barang ({{ $cartItems->sum('quantity') }} item)</span>
                            <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-xs text-ink-muted">
                            <span>Ongkos Kirim</span>
                            <span>Dihitung saat checkout</span>
                        </div>
                        <div class="flex items-baseline justify-between border-t border-charcoal pt-3 text-base font-extrabold text-ink">
                            <span>Subtotal</span>
                            <span class="text-lg text-accent tabular-nums">Rp {{ number_format($total, 0, ',', '.') }}</span>
                        </div>
                    </div>
                    <a href="{{ route('checkout.index') }}" class="btn-primary mt-5 w-full py-3 text-sm">
                        Lanjut ke Checkout →
                    </a>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.public>
