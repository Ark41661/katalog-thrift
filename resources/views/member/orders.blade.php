@php
    $statusMap = [
        'pending'   => ['label' => 'Menunggu Pembayaran', 'cls' => 'bg-amber-tint text-amber'],
        'paid'      => ['label' => 'Dibayar',             'cls' => 'bg-cobalt-tint text-cobalt'],
        'processed' => ['label' => 'Diproses',            'cls' => 'bg-cobalt-tint text-cobalt'],
        'shipped'   => ['label' => 'Dikirim',             'cls' => 'bg-surface-muted text-ink'],
        'delivered' => ['label' => 'Diterima',            'cls' => 'bg-sage-tint text-sage'],
        'cancelled' => ['label' => 'Dibatalkan',          'cls' => 'bg-accent-tint text-accent'],
    ];
@endphp
<x-layouts.public title="Pesanan Saya" :store-name="$storeName">
    <div class="container-editorial max-w-3xl py-10">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Pesanan Saya</h1>
                <p class="mt-1 text-sm text-ink-muted">Pantau status pembayaran dan pengiriman pesananmu.</p>
            </div>
            <a href="{{ route('catalog.index') }}" class="btn-secondary">Lanjut Belanja</a>
        </div>

        @if($orders->isEmpty())
            <x-empty-state icon="📋" title="Belum ada pesanan" description="Kamu belum melakukan pemesanan apa pun. Yuk jelajahi koleksi thrift terbaru!">
                <a href="{{ route('catalog.index') }}" class="btn-primary">Mulai Belanja →</a>
            </x-empty-state>
        @else
            <div class="space-y-4">
                @foreach($orders as $order)
                    @php $st = $statusMap[$order->status] ?? ['label' => ucfirst($order->status), 'cls' => 'bg-surface-muted text-ink']; @endphp
                    <article class="card-surface p-5">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                            <div>
                                <p class="text-sm font-extrabold text-ink">#{{ $order->order_number }}</p>
                                <p class="text-xs text-ink-muted">{{ $order->created_at->format('d M Y, H:i') }}</p>
                            </div>
                            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $st['cls'] }}">
                                {{ $st['label'] }}
                            </span>
                        </div>

                        <div class="divide-y divide-border/70 py-2">
                            @foreach($order->items as $item)
                                <div class="flex items-center gap-3 py-2.5 text-sm">
                                    <img
                                        src="{{ $item->product_image ? \Illuminate\Support\Facades\Storage::url($item->product_image) : '' }}"
                                        alt="{{ $item->product_name }}"
                                        loading="lazy"
                                        width="44"
                                        height="56"
                                        class="h-14 w-11 shrink-0 rounded-md border border-border bg-surface-muted object-cover"
                                    >
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate font-semibold text-ink">{{ $item->product_name }}</p>
                                        <p class="text-xs text-ink-muted">Jumlah: {{ $item->quantity }}</p>
                                    </div>
                                    <span class="shrink-0 font-bold text-ink tabular-nums">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border pt-3">
                            <div class="text-xs text-ink-muted">
                                <span>{{ $order->recipient }} · {{ $order->city }}</span>
                                <p class="mt-0.5 text-base font-extrabold text-accent tabular-nums">
                                    Total: Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}
                                </p>
                            </div>
                            <a href="{{ route('orders.show', $order) }}" class="btn-secondary">Lihat Detail</a>
                        </div>
                    </article>
                @endforeach
            </div>

            {{ $orders->links() }}
        @endif
    </div>
</x-layouts.public>
