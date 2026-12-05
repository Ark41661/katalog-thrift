<x-layouts.dashboard
    role="admin"
    :title="'Laporan Web (' . $reports->total() . ')'"
    subtitle="Keluhan teknis, bug, dan masukan dari pengunjung platform."
    active="web-reports"
>
    <nav aria-label="Filter status laporan web" class="no-scrollbar mb-6 flex gap-2 overflow-x-auto border-b border-border pb-3">
        @foreach(['pending' => 'Pending', 'resolved' => 'Selesai', 'ignored' => 'Diabaikan', 'all' => 'Semua'] as $key => $label)
            <a href="{{ route('admin.web-reports.index', ['status' => $key]) }}" class="inline-flex min-h-[40px] shrink-0 items-center rounded-full px-4 text-sm font-semibold transition-colors {{ $activeStatus === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    <div class="table-wrap">
        <table class="table-editorial">
            <thead>
                <tr><th>Pelapor</th><th>Kategori</th><th>Pesan</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse($reports as $r)
                    <tr>
                        <td>
                            <p class="font-semibold">{{ $r->name }}</p>
                            <p class="text-xs text-ink-muted">{{ $r->email }}</p>
                        </td>
                        <td class="whitespace-nowrap text-xs font-semibold text-ink-muted">{{ str_replace('_', ' ', ucfirst($r->category)) }}</td>
                        <td class="max-w-xs text-xs text-ink-muted">{{ Str::limit($r->message, 80) }}</td>
                        <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $r->status }}</span></td>
                        <td class="whitespace-nowrap text-xs text-ink-muted">{{ $r->created_at->format('d M Y') }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1.5">
                                <a href="{{ route('admin.web-reports.show', $r) }}" class="btn-editorial-sm bg-charcoal text-white">Detail</a>
                                @if($r->status === 'pending')
                                    <form method="POST" action="{{ route('admin.web-reports.resolve', $r) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn-editorial-sm bg-sage text-white">✓ Selesai</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.web-reports.ignore', $r) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn-editorial-sm border border-border-strong bg-surface text-ink-muted">Abaikan</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-ink-muted">Tidak ada laporan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reports->links() }}
</x-layouts.dashboard>
