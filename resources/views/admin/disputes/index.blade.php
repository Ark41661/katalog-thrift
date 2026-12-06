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
                        <div class="mt-4 border-t border-border pt-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <button
                                    type="button"
                                    onclick="triageDisputeWithAi({{ $d->id }}, '{{ route('admin.disputes.ai-triage', $d) }}')"
                                    class="btn-editorial-sm border border-border-strong bg-canvas text-ink hover:bg-surface-muted"
                                >
                                    Analisa Prioritas AI
                                </button>
                            </div>
                            <div id="ai-dispute-box-{{ $d->id }}" class="mt-2.5 hidden rounded-lg border border-border bg-canvas p-3 text-xs"></div>
                        </div>

                        <form method="POST" action="{{ route('admin.disputes.resolve', $d) }}" class="mt-3 flex flex-wrap items-end gap-3">
                            @csrf
                            @method('PUT')
                            <div class="min-w-[200px] flex-1">
                                <label class="mb-1 block text-xs font-bold text-ink-muted">Catatan Keputusan Admin</label>
                                <input id="dispute-note-{{ $d->id }}" type="text" name="admin_notes" maxlength="1000" placeholder="Jelaskan alasan persetujuan/penolakan..." class="input-editorial text-xs">
                            </div>
                            <button type="submit" name="decision" value="resolved_refund" class="btn-sage py-2 text-xs">Setujui Refund</button>
                            <button type="submit" name="decision" value="rejected" class="btn-primary py-2 text-xs">Tolak Komplain</button>
                        </form>
                    @elseif($d->admin_notes)
                        <p class="mt-3 rounded-lg bg-canvas p-2.5 text-xs text-ink-muted"><strong>Catatan Admin:</strong> {{ $d->admin_notes }}</p>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="mt-4">{{ $disputes->links() }}</div>
    @endif

    @push('scripts')
        <script>
            async function triageDisputeWithAi(id, url) {
                const box = document.getElementById('ai-dispute-box-' + id);
                if (!box) return;
                box.classList.remove('hidden');
                box.innerHTML = '<p class="text-ink-muted">AI sedang menganalisa tingkat prioritas dan risiko komplain...</p>';

                try {
                    const res = await fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        },
                    });
                    const json = await res.json();
                    if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal menganalisa komplain.');

                    const d = json.data;
                    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
                    const prioCls = d.tone === 'warning' ? 'bg-accent text-white' : (d.tone === 'info' ? 'bg-charcoal text-white' : 'bg-sage text-white');
                    const noteSafe = JSON.stringify(d.note_template || '');

                    box.innerHTML = `
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold uppercase ${prioCls}">Prioritas ${esc(d.priority)}</span>
                            <span class="font-bold text-ink">${esc(d.action)}</span>
                        </div>
                        <p class="mt-1.5 leading-relaxed text-ink-muted">${esc(d.reason)}</p>
                        <button type="button" onclick='fillDisputeNote(${id}, ${noteSafe})' class="mt-2 font-bold text-accent hover:underline">
                            Isi otomatis template catatan keputusan →
                        </button>
                    `;
                } catch (err) {
                    box.innerHTML = `<p class="font-semibold text-accent">${err.message || 'Gagal menganalisa.'}</p>`;
                }
            }

            function fillDisputeNote(id, text) {
                const input = document.getElementById('dispute-note-' + id);
                if (input) {
                    input.value = text;
                    input.focus();
                }
            }
        </script>
    @endpush
</x-layouts.dashboard>
