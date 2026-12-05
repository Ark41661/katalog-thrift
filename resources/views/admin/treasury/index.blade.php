@php
    $money = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp
<x-layouts.dashboard
    role="admin"
    title="Treasury Platform"
    subtitle="Ringkasan arus kas platform, komisi, saldo tertahan, dan riwayat penarikan mitra."
    active="treasury"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <x-stat-card label="Total Platform Balance" :value="$money($metrics['platformBalance'])" tone="sage" />
        <x-stat-card label="Platform Commission" :value="$money($metrics['platformCommission'])" tone="sage" />
        <x-stat-card label="Available Balance" :value="$money($metrics['availableBalance'])" tone="cobalt" />
        <x-stat-card label="Pending Withdrawal" :value="$money($metrics['pendingWithdrawals'])" tone="amber" />
        <x-stat-card label="Completed Withdrawal" :value="$money($metrics['paidWithdrawals'])" />
        <x-stat-card label="Total Sales" :value="$money($metrics['totalSales'])" tone="cobalt" />
        <x-stat-card label="Today's Income" :value="$money($metrics['todayIncome'])" />
        <x-stat-card label="This Month Income" :value="$money($metrics['monthIncome'])" />
        <x-stat-card label="Refunds" :value="$money($metrics['refunds'])" tone="accent" />
    </div>

    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Partner Revenue Monitoring</h2>
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Mitra</th>
                        <th>Total Sales</th>
                        <th>Komisi 5%</th>
                        <th>Pendapatan Bersih (95%)</th>
                        <th>Pending Cair</th>
                        <th>Sudah Dibayar</th>
                        <th>Saldo di Admin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($partnerSummaries as $summary)
                        <tr>
                            <td>
                                <p class="font-bold text-ink">{{ $summary['partner']->store_name }}</p>
                                <p class="text-xs text-ink-muted">{{ $summary['partner']->user->name ?? '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">{{ $money($summary['grossSales']) }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $money($summary['commission']) }}</td>
                            <td class="whitespace-nowrap font-bold text-sage tabular-nums">{{ $money($summary['netRevenue']) }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $money($summary['pendingWithdrawal']) }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $money($summary['paidWithdrawal']) }}</td>
                            <td class="whitespace-nowrap font-extrabold tabular-nums">{{ $money($summary['adminHeldBalance']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-sm text-ink-muted">Belum ada data mitra.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Transaksi Terbaru</h2>
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Order</th><th>Pembeli</th><th>Total</th><th>Komisi 5%</th><th>Status</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    @forelse($recentTransactions as $order)
                        <tr>
                            <td class="font-bold">#{{ $order->order_number }}</td>
                            <td>{{ $order->user->name ?? '—' }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $money($order->total_amount) }}</td>
                            <td class="whitespace-nowrap font-bold text-sage tabular-nums">{{ $money($order->total_amount * 0.05) }}</td>
                            <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $order->status }}</span></td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-sm text-ink-muted">Belum ada transaksi selesai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pengajuan Pencairan Terbaru</h2>
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Kode</th><th>Mitra</th><th>Diajukan</th><th>Komisi</th><th>Bersih</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse($payouts as $payout)
                        <tr>
                            <td class="font-bold">{{ $payout->payout_number }}</td>
                            <td>{{ $payout->partner->store_name ?? '—' }}</td>
                            <td class="whitespace-nowrap tabular-nums">{{ $money($payout->amount) }}</td>
                            <td class="whitespace-nowrap text-accent tabular-nums">-{{ $money($payout->admin_fee) }}</td>
                            <td class="whitespace-nowrap font-bold text-sage tabular-nums">{{ $money($payout->net_amount) }}</td>
                            <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $payout->status }}</span></td>
                            <td><a href="{{ route('admin.payouts.show', $payout) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-sm text-ink-muted">Belum ada pengajuan pencairan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.dashboard>
