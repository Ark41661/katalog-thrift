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

            {{-- Messages Thread --}}
            <div id="chat-messages" class="flex-1 space-y-3 overflow-y-auto bg-canvas/60 p-4 sm:p-5">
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
