@php
    $reasonLabels = ['harga_tidak_wajar' => 'Harga Tidak Wajar', 'foto_palsu' => 'Foto Palsu', 'produk_tidak_sesuai' => 'Produk Tidak Sesuai', 'lainnya' => 'Lainnya'];
@endphp
<x-layouts.dashboard
    role="admin"
    :title="'Detail Laporan Produk #' . $report->id"
    subtitle="Tinjau laporan produk dan catat tindakan moderasi."
    active="reports"
>
    <x-slot:actions>
        <a href="{{ route('admin.reports.index') }}" class="btn-secondary">← Daftar Laporan</a>
    </x-slot:actions>

    <div class="max-w-3xl space-y-6">
        <section class="card-surface divide-y divide-border p-5 sm:p-6 text-sm">
            <div class="flex justify-between gap-4 py-2.5"><span class="text-ink-muted">Pelapor</span><span class="font-semibold text-right">{{ $report->user->name }} ({{ $report->user->email }})</span></div>
            <div class="flex justify-between gap-4 py-2.5"><span class="text-ink-muted">Produk</span><span class="text-right"><a href="{{ route('catalog.show', $report->product->slug) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-accent hover:underline">{{ $report->product->name }}</a><br><span class="text-xs text-ink-muted">{{ $report->product->partner?->store_name ?? 'Tidak ada mitra' }}</span></span></div>
            <div class="flex justify-between gap-4 py-2.5"><span class="text-ink-muted">Alasan</span><span class="font-semibold">{{ $reasonLabels[$report->reason] ?? $report->reason }}</span></div>
            <div class="flex justify-between gap-4 py-2.5"><span class="text-ink-muted">Status</span><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $report->status }}</span></div>
            <div class="flex justify-between gap-4 py-2.5"><span class="text-ink-muted">Dikirim</span><span>{{ $report->created_at->format('d M Y H:i') }}</span></div>
            <div class="py-3"><p class="text-xs font-semibold text-ink-muted uppercase">Detail</p><p class="mt-1 rounded-lg bg-canvas p-3">{{ $report->detail ?? '—' }}</p></div>
        </section>

        @if($report->status === 'pending')
            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Tindakan Moderasi</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <form method="POST" action="{{ route('admin.reports.resolve', $report) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <textarea name="resolution_note" rows="3" placeholder="Catatan penyelesaian (opsional)" class="input-editorial"></textarea>
                        <button type="submit" class="btn-sage w-full">✓ Tandai Selesai</button>
                    </form>
                    <form method="POST" action="{{ route('admin.reports.ignore', $report) }}" class="space-y-3">
                        @csrf @method('PUT')
                        <textarea name="resolution_note" rows="3" placeholder="Catatan pengabaian (opsional)" class="input-editorial"></textarea>
                        <button type="submit" class="btn-secondary w-full">Abaikan Laporan</button>
                    </form>
                </div>
            </section>
        @endif

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Timeline Moderasi</h2>
            <ol class="mt-4 space-y-4 border-l-2 border-border pl-4 text-sm">
                <li>
                    <p class="text-xs text-ink-muted">{{ $report->created_at->format('d M Y H:i') }}</p>
                    <p class="font-medium text-ink">Laporan dikirim oleh <strong>{{ $report->user->name }}</strong></p>
                </li>
                @foreach($report->history as $h)
                    <li>
                        <p class="text-xs text-ink-muted">{{ $h->created_at->format('d M Y H:i') }}</p>
                        <p class="font-medium text-ink">Status diubah menjadi <strong>{{ ucfirst($h->status) }}</strong></p>
                        @if($h->note)<p class="mt-0.5 text-xs text-ink-muted">Catatan: {{ $h->note }}</p>@endif
                        @if($h->admin)<p class="text-xs text-ink-muted">Oleh: {{ $h->admin->name }}</p>@endif
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.dashboard>
