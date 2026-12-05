<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Pencairan Dana"
    subtitle="Ajukan pencairan saldo pendapatan bersih ke rekening toko Anda."
    active="payouts"
>
    <x-slot:actions>
        @if($availableBalance >= 50000)
            <a href="{{ route('partner.payouts.create') }}" class="btn-sage">+ Ajukan Pencairan</a>
        @endif
    </x-slot:actions>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Pendapatan" :value="'Rp ' . number_format((float) $partner->total_earnings, 0, ',', '.')" />
        <x-stat-card label="Dalam Proses Cair" :value="'Rp ' . number_format((float) $partner->pending_payout, 0, ',', '.')" tone="amber" />
        <x-stat-card label="Saldo Tersedia" :value="'Rp ' . number_format((float) $availableBalance, 0, ',', '.')" tone="sage" hint="Minimum pencairan Rp 50.000" />
    </div>

    <section class="card-surface mt-6 p-5 sm:p-6">
        <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Riwayat Pencairan</h2>
        @if($payouts->isEmpty())
            <p class="py-8 text-center text-sm text-ink-muted">Belum ada permintaan pencairan.</p>
        @else
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead>
                        <tr><th>Kode</th><th>Tanggal</th><th>Jumlah</th><th>Biaya Admin</th><th>Diterima</th><th>Bank</th><th>Status</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($payouts as $p)
                            <tr>
                                <td class="font-bold">{{ $p->payout_number }}</td>
                                <td class="whitespace-nowrap text-xs text-ink-muted">{{ $p->requested_at?->format('d/m/Y') ?? $p->created_at->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap tabular-nums">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap text-accent tabular-nums">-Rp {{ number_format((float) $p->admin_fee, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap font-bold text-sage tabular-nums">Rp {{ number_format((float) $p->net_amount, 0, ',', '.') }}</td>
                                <td class="text-xs text-ink-muted">{{ $p->bank_name }} · {{ $p->bank_account }}</td>
                                <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $p->status }}</span></td>
                                <td><a href="{{ route('partner.payouts.show', $p) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Detail</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{ $payouts->links() }}
        @endif
    </section>
</x-layouts.dashboard>
