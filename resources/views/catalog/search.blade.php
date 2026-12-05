<x-layouts.public
    :title="'Cari: ' . ($query ?: 'Semua Produk')"
    description="Cari produk thrift & preloved fashion dari berbagai toko mitra terkurasi."
    active-nav="katalog"
    :store-name="$storeName"
>
    <section class="bg-charcoal py-10 text-[#FAFAF9] sm:py-12">
        <div class="container-editorial">
            <p class="text-xs font-bold tracking-[0.22em] text-[#D6D3D1] uppercase">Pencarian Katalog</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Cari Produk Thrift</h1>
            <p class="mt-2 max-w-xl text-sm text-[#E7E5E4]">Temukan hoodie, jaket, kaos, celana, atau brand favoritmu dari berbagai toko mitra.</p>

            <form action="{{ route('search.index') }}" method="GET" role="search" class="relative mt-6 max-w-2xl">
                <div class="flex overflow-hidden rounded-full border border-charcoal-soft bg-surface shadow-sm">
                    <label for="search-page-input" class="sr-only">Kata kunci pencarian</label>
                    <input
                        id="search-page-input"
                        type="search"
                        name="q"
                        value="{{ $query }}"
                        placeholder="Ketik hoodie, jaket, Carhartt, Nike..."
                        autocomplete="off"
                        class="min-h-[50px] flex-1 bg-transparent px-5 text-sm text-ink placeholder:text-ink-muted focus:outline-none"
                    >
                    <button type="submit" class="min-h-[50px] bg-accent px-7 text-sm font-bold text-white transition-colors hover:bg-accent-hover">
                        Cari
                    </button>
                </div>
                <div id="live-search-results" class="absolute inset-x-0 top-full z-30 mt-2 hidden overflow-hidden rounded-2xl border border-border bg-surface text-ink shadow-xl"></div>
            </form>
        </div>
    </section>

    <div class="container-editorial py-10">
        @if($query !== '')
            <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-ink-muted tabular-nums">
                    Menemukan <strong class="font-bold text-ink">{{ $products?->total() ?? 0 }}</strong> hasil untuk
                    "<strong class="font-bold text-ink">{{ $query }}</strong>"
                </p>
                <a href="{{ route('catalog.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat semua katalog →</a>
            </div>

            @if(!$products || $products->isEmpty())
                <x-empty-state
                    icon="🔍"
                    title="Tidak ada produk ditemukan"
                    :description="'Kami tidak menemukan produk dengan kata kunci ' . $query . '. Coba kata kunci lebih umum atau jelajahi katalog.'"
                >
                    <a href="{{ route('catalog.index') }}" class="btn-primary">Jelajahi Katalog</a>
                </x-empty-state>
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($products as $product)
                        <x-product-card
                            :product="$product"
                            :wishlist-ids="$wishlistIds ?? []"
                            :whatsapp-number="$whatsappNumber"
                        />
                    @endforeach
                </div>

                {{ $products->links() }}
            @endif
        @else
            <x-empty-state
                icon="✨"
                title="Mulai cari item favoritmu"
                description="Ketik nama produk, jenis pakaian, atau brand di kolom pencarian di atas."
            >
                <a href="{{ route('catalog.index') }}" class="btn-charcoal">Lihat Semua Koleksi</a>
            </x-empty-state>
        @endif
    </div>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.getElementById('search-page-input');
            const box = document.getElementById('live-search-results');
            if (!input || !box) return;

            let timer;
            input.addEventListener('input', () => {
                clearTimeout(timer);
                const val = input.value.trim();
                if (val.length < 2) {
                    box.classList.add('hidden');
                    box.innerHTML = '';
                    return;
                }
                timer = setTimeout(async () => {
                    try {
                        const res = await fetch('{{ route("search.ajax") }}?q=' + encodeURIComponent(val));
                        const items = await res.json();
                        if (!Array.isArray(items) || items.length === 0) {
                            box.classList.add('hidden');
                            return;
                        }
                        box.innerHTML = items.map((item) => `
                            <a href="/produk/${encodeURIComponent(item.slug)}" class="flex items-center gap-3 border-b border-border px-4 py-3 text-sm transition-colors last:border-b-0 hover:bg-canvas">
                                <img src="${item.image}" alt="" class="h-12 w-10 rounded-md object-cover bg-surface-muted" loading="lazy">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-bold text-ink">${item.name}</p>
                                    <p class="text-xs text-ink-muted">${item.brand ?? ''}</p>
                                </div>
                                <span class="shrink-0 font-extrabold text-accent tabular-nums">${item.price}</span>
                            </a>
                        `).join('');
                        box.classList.remove('hidden');
                    } catch {
                        box.classList.add('hidden');
                    }
                }, 300);
            });

            document.addEventListener('click', (e) => {
                if (!e.target.closest('#live-search-results') && e.target !== input) {
                    box.classList.add('hidden');
                }
            });
        });
    </script>
    @endpush
</x-layouts.public>
