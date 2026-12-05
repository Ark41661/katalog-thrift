<x-layouts.public title="Notifikasi" :store-name="$storeName">
    <div class="container-editorial max-w-3xl py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Notifikasi</h1>
                <p class="mt-1 text-sm text-ink-muted">Pembaruan status pesanan, restock, dan pesan terbaru.</p>
            </div>
            @if($notifications->where('read_at', null)->count() > 0)
                <form method="POST" action="{{ route('member.notifications.read-all') }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Tandai Semua Dibaca</button>
                </form>
            @endif
        </div>

        @if($notifications->isEmpty())
            <x-empty-state icon="🔔" title="Belum ada notifikasi" description="Semua pemberitahuan penting akan muncul di sini." />
        @else
            <div class="space-y-2.5">
                @foreach($notifications as $n)
                    <div class="card-surface flex items-start gap-3.5 p-4 {{ $n->read_at ? '' : 'border-l-4 border-l-accent bg-accent-tint/40' }}">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-surface-muted text-lg" aria-hidden="true">{{ $n->data['icon'] ?? '🔔' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium leading-relaxed text-ink">{{ $n->data['message'] ?? $n->data['text'] ?? 'Notifikasi' }}</p>
                            <p class="mt-1 text-xs text-ink-muted">{{ $n->created_at->diffForHumans() }}</p>
                        </div>
                        @unless($n->read_at)
                            <form method="POST" action="{{ route('member.notification.read', $n->id) }}">
                                @csrf
                                <button type="submit" class="btn-editorial-sm border border-border-strong bg-surface text-ink-muted hover:text-ink">Dibaca</button>
                            </form>
                        @endunless
                    </div>
                @endforeach
            </div>

            {{ $notifications->links() }}
        @endif
    </div>
</x-layouts.public>
