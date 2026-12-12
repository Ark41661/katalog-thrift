@php
    $monthlyPoints = $monthlySales->map(fn($m) => [
        'label' => \Carbon\Carbon::createFromFormat('Y-m', $m->month)->format('M y'),
        'value' => (float) $m->sales,
    ]);
    $categoryPoints = collect($salesByCategory ?? [])->map(fn($c) => [
        'label' => $c['label'],
        'value' => (float) $c['total_sales'],
    ]);
    $dailyPoints = collect($dailyTrend ?? [])->map(fn($d) => [
        'label' => \Carbon\Carbon::parse($d['date'])->format('d M'),
        'value' => (float) $d['total_sales'],
    ]);
    $totalReviews = array_sum($reviewStats->toArray());
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    :brand-role="'Portal Mitra · ' . $tierName"
    title="Analitik & Konversi"
    subtitle="Data kinerja toko, 5 insight transaksi UMKM, ekspor CSV, dan analisa bisnis AI."
    active="analytics"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('partner.analytics.export-csv') }}" class="btn-secondary text-xs">Unduh CSV Transaksi</a>
            <button type="button" id="partner-ai-insight-btn" onclick="runPartnerAiInsight()" class="btn-primary text-xs">
                Analisa Insight Bisnis AI
            </button>
        </div>
    </x-slot:actions>

    {{-- AI BUSINESS INSIGHT RESULT BOX --}}
    <section id="partner-ai-insight-box" class="card-surface mb-6 hidden border-l-4 border-l-accent p-5"></section>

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

    {{-- 5 INSIGHT TRANSAKSI UMKM (MINGGU 3 & 5) --}}
    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">1. Total Penjualan per Kategori</h2>
            <x-bar-chart
                :items="$categoryPoints"
                value-prefix="Rp "
                bar-color="bg-accent"
                empty-text="Belum ada transaksi berbayar per kategori."
            />
            @if(!empty($salesByCategory) && count($salesByCategory) > 0)
                <div class="table-wrap mt-4">
                    <table class="table-editorial">
                        <thead>
                            <tr><th>Kategori</th><th>Unit</th><th>Total Penjualan</th></tr>
                        </thead>
                        <tbody>
                            @foreach($salesByCategory as $cat)
                                <tr>
                                    <td class="font-bold">{{ $cat['label'] }}</td>
                                    <td class="tabular-nums">{{ $cat['total_qty'] }}</td>
                                    <td class="font-bold text-ink tabular-nums">Rp {{ number_format((float) $cat['total_sales'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">2. Tren Penjualan Harian</h2>
            <x-bar-chart
                :items="$dailyPoints"
                value-prefix="Rp "
                bar-color="bg-cobalt"
                empty-text="Belum ada tren penjualan harian."
            />
            @if(!empty($dailyTrend) && count($dailyTrend) > 0)
                <div class="table-wrap mt-4">
                    <table class="table-editorial">
                        <thead>
                            <tr><th>Tanggal</th><th>Pesanan</th><th>Total Harian</th></tr>
                        </thead>
                        <tbody>
                            @foreach($dailyTrend->take(10) as $day)
                                <tr>
                                    <td class="tabular-nums">{{ \Carbon\Carbon::parse($day['date'])->format('d M Y') }}</td>
                                    <td class="tabular-nums">{{ $day['total_orders'] }}</td>
                                    <td class="font-bold text-sage tabular-nums">Rp {{ number_format((float) $day['total_sales'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">3. Top 5 Produk Terlaris (Unit)</h2>
            @if(empty($topProductsByQty) || count($topProductsByQty) === 0)
                <p class="py-4 text-xs text-ink-muted">Belum ada data penjualan produk.</p>
            @else
                <div class="table-wrap">
                    <table class="table-editorial">
                        <thead><tr><th>Produk</th><th>Terjual</th></tr></thead>
                        <tbody>
                            @foreach($topProductsByQty as $item)
                                <tr>
                                    <td class="font-bold">{{ $item['name'] }}</td>
                                    <td class="font-extrabold text-accent tabular-nums">{{ $item['total_qty'] }}x</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">4. Top 5 Nilai Penjualan Tertinggi</h2>
            @if(empty($topProductsByValue) || count($topProductsByValue) === 0)
                <p class="py-4 text-xs text-ink-muted">Belum ada data nilai penjualan.</p>
            @else
                <div class="table-wrap">
                    <table class="table-editorial">
                        <thead><tr><th>Produk</th><th>Total Nilai</th></tr></thead>
                        <tbody>
                            @foreach($topProductsByValue as $item)
                                <tr>
                                    <td class="font-bold">{{ $item['name'] }}</td>
                                    <td class="whitespace-nowrap font-extrabold text-sage tabular-nums">Rp {{ number_format((float) $item['total_sales'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">5. Pelanggan Paling Aktif</h2>
            @if(empty($topCustomers) || count($topCustomers) === 0)
                <p class="py-4 text-xs text-ink-muted">Belum ada data pelanggan aktif.</p>
            @else
                <div class="table-wrap">
                    <table class="table-editorial">
                        <thead><tr><th>Pelanggan</th><th>Order</th><th>Total</th></tr></thead>
                        <tbody>
                            @foreach($topCustomers as $cust)
                                <tr>
                                    <td class="font-bold">{{ $cust['name'] }}</td>
                                    <td class="tabular-nums">{{ $cust['transactions'] }}x</td>
                                    <td class="whitespace-nowrap font-bold text-ink tabular-nums">Rp {{ number_format((float) $cust['total_spent'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    {{-- TOP PRODUCTS --}}
    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Produk Terpopuler (Berdasarkan Dilihat)</h2>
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

    @push('scripts')
    <script>
        async function runPartnerAiInsight() {
            const btn = document.getElementById('partner-ai-insight-btn');
            const box = document.getElementById('partner-ai-insight-box');
            btn.disabled = true;
            btn.textContent = 'Menganalisa data...';
            box.classList.remove('hidden');
            box.innerHTML = '<p class="text-xs font-semibold text-ink-muted">AI sedang membaca 5 metrik transaksi tokomu...</p>';

            try {
                const res = await fetch('{{ route("partner.analytics.ai-insight") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                });
                const json = await res.json();
                if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menganalisa data.');

                const d = json.data;
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                const badge = d.engine === 'gemini' ? 'Gemini Business AI' : 'Smart UMKM Insight';
                const recs = (d.recommendations || []).map(r => `<li class="text-xs leading-relaxed text-ink">${esc(r)}</li>`).join('');

                box.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full bg-accent-tint px-2.5 py-0.5 text-[10px] font-extrabold tracking-widest text-accent uppercase">${esc(badge)}</span>
                        <span class="text-xs font-bold text-sage">${esc(d.highlight_metric)}</span>
                    </div>
                    <p class="mt-2.5 text-sm leading-relaxed text-ink">${esc(d.summary)}</p>
                    <p class="mt-3 text-[11px] font-extrabold tracking-wider text-ink-muted uppercase">Rekomendasi Aksi UMKM:</p>
                    <ul class="mt-1.5 list-disc space-y-1 pl-5">${recs}</ul>
                `;
            } catch (err) {
                box.innerHTML = `<p class="text-xs font-semibold text-accent">${err.message || 'Gagal memuat analisa AI.'}</p>`;
            } finally {
                btn.disabled = false;
                btn.textContent = 'Analisa Insight Bisnis AI';
            }
        }
    </script>
    @endpush
</x-layouts.dashboard>
