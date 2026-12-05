<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Detail Pencairan Dana"
    :subtitle="$payout->payout_number"
    active="payouts"
>
    <x-slot:actions>
        <a href="{{ route('partner.payouts.index') }}" class="btn-secondary">← Riwayat Pencairan</a>
    </x-slot:actions>

    <div class="max-w-xl">
        <div class="card-surface divide-y divide-border p-5 sm:p-6">
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">Kode Pencairan</span>
                <span class="font-extrabold text-ink">{{ $payout->payout_number }}</span>
            </div>
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">Status</span>
                <span class="rounded-full bg-surface-muted px-3 py-1 text-xs font-bold text-ink uppercase">{{ $payout->status }}</span>
            </div>
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">Jumlah Diajukan</span>
                <span class="text-base font-bold text-ink tabular-nums">Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}</span>
            </div>
            @if($payout->admin_fee > 0)
                <div class="flex items-center justify-between py-3 text-sm">
                    <span class="text-ink-muted">Biaya Admin Platform (5%)</span>
                    <span class="font-bold text-accent tabular-nums">-Rp {{ number_format((float) $payout->admin_fee, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between py-3 text-sm">
                    <span class="text-ink-muted">Diterima Bersih</span>
                    <span class="text-lg font-extrabold text-sage tabular-nums">Rp {{ number_format((float) $payout->net_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">Bank Tujuan</span>
                <span class="font-bold text-ink">{{ $payout->bank_name }}</span>
            </div>
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">No. Rekening</span>
                <span class="font-bold text-ink tabular-nums">{{ $payout->bank_account }}</span>
            </div>
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">Atas Nama</span>
                <span class="font-bold text-ink">{{ $payout->bank_holder }}</span>
            </div>
            <div class="flex items-center justify-between py-3 text-sm">
                <span class="text-ink-muted">Tanggal Pengajuan</span>
                <span class="font-semibold text-ink">{{ $payout->requested_at?->format('d/m/Y H:i') ?? $payout->created_at->format('d/m/Y H:i') }}</span>
            </div>
            @if($payout->approved_at)
                <div class="flex items-center justify-between py-3 text-sm">
                    <span class="text-ink-muted">Disetujui Pada</span>
                    <span class="font-semibold text-ink">{{ $payout->approved_at->format('d/m/Y H:i') }}</span>
                </div>
            @endif
            @if($payout->paid_at)
                <div class="flex items-center justify-between py-3 text-sm">
                    <span class="text-ink-muted">Dibayar Pada</span>
                    <span class="font-semibold text-sage">{{ $payout->paid_at->format('d/m/Y H:i') }}</span>
                </div>
            @endif
            @if($payout->transfer_proof_path)
                <div class="flex items-center justify-between py-3 text-sm">
                    <span class="text-ink-muted">Bukti Transfer</span>
                    <a href="{{ \Illuminate\Support\Facades\Storage::url($payout->transfer_proof_path) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-cobalt hover:underline">Lihat Bukti Transfer ↗</a>
                </div>
            @endif
            @if($payout->notes)
                <div class="py-3 text-sm">
                    <p class="text-xs font-semibold text-ink-muted uppercase">Catatan Mitra</p>
                    <p class="mt-1 text-ink">{{ $payout->notes }}</p>
                </div>
            @endif
            @if($payout->admin_notes)
                <div class="py-3 text-sm">
                    <p class="text-xs font-semibold text-ink-muted uppercase">Catatan Admin</p>
                    <p class="mt-1 text-ink">{{ $payout->admin_notes }}</p>
                </div>
            @endif
        </div>
    </div>
</x-layouts.dashboard>
