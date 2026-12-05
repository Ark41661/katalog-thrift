@php
    $partnerModel = auth('partner')->user()->partner;
    $activeStatus = $activeStatus ?? 'all';
    $search = $search ?? '';
    $statusTabs = [
        'all'       => 'Semua',
        'pending'   => 'Pending',
        'paid'      => 'Dibayar',
        'processed' => 'Diproses',
        'shipped'   => 'Dikirim',
        'delivered' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partnerModel"
    :brand-name="$partnerModel->store_name"
    title="Pesanan Masuk"
    subtitle="Kelola pesanan pelanggan, verifikasi bukti bayar, dan perbarui resi pengiriman."
    active="orders"
>
    {{-- Filter Tabs + Search --}}
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <nav aria-label="Filter status pesanan" class="no-scrollbar flex gap-1.5 overflow-x-auto pb-1">
            @foreach($statusTabs as $key => $label)
                <a
                    href="{{ route('partner.orders.index', array_filter(['status' => $key, 'q' => $search])) }}"
                    class="inline-flex min-h-[38px] shrink-0 items-center rounded-full px-3.5 text-xs font-bold transition-colors {{ $activeStatus === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('partner.orders.index') }}" class="flex items-center gap-2">
            @if($activeStatus !== 'all')
                <input type="hidden" name="status" value="{{ $activeStatus }}">
            @endif
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari invoice, pembeli, resi..."
                class="input-editorial w-full py-2 text-xs sm:w-64"
            >
            <button type="submit" class="btn-charcoal py-2 text-xs">Cari</button>
            @if($search !== '' || $activeStatus !== 'all')
                <a href="{{ route('partner.orders.index') }}" class="btn-secondary py-2 text-xs">Reset</a>
            @endif
        </form>
    </div>

    @if($orders->isEmpty())
        <x-empty-state
            icon="📭"
            :title="$search !== '' || $activeStatus !== 'all' ? 'Tidak ada pesanan cocok dengan filter' : 'Belum ada pesanan masuk'"
            :description="$search !== '' || $activeStatus !== 'all' ? 'Coba ubah status atau kata kunci pencarianmu.' : 'Pesanan baru dari pelanggan akan muncul otomatis di sini.'"
        />
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Pembeli</th>
                        <th>Kurir & Resi</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td>
                                <p class="font-mono font-bold text-ink">#{{ $order->order_number }}</p>
                                @if($order->payment_proof_path)
                                    <span class="mt-0.5 inline-flex rounded-full bg-sage-tint px-2 py-0.5 text-[10px] font-bold text-sage">💳 Ada Bukti Bayar</span>
                                @endif
                            </td>
                            <td>
                                <p class="font-semibold text-ink">{{ $order->recipient ?? $order->user->name ?? 'N/A' }}</p>
                                <p class="text-xs text-ink-muted">{{ $order->city }}</p>
                            </td>
                            <td class="text-xs">
                                <p class="font-semibold">{{ $order->courier_type === 'ekspedisi' ? strtoupper($order->expedition_courier ?? 'Ekspedisi') : 'Kurir Toko' }}</p>
                                @if($order->tracking_number)
                                    <p class="font-mono text-[11px] text-cobalt">{{ $order->tracking_number }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap font-bold tabular-nums">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase {{ $order->status === 'cancelled' ? 'bg-accent-tint text-accent' : ($order->status === 'delivered' ? 'bg-sage-tint text-sage' : 'bg-surface-muted text-ink') }}">
                                    {{ $order->status }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $order->created_at->format('d M Y, H:i') }}</td>
                            <td>
                                <a href="{{ route('partner.orders.show', $order) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $orders->links() }}
    @endif
</x-layouts.dashboard>
