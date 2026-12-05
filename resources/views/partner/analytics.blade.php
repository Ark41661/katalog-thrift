@php
    $monthlyPoints = $monthlySales->map(fn($m) => [
        'label' => \Carbon\Carbon::createFromFormat('Y-m', $m->month)->format('M y'),
        'value' => (float) $m->sales,
    ]);
    $totalReviews = array_sum($reviewStats->toArray());
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    :brand-role="'Portal Mitra · ' . $tierName"
    title="Analitik & Konversi"
    subtitle="Data kinerja toko, corong konversi, dan tren penjualan bulanan."
    active="analytics"
>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <x-stat-card label="Total Dilihat" :value="number_format((int) $totalViews)" />
        <x-stat-card label="Klik WhatsApp" :value="number_format((int) $totalWaClicks)" tone="sage" />
        <x-stat-card label="Wishlist" :value="$wishlistCount" tone="accent" />
        <x-stat-card label="Pengikut" :value="$followerCount" tone="amber" />
        <x-stat-card label="Rating Toko" :value="number_format((float) $avgRating, 1) . ' ★'" tone="cobalt" />
    </div>

    {{-- CONVERSION FUNNEL --}}
    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Corong Konversi</h2>
        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl border border-border bg-canvas p-4 text-center">
                <p class="text-2xl font-extrabold text-ink tabular-nums">{{ number_format((int) $totalViews) }}</p>
                <p class="mt-1 text-xs font-semibold text-ink-muted">Dilihat</p>
            </div>
            <div class="rounded-xl border border-border bg-canvas p-4 text-center">
                <p class="text-2xl font-extrabold text-ink tabular-nums">{{ number_format((int) $totalWaClicks) }}</p>
                <p class="mt-1 text-xs font-semibold text-ink-muted">Klik WhatsApp</p>
                <span class="mt-2 inline-block rounded-full bg-amber-tint px-2.5 py-0.5 text-xs font-bold text-amber tabular-nums">{{ $viewToWaRate }}%</span>
            </div>
            <div class="rounded-xl border border-border bg-canvas p-4 text-center">
                <p class="text-2xl font-extrabold text-ink tabular-nums">{{ number_format((int) $totalOrders) }}</p>
                <p class="mt-1 text-xs font-semibold text-ink-muted">Pesanan</p>
                <span class="mt-2 inline-block rounded-full bg-cobalt-tint px-2.5 py-0.5 text-xs font-bold text-cobalt tabular-nums">{{ $waToOrderRate }}%</span>
            </div>
            <div class="rounded-xl border border-border bg-canvas p-4 text-center">
                <p class="text-2xl font-extrabold text-sage tabular-nums">{{ number_format((int) $completedOrders) }}</p>
                <p class="mt-1 text-xs font-semibold text-ink-muted">Selesai</p>
            </div>
        </div>
        <p class="mt-3 text-xs text-ink-muted">
            Konversi lihat ke pesan: <strong class="text-ink">{{ $viewToOrderRate }}%</strong> · Komisi platform: <strong class="text-ink">{{ $commissionRate }}%</strong> · Tier Toko: <strong class="text-ink">{{ $tierBadge }} {{ $tierName }}</strong>
        </p>
    </section>

    {{-- MONTHLY TREND CHART + FINANCIAL SUMMARY --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Grafik Penjualan Bulanan (6 Bulan)</h2>
            <x-bar-chart
                :items="$monthlyPoints"
                value-prefix="Rp "
                bar-color="bg-sage"
                empty-text="Belum ada data penjualan bulanan."
            />
            @if($monthlySales->isNotEmpty())
                <div class="table-wrap mt-5">
                    <table class="table-editorial">
                        <thead>
                            <tr><th>Bulan</th><th>Pesanan</th><th>Penjualan</th><th>Bersih</th></tr>
                        </thead>
                        <tbody>
                            @foreach($monthlySales as $m)
                                <tr>
                                    <td>{{ \Carbon\Carbon::createFromFormat('Y-m', $m->month)->format('M Y') }}</td>
                                    <td class="tabular-nums">{{ $m->orders }}</td>
                                    <td class="tabular-nums">Rp {{ number_format((float) $m->sales, 0, ',', '.') }}</td>
                                    <td class="font-bold text-sage tabular-nums">Rp {{ number_format((float) $m->earnings, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="space-y-6">
            <section class="card-surface p-5 sm:p-6">
                <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Ringkasan Keuangan</h2>
                <dl class="divide-y divide-border text-sm">
                    <div class="flex justify-between py-2.5"><dt class="text-ink-muted">Penjualan Kotor</dt><dd class="font-bold tabular-nums">Rp {{ number_format((float) $grossSales, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-ink-muted">Total Komisi</dt><dd class="font-bold tabular-nums">Rp {{ number_format((float) $totalCommission, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-ink-muted">Pendapatan Bersih</dt><dd class="font-extrabold text-sage tabular-nums">Rp {{ number_format((float) $netEarnings, 0, ',', '.') }}</dd></div>
                    <div class="flex justify-between py-2.5"><dt class="text-ink-muted">Total Pesanan</dt><dd class="font-bold tabular-nums">{{ $totalOrders }}</dd></div>
                </dl>
            </section>

            <section class="card-surface p-5 sm:p-6">
                <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Distribusi Rating</h2>
                <div class="space-y-2.5">
                    @for($i = 5; $i >= 1; $i--)
                        @php
                            $count = $reviewStats[$i] ?? 0;
                            $pct = $totalReviews > 0 ? round(($count / $totalReviews) * 100) : 0;
                        @endphp
                        <div class="flex items-center gap-3 text-xs">
                            <span class="w-8 font-bold text-ink tabular-nums">{{ $i }}★</span>
                            <div class="h-2.5 flex-1 overflow-hidden rounded-full bg-surface-muted">
                                <div class="h-full rounded-full bg-amber" style="width: {{ $pct }}%;"></div>
                            </div>
                            <span class="w-10 text-right font-semibold text-ink-muted tabular-nums">{{ $count }}</span>
                        </div>
                    @endfor
                </div>
            </section>
        </div>
    </div>

    {{-- TOP PRODUCTS --}}
    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Produk Terpopuler</h2>
        @if($topProducts->isEmpty())
            <p class="py-6 text-center text-sm text-ink-muted">Belum ada data produk.</p>
        @else
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead>
                        <tr><th>Nama Produk</th><th>Dilihat</th><th>Klik WA</th><th>Harga</th></tr>
                    </thead>
                    <tbody>
                        @foreach($topProducts as $p)
                            <tr>
                                <td class="font-bold">{{ $p->name }}</td>
                                <td class="tabular-nums">{{ number_format((int) $p->total_views) }}</td>
                                <td class="tabular-nums">{{ number_format((int) $p->total_wa_clicks) }}</td>
                                <td class="font-bold text-accent tabular-nums">Rp {{ number_format((float) $p->price, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.dashboard>
