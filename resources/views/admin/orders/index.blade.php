<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Semua Pesanan"
    subtitle="Pantau pesanan dari seluruh toko mitra berdasarkan status."
    active="orders"
>
    <nav aria-label="Filter status pesanan" class="no-scrollbar mb-6 flex gap-2 overflow-x-auto border-b border-border pb-3">
        @foreach(['all' => 'Semua', 'pending' => 'Pending', 'paid' => 'Paid', 'processed' => 'Processed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'] as $key => $label)
            <a href="{{ route('admin.orders.index', ['status' => $key]) }}" class="inline-flex min-h-[40px] shrink-0 items-center rounded-full px-4 text-sm font-semibold transition-colors {{ $activeStatus === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="table-wrap">
        <table class="table-editorial">
            <thead>
                <tr><th>Order</th><th>Pembeli</th><th>Total</th><th>Ongkir</th><th>Kurir</th><th>Zona</th><th>Bayar</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($orders as $o)
                    <tr>
                        <td class="font-bold">#{{ $o->order_number }}</td>
                        <td>
                            <p class="font-semibold">{{ $o->user->name ?? 'Guest' }}</p>
                            <p class="text-xs text-ink-muted">{{ $o->user->email ?? '' }}</p>
                        </td>
                        <td class="whitespace-nowrap font-bold tabular-nums">Rp {{ number_format((float) $o->total_amount, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap tabular-nums">
                            @if($o->shipping_cost > 0) Rp {{ number_format((float) $o->shipping_cost, 0, ',', '.') }}
                            @elseif($o->expedition_cost > 0) Rp {{ number_format((float) $o->expedition_cost, 0, ',', '.') }}
                            @else — @endif
                        </td>
                        <td class="whitespace-nowrap text-xs">{{ $o->courier_type === 'ekspedisi' ? 'Ekspedisi' : 'Kurir Toko' }}</td>
                        <td class="whitespace-nowrap text-xs">{{ ucfirst(str_replace('_', ' ', (string) $o->delivery_zone)) }}</td>
                        <td class="whitespace-nowrap text-xs">{{ $o->payment_method === 'cod' ? 'COD' : 'Transfer' }}</td>
                        <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $o->status }}</span></td>
                        <td class="whitespace-nowrap text-xs text-ink-muted">{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td><a href="{{ route('orders.show', $o) }}" target="_blank" rel="noopener noreferrer" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Detail</a></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="py-10 text-center text-sm text-ink-muted">Belum ada pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
</x-layouts.dashboard>
