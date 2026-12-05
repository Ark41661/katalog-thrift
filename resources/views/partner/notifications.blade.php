<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Notifikasi"
    subtitle="Pembaruan pesanan baru, pertanyaan pembeli, dan status pencairan."
    active="notifications"
>
    <x-slot:actions>
        @if($notifications->where('read_at', null)->count() > 0)
            <form method="POST" action="{{ route('partner.notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn-secondary">Tandai Semua Dibaca</button>
            </form>
        @endif
    </x-slot:actions>

    @if($notifications->isEmpty())
        <x-empty-state icon="🔔" title="Belum ada notifikasi" description="Semua pemberitahuan penting toko akan muncul di sini." />
    @else
        <div class="space-y-2.5">
            @foreach($notifications as $n)
                <div class="card-surface flex items-start gap-3.5 p-4 {{ $n->read_at ? '' : 'border-l-4 border-l-accent bg-accent-tint/40' }}">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface-muted text-lg" aria-hidden="true">{{ $n->data['icon'] ?? '🔔' }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-medium text-ink">{{ $n->data['message'] ?? $n->data['text'] ?? 'Notifikasi' }}</p>
                        <p class="mt-1 text-xs text-ink-muted">{{ $n->created_at->diffForHumans() }}</p>
                    </div>
                    @unless($n->read_at)
                        <form method="POST" action="{{ route('partner.notification.read', $n->id) }}">
                            @csrf
                            <button type="submit" class="btn-editorial-sm border border-border-strong bg-surface text-ink-muted hover:text-ink">Dibaca</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        {{ $notifications->links() }}
    @endif
</x-layouts.dashboard>
