<x-layouts.public :title="'Chat — ' . ($conversation->partner->store_name ?? 'Toko')">
    <section class="container-editorial max-w-3xl py-6 lg:py-8">
        <div class="mb-4 flex items-center justify-between gap-3">
            <a href="{{ route('member.chat.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-ink">
                ← Semua Percakapan
            </a>
            @if($conversation->partner)
                <a href="{{ route('partners.show', $conversation->partner->store_slug) }}" class="text-xs font-bold text-accent hover:underline">
                    Lihat Toko →
                </a>
            @endif
        </div>

        <div class="card-surface flex h-[70vh] min-h-[460px] flex-col overflow-hidden">
            {{-- Header --}}
            <div class="flex items-center gap-3 border-b border-border bg-surface px-5 py-3.5">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-charcoal text-sm font-extrabold text-white">
                    {{ strtoupper(mb_substr($conversation->partner->store_name ?? 'T', 0, 1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-sm font-extrabold text-ink">{{ $conversation->partner->store_name ?? 'Toko Mitra' }}</h1>
                    <p class="text-[11px] text-ink-muted">{{ $conversation->partner->location ?? 'Mitra Resmi' }}</p>
                </div>
            </div>

            {{-- Make-an-Offer (Nego Harga) Bar --}}
            @if(($offers ?? collect())->isNotEmpty() || ($partnerProducts ?? collect())->isNotEmpty())
                <div class="border-b border-border bg-canvas/80 px-4 py-3 text-xs">
                    @if(($offers ?? collect())->isNotEmpty())
                        <div class="mb-2 space-y-2">
                            @foreach($offers->take(3) as $offer)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-surface px-3 py-2">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-bold text-ink">💰 {{ $offer->product->name ?? 'Produk' }}</p>
                                        <p class="text-[11px] text-ink-muted">
                                            Tawaran: <strong class="text-accent">Rp {{ number_format($offer->offered_price, 0, ',', '.') }}</strong>
                                            <span class="line-through">Rp {{ number_format($offer->original_price, 0, ',', '.') }}</span>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        @if($offer->status === 'accepted')
                                            <form method="POST" action="{{ route('member.chat.offer.checkout', $offer) }}">
                                                @csrf
                                                <button type="submit" class="btn-sage py-1.5 text-[11px]">🛒 Checkout Harga Deal</button>
                                            </form>
                                        @else
                                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $offer->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($offer->status === 'used' ? 'bg-sage-tint text-sage' : 'bg-accent-tint text-accent') }}">
                                                {{ $offer->status }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if(($partnerProducts ?? collect())->isNotEmpty())
                        <details>
                            <summary class="cursor-pointer font-bold text-accent">💰 Ajukan Nego Harga ke Penjual</summary>
                            <form method="POST" action="{{ route('member.chat.offer', $conversation) }}" class="mt-2.5 flex flex-wrap items-end gap-2">
                                @csrf
                                <div class="min-w-[180px] flex-1">
                                    <select name="product_id" required class="input-editorial py-1.5 text-xs">
                                        <option value="">— Pilih Produk —</option>
                                        @foreach($partnerProducts as $pp)
                                            <option value="{{ $pp->id }}">{{ $pp->name }} (Rp {{ number_format($pp->price, 0, ',', '.') }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <input type="number" name="offered_price" min="1000" step="1000" required placeholder="Harga tawaran (Rp)" class="input-editorial w-40 py-1.5 text-xs">
                                <button type="submit" class="btn-charcoal py-1.5 text-xs">Kirim Nego</button>
                            </form>
                        </details>
                    @endif
                </div>
            @endif

            {{-- Messages Thread --}}
            <div id="chat-messages" class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain bg-canvas/60 p-4 sm:p-5">
                @forelse($messages as $msg)
                    @php $isMe = $msg->sender_type === 'member'; @endphp
                    <div class="flex {{ $isMe ? 'justify-end' : 'justify-start' }}">
                        <div class="max-w-[80%] rounded-2xl px-4 py-2.5 text-xs leading-relaxed shadow-xs {{ $isMe ? 'rounded-br-sm bg-charcoal text-white' : 'rounded-bl-sm border border-border bg-surface text-ink' }}">
                            <p class="whitespace-pre-line">{{ $msg->message }}</p>
                            <p class="mt-1 text-right text-[10px] {{ $isMe ? 'text-white/60' : 'text-ink-muted' }}">
                                {{ $msg->created_at->format('H:i') }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="flex h-full items-center justify-center text-xs text-ink-muted">
                        Mulai percakapan dengan mengirim pesan di bawah.
                    </div>
                @endforelse
            </div>

            {{-- Input Bar --}}
            <form method="POST" action="{{ route('member.chat.send', $conversation) }}" class="flex items-center gap-2 border-t border-border bg-surface p-3 sm:p-4">
                @csrf
                <input
                    type="text"
                    name="message"
                    required
                    maxlength="2000"
                    autocomplete="off"
                    placeholder="Tulis pesan untuk penjual..."
                    class="input-editorial flex-1 py-2.5 text-xs"
                >
                <button type="submit" class="btn-primary py-2.5 text-xs">Kirim</button>
            </form>
        </div>
    </section>

    @push('scripts')
        <script>
            const box = document.getElementById('chat-messages');
            if (box) box.scrollTop = box.scrollHeight;
        </script>
    @endpush
</x-layouts.public>
