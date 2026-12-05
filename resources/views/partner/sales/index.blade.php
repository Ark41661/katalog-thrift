<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Laporan Penjualan"
    subtitle="Data transaksi, komisi platform, dan pendapatan bersih per periode."
    active="sales"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-stat-card label="Pesanan" :value="$orderCount" />
        <x-stat-card label="Item Terjual" :value="$summary->total_items ?? 0" tone="cobalt" />
        <x-stat-card label="Penjualan Kotor" :value="'Rp ' . number_format((float) ($summary->gross_sales ?? 0), 0, ',', '.')" tone="amber" />
        <x-stat-card label="Komisi Platform" :value="'Rp ' . number_format((float) ($summary->total_commission ?? 0), 0, ',', '.')" tone="accent" />
        <x-stat-card label="Pendapatan Bersih" :value="'Rp ' . number_format((float) ($summary->net_earnings ?? 0), 0, ',', '.')" tone="sage" />
    </div>

    <form method="GET" class="card-surface mt-6 flex flex-wrap items-end gap-3 p-4 sm:p-5">
        <div>
            <label for="sales-start" class="label-editorial">Dari Tanggal</label>
            <input id="sales-start" type="date" name="start_date" value="{{ $startDate }}" class="input-editorial">
        </div>
        <div>
            <label for="sales-end" class="label-editorial">Sampai Tanggal</label>
            <input id="sales-end" type="date" name="end_date" value="{{ $endDate }}" class="input-editorial">
        </div>
        <button type="submit" class="btn-charcoal">Filter</button>
        <a href="{{ route('partner.sales.export', ['start_date' => $startDate, 'end_date' => $endDate]) }}" onclick="return confirm('Download CSV laporan penjualan?')" class="btn-sage">Export CSV</a>
        <a href="{{ route('partner.sales.index') }}" class="btn-secondary">Reset</a>
    </form>

    <section class="card-surface mt-6 p-5 sm:p-6">
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Ukuran</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Komisi</th>
                        <th>Pendapatan</th>
                        <th>Status</th>
                        <th>Struk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td class="font-bold">#{{ $item->order->order_number ?? '—' }}</td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $item->created_at->format('d/m/Y') }}</td>
                            <td class="font-medium">{{ $item->product_name }}</td>
                            <td>{{ $item->size ?? '—' }}</td>
                            <td class="tabular-nums">{{ $item->quantity }}</td>
                            <td class="whitespace-nowrap tabular-nums">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap tabular-nums">Rp {{ number_format((float) ($item->computed_commission_amount ?? 0), 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap font-bold text-sage tabular-nums">Rp {{ number_format((float) ($item->computed_partner_earnings ?? 0), 0, ',', '.') }}</td>
                            <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $item->order->status ?? '—' }}</span></td>
                            <td>
                                @if($item->order)
                                    <a href="{{ route('partner.sales.receipt', $item->order) }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-accent hover:underline">Struk ↗</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-10 text-center text-sm text-ink-muted">Belum ada data penjualan untuk periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $items->links() }}
    </section>
</x-layouts.dashboard>
