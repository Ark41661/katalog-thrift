<x-layouts.public title="Chat Toko">
    <section class="container-editorial max-w-3xl py-8 lg:py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold tracking-widest text-ink-muted uppercase">Pesan</p>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Chat dengan Toko Mitra</h1>
            </div>
            <a href="{{ route('partners.index') }}" class="btn-secondary text-xs">Lihat Toko Mitra</a>
        </div>

        @if($conversations->isEmpty())
            <x-empty-state
                icon="💬"
                title="Belum ada percakapan"
                description="Mulai chat langsung dari halaman produk atau toko mitra untuk bertanya soal ukuran dan kondisi."
            >
                <a href="{{ route('catalog.index') }}" class="btn-charcoal mt-2">Jelajahi Produk</a>
            </x-empty-state>
        @else
            <div class="card-surface divide-y divide-border overflow-hidden">
                @foreach($conversations as $conv)
                    @php
                        $unread = $conv->messages()->where('sender_type', 'partner')->where('is_read', false)->count();
                    @endphp
                    <a href="{{ route('member.chat.show', $conv) }}" class="flex items-center gap-3.5 p-4 transition-colors hover:bg-canvas">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-charcoal text-sm font-extrabold text-white">
                            {{ strtoupper(mb_substr($conv->partner->store_name ?? 'T', 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-sm font-extrabold text-ink">{{ $conv->partner->store_name ?? 'Toko Mitra' }}</p>
                                @if($conv->last_message_at)
                                    <span class="shrink-0 text-[11px] text-ink-muted">{{ $conv->last_message_at->diffForHumans() }}</span>
                                @endif
                            </div>
                            <p class="mt-0.5 truncate text-xs text-ink-muted">
                                {{ $conv->lastMessage->message ?? 'Belum ada pesan.' }}
                            </p>
                        </div>
                        @if($unread > 0)
                            <span class="inline-flex min-w-[22px] items-center justify-center rounded-full bg-accent px-2 py-0.5 text-[11px] font-extrabold text-white">
                                {{ $unread }}
                            </span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.public>
