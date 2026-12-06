<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Komplain & Retur Pesanan"
    subtitle="Tinjau komplain pembeli terkait kondisi barang thrift, bukti unboxing, dan putuskan refund/penolakan."
    active="disputes"
>
    <nav aria-label="Filter status komplain" class="mb-6 flex gap-2 border-b border-border pb-3">
        @foreach(['open' => 'Terbuka (' . $openCount . ')', 'resolved_refund' => 'Disetujui Refund', 'rejected' => 'Ditolak', 'all' => 'Semua'] as $key => $label)
            <a
                href="{{ route('admin.disputes.index', ['status' => $key]) }}"
                class="inline-flex min-h-[38px] items-center rounded-full px-4 text-xs font-bold transition-colors {{ $activeStatus === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}"
            >
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if($disputes->isEmpty())
        <x-empty-state icon="⚖️" title="Tidak ada komplain" description="Belum ada pengajuan komplain/retur pada filter ini." />
    @else
        <div class="space-y-4">
            @foreach($disputes as $d)
                <article class="card-surface p-5">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-border pb-3">
                        <div>
                            <a href="{{ route('admin.orders.show', $d->order) }}" class="font-mono text-sm font-extrabold text-ink hover:text-accent">
                                #{{ $d->order->order_number }}
                            </a>
                            <p class="text-xs text-ink-muted">
                                Pembeli: <strong>{{ $d->user->name ?? '-' }}</strong> ·
                                Total: <strong>Rp {{ number_format((float) $d->order->total_amount, 0, ',', '.') }}</strong> ·
                                {{ $d->created_at->format('d M Y, H:i') }}
                            </p>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-bold uppercase {{ $d->status === 'open' ? 'bg-amber-100 text-amber-800' : ($d->status === 'resolved_refund' ? 'bg-sage-tint text-sage' : 'bg-accent-tint text-accent') }}">
                            {{ str_replace('_', ' ', $d->status) }}
                        </span>
                    </div>

                    <div class="mt-3 text-xs leading-relaxed">
                        <p class="font-bold text-ink">Alasan: {{ $d->reason }}</p>
                        <p class="mt-1 text-ink-muted">{{ $d->description }}</p>
                        @if($d->evidence_path)
                            <a href="{{ $d->evidence_url }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex font-bold text-cobalt underline">
                                📷 Lihat Foto Bukti →
                            </a>
                        @endif
                    </div>

                    @if($d->status === 'open')
                        <form method="POST" action="{{ route('admin.disputes.resolve', $d) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-border pt-4">
                            @csrf
                            @method('PUT')
                            <div class="min-w-[200px] flex-1">
                                <label class="mb-1 block text-xs font-bold text-ink-muted">Catatan Keputusan Admin</label>
                                <input type="text" name="admin_notes" maxlength="1000" placeholder="Jelaskan alasan persetujuan/penolakan..." class="input-editorial text-xs">
                            </div>
                            <button type="submit" name="decision" value="resolved_refund" class="btn-sage py-2 text-xs">✓ Setujui Refund</button>
                            <button type="submit" name="decision" value="rejected" class="btn-primary py-2 text-xs">✕ Tolak Komplain</button>
                        </form>
                    @elseif($d->admin_notes)
                        <p class="mt-3 rounded-lg bg-canvas p-2.5 text-xs text-ink-muted"><strong>Catatan Admin:</strong> {{ $d->admin_notes }}</p>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="mt-4">{{ $disputes->links() }}</div>
    @endif
</x-layouts.dashboard>
