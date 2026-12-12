<x-layouts.dashboard
    role="admin"
    title="Laporan Penjualan"
    subtitle="Rekap transaksi platform, 5 insight manajemen, ekspor CSV, dan analisa bisnis AI."
    active="sales"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.sales.export-csv', request()->only(['date_from', 'date_to', 'status'])) }}" class="btn-secondary text-xs">
                Unduh CSV
            </a>
            <button type="button" id="admin-ai-insight-btn" onclick="runAdminSalesInsight()" class="btn-primary text-xs">
                Analisa Insight Bisnis AI
            </button>
        </div>
    </x-slot:actions>

    <section id="admin-ai-insight-box" class="card-surface mb-6 hidden border-l-4 border-l-accent p-5"></section>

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
                @foreach(['pending', 'paid', 'processed', 'shipped', 'delivered', 'cancelled', 'refunded'] as $st)
                    <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-charcoal">Filter</button>
        <a href="{{ route('admin.sales.report') }}" class="btn-secondary">Reset</a>
    </form>

    {{-- 5 INSIGHT MANAJEMEN PLATFORM --}}
    <div class="mt-6 grid gap-4 lg:grid-cols-3">
        <section class="card-surface p-5">
            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Penjualan per Kategori</h2>
            @forelse($salesByCategory ?? [] as $cat)
                <div class="flex items-center justify-between border-b border-border py-2 text-xs last:border-b-0">
                    <span class="font-bold text-ink">{{ $cat['label'] }} <span class="font-normal text-ink-muted">({{ $cat['total_qty'] }} unit)</span></span>
                    <span class="font-bold text-ink tabular-nums">Rp {{ number_format((float) $cat['total_sales'], 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-xs text-ink-muted">Belum ada data kategori.</p>
            @endforelse
        </section>

        <section class="card-surface p-5">
            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Top 5 Produk Nilai Tertinggi</h2>
            @forelse($topProductsByValue ?? [] as $item)
                <div class="flex items-center justify-between gap-2 border-b border-border py-2 text-xs last:border-b-0">
                    <span class="truncate font-bold text-ink">{{ $item['name'] }} <span class="font-normal text-ink-muted">({{ $item['total_qty'] }}x)</span></span>
                    <span class="shrink-0 font-bold text-sage tabular-nums">Rp {{ number_format((float) $item['total_sales'], 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-xs text-ink-muted">Belum ada data produk.</p>
            @endforelse
        </section>

        <section class="card-surface p-5">
            <h2 class="mb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pelanggan Paling Aktif</h2>
            @forelse($topCustomers ?? [] as $cust)
                <div class="flex items-center justify-between gap-2 border-b border-border py-2 text-xs last:border-b-0">
                    <span class="truncate font-bold text-ink">{{ $cust['name'] }} <span class="font-normal text-ink-muted">({{ $cust['transactions'] }} order)</span></span>
                    <span class="shrink-0 font-bold text-accent tabular-nums">Rp {{ number_format((float) $cust['total_spent'], 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-xs text-ink-muted">Belum ada data pelanggan.</p>
            @endforelse
        </section>
    </div>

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

    @push('scripts')
    <script>
        async function runAdminSalesInsight() {
            const btn = document.getElementById('admin-ai-insight-btn');
            const box = document.getElementById('admin-ai-insight-box');
            btn.disabled = true;
            btn.textContent = 'Menganalisa...';
            box.classList.remove('hidden');
            box.innerHTML = '<p class="text-xs font-semibold text-ink-muted">AI sedang menganalisa 5 metrik penjualan platform ThriftHub...</p>';

            try {
                const res = await fetch('{{ route("admin.sales.ai-insight") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        date_from: document.getElementById('sr-from')?.value || null,
                        date_to: document.getElementById('sr-to')?.value || null,
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menganalisa data.');

                const d = json.data;
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                const badge = d.engine === 'gemini' ? 'Gemini Business AI' : 'Smart Platform Insight';
                const recs = (d.recommendations || []).map(r => `<li class="text-xs leading-relaxed text-ink">${esc(r)}</li>`).join('');

                box.innerHTML = `
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="rounded-full bg-accent-tint px-2.5 py-0.5 text-[10px] font-extrabold tracking-widest text-accent uppercase">${esc(badge)}</span>
                        <span class="text-xs font-bold text-sage">${esc(d.highlight_metric)}</span>
                    </div>
                    <p class="mt-2.5 text-sm leading-relaxed text-ink">${esc(d.summary)}</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">${recs}</ul>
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
