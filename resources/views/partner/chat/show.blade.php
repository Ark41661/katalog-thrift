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
        <div id="msg-container" class="flex flex-1 flex-col gap-3 overflow-y-auto bg-canvas/70 p-4 sm:p-6">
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
    </script>
    @endpush
</x-layouts.dashboard>
