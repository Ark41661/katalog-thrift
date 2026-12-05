<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Pencairan Dana Mitra"
    subtitle="Tinjau, setujui, atau tolak pengajuan pencairan saldo dari mitra."
    active="payouts"
>
    <nav aria-label="Filter status pencairan" class="no-scrollbar mb-6 flex gap-2 overflow-x-auto border-b border-border pb-3">
        @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'paid' => 'Paid', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('admin.payouts.index', ['status' => $key]) }}" class="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 rounded-full px-4 text-sm font-semibold transition-colors {{ $activeStatus === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}">
                <span>{{ $label }}</span>
                @if($key === 'pending' && ($pendingCount ?? 0) > 0)
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $activeStatus === $key ? 'bg-white/20 text-white' : 'bg-accent text-white' }}">{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="table-wrap">
        <table class="table-editorial">
            <thead>
                <tr><th>Kode</th><th>Mitra</th><th>Jumlah</th><th>Biaya Admin (5%)</th><th>Diterima</th><th>Bank</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($payouts as $p)
                    <tr>
                        <td class="font-bold">{{ $p->payout_number }}</td>
                        <td>{{ $p->partner->store_name ?? '—' }}</td>
                        <td class="whitespace-nowrap tabular-nums">Rp {{ number_format((float) $p->amount, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap text-accent tabular-nums">-Rp {{ number_format((float) $p->admin_fee, 0, ',', '.') }}</td>
                        <td class="whitespace-nowrap font-bold text-sage tabular-nums">Rp {{ number_format((float) $p->net_amount, 0, ',', '.') }}</td>
                        <td class="text-xs">
                            <p class="font-semibold">{{ $p->bank_name }}</p>
                            <p class="text-ink-muted">{{ $p->bank_account }} · {{ $p->bank_holder }}</p>
                        </td>
                        <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $p->status }}</span></td>
                        <td class="whitespace-nowrap text-xs text-ink-muted">{{ $p->requested_at?->format('d/m/Y') ?? $p->created_at->format('d/m/Y') }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1.5">
                                <a href="{{ route('admin.payouts.show', $p) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Detail</a>
                                @if($p->status === 'pending')
                                    <form method="POST" action="{{ route('admin.payouts.approve', $p) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" onclick="return confirm('Setujui pencairan ini?')" class="btn-editorial-sm bg-sage text-white">✓ Setujui</button>
                                    </form>
                                    <button type="button" onclick="openReject({{ $p->id }})" class="btn-editorial-sm bg-accent text-white">✕ Tolak</button>
                                @elseif($p->status === 'approved')
                                    <a href="{{ route('admin.payouts.show', $p) }}" class="btn-editorial-sm bg-sage text-white">Mark Paid</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-10 text-center text-sm text-ink-muted">Belum ada permintaan pencairan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $payouts->links() }}

    <div id="reject-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/55 p-4 backdrop-blur-xs">
        <div class="card-surface w-full max-w-md p-6 shadow-2xl">
            <h3 class="text-lg font-extrabold text-ink">Tolak Pencairan</h3>
            <form method="POST" action="" id="reject-form" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <div>
                    <label for="admin-notes" class="label-editorial">Alasan Penolakan</label>
                    <textarea id="admin-notes" name="admin_notes" rows="3" placeholder="Tuliskan alasan penolakan..." class="input-editorial"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary flex-1">Tolak</button>
                    <button type="button" onclick="closeReject()" class="btn-secondary flex-1">Batal</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        const rejectUrlTemplate = @json(route('admin.payouts.reject', ['payout' => '__PAYOUT_ID__']));
        function openReject(id) {
            document.getElementById('reject-form').action = rejectUrlTemplate.replace('__PAYOUT_ID__', id);
            const m = document.getElementById('reject-modal');
            m.classList.remove('hidden'); m.classList.add('flex');
        }
        function closeReject() {
            const m = document.getElementById('reject-modal');
            m.classList.add('hidden'); m.classList.remove('flex');
        }
    </script>
    @endpush
</x-layouts.dashboard>
