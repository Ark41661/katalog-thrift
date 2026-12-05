<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Dashboard Admin"
    :subtitle="now()->translatedFormat('l, d F Y')"
    active="dashboard"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Mitra Aktif" :value="$totalPartners" />
        <x-stat-card label="Mitra Pending" :value="$pendingPartners" :tone="$pendingPartners > 0 ? 'accent' : 'neutral'" />
        <x-stat-card label="Total Produk" :value="$totalProducts" tone="cobalt" />
        <x-stat-card label="Member Terdaftar" :value="$totalMembers" />
        <x-stat-card label="Total Pesanan" :value="$totalOrders" />
        <x-stat-card label="Pencairan Pending" :value="$pendingPayouts" :tone="$pendingPayouts > 0 ? 'amber' : 'neutral'" />
        <x-stat-card label="Review Masuk" :value="$totalReviews" />
        <x-stat-card label="Laporan Pending" :value="$pendingReports" :tone="$pendingReports > 0 ? 'accent' : 'neutral'" />
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Penjualan Hari Ini" :value="'Rp ' . number_format((float) $todaySales, 0, ',', '.')" tone="cobalt" />
        <x-stat-card label="Saldo Platform" :value="'Rp ' . number_format((float) $platformBalance, 0, ',', '.')" tone="sage" />
        <x-stat-card label="Komisi Diperoleh" :value="'Rp ' . number_format((float) $commissionEarned, 0, ',', '.')" tone="sage" />
        <x-stat-card label="Pencairan Dibayar" :value="'Rp ' . number_format((float) $paidWithdrawals, 0, ',', '.')" tone="amber" />
    </div>

    @if($recentPartners->isNotEmpty())
        <section class="card-surface mt-6 p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pendaftaran Mitra Baru</h2>
                <a href="{{ route('admin.partners.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat Semua →</a>
            </div>
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead><tr><th>Nama Toko</th><th>Pemilik</th><th>WA</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($recentPartners as $p)
                            <tr>
                                <td class="font-bold">{{ $p->store_name }}</td>
                                <td>{{ $p->user->name }}</td>
                                <td>{{ $p->whatsapp }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-muted">{{ $p->created_at->format('d M Y') }}</td>
                                <td>
                                    <div class="flex flex-wrap gap-1.5">
                                        <form method="POST" action="{{ route('admin.partners.approve', $p) }}">
                                            @csrf @method('PUT')
                                            <button type="submit" class="btn-editorial-sm bg-sage text-white hover:opacity-90">✓ Setujui</button>
                                        </form>
                                        <a href="{{ route('admin.partners.index') }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Detail</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($recentOrders->isNotEmpty())
        <section class="card-surface mt-6 p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pesanan Terbaru</h2>
                <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat Semua →</a>
            </div>
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead><tr><th>Order</th><th>Pembeli</th><th>Total</th><th>Status</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @foreach($recentOrders as $o)
                            <tr>
                                <td class="font-bold">#{{ $o->order_number }}</td>
                                <td>{{ $o->user->name ?? 'Guest' }}</td>
                                <td class="font-bold tabular-nums">Rp {{ number_format((float) $o->total_amount, 0, ',', '.') }}</td>
                                <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $o->status }}</span></td>
                                <td class="whitespace-nowrap text-xs text-ink-muted">{{ $o->created_at->format('d M H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($recentTransactions->isNotEmpty())
        <section class="card-surface mt-6 p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Transaksi Terbaru</h2>
                <a href="{{ route('admin.treasury.index') }}" class="text-xs font-bold text-accent hover:underline">Buka Treasury →</a>
            </div>
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead><tr><th>Order</th><th>Pembeli</th><th>Total</th><th>Komisi 5%</th><th>Status</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @foreach($recentTransactions as $o)
                            <tr>
                                <td class="font-bold">#{{ $o->order_number }}</td>
                                <td>{{ $o->user->name ?? 'Guest' }}</td>
                                <td class="tabular-nums">Rp {{ number_format((float) $o->total_amount, 0, ',', '.') }}</td>
                                <td class="font-bold text-sage tabular-nums">Rp {{ number_format((float) $o->total_amount * 0.05, 0, ',', '.') }}</td>
                                <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $o->status }}</span></td>
                                <td class="whitespace-nowrap text-xs text-ink-muted">{{ $o->created_at->format('d M H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($partnerRevenueSummaries->isNotEmpty())
        <section class="card-surface mt-6 p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Monitoring Pendapatan Mitra</h2>
                <a href="{{ route('admin.treasury.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat Semua →</a>
            </div>
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead><tr><th>Mitra</th><th>Total Sales</th><th>Komisi 5%</th><th>Pendapatan Bersih</th><th>Saldo di Admin</th></tr></thead>
                    <tbody>
                        @foreach($partnerRevenueSummaries as $summary)
                            <tr>
                                <td class="font-bold">{{ $summary['partner']->store_name }}</td>
                                <td class="tabular-nums">Rp {{ number_format((float) $summary['grossSales'], 0, ',', '.') }}</td>
                                <td class="tabular-nums">Rp {{ number_format((float) $summary['commission'], 0, ',', '.') }}</td>
                                <td class="font-bold text-sage tabular-nums">Rp {{ number_format((float) $summary['netRevenue'], 0, ',', '.') }}</td>
                                <td class="font-extrabold tabular-nums">Rp {{ number_format((float) $summary['adminHeldBalance'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</x-layouts.dashboard>
