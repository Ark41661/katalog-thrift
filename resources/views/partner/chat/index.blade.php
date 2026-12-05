<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Chat Pelanggan"
    subtitle="Balas pesan dan pertanyaan langsung dari calon pembeli."
    active="chat"
>
    @if($conversations->isEmpty())
        <x-empty-state icon="💬" title="Belum ada percakapan" description="Percakapan dengan pelanggan akan muncul otomatis saat pembeli mengirim pesan." />
    @else
        <div class="card-surface max-w-2xl divide-y divide-border overflow-hidden">
            @foreach($conversations as $conv)
                @php $unread = $conv->unreadCount('member'); @endphp
                <a href="{{ route('partner.chat.show', $conv) }}" class="flex items-center gap-3.5 p-4 transition-colors hover:bg-canvas">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-charcoal text-sm font-extrabold text-white">
                        {{ strtoupper(mb_substr($conv->user->name ?? 'U', 0, 1)) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <p class="truncate text-sm font-bold text-ink">{{ $conv->user->name }}</p>
                            @if($unread > 0)
                                <span class="rounded-full bg-accent px-2 py-0.5 text-[11px] font-bold text-white tabular-nums">{{ $unread }}</span>
                            @endif
                        </div>
                        <p class="mt-0.5 truncate text-xs text-ink-muted">{{ $conv->lastMessage?->message ?? 'Belum ada pesan' }}</p>
                    </div>
                    <span class="shrink-0 text-xs text-ink-muted">{{ $conv->last_message_at?->diffForHumans() ?? '' }}</span>
                </a>
            @endforeach
        </div>
    @endif
</x-layouts.dashboard>
