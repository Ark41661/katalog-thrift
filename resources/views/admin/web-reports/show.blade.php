<x-layouts.dashboard
    role="admin"
    title="Detail Laporan Web"
    subtitle="Tinjau pesan dan tindak lanjuti laporan kendala dari pengunjung."
    active="web-reports"
>
    <x-slot:actions>
        <a href="{{ route('admin.web-reports.index') }}" class="btn-secondary">← Daftar Laporan Web</a>
    </x-slot:actions>

    <div class="max-w-2xl">
        <section class="card-surface space-y-4 p-5 sm:p-6 text-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div><p class="label-editorial">Pelapor</p><p class="font-bold">{{ $report->name }}</p><p class="text-xs text-ink-muted">{{ $report->email }}</p></div>
                <div><p class="label-editorial">Kategori</p><p class="font-semibold">{{ str_replace('_', ' ', ucfirst($report->category)) }}</p></div>
                <div><p class="label-editorial">Status</p><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $report->status }}</span></div>
                <div><p class="label-editorial">Tanggal</p><p>{{ $report->created_at->format('d M Y H:i') }}</p></div>
            </div>

            <div>
                <p class="label-editorial">Pesan</p>
                <div class="rounded-xl border border-border bg-canvas p-4 leading-relaxed whitespace-pre-wrap">{{ $report->message }}</div>
            </div>

            @if($report->resolver)
                <div><p class="label-editorial">Ditindak Oleh</p><p class="font-semibold">{{ $report->resolver->name }}</p></div>
            @endif
            @if($report->resolution_note)
                <div><p class="label-editorial">Catatan</p><p>{{ $report->resolution_note }}</p></div>
            @endif

            @if($report->status === 'pending')
                <div class="flex flex-wrap gap-2 border-t border-border pt-4">
                    <form method="POST" action="{{ route('admin.web-reports.resolve', $report) }}">
                        @csrf @method('PUT')
                        <button type="submit" class="btn-sage">✓ Tandai Selesai</button>
                    </form>
                    <form method="POST" action="{{ route('admin.web-reports.ignore', $report) }}">
                        @csrf @method('PUT')
                        <button type="submit" class="btn-secondary">Abaikan</button>
                    </form>
                </div>
            @endif
        </section>
    </div>
</x-layouts.dashboard>
