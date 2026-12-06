@php
    $imageUrl = $product->image_url;
    $galleryUrls = $product->gallery_urls;
    $activeVariants = $product->has_variants
        ? $product->variants->where('is_active', true)->values()
        : collect();
    $firstAvailableVariant = $activeVariants->firstWhere('is_sold', false) ?? $activeVariants->first();
    $initialPrice = (int) ($firstAvailableVariant?->price ?? $product->price);
    $initialSize = $firstAvailableVariant?->size ?? $product->size;
    $initialVariantId = $firstAvailableVariant?->id ?? '';
    $inWishlist = in_array($product->id, $wishlistIds ?? [], true);

    $productJsonLd = [
        '@context'    => 'https://schema.org/',
        '@type'       => 'Product',
        'name'        => $product->name,
        'image'       => !empty($galleryUrls) ? $galleryUrls : [$imageUrl],
        'description' => strip_tags((string) ($product->meta_description ?? $product->description)),
        'brand'       => ['@type' => 'Brand', 'name' => $product->brand ?: $storeName],
        'offers'      => [
            '@type'         => 'Offer',
            'url'           => route('catalog.show', $product->slug),
            'priceCurrency' => 'IDR',
            'price'         => $initialPrice,
            'itemCondition' => 'https://schema.org/UsedCondition',
            'availability'  => $product->is_sold ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
        ],
    ];
    if ($product->review_count > 0) {
        $productJsonLd['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => $product->average_rating,
            'reviewCount' => $product->review_count,
        ];
    }

    $sizeChartRows = is_array($product->size_chart) ? $product->size_chart : [];
    $sizeChartCols = config('catalog.size_chart_columns', []);
    $visibleCols = [];
    foreach ($sizeChartRows as $row) {
        if (is_array($row)) {
            foreach ($row as $k => $v) {
                if ($v !== null && $v !== '' && !in_array($k, $visibleCols, true)) {
                    $visibleCols[] = $k;
                }
            }
        }
    }
    $waTrackUrl = route('catalog.wa-click', $product->slug);
@endphp
<x-layouts.public
    :title="$product->meta_title ?? $product->name"
    :description="$product->meta_description ?? \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 160)"
    :og-image="$imageUrl"
    active-nav="katalog"
    :store-name="$storeName"
