<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Ajukan Pencairan Dana"
    :subtitle="'Saldo tersedia saat ini: Rp ' . number_format((float) $availableBalance, 0, ',', '.')"
    active="payouts"
>
    <x-slot:actions>
        <a href="{{ route('partner.payouts.index') }}" class="btn-secondary">← Kembali</a>
    </x-slot:actions>

    <div class="max-w-xl">
        <div class="card-surface p-5 sm:p-6">
            <form method="POST" action="{{ route('partner.payouts.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="payout_amount" class="label-editorial">Jumlah Pencairan (Rp) *</label>
                    <input
                        type="number"
                        name="amount"
                        id="payout_amount"
                        min="50000"
                        max="{{ $availableBalance }}"
                        step="1000"
                        required
                        value="{{ old('amount') }}"
                        placeholder="Min. Rp 50.000"
                        oninput="calcFee(this.value)"
                        class="input-editorial tabular-nums"
                    >
                    <p class="mt-1 text-xs text-ink-muted tabular-nums">
                        Minimum Rp 50.000 · Maksimal Rp {{ number_format((float) $availableBalance, 0, ',', '.') }} · Kelipatan Rp 1.000
                    </p>
                    <div id="fee-info" class="mt-2 hidden rounded-lg border border-border bg-canvas p-3 text-xs text-ink-muted"></div>
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="bank_name" class="label-editorial">Nama Bank *</label>
                        <a href="{{ route('partner.profile') }}" class="text-[11px] font-semibold text-accent hover:underline">Ubah rekening default →</a>
                    </div>
                    <input id="bank_name" type="text" name="bank_name" required value="{{ old('bank_name', $partner->bank_name) }}" placeholder="BCA / Mandiri / BRI / BNI / dll" class="input-editorial">
                </div>

                <div>
                    <label for="bank_account" class="label-editorial">Nomor Rekening *</label>
                    <input id="bank_account" type="text" name="bank_account" required value="{{ old('bank_account', $partner->bank_account) }}" placeholder="1234567890" class="input-editorial tabular-nums">
                </div>

                <div>
                    <label for="bank_holder" class="label-editorial">Nama Pemilik Rekening *</label>
                    <input id="bank_holder" type="text" name="bank_holder" required value="{{ old('bank_holder', $partner->bank_holder) }}" placeholder="Nama sesuai buku tabungan" class="input-editorial">
                </div>

                <div>
                    <label for="payout_notes" class="label-editorial">Catatan (opsional)</label>
                    <textarea id="payout_notes" name="notes" rows="3" placeholder="Catatan tambahan untuk admin..." class="input-editorial">{{ old('notes') }}</textarea>
                </div>

                <div class="flex flex-wrap gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1">Ajukan Pencairan →</button>
                    <a href="{{ route('partner.payouts.index') }}" class="btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        function calcFee(val) {
            const amount = parseFloat(val) || 0;
            const el = document.getElementById('fee-info');
            if (amount > 0) {
                const fee = Math.round(amount * 0.05);
                const net = amount - fee;
                el.innerHTML = 'Biaya admin platform (5%): <strong class="text-accent">Rp ' + fee.toLocaleString('id-ID') + '</strong><br>Dana bersih yang ditransfer: <strong class="text-sage">Rp ' + net.toLocaleString('id-ID') + '</strong>';
                el.classList.remove('hidden');
            } else {
                el.classList.add('hidden');
                el.innerHTML = '';
            }
        }
    </script>
    @endpush
</x-layouts.dashboard>
