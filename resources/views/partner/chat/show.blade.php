<x-layouts.dashboard
    role="partner"
    :partner="$conversation->partner"
    :brand-name="$conversation->partner->store_name"
    :title="'Chat dengan ' . $conversation->user->name"
    subtitle="Riwayat percakapan langsung dengan pelanggan."
    active="chat"
>
    <x-slot:actions>
        <a href="{{ route('partner.chat.index') }}" class="btn-secondary">← Semua Chat</a>
    </x-slot:actions>

    <div class="card-surface flex h-[68vh] max-w-3xl flex-col overflow-hidden">
        @if(($offers ?? collect())->isNotEmpty())
            <div class="space-y-2 border-b border-border bg-canvas/80 px-4 py-3 text-xs">
                <p class="text-[10px] font-extrabold tracking-widest text-ink-muted uppercase">💰 Penawaran Nego Harga</p>
                @foreach($offers->take(3) as $offer)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-border bg-surface px-3 py-2">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-bold text-ink">{{ $offer->product->name ?? 'Produk' }}</p>
                            <p class="text-[11px] text-ink-muted">
                                Ditawar: <strong class="text-accent">Rp {{ number_format($offer->offered_price, 0, ',', '.') }}</strong>
                                <span class="line-through">Rp {{ number_format($offer->original_price, 0, ',', '.') }}</span>
                            </p>
                        </div>
                        @if($offer->status === 'pending')
                            <div class="flex flex-wrap gap-1.5">
                                <button
                                    type="button"
                                    onclick="loadAiOfferAdvice({{ $offer->id }}, '{{ route('partner.chat.offer.ai-advice', $offer) }}')"
                                    class="btn-editorial-sm border border-border-strong bg-canvas text-ink hover:bg-surface-muted"
                                >
                                    Saran AI
                                </button>
                                <form method="POST" action="{{ route('partner.chat.offer.accept', $offer) }}">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn-editorial-sm bg-sage text-white">Terima</button>
                                </form>
                                <form method="POST" action="{{ route('partner.chat.offer.reject', $offer) }}">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn-editorial-sm bg-accent text-white">Tolak</button>
                                </form>
                            </div>
                            <div id="ai-offer-box-{{ $offer->id }}" class="mt-2 hidden w-full rounded-lg border border-border bg-canvas p-2.5 text-[11px]"></div>
                        @else
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $offer->status === 'accepted' || $offer->status === 'used' ? 'bg-sage-tint text-sage' : 'bg-accent-tint text-accent' }}">
                                {{ $offer->status }}
                            </span>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        <div id="msg-container" class="min-h-0 flex flex-1 flex-col gap-3 overflow-y-auto overscroll-contain bg-canvas/70 p-4 sm:p-6">
            @if($messages->isEmpty())
                <p class="my-auto text-center text-sm text-ink-muted">Belum ada pesan dari {{ $conversation->user->name }}.</p>
            @else
                @foreach($messages as $msg)
                    @php $isPartnerMsg = $msg->sender_type === 'partner'; @endphp
                    <div class="max-w-[78%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed break-words {{ $isPartnerMsg ? 'self-end rounded-br-sm bg-charcoal text-white' : 'self-start rounded-bl-sm border border-border bg-surface text-ink' }}">
                        <p>{{ $msg->message }}</p>
                        <p class="mt-1 text-right text-[10px] {{ $isPartnerMsg ? 'text-[#D6D3D1]' : 'text-ink-muted' }}">{{ $msg->created_at->format('H:i') }}</p>
                    </div>
                @endforeach
            @endif
        </div>

        <form method="POST" action="{{ route('partner.chat.send', $conversation) }}" class="flex items-end gap-2 border-t border-border bg-surface p-3 sm:p-4">
            @csrf
            <label for="partner-chat-input" class="sr-only">Ketik balasan</label>
            <textarea id="partner-chat-input" name="message" placeholder="Ketik balasan untuk pelanggan..." required maxlength="2000" rows="1" oninput="this.style.height='';this.style.height=Math.min(this.scrollHeight,120)+'px'" class="input-editorial resize-none"></textarea>
            <button type="submit" class="btn-primary shrink-0 px-5">Kirim</button>
        </form>
    </div>

    @push('scripts')
    <script>
        const c = document.getElementById('msg-container');
        if (c) c.scrollTop = c.scrollHeight;

        async function loadAiOfferAdvice(offerId, url) {
            const box = document.getElementById('ai-offer-box-' + offerId);
            if (!box) return;
            box.classList.remove('hidden');
            box.innerHTML = '<p class="text-ink-muted">AI sedang menghitung margin dan kewajaran tawar harga...</p>';

            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const json = await res.json();
                if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal memuat saran AI.');

                const d = json.data;
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                const badgeCls = d.tone === 'good' ? 'bg-sage text-white' : (d.tone === 'warning' ? 'bg-accent text-white' : 'bg-charcoal text-white');
                const replySafe = JSON.stringify(d.suggested_reply || '');

                box.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold ${badgeCls}">${esc(d.decision)}</span>
                        <span class="font-mono text-[10px] text-ink-muted">Diskon ${esc(d.discount_pct)}% · Bersih Rp ${Number(d.net_receive || 0).toLocaleString('id-ID')}</span>
                    </div>
                    <p class="mt-1.5 leading-relaxed text-ink">${esc(d.reason)}</p>
                    <button type="button" onclick='useAiReply(${replySafe})' class="mt-2 font-bold text-accent hover:underline">
                        Pakai template balasan ke kolom chat →
                    </button>
                `;
            } catch (err) {
                box.innerHTML = `<p class="font-semibold text-accent">${err.message || 'Gagal memuat saran.'}</p>`;
            }
        }

        function useAiReply(text) {
            const input = document.getElementById('partner-chat-input');
            if (input) {
                input.value = text;
                input.focus();
            }
        }
    </script>
    @endpush
</x-layouts.dashboard>
