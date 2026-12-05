<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Detail Pencairan Dana"
    :subtitle="$payout->payout_number . ' · ' . ($payout->partner->store_name ?? '—')"
    active="payouts"
>
    <x-slot:actions>
        <a href="{{ route('admin.payouts.index') }}" class="btn-secondary">← Daftar Pencairan</a>
    </x-slot:actions>

    <div class="max-w-xl space-y-6">
        <section class="card-surface divide-y divide-border p-5 sm:p-6">
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Kode</span><span class="font-extrabold">{{ $payout->payout_number }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Mitra</span><span class="font-bold">{{ $payout->partner->store_name ?? '—' }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Status</span><span class="rounded-full bg-surface-muted px-3 py-0.5 text-xs font-bold uppercase">{{ $payout->status }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Jumlah Diajukan</span><span class="text-base font-bold tabular-nums">Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Biaya Admin (5%)</span><span class="font-bold text-accent tabular-nums">-Rp {{ number_format((float) $payout->admin_fee, 0, ',', '.') }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Diterima Bersih</span><span class="text-lg font-extrabold text-sage tabular-nums">Rp {{ number_format((float) $payout->net_amount, 0, ',', '.') }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Bank</span><span class="font-bold">{{ $payout->bank_name }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">No. Rekening</span><span class="font-bold tabular-nums">{{ $payout->bank_account }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Atas Nama</span><span class="font-bold">{{ $payout->bank_holder }}</span></div>
            <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Tanggal Pengajuan</span><span class="font-medium">{{ $payout->requested_at?->format('d/m/Y H:i') ?? $payout->created_at->format('d/m/Y H:i') }}</span></div>
            @if($payout->approved_at)
                <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Disetujui Pada</span><span class="font-medium">{{ $payout->approved_at->format('d/m/Y H:i') }}</span></div>
            @endif
            @if($payout->paid_at)
                <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Dibayar Pada</span><span class="font-semibold text-sage">{{ $payout->paid_at->format('d/m/Y H:i') }}</span></div>
            @endif
            @if($payout->transfer_proof_path)
                <div class="flex justify-between py-3 text-sm"><span class="text-ink-muted">Bukti Transfer</span><a href="{{ asset('storage/' . $payout->transfer_proof_path) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-cobalt hover:underline">Lihat Bukti ↗</a></div>
            @endif
            @if($payout->notes)
                <div class="py-3 text-sm"><p class="text-xs font-semibold text-ink-muted uppercase">Catatan Mitra</p><p class="mt-1">{{ $payout->notes }}</p></div>
            @endif
            @if($payout->admin_notes)
                <div class="py-3 text-sm"><p class="text-xs font-semibold text-ink-muted uppercase">Catatan Admin</p><p class="mt-1">{{ $payout->admin_notes }}</p></div>
            @endif
        </section>

        @if($payout->status === 'pending')
            <div class="flex flex-wrap gap-3">
                <form method="POST" action="{{ route('admin.payouts.approve', $payout) }}">
                    @csrf @method('PUT')
                    <button type="submit" onclick="return confirm('Setujui pencairan ini?')" class="btn-sage px-6">✓ Setujui Pencairan</button>
                </form>
                <form method="POST" action="{{ route('admin.payouts.reject', $payout) }}">
                    @csrf @method('PUT')
                    <input type="hidden" name="admin_notes" value="Ditolak oleh admin.">
                    <button type="submit" onclick="return confirm('Tolak pencairan ini?')" class="btn-primary px-6">✕ Tolak</button>
                </form>
            </div>
        @endif

        @if($payout->status === 'approved')
            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Unggah Bukti Transfer & Tandai Dibayar</h2>
                <form method="POST" action="{{ route('admin.payouts.mark-paid', $payout) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf @method('PUT')
                    <div>
                        <label for="transfer_proof" class="label-editorial">Bukti Transfer (JPG/PNG/PDF, maks 5MB) *</label>
                        <input id="transfer_proof" type="file" name="transfer_proof" accept=".jpg,.jpeg,.png,.pdf" required class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    </div>
                    <div>
                        <label for="mark-paid-notes" class="label-editorial">Catatan Admin (opsional)</label>
                        <textarea id="mark-paid-notes" name="admin_notes" rows="3" class="input-editorial">{{ $payout->admin_notes }}</textarea>
                    </div>
                    <button type="submit" class="btn-sage w-full">Tandai Sudah Dibayar (Mark as Paid)</button>
                </form>
            </section>
        @endif
    </div>
</x-layouts.dashboard>