>
    @push('head')
        @if($product->meta_keywords)
            <meta name="keywords" content="{{ $product->meta_keywords }}">
        @endif
        <script type="application/ld+json">{!! json_encode($productJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endpush

    <section class="container-editorial py-6 lg:py-10">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="mb-5 flex flex-wrap items-center gap-2 text-xs font-semibold text-ink-muted">
            <a href="{{ route('catalog.index') }}" class="hover:text-ink">← Kembali ke Katalog</a>
            <span>/</span>
            <span>{{ $productTypes[$product->product_type]['label'] ?? ucfirst((string) $product->product_type) }}</span>
            <span>/</span>
            <span class="truncate text-ink">{{ $product->name }}</span>
        </nav>

        {{-- MAIN 2-COLUMN PRODUCT GRID --}}
        <div class="grid items-start gap-8 lg:grid-cols-[1.05fr_1fr]">
            {{-- Left: Interactive Multi-Photo Product Gallery --}}
            <div class="space-y-3">
                <div class="card-surface overflow-hidden">
                    <div class="relative aspect-[4/5] w-full cursor-zoom-in bg-surface-muted" onclick="openLightbox()">
                        <img
                            id="main-product-img"
                            src="{{ $imageUrl }}"
                            alt="{{ $product->name }}"
                            class="h-full w-full object-cover transition-opacity duration-200"
                        >
                        @if($product->is_sold)
                            <span class="absolute top-4 left-4 rounded-full bg-charcoal/90 px-3.5 py-1.5 text-xs font-extrabold tracking-widest text-white uppercase">
                                SOLD OUT
                            </span>
                        @elseif($product->is_new_arrival)
                            <span class="absolute top-4 left-4 rounded-full bg-accent px-3.5 py-1.5 text-xs font-extrabold tracking-widest text-white uppercase">
                                NEW ARRIVAL
                            </span>
                        @endif
                        <span class="absolute right-3 bottom-3 rounded-full bg-charcoal/75 px-3 py-1 text-[11px] font-semibold text-white">
                            🔍 Perbesar ({{ count($galleryUrls) }} foto)
                        </span>
                    </div>
                </div>

                @if(count($galleryUrls) > 1)
                    <div class="grid grid-cols-5 gap-2" role="list" aria-label="Galeri foto produk">
                        @foreach($galleryUrls as $gIdx => $gUrl)
                            <button
                                type="button"
                                onclick="switchMainPhoto('{{ $gUrl }}', this)"
                                class="gallery-thumb aspect-square overflow-hidden rounded-lg border-2 transition-all {{ $gIdx === 0 ? 'border-accent ring-1 ring-accent/30' : 'border-border hover:border-border-strong' }}"
                            >
                                <img src="{{ $gUrl }}" alt="{{ $product->name }} foto {{ $gIdx + 1 }}" loading="lazy" class="h-full w-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right: Product Info & Actions --}}
            <div class="space-y-5">
                <div class="card-surface p-5 sm:p-7">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-xs font-extrabold tracking-[0.16em] text-ink-muted uppercase">{{ $product->brand }}</span>
                        <div class="flex items-center gap-2 text-xs text-ink-muted">
                            @if($product->review_count > 0)
                                <span class="font-bold text-amber-600">★ {{ number_format($product->average_rating, 1) }}</span>
                                <span>({{ $product->review_count }} ulasan)</span>
                            @endif
                            <span>· 👁 {{ number_format($product->total_views ?? 0) }}</span>
                        </div>
                    </div>

                    <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">{{ $product->name }}</h1>

                    <p id="display-price" class="mt-3 text-3xl font-extrabold text-accent tabular-nums">
                        Rp {{ number_format($initialPrice, 0, ',', '.') }}
                    </p>

                    {{-- Quick Specs Pills --}}
                    <div class="mt-4 flex flex-wrap gap-2 text-xs">
                        <span class="rounded-full border border-border bg-canvas px-3 py-1 font-bold text-ink">
                            Size: <span id="display-size">{{ $initialSize }}</span>
                        </span>
                        <span class="rounded-full border border-border bg-canvas px-3 py-1 font-bold text-sage">
                            Kondisi {{ $product->condition }}
                        </span>
                        @if($product->is_washed ?? true)
                            <span class="rounded-full border border-sage/30 bg-sage-tint/70 px-3 py-1 font-bold text-sage">
                                🧼 Sudah Laundry
                            </span>
                        @endif
                        @if($product->chest_cm || $product->length_cm)
                            <span class="rounded-full border border-border bg-canvas px-3 py-1 font-bold text-ink tabular-nums">
                                📏 {{ $product->chest_cm ? 'LD ' . $product->chest_cm . 'cm' : '' }}{{ ($product->chest_cm && $product->length_cm) ? ' × ' : '' }}{{ $product->length_cm ? 'P ' . $product->length_cm . 'cm' : '' }}
                            </span>
                        @endif
                        @if($product->color)
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-border bg-canvas px-3 py-1 font-semibold text-ink">
                                @if($product->color_hex)
                                    <span class="inline-block h-3 w-3 rounded-full border border-border-strong" style="background:{{ $product->color_hex }}"></span>
                                @endif
                                {{ $product->color }}
                            </span>
                        @endif
                        @if($product->style_type)
                            <span class="rounded-full border border-border bg-canvas px-3 py-1 font-semibold text-ink-muted">
                                {{ ucfirst($product->style_type) }}
                            </span>
                        @endif
                        <span class="rounded-full border border-border bg-canvas px-3 py-1 font-semibold text-ink-muted">
                            Stok: {{ $product->is_sold ? 'Habis' : max(0, (int) $product->stock) . ' unit' }}
                        </span>
                    </div>

                    {{-- AI FIT ADVISOR (Cek Kecocokan Ukuran untuk Pakaian) --}}
                    @if(in_array($product->product_type, ['hoodie', 'jacket', 'tshirt', 'shirt', 'pants', 'shorts', 'other'], true))
                        <details class="mt-4 rounded-xl border border-border bg-canvas p-3.5" id="ai-fit-advisor">
                            <summary class="flex cursor-pointer list-none items-center justify-between text-xs font-extrabold text-ink">
                                <span>Cek Kecocokan Ukuran (AI Fit Advisor)</span>
                                <span class="text-[11px] font-semibold text-accent">Cek sekarang ▾</span>
                            </summary>
                            <form onsubmit="runAiFitAdvisor(event)" class="mt-3 space-y-2.5 border-t border-border pt-3">
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <label for="fit-height" class="mb-1 block text-[11px] font-bold text-ink-muted">Tinggi (cm)</label>
                                        <input id="fit-height" type="number" min="120" max="220" value="170" required class="w-full rounded-lg border border-border-strong bg-surface px-2.5 py-1.5 text-xs tabular-nums">
                                    </div>
                                    <div>
                                        <label for="fit-weight" class="mb-1 block text-[11px] font-bold text-ink-muted">Berat (kg)</label>
                                        <input id="fit-weight" type="number" min="30" max="180" value="65" required class="w-full rounded-lg border border-border-strong bg-surface px-2.5 py-1.5 text-xs tabular-nums">
                                    </div>
                                    <div>
                                        <label for="fit-pref" class="mb-1 block text-[11px] font-bold text-ink-muted">Gaya Fit</label>
                                        <select id="fit-pref" class="w-full rounded-lg border border-border-strong bg-surface px-2 py-1.5 text-xs">
                                            <option value="pas">Pas Badan</option>
                                            <option value="regular" selected>Santai</option>
                                            <option value="oversize">Oversize</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" id="fit-submit-btn" class="btn-charcoal w-full py-2 text-xs">
                                    Analisa Kecocokan Ukuran
                                </button>
                            </form>
                            <div id="ai-fit-result" class="mt-3 hidden rounded-lg border p-3 text-xs"></div>
                        </details>
                    @endif

                    {{-- Variant Selector --}}
                    @if($activeVariants->isNotEmpty())
                        <div class="mt-5 border-t border-border pt-4">
                            <p class="mb-2 text-xs font-extrabold tracking-wider text-ink-muted uppercase">Pilih Varian / Ukuran</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach($activeVariants as $v)
                                    <label class="cursor-pointer">
                                        <input
                                            type="radio"
                                            name="selected_variant"
                                            value="{{ $v->id }}"
                                            data-price="{{ (int) $v->price }}"
                                            data-size="{{ $v->size }}"
                                            onchange="updateVariant(this)"
                                            class="peer sr-only"
                                            @checked((string) $v->id === (string) $initialVariantId)
                                            @disabled($v->is_sold || $v->stock <= 0)
                                        >
                                        <span class="inline-flex flex-col rounded-xl border-2 border-border bg-surface px-3.5 py-2 text-xs transition-all peer-checked:border-accent peer-checked:bg-accent-tint/40 peer-disabled:cursor-not-allowed peer-disabled:opacity-45">
                                            <span class="font-extrabold text-ink">{{ $v->size }}</span>
                                            <span class="text-[11px] font-semibold text-accent tabular-nums">Rp {{ number_format((int) $v->price, 0, ',', '.') }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Primary CTAs --}}
                    <div class="mt-6 space-y-2.5">
                        @if(!$product->is_sold && $product->stock > 0)
                            <div class="flex flex-col gap-2.5 sm:flex-row">
                                @auth
                                    <form method="POST" action="{{ route('cart.store', $product->slug) }}" class="flex-1">
                                        @csrf
                                        <input type="hidden" name="variant_id" id="cart-variant-id" value="{{ $initialVariantId }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="btn-primary w-full py-3.5 text-sm">
                                            🛒 Tambah ke Keranjang
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('member.login') }}" class="btn-primary flex-1 py-3.5 text-center text-sm">
                                        🛒 Login untuk Beli
                                    </a>
                                @endauth

                                <a
                                    id="wa-buy-btn"
                                    href="{{ $waTrackUrl }}?size={{ urlencode((string) $initialSize) }}&price={{ $initialPrice }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn-sage py-3.5 text-sm sm:px-5"
                                >
                                    💬 WhatsApp
                                </a>
                            </div>
                        @else
                            <div class="rounded-xl border border-accent/25 bg-accent-tint p-3.5 text-center text-xs font-bold text-accent">
                                Produk thrift unik ini sudah terjual (SOLD OUT).
                            </div>
                            <a href="{{ $product->partner ? route('partners.show', $product->partner->store_slug) : route('catalog.index') }}" class="btn-charcoal w-full py-3 text-center text-xs">
                                {{ $product->partner ? 'Lihat Koleksi Lain dari ' . $product->partner->store_name . ' →' : 'Lihat Produk Lain di Katalog →' }}
                            </a>
                        @endif

                        {{-- Secondary actions: Wishlist + Marketplace links --}}
                        <div class="flex flex-wrap gap-2">
                            @auth
                                <form method="POST" action="{{ route('wishlist.toggle', $product->slug) }}" class="flex-1">
                                    @csrf
                                    <button type="submit" class="btn-secondary w-full py-2.5 text-xs">
                                        {{ $inWishlist ? '♥ Di Wishlist' : '♡ Simpan ke Wishlist' }}
                                    </button>
                                </form>
                            @endauth
                            @if($product->shopee_url)
                                <a href="{{ $product->shopee_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary py-2.5 text-xs">🛒 Shopee</a>
                            @endif
                            @if($product->tokopedia_url)
                                <a href="{{ $product->tokopedia_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary py-2.5 text-xs">🟢 Tokopedia</a>
                            @endif
                        </div>
                    </div>

                    {{-- Thrift Condition & Defect Transparency Box --}}
                    @if($product->defect_notes)
                        <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-xs text-amber-950">
                            <p class="font-extrabold">🔎 Catatan Minus / Defect</p>
                            <p class="mt-1 leading-relaxed">{{ $product->defect_notes }}</p>
                        </div>
                    @else
                        <div class="mt-4 rounded-xl border border-sage/25 bg-sage-tint/40 px-3.5 py-2.5 text-xs font-semibold text-sage">
                            ✓ Tidak ada minus berarti — telah dikurasi dan siap pakai.
                        </div>
                    @endif

                    {{-- Description & Story --}}
                    <div class="mt-6 space-y-4 border-t border-border pt-5 text-sm leading-relaxed text-ink">
                        <div>
                            <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Deskripsi Produk</h2>
                            <p class="mt-2 whitespace-pre-line text-ink-muted">{{ $product->description }}</p>
                        </div>

                        @if($product->story)
                            <div class="rounded-xl border border-border bg-canvas p-4">
                                <h3 class="text-xs font-extrabold tracking-widest text-ink uppercase">Cerita Item</h3>
                                <p class="mt-1.5 text-xs leading-relaxed text-ink-muted">{{ $product->story }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Size Chart Table --}}
                    @if(!empty($sizeChartRows) && !empty($visibleCols))
                        <div class="mt-6 border-t border-border pt-5">
                            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">
                                Panduan Ukuran ({{ $product->size_unit ?? 'cm' }})
                            </h2>
                            <div class="table-wrap">
                                <table class="table-editorial text-xs">
                                    <thead>
                                        <tr>
                                            @foreach($visibleCols as $col)
                                                <th>{{ $sizeChartCols[$col] ?? ucfirst($col) }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sizeChartRows as $row)
                                            @if(is_array($row))
                                                <tr>
                                                    @foreach($visibleCols as $col)
                                                        <td class="{{ $loop->first ? 'font-bold text-ink' : 'tabular-nums' }}">{{ $row[$col] ?? '—' }}</td>
                                                    @endforeach
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Partner Store Card --}}
                @if($product->partner)
                    <div class="card-surface flex flex-wrap items-center gap-4 p-5">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-charcoal text-lg font-extrabold text-white">
                            {{ strtoupper(mb_substr($product->partner->store_name, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('partners.show', $product->partner->store_slug) }}" class="truncate text-sm font-extrabold text-ink hover:text-accent">
                                    {{ $product->partner->store_name }}
                                </a>
                                @if($product->partner->is_verified)
                                    <span class="rounded-full bg-sage-tint px-2 py-0.5 text-[10px] font-bold text-sage">✓ Terverifikasi</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                ⭐ {{ number_format($product->partner->average_rating, 1) }} · {{ $product->partner->review_count }} ulasan · {{ $product->partner->follower_count ?? 0 }} pengikut
                                @if($product->partner->location) · 📍 {{ $product->partner->location }} @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @auth
                                <form method="POST" action="{{ route('partner.follow', $product->partner) }}">
                                    @csrf
                                    <button type="submit" class="btn-editorial-sm {{ ($isFollowingPartner ?? false) ? 'border border-border-strong bg-surface text-ink' : 'bg-charcoal text-white' }}">
                                        {{ ($isFollowingPartner ?? false) ? '✓ Mengikuti' : '+ Ikuti' }}
                                    </button>
                                </form>
                                <a href="{{ route('member.chat.start', $product->partner) }}" class="btn-editorial-sm bg-sage text-white hover:opacity-90">💬 Chat</a>
                            @else
                                <a href="{{ route('member.login') }}" class="btn-editorial-sm bg-sage text-white">💬 Chat</a>
                            @endauth
                            <a href="{{ route('partners.show', $product->partner->store_slug) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Toko →</a>
                        </div>
                    </div>
                @endif

                {{-- Report Product --}}
                @auth
                    <details class="card-surface p-4 text-xs">
                        <summary class="cursor-pointer font-bold text-ink-muted hover:text-accent">🚩 Laporkan masalah pada produk ini</summary>
                        <form method="POST" action="{{ route('report.store', $product->slug) }}" class="mt-3 space-y-2.5">
                            @csrf
                            <select name="reason" required class="input-editorial text-xs">
                                <option value="">— Pilih Alasan —</option>
                                <option value="Barang palsu / tidak sesuai deskripsi">Barang palsu / tidak sesuai deskripsi</option>
                                <option value="Harga tidak wajar / spam">Harga tidak wajar / spam</option>
                                <option value="Foto menyesatkan">Foto menyesatkan</option>
                                <option value="Lainnya">Lainnya</option>
                            </select>
                            <textarea name="detail" rows="2" maxlength="500" placeholder="Detail laporan (opsional)..." class="input-editorial text-xs"></textarea>
                            <button type="submit" class="btn-editorial-sm bg-accent text-white">Kirim Laporan</button>
                        </form>
                    </details>
                @endauth
            </div>
        </div>

        {{-- REVIEWS & Q&A GRID --}}
        <div class="mt-10 grid gap-6 lg:grid-cols-2">
            {{-- Reviews --}}
            <section class="card-surface p-5 sm:p-6">
                <div class="mb-4 flex items-center justify-between border-b border-border pb-3">
                    <h2 class="text-sm font-extrabold tracking-wider text-ink uppercase">Ulasan Pembeli ({{ $product->reviews->count() }})</h2>
                    @if($product->review_count > 0)
                        <span class="text-xs font-extrabold text-amber-600">★ {{ number_format($product->average_rating, 1) }} / 5</span>
                    @endif
                </div>

                @auth
                    <form method="POST" action="{{ route('review.store', $product->slug) }}" class="mb-5 rounded-xl border border-border bg-canvas p-4">
                        @csrf
                        <p class="text-xs font-bold text-ink">{{ $userReview ? 'Perbarui Ulasanmu' : 'Tulis Ulasan' }}</p>
                        <input type="hidden" name="rating" id="rating-value" value="{{ $userReview?->rating ?? 5 }}">
                        <div class="mt-2 flex gap-1" id="star-picker">
                            @for($s = 1; $s <= 5; $s++)
                                <button type="button" data-star="{{ $s }}" onclick="setRating({{ $s }})" class="text-xl {{ $s <= ($userReview?->rating ?? 5) ? 'text-amber-500' : 'text-border-strong' }}">★</button>
                            @endfor
                        </div>
                        <textarea name="comment" rows="2" maxlength="500" placeholder="Ceritakan pengalamanmu dengan produk ini..." class="input-editorial mt-2.5 text-xs">{{ $userReview?->comment }}</textarea>
                        <div class="mt-2.5 flex items-center gap-2">
                            <button type="submit" class="btn-charcoal py-2 text-xs">{{ $userReview ? 'Update Ulasan' : 'Kirim Ulasan' }}</button>
                        </div>
                    </form>
                    @if($userReview)
                        <form method="POST" action="{{ route('review.destroy', $product->slug) }}" class="-mt-3 mb-4">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-bold text-accent hover:underline">Hapus ulasanku</button>
                        </form>
                    @endif
                @else
                    <p class="mb-4 rounded-xl border border-border bg-canvas p-3 text-center text-xs text-ink-muted">
                        <a href="{{ route('member.login') }}" class="font-bold text-accent hover:underline">Login</a> untuk memberikan ulasan produk ini.
                    </p>
                @endauth

                @if($product->reviews->isEmpty())
                    <p class="py-6 text-center text-xs text-ink-muted">Belum ada ulasan untuk produk ini.</p>
                @else
                    <div class="divide-y divide-border">
                        @foreach($product->reviews->take(8) as $rev)
                            <div class="py-3 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-ink">{{ $rev->user->name ?? 'Member' }}</span>
                                    <span class="font-bold text-amber-500">{{ str_repeat('★', (int) $rev->rating) }}</span>
                                </div>
                                @if($rev->comment)
                                    <p class="mt-1 text-ink-muted">{{ $rev->comment }}</p>
                                @endif
                                <p class="mt-1 text-[10px] text-ink-muted">{{ $rev->created_at->diffForHumans() }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- Product Q&A --}}
            <section class="card-surface p-5 sm:p-6">
                <h2 class="mb-4 border-b border-border pb-3 text-sm font-extrabold tracking-wider text-ink uppercase">
                    Tanya Jawab ({{ $product->questions->count() }})
                </h2>

                @auth
                    <form method="POST" action="{{ route('question.store', $product->slug) }}" class="mb-5 rounded-xl border border-border bg-canvas p-4">
                        @csrf
                        <label for="product-question" class="mb-1.5 block text-xs font-bold text-ink">Ajukan Pertanyaan ke Penjual</label>
                        <textarea id="product-question" name="question" rows="2" maxlength="500" required placeholder="Tanya tentang ukuran, bahan, minus, atau kondisi..." class="input-editorial text-xs"></textarea>
                        <button type="submit" class="btn-charcoal mt-2.5 py-2 text-xs">Kirim Pertanyaan</button>
                    </form>
                @else
                    <p class="mb-4 rounded-xl border border-border bg-canvas p-3 text-center text-xs text-ink-muted">
                        <a href="{{ route('member.login') }}" class="font-bold text-accent hover:underline">Login</a> untuk bertanya tentang produk ini.
                    </p>
                @endauth

                @if($product->questions->isEmpty())
                    <p class="py-6 text-center text-xs text-ink-muted">Belum ada pertanyaan. Jadilah yang pertama bertanya!</p>
                @else
                    <div class="space-y-3">
                        @foreach($product->questions->take(8) as $q)
                            <div class="rounded-xl border border-border bg-canvas/70 p-3.5 text-xs">
                                <p class="font-bold text-ink">Q: {{ $q->question }}</p>
                                <p class="mt-0.5 text-[10px] text-ink-muted">oleh {{ $q->user->name ?? 'Member' }} · {{ $q->created_at->diffForHumans() }}</p>
                                @if($q->answer)
                                    <div class="mt-2 rounded-lg border border-sage/25 bg-sage-tint/40 p-2.5 text-ink">
                                        <span class="font-bold text-sage">Penjual:</span> {{ $q->answer }}
                                    </div>
                                @else
                                    <p class="mt-1.5 text-[11px] italic text-ink-muted">Menunggu jawaban penjual...</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        {{-- PAIRINGS ("Cocok Dipadukan") --}}
        @if($pairings->isNotEmpty())
            <section class="mt-12">
                <h2 class="mb-4 text-lg font-extrabold tracking-tight text-ink">{{ $pairingLabel }}</h2>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach($pairings as $pair)
                        <x-product-card :product="$pair" :wishlist-ids="$wishlistIds ?? []" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- RELATED PRODUCTS --}}
        @if($relatedProducts->isNotEmpty())
            <section class="mt-12">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink">Produk Lainnya</h2>
                    <a href="{{ route('catalog.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat Katalog →</a>
                </div>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    @foreach($relatedProducts as $item)
                        <x-product-card :product="$item" :wishlist-ids="$wishlistIds ?? []" />
                    @endforeach
                </div>
            </section>
        @endif
    </section>

    {{-- Lightbox Zoom Modal --}}
    <div id="photo-lightbox" onclick="closeLightbox()" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/90 p-4 backdrop-blur-xs">
        <button type="button" onclick="closeLightbox()" aria-label="Tutup pratinjau" class="absolute top-4 right-4 flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-lg font-bold text-white hover:bg-white/25">✕</button>
        <img id="lightbox-img" src="{{ $imageUrl }}" alt="{{ $product->name }}" onclick="event.stopPropagation()" class="max-h-[90vh] max-w-[92vw] rounded-xl object-contain shadow-2xl">
    </div>

    @push('scripts')
        <script>
            const waTrackBase = '{{ $waTrackUrl }}';

            function switchMainPhoto(url, thumbEl) {
                const main = document.getElementById('main-product-img');
                const lb = document.getElementById('lightbox-img');
                if (main) main.src = url;
                if (lb) lb.src = url;
                document.querySelectorAll('.gallery-thumb').forEach(btn => {
                    btn.classList.remove('border-accent', 'ring-1', 'ring-accent/30');
                    btn.classList.add('border-border');
                });
                if (thumbEl) {
                    thumbEl.classList.remove('border-border');
                    thumbEl.classList.add('border-accent', 'ring-1', 'ring-accent/30');
                }
            }

            function openLightbox() {
                const modal = document.getElementById('photo-lightbox');
                const main = document.getElementById('main-product-img');
                const lb = document.getElementById('lightbox-img');
                if (main && lb) lb.src = main.src;
                if (modal) {
                    modal.classList.remove('hidden');
                    modal.classList.add('flex');
                }
            }

            function closeLightbox() {
                const modal = document.getElementById('photo-lightbox');
                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            }

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') closeLightbox();
            });

            function updateVariant(input) {
                const price = parseInt(input.dataset.price || '0', 10);
                const size = input.dataset.size || '';
                document.getElementById('display-price').textContent = 'Rp ' + price.toLocaleString('id-ID');
                document.getElementById('display-size').textContent = size;
                const cartVar = document.getElementById('cart-variant-id');
                if (cartVar) cartVar.value = input.value;
                const waBtn = document.getElementById('wa-buy-btn');
                if (waBtn) waBtn.href = `${waTrackBase}?size=${encodeURIComponent(size)}&price=${price}`;
            }

            function setRating(val) {
                document.getElementById('rating-value').value = val;
                document.querySelectorAll('#star-picker button').forEach(btn => {
                    const s = parseInt(btn.dataset.star, 10);
                    btn.classList.toggle('text-amber-500', s <= val);
                    btn.classList.toggle('text-border-strong', s > val);
                });
            }

            async function runAiFitAdvisor(e) {
                e.preventDefault();
                const btn = document.getElementById('fit-submit-btn');
                const box = document.getElementById('ai-fit-result');
                btn.disabled = true;
                btn.textContent = 'Menganalisa ukuran...';
                box.classList.remove('hidden');
                box.className = 'mt-3 rounded-lg border border-border bg-surface p-3 text-xs text-ink-muted';
                box.textContent = 'Membandingkan postur dengan ukuran baju...';

                try {
                    const res = await fetch('{{ route("ai.fit-advisor", $product->slug) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            height_cm: parseInt(document.getElementById('fit-height').value, 10),
                            weight_kg: parseInt(document.getElementById('fit-weight').value, 10),
                            preference: document.getElementById('fit-pref').value,
                        }),
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) {
                        throw new Error(json.message || 'Gagal menganalisa ukuran.');
                    }

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const toneCls = d.tone === 'good'
                        ? 'border-sage/40 bg-sage-tint/60 text-ink'
                        : (d.tone === 'warning' ? 'border-accent/40 bg-accent-tint/70 text-ink' : 'border-border-strong bg-surface text-ink');
                    const badgeCls = d.tone === 'good'
                        ? 'bg-sage text-white'
                        : (d.tone === 'warning' ? 'bg-accent text-white' : 'bg-charcoal text-white');

                    box.className = 'mt-3 rounded-lg border p-3 text-xs space-y-1.5 ' + toneCls;
                    box.innerHTML = `
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold ${badgeCls}">${esc(d.verdict)}</span>
                            <span class="font-mono text-[11px] text-ink-muted">Badan ~${esc(d.estimated_body_chest)}cm vs Baju ${esc(d.garment_chest)}cm</span>
                        </div>
                        <p class="leading-relaxed">${esc(d.summary)}</p>
                        ${d.length_note ? `<p class="text-[11px] text-ink-muted">${esc(d.length_note)}</p>` : ''}
                        <p class="text-[10px] text-ink-muted">${esc(d.source_note)}</p>
                    `;
                } catch (err) {
                    box.className = 'mt-3 rounded-lg border border-accent/30 bg-accent-tint p-3 text-xs font-semibold text-accent';
                    box.textContent = err.message || 'Terjadi kesalahan saat menganalisa ukuran.';
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Analisa Kecocokan Ukuran';
                }
            }
        </script>
    @endpush
</x-layouts.public>
