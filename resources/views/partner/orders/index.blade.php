@php $partnerModel = auth('partner')->user()->partner; @endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partnerModel"
    :brand-name="$partnerModel->store_name"
    title="Pesanan Masuk"
    subtitle="Kelola pesanan pelanggan dan perbarui status pengiriman."
    active="orders"
>
    @if($orders->isEmpty())
        <x-empty-state icon="📭" title="Belum ada pesanan masuk" description="Pesanan baru dari pelanggan akan muncul otomatis di sini." />
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Pesanan</th>
                        <th>Pembeli</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($orders as $order)
                        <tr>
                            <td class="font-bold">#{{ $order->order_number }}</td>
                            <td>{{ $order->user->name ?? 'N/A' }}</td>
                            <td class="font-bold tabular-nums">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                            <td>
                                <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $order->status }}</span>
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
