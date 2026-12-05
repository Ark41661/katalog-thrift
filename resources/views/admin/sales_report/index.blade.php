<x-layouts.dashboard
    role="admin"
    title="Laporan Penjualan"
    subtitle="Rekap seluruh transaksi — filter berdasarkan tanggal atau status pesanan."
    active="sales"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Total Pesanan" :value="$totalOrders" tone="cobalt" />
        <x-stat-card label="Gross Revenue" :value="'Rp ' . number_format((float) $grossRevenue, 0, ',', '.')" tone="amber" />
        <x-stat-card label="Total Komisi Admin (5%)" :value="'Rp ' . number_format((float) $totalCommission, 0, ',', '.')" tone="sage" />
        <x-stat-card label="Komisi Belum Dicairkan" :value="'Rp ' . number_format((float) $pendingCommission, 0, ',', '.')" tone="accent" />
    </div>

    <form method="GET" class="card-surface mt-6 flex flex-wrap items-end gap-3 p-4 sm:p-5">
        <div>
            <label for="sr-from" class="label-editorial">Dari Tanggal</label>
            <input id="sr-from" type="date" name="date_from" value="{{ request('date_from') }}" class="input-editorial">
        </div>
        <div>
            <label for="sr-to" class="label-editorial">Sampai Tanggal</label>
            <input id="sr-to" type="date" name="date_to" value="{{ request('date_to') }}" class="input-editorial">
        </div>
        <div>
            <label for="sr-status" class="label-editorial">Status</label>
            <select id="sr-status" name="status" class="input-editorial">
                <option value="">Semua Status</option>
                @foreach(['pending', 'paid', 'processed', 'shipped', 'delivered', 'cancelled'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-charcoal">Filter</button>
        <a href="{{ route('admin.sales.report') }}" class="btn-secondary">Reset</a>
    </form>

    <div class="table-wrap mt-6">
        <table class="table-editorial">
            <thead>
                <tr><th>#</th><th>No. Order</th><th>Pembeli</th><th>Total</th><th>Komisi Admin</th><th>Status</th><th>Dicairkan</th><th>Tanggal</th><th>Struk</th></tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td class="tabular-nums">{{ $orders->firstItem() + $loop->index }}</td>
                        <td class="font-bold">#{{ $order->order_number }}</td>
                        <td>{{ $order->user->name ?? '—' }}</td>
                        <td class="whitespace-nowrap tabular-nums">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap font-bold text-sage tabular-nums">Rp {{ number_format((float) ($order->computed_admin_commission ?? 0), 0, ',', '.') }}</td>
                        <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $order->status }}</span></td>
                        <td>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $order->commission_requested ? 'text-sage' : 'text-amber' }}">
                                <span class="h-2 w-2 rounded-full {{ $order->commission_requested ? 'bg-sage' : 'bg-amber' }}"></span>
                                {{ $order->commission_requested ? 'Ya' : 'Belum' }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap text-xs text-ink-muted">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td><a href="{{ route('admin.sales.receipt', $order) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-cobalt hover:underline">Struk ↗</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-sm text-ink-muted">Tidak ada data pesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $orders->links() }}
</x-layouts.dashboard>
