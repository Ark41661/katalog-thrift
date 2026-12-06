@php
    $wishlistIds = auth()->check()
        ? auth()->user()->wishlists()->pluck('product_id')->toArray()
        : [];
@endphp
<x-layouts.public
    :title="$partner->store_name"
    :description="$partner->description ?? 'Toko thrift terkurasi di ' . $storeName"
    active-nav="mitra"
    :store-name="$storeName"
>
    {{-- Store Hero Banner --}}
    <section class="border-b border-charcoal-soft bg-charcoal text-[#FAFAF9]">
        <div class="container-editorial py-10">
            <a href="{{ route('partners.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#D6D3D1] hover:text-white">
                ← Semua Toko Mitra
            </a>

            <div class="mt-5 flex flex-col gap-6 sm:flex-row sm:items-center">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-accent text-3xl font-extrabold text-white shadow-lg">
                    {{ strtoupper(mb_substr($partner->store_name, 0, 1)) }}
                </div>

                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $partner->store_name }}</h1>
                        @if($partner->is_verified)
                            <span class="rounded-full bg-sage px-2.5 py-0.5 text-[11px] font-bold text-white">✓ Terverifikasi</span>
                        @endif
                    </div>
                    @if($partner->location)
                        <p class="mt-1 text-xs text-[#D6D3D1]">📍 {{ $partner->location }}</p>
                    @endif
                    @if($partner->description)
                        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-[#E7E5E4]">{{ $partner->description }}</p>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-6 text-xs">
                        <div><span class="block text-lg font-extrabold text-white tabular-nums">{{ $products->count() }}</span><span class="text-[#A8A29E]">Produk</span></div>
                        <div><span class="block text-lg font-extrabold text-white tabular-nums">{{ number_format($partner->average_rating, 1) }} ★</span><span class="text-[#A8A29E]">Rating</span></div>
                        <div><span class="block text-lg font-extrabold text-white tabular-nums">{{ $partner->review_count }}</span><span class="text-[#A8A29E]">Ulasan</span></div>
                        <div><span class="block text-lg font-extrabold text-white tabular-nums">{{ $followerCount ?? 0 }}</span><span class="text-[#A8A29E]">Pengikut</span></div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-2">
                    @auth
                        <form method="POST" action="{{ route('partner.follow', $partner) }}">
                            @csrf
                            <button type="submit" class="rounded-lg px-4 py-2.5 text-xs font-bold transition-colors {{ ($isFollowing ?? false) ? 'border border-white/25 bg-white/10 text-white' : 'bg-white text-charcoal hover:bg-[#E7E5E4]' }}">
                                {{ ($isFollowing ?? false) ? '✓ Mengikuti' : '+ Ikuti Toko' }}
                            </button>
                        </form>
                        <a href="{{ route('member.chat.start', $partner) }}" class="rounded-lg bg-sage px-4 py-2.5 text-xs font-bold text-white hover:opacity-90">
                            💬 Chat Toko
                        </a>
                    @else
                        <a href="{{ route('member.login') }}" class="rounded-lg bg-white px-4 py-2.5 text-xs font-bold text-charcoal">
                            Login untuk Ikuti
                        </a>
                    @endauth
                </div>
            </div>

            @if($partner->whatsapp || $partner->shopee_url || $partner->tokopedia_url || $partner->instagram_url)
                <div class="mt-6 flex flex-wrap gap-2 border-t border-white/10 pt-4 text-xs">
                    @if($partner->whatsapp)
                        <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $partner->whatsapp) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-white/10 px-3 py-1.5 font-semibold text-white hover:bg-white/20">💬 WhatsApp</a>
                    @endif
                    @if($partner->shopee_url)
                        <a href="{{ $partner->shopee_url }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-white/10 px-3 py-1.5 font-semibold text-white hover:bg-white/20">🛒 Shopee</a>
                    @endif
                    @if($partner->tokopedia_url)
                        <a href="{{ $partner->tokopedia_url }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-white/10 px-3 py-1.5 font-semibold text-white hover:bg-white/20">🟢 Tokopedia</a>
                    @endif
                    @if($partner->instagram_url)
                        <a href="{{ $partner->instagram_url }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-white/10 px-3 py-1.5 font-semibold text-white hover:bg-white/20">📷 Instagram</a>
                    @endif
                </div>
            @endif
        </div>
    </section>

    {{-- Store Products --}}
    <section class="container-editorial py-8 lg:py-10">
        <div class="mb-5 flex items-center justify-between">
            <h2 class="text-lg font-extrabold tracking-tight text-ink">Koleksi Produk ({{ $products->count() }})</h2>
        </div>

        @if($products->isEmpty())
            <x-empty-state icon="📦" title="Belum ada produk" description="Toko ini belum mempublikasikan produk aktif." />
        @else
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach($products as $product)
                    <x-product-card :product="$product" :wishlist-ids="$wishlistIds" />
                @endforeach
            </div>
        @endif

        {{-- Store Reviews + AI Review Summary --}}
        @if($reviews->isNotEmpty())
            <section class="mt-12">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-lg font-extrabold tracking-tight text-ink">Ulasan Terbaru ({{ $reviews->count() }})</h2>
                    <button
                        type="button"
                        id="ai-review-summary-btn"
                        onclick="loadAiReviewSummary()"
                        class="btn-charcoal py-2 text-xs"
                    >
                        Ringkas Ulasan dengan AI
                    </button>
                </div>

                <div id="ai-review-summary-box" class="mb-5 hidden rounded-xl border border-border bg-surface p-4 text-xs"></div>

                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach($reviews as $rev)
                        <div class="card-surface p-4 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-ink">{{ $rev->user->name ?? 'Member' }}</span>
                                <span class="font-bold text-amber-500">{{ str_repeat('★', (int) $rev->rating) }}</span>
                            </div>
                            @if($rev->product)
                                <a href="{{ route('catalog.show', $rev->product->slug) }}" class="mt-1 block font-semibold text-accent hover:underline">{{ $rev->product->name }}</a>
                            @endif
                            @if($rev->comment)
                                <p class="mt-1.5 text-ink-muted">{{ $rev->comment }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </section>

    @push('scripts')
        <script>
            async function loadAiReviewSummary() {
                const btn = document.getElementById('ai-review-summary-btn');
                const box = document.getElementById('ai-review-summary-box');
                if (!btn || !box) return;

                btn.disabled = true;
                btn.textContent = 'Meringkas ulasan...';
                box.classList.remove('hidden');
                box.innerHTML = '<p class="text-ink-muted">AI sedang membaca seluruh ulasan pembeli toko ini...</p>';

                try {
                    const res = await fetch('{{ route("ai.partner-reviews", $partner->store_slug) }}', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal meringkas ulasan.');

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const hiList = (d.highlights || []).map(h => `<li class="text-sage">• ${esc(h)}</li>`).join('');
                    const woList = (d.watchouts || []).map(w => `<li class="text-accent">• ${esc(w)}</li>`).join('');

                    box.innerHTML = `
                        <p class="text-[10px] font-extrabold tracking-widest text-accent uppercase">Ringkasan AI · ${esc(d.review_count)} Ulasan (${esc(d.avg_rating)}/5)</p>
                        <p class="mt-1.5 leading-relaxed text-ink">${esc(d.summary)}</p>
                        ${hiList ? `<ul class="mt-2.5 space-y-1 font-semibold">${hiList}</ul>` : ''}
                        ${woList ? `<ul class="mt-1.5 space-y-1 font-semibold">${woList}</ul>` : ''}
                    `;
                } catch (err) {
                    box.innerHTML = `<p class="font-semibold text-accent">${err.message || 'Gagal memuat ringkasan AI.'}</p>`;
                } finally {
                    btn.disabled = false;
                    btn.textContent = 'Ringkas Ulasan dengan AI';
                }
            }
        </script>
    @endpush
</x-layouts.public>
