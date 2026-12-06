<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Log Aktivitas & Akses"
    subtitle="Pantau siapa saja yang mengakses sistem, jam akses, dan keterangannya secara ringkas."
    active="logs"
>
    {{-- Minimal Filter & Search Bar --}}
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <nav aria-label="Filter role log" class="flex flex-wrap gap-1.5">
            @foreach(['all' => 'Semua', 'admin' => 'Admin', 'partner' => 'Mitra', 'member' => 'Member', 'guest' => 'Tamu'] as $key => $label)
                <a
                    href="{{ route('admin.logs.index', array_filter(['role' => $key, 'q' => $search])) }}"
                    class="inline-flex min-h-[36px] items-center rounded-full px-3.5 text-xs font-bold transition-colors {{ $activeRole === $key ? 'bg-charcoal text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.logs.index') }}" class="flex items-center gap-2">
            @if($activeRole !== 'all')
                <input type="hidden" name="role" value="{{ $activeRole }}">
            @endif
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama, keterangan, IP..." class="input-editorial w-full py-2 text-xs sm:w-60">
            <button type="submit" class="btn-charcoal py-2 text-xs">Cari</button>
            @if($search !== '' || $activeRole !== 'all')
                <a href="{{ route('admin.logs.index') }}" class="btn-secondary py-2 text-xs">Reset</a>
            @endif
        </form>
    </div>

    {{-- Minimalist 4-Column Log Table --}}
    @if($logs->isEmpty())
        <x-empty-state icon="📜" title="Belum ada log aktivitas" description="Aktivitas akses dan aksi admin, mitra, serta member akan tercatat otomatis di sini." />
    @else
        <div class="table-wrap">
            <table class="table-editorial text-xs">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Siapa</th>
                        <th>Keterangan</th>
                        <th class="text-right">Detail</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        @php
                            $roleCls = match($log->actor_role) {
                                'admin'   => 'bg-charcoal text-white',
                                'partner' => 'bg-cobalt-tint text-cobalt',
                                'member'  => 'bg-sage-tint text-sage',
                                default   => 'bg-surface-muted text-ink-muted',
                            };
                            $detailPayload = [
                                'id'         => $log->id,
                                'time'       => $log->created_at ? $log->created_at->format('d M Y, H:i:s') : '-',
                                'actor_name' => $log->actor_name,
                                'actor_role' => strtoupper($log->actor_role),
                                'action'     => $log->action,
                                'summary'    => $log->summary,
                                'method'     => $log->method,
                                'path'       => $log->path,
                                'ip_address' => $log->ip_address ?: '-',
                                'user_agent' => $log->user_agent ?: '-',
                                'details'    => $log->details,
                            ];
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-mono text-[11px] text-ink-muted tabular-nums">
                                <span class="font-bold text-ink">{{ $log->created_at?->format('H:i:s') }}</span>
                                <span class="block text-[10px]">{{ $log->created_at?->format('d M Y') }}</span>
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase {{ $roleCls }}">{{ $log->actor_role }}</span>
                                    <span class="font-bold text-ink">{{ $log->actor_name }}</span>
                                </div>
                            </td>
                            <td>
                                <p class="font-semibold text-ink">{{ $log->action }}</p>
                                <p class="text-[11px] text-ink-muted">{{ $log->summary }}</p>
                            </td>
                            <td class="text-right">
                                <button
                                    type="button"
                                    onclick='openLogDetail(@json($detailPayload))'
                                    class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted"
                                >
                                    Rincian
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $logs->links() }}</div>
    @endif

    {{-- Minimalist Detail Modal --}}
    <div id="log-detail-modal" onclick="closeLogDetail()" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/60 p-4 backdrop-blur-xs">
        <div onclick="event.stopPropagation()" class="max-h-[85vh] w-full max-w-lg overflow-y-auto overscroll-contain rounded-2xl border border-border bg-surface p-5 shadow-2xl sm:p-6">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <div>
                    <p class="text-[10px] font-bold tracking-widest text-ink-muted uppercase">Rincian Log Aktivitas</p>
                    <h2 id="ld-action" class="mt-0.5 text-base font-extrabold text-ink">—</h2>
                </div>
                <button type="button" onclick="closeLogDetail()" aria-label="Tutup rincian" class="flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-muted hover:text-ink">✕</button>
            </div>

            <dl class="mt-4 space-y-2.5 text-xs">
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">Waktu</dt><dd id="ld-time" class="font-mono font-bold text-ink"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">Aktor</dt><dd id="ld-actor" class="text-right font-bold text-ink"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">Keterangan</dt><dd id="ld-summary" class="text-right text-ink"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">Request</dt><dd id="ld-req" class="font-mono text-right text-cobalt"></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-muted">Alamat IP</dt><dd id="ld-ip" class="font-mono text-ink"></dd></div>
                <div>
                    <dt class="text-ink-muted">Perangkat / Browser</dt>
                    <dd id="ld-ua" class="mt-0.5 break-all rounded-lg bg-canvas p-2 text-[11px] text-ink-muted"></dd>
                </div>
                <div id="ld-json-wrap" class="hidden">
                    <dt class="text-ink-muted">Data Rincian</dt>
                    <pre id="ld-json" class="mt-1 max-h-48 overflow-auto rounded-lg border border-border bg-canvas p-2.5 font-mono text-[11px] text-ink"></pre>
                </div>
            </dl>

            <div class="mt-5 flex justify-end">
                <button type="button" onclick="closeLogDetail()" class="btn-charcoal py-2 text-xs">Tutup</button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            function openLogDetail(d) {
                document.getElementById('ld-action').textContent = d.action || '-';
                document.getElementById('ld-time').textContent = d.time || '-';
                document.getElementById('ld-actor').textContent = `${d.actor_name} (${d.actor_role})`;
                document.getElementById('ld-summary').textContent = d.summary || '-';
                document.getElementById('ld-req').textContent = `${d.method} ${d.path}`;
                document.getElementById('ld-ip').textContent = d.ip_address || '-';
                document.getElementById('ld-ua').textContent = d.user_agent || '-';

                const wrap = document.getElementById('ld-json-wrap');
                const pre = document.getElementById('ld-json');
                if (d.details && Object.keys(d.details).length > 0) {
                    pre.textContent = JSON.stringify(d.details, null, 2);
                    wrap.classList.remove('hidden');
                } else {
                    wrap.classList.add('hidden');
                }

                const modal = document.getElementById('log-detail-modal');
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }

            function closeLogDetail() {
                const modal = document.getElementById('log-detail-modal');
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }

            document.addEventListener('keydown', e => {
                if (e.key === 'Escape') closeLogDetail();
            });
        </script>
    @endpush
</x-layouts.dashboard>
