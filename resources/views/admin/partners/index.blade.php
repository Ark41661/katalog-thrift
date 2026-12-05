<x-layouts.dashboard
    role="admin"
    title="Kelola Mitra"
    subtitle="Verifikasi pendaftaran toko baru, kelola badge verified, atau tangguhkan mitra."
    active="partners"
>
    <nav aria-label="Filter status mitra" class="no-scrollbar mb-6 flex gap-2 overflow-x-auto border-b border-border pb-3">
        @foreach(['pending' => 'Pending', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'suspended' => 'Ditangguhkan', 'all' => 'Semua'] as $s => $label)
            <a href="{{ route('admin.partners.index', ['status' => $s]) }}" class="inline-flex min-h-[40px] shrink-0 items-center gap-1.5 rounded-full px-4 text-sm font-semibold transition-colors {{ $activeStatus === $s ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}">
                <span>{{ $label }}</span>
                @if($s === 'pending' && ($pendingCount ?? 0) > 0)
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-bold {{ $activeStatus === $s ? 'bg-white/20 text-white' : 'bg-accent text-white' }}">{{ $pendingCount }}</span>
                @endif
            </a>
        @endforeach
    </nav>

    <div class="table-wrap">
        <table class="table-editorial">
            <thead>
                <tr><th>Nama Toko</th><th>Pemilik</th><th>WA</th><th>Status</th><th>Daftar</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($partners as $p)
                    <tr>
                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-bold text-ink">{{ $p->store_name }}</span>
                                @if($p->is_verified)
                                    <span class="rounded-full bg-cobalt-tint px-2 py-0.5 text-[10px] font-bold text-cobalt">✓ Verified</span>
                                @endif
                            </div>
                            <p class="text-xs text-ink-muted">{{ $p->location }}</p>
                        </td>
                        <td>
                            <p class="font-medium">{{ $p->user->name }}</p>
                            <p class="text-xs text-ink-muted">{{ $p->user->email }}</p>
                        </td>
                        <td class="whitespace-nowrap text-xs">{{ $p->whatsapp }}</td>
                        <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $p->status }}</span></td>
                        <td class="whitespace-nowrap text-xs text-ink-muted">{{ $p->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1.5">
                                @if($p->status === 'pending')
                                    <form method="POST" action="{{ route('admin.partners.approve', $p) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn-editorial-sm bg-sage text-white hover:opacity-90">✓ Setujui</button>
                                    </form>
                                    <button type="button" onclick="openReject({{ $p->id }})" class="btn-editorial-sm bg-accent text-white hover:bg-accent-hover">✗ Tolak</button>
                                @endif
                                @if($p->status === 'approved')
                                    <button type="button" onclick="openSuspend({{ $p->id }})" class="btn-editorial-sm bg-amber text-white hover:opacity-90">Tangguhkan</button>
                                    <form method="POST" action="{{ route('admin.partners.verified', $p) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn-editorial-sm bg-cobalt text-white hover:opacity-90">{{ $p->is_verified ? 'Cabut Verified' : '✓ Verified' }}</button>
                                    </form>
                                @endif
                                @if($p->status === 'suspended')
                                    <form method="POST" action="{{ route('admin.partners.approve', $p) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn-editorial-sm bg-sage text-white">Aktifkan</button>
                                    </form>
                                @endif
                                <a href="{{ route('partners.show', $p->store_slug) }}" target="_blank" rel="noopener noreferrer" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Lihat</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-ink-muted">Tidak ada mitra dengan status ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $partners->links() }}

    {{-- Modal Tolak --}}
    <div id="modal-reject" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/55 p-4 backdrop-blur-xs">
        <div class="card-surface w-full max-w-md p-6 shadow-2xl">
            <h3 class="text-lg font-extrabold text-ink">Tolak Pendaftaran Mitra</h3>
            <form method="POST" id="form-reject" action="" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <div>
                    <label for="reject-reason" class="label-editorial">Alasan Penolakan</label>
                    <textarea id="reject-reason" name="reason" rows="3" placeholder="Tuliskan alasan penolakan..." required class="input-editorial"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary flex-1">Tolak</button>
                    <button type="button" onclick="closeModal('modal-reject')" class="btn-secondary flex-1">Batal</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Tangguhkan --}}
    <div id="modal-suspend" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/55 p-4 backdrop-blur-xs">
        <div class="card-surface w-full max-w-md p-6 shadow-2xl">
            <h3 class="text-lg font-extrabold text-ink">Tangguhkan Mitra</h3>
            <form method="POST" id="form-suspend" action="" class="mt-4 space-y-4">
                @csrf @method('PUT')
                <div>
                    <label for="suspend-reason" class="label-editorial">Alasan Penangguhan (Opsional)</label>
                    <textarea id="suspend-reason" name="reason" rows="3" placeholder="Alasan penangguhan..." class="input-editorial"></textarea>
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="btn-charcoal flex-1">Tangguhkan</button>
                    <button type="button" onclick="closeModal('modal-suspend')" class="btn-secondary flex-1">Batal</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
    <script>
        const partnerActionBase = "{{ url(config('admin.entry_path') . '/mitra') }}";
        function openReject(id) {
            document.getElementById('form-reject').action = partnerActionBase + '/' + id + '/reject';
            const m = document.getElementById('modal-reject');
            m.classList.remove('hidden'); m.classList.add('flex');
        }
        function openSuspend(id) {
            document.getElementById('form-suspend').action = partnerActionBase + '/' + id + '/suspend';
            const m = document.getElementById('modal-suspend');
            m.classList.remove('hidden'); m.classList.add('flex');
        }
        function closeModal(id) {
            const m = document.getElementById(id);
            m.classList.add('hidden'); m.classList.remove('flex');
        }
    </script>
    @endpush
</x-layouts.dashboard>
