@php
    $commissionPoints = $monthlyData->map(fn($m) => [
        'label' => \Carbon\Carbon::parse($m->month . '-01')->format('M y'),
        'value' => (float) $m->commission,
    ]);
@endphp
<x-layouts.dashboard
    role="admin"
    title="Laporan Rekening Admin"
    subtitle="Monitor saldo komisi real-time — dana masuk, pencairan ke mitra, dan saldo tersisa."
    active="commission"
>
    {{-- Hero Balance Card --}}
    <section class="rounded-2xl bg-charcoal p-6 text-[#FAFAF9] shadow-md sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-bold tracking-[0.2em] text-[#D6D3D1] uppercase">Saldo Bersih Rekening Admin</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-white tabular-nums sm:text-5xl">
                    Rp {{ number_format((float) $netBalance, 0, ',', '.') }}
                </p>
                <p class="mt-2 text-xs text-[#D6D3D1]">Total komisi masuk dikurangi pencairan mitra yang sudah dibayar.</p>
            </div>
            <span class="inline-flex items-center gap-2 rounded-full border border-charcoal-soft bg-charcoal-soft px-3.5 py-1.5 text-xs font-bold text-[#ECFCCB]">
                <span class="h-2 w-2 rounded-full bg-[#84CC16]" aria-hidden="true"></span>
                Live Data
            </span>
        </div>
    </section>

    {{-- Stats Grid --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-stat-card label="Total Komisi Masuk" :value="'Rp ' . number_format((float) $totalCommissionEarned, 0, ',', '.')" tone="sage" hint="Komisi 5% transaksi selesai" />
        <x-stat-card label="Dibayar ke Mitra" :value="'Rp ' . number_format((float) $totalPayoutPaid, 0, ',', '.')" tone="cobalt" hint="Status pencairan paid" />
        <x-stat-card label="Disetujui" :value="'Rp ' . number_format((float) $totalPayoutApproved, 0, ',', '.')" tone="amber" hint="Approved + Paid" />
        <x-stat-card label="Pengajuan Pending" :value="'Rp ' . number_format((float) $pendingPayouts, 0, ',', '.')" tone="amber" :hint="$pendingPayoutsCount . ' menunggu persetujuan'" />
        <x-stat-card label="Belum Dicatat" :value="'Rp ' . number_format((float) $pendingCommission, 0, ',', '.')" tone="accent" hint="Order selesai belum diajukan" />
    </div>

    {{-- Monthly Chart & Recent Commissions --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Komisi per Bulan (6 Bulan Terakhir)</h2>
            <x-bar-chart
                :items="$commissionPoints"
                value-prefix="Rp "
                bar-color="bg-sage"
                empty-text="Belum ada transaksi selesai dalam 6 bulan terakhir."
            />
            @if($monthlyData->isNotEmpty())
                <div class="table-wrap mt-5">
                    <table class="table-editorial">
                        <thead><tr><th>Bulan</th><th>Pesanan</th><th>Revenue</th><th>Komisi</th></tr></thead>
                        <tbody>
                            @foreach($monthlyData as $m)
                                <tr>
                                    <td>{{ \Carbon\Carbon::parse($m->month . '-01')->format('M Y') }}</td>
                                    <td class="tabular-nums">{{ $m->orders }}</td>
                                    <td class="tabular-nums">Rp {{ number_format((float) $m->revenue, 0, ',', '.') }}</td>
                                    <td class="font-bold text-sage tabular-nums">Rp {{ number_format((float) $m->commission, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card-surface p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Komisi Terbaru</h2>
                <a href="{{ route('admin.sales.report') }}" class="text-xs font-bold text-accent hover:underline">Lihat Semua →</a>
            </div>
            @if($recentCommissions->isEmpty())
                <p class="py-8 text-center text-sm text-ink-muted">Belum ada transaksi.</p>
            @else
                <div class="table-wrap">
                    <table class="table-editorial">
                        <thead><tr><th>Order</th><th>Pembeli</th><th>Komisi</th><th>Status</th></tr></thead>
                        <tbody>
                            @foreach($recentCommissions as $o)
                                <tr>
                                    <td>
                                        <p class="font-bold">#{{ $o->order_number }}</p>
                                        <p class="text-xs text-ink-muted">{{ $o->created_at->format('d/m/Y') }}</p>
                                    </td>
                                    <td>{{ $o->user->name ?? '—' }}</td>
                                    <td class="font-bold text-sage tabular-nums">Rp {{ number_format((float) ($o->computed_admin_commission ?? 0), 0, ',', '.') }}</td>
                                    <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $o->status }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- Payout History with Standardized Pagination --}}
    <section class="card-surface mt-6 p-5 sm:p-6">
        <div class="mb-4 flex items-center justify-between">
            <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Riwayat Pencairan Dana ke Mitra</h2>
            <a href="{{ route('admin.payouts.index') }}" class="text-xs font-bold text-accent hover:underline">Kelola Pencairan →</a>
        </div>
        @if($payouts->isEmpty())
            <p class="py-8 text-center text-sm text-ink-muted">Belum ada riwayat pencairan.</p>
        @else
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead>
                        <tr><th>#</th><th>Mitra</th><th>Jumlah</th><th>Rekening</th><th>Status</th><th>Tanggal</th></tr>
                    </thead>
                    <tbody>
                        @foreach($payouts as $p)
                            <tr>
                                <td class="tabular-nums">{{ $payouts->firstItem() + $loop->index }}</td>
                                <td class="font-bold">{{ $p->partner->store_name ?? '—' }}</td>
                                <td class="font-bold tabular-nums">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                                <td class="text-xs text-ink-muted">{{ $p->bank_name ?? '—' }} — {{ $p->bank_account ?? $p->account_number ?? '—' }}</td>
                                <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $p->status }}</span></td>
                                <td class="whitespace-nowrap text-xs text-ink-muted">{{ $p->created_at->format('d/m/Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $payouts->links() }}
        @endif
    </section>
</x-layouts.dashboard>
