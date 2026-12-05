@php
    $salesChartPoints = $chartData->map(fn($d) => [
        'label' => \Carbon\Carbon::parse($d->date)->format('d/m'),
        'value' => (float) $d->sales,
    ]);
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Dashboard Mitra"
    subtitle="Ringkasan performa toko, stok produk, dan penjualan 30 hari terakhir."
    active="dashboard"
>
    <x-slot:actions>
        <a href="{{ route('partner.products.create') }}" class="btn-primary">+ Tambah Produk</a>
        <a href="{{ route('partners.show', $partner->store_slug) }}" target="_blank" rel="noopener noreferrer" class="btn-secondary">Lihat Toko ↗</a>
    </x-slot:actions>

    {{-- KPI STATS --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="Produk Aktif" :value="$activeProducts" :hint="'Dari total ' . $totalProducts . ' produk · ' . $soldProducts . ' terjual'" />
        <x-stat-card label="Pesanan Berjalan" :value="$pendingOrders" tone="cobalt" :hint="'Total selesai/diproses: ' . $totalOrders" />
        <x-stat-card label="Penjualan 7 Hari" :value="'Rp ' . number_format((float) $weeklySales, 0, ',', '.')" tone="sage" :hint="'Rating toko: ' . number_format((float) $avgRating, 1) . ' ★ (' . $reviewCount . ')'" />
        <x-stat-card label="Saldo Tersedia" :value="'Rp ' . number_format((float) $availableBalance, 0, ',', '.')" tone="amber" :hint="'Komisi platform ' . $commissionRate . '%'" />
    </div>

    @if($lowStockCount > 0)
        <div role="status" class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber/30 bg-amber-tint/70 px-4 py-3 text-sm text-amber">
            <span><strong>{{ $lowStockCount }} produk</strong> memiliki stok menipis (≤ 3 pcs). Segera perbarui stok agar tidak kehabisan.</span>
            <a href="{{ route('partner.products.index') }}" class="font-bold underline">Cek Produk →</a>
        </div>
    @endif

    {{-- FINANCIAL & SALES CHART --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Ringkasan Keuangan</h2>
            <dl class="mt-4 divide-y divide-border text-sm">
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-ink-muted">Total Penjualan (Kotor)</dt>
                    <dd class="font-bold text-ink tabular-nums">Rp {{ number_format((float) $grossSales, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-ink-muted">Pendapatan Bersih</dt>
                    <dd class="font-extrabold text-sage tabular-nums">Rp {{ number_format((float) $netEarnings, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-ink-muted">Total Pesanan</dt>
                    <dd class="font-bold text-ink tabular-nums">{{ number_format((int) $totalOrders) }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-ink-muted">Total Dilihat</dt>
                    <dd class="font-bold text-ink tabular-nums">{{ number_format((int) $totalViews) }}</dd>
                </div>
                <div class="flex items-center justify-between py-2.5">
                    <dt class="text-ink-muted">Klik WhatsApp</dt>
                    <dd class="font-bold text-ink tabular-nums">{{ number_format((int) $totalWaClicks) }}</dd>
                </div>
            </dl>
            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ route('partner.sales.index') }}" class="btn-secondary">Laporan Penjualan</a>
                <a href="{{ route('partner.payouts.index') }}" class="btn-charcoal">Ajukan Pencairan</a>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Tren Penjualan (30 Hari)</h2>
                <a href="{{ route('partner.analytics') }}" class="text-xs font-bold text-accent hover:underline">Detail Analitik →</a>
            </div>
            <x-bar-chart
                :items="$salesChartPoints"
                value-prefix="Rp "
                bar-color="bg-accent"
                empty-text="Belum ada transaksi penjualan dalam 30 hari terakhir."
            />
        </section>
    </div>

    {{-- RECENT ORDERS & QUICK ACTIONS --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card-surface p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pesanan Terbaru</h2>
                <a href="{{ route('partner.orders.index') }}" class="text-xs font-bold text-accent hover:underline">Lihat semua →</a>
            </div>
            @if($recentOrders->isEmpty())
                <p class="py-6 text-center text-sm text-ink-muted">Belum ada pesanan masuk.</p>
            @else
                <div class="divide-y divide-border">
                    @foreach($recentOrders as $o)
                        <div class="flex items-center justify-between gap-3 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-bold text-ink">#{{ $o->order_number }}</p>
                                <p class="truncate text-xs text-ink-muted">{{ $o->user->name ?? 'Guest' }} · {{ $o->created_at->diffForHumans() }}</p>
                            </div>
                            <span class="shrink-0 rounded-full bg-surface-muted px-2.5 py-1 text-xs font-bold text-ink uppercase">{{ $o->status }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Akses Cepat</h2>
            <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('partner.products.create') }}" class="btn-secondary justify-start text-xs">+ Tambah Produk</a>
                <a href="{{ route('partner.orders.index') }}" class="btn-secondary justify-start text-xs">Kelola Pesanan</a>
                <a href="{{ route('partner.sales.index') }}" class="btn-secondary justify-start text-xs">Laporan Penjualan</a>
                <a href="{{ route('partner.payouts.index') }}" class="btn-secondary justify-start text-xs">Pencairan Dana</a>
                <a href="{{ route('partner.analytics') }}" class="btn-secondary justify-start text-xs">Analitik Toko</a>
                <a href="{{ route('partner.questions.index') }}" class="btn-secondary justify-start text-xs">Pertanyaan Produk</a>
                <a href="{{ route('partner.chat.index') }}" class="btn-secondary justify-start text-xs">Chat Pelanggan</a>
                <a href="{{ route('partner.profile') }}" class="btn-secondary justify-start text-xs">Profil Toko</a>
            </div>
        </section>
    </div>
</x-layouts.dashboard>
