@php
    $reasonLabels = [
        'harga_tidak_wajar'   => 'Harga Tidak Wajar',
        'foto_palsu'          => 'Foto Palsu',
        'produk_tidak_sesuai' => 'Produk Tidak Sesuai',
        'lainnya'             => 'Lainnya',
    ];
@endphp
<x-layouts.dashboard
    role="admin"
    :title="'Laporan Produk (' . $reports->total() . ')'"
    subtitle="Tinjau laporan produk bermasalah yang dikirim oleh pengguna."
    active="reports"
>
    @if($reports->isEmpty())
        <x-empty-state icon="🚨" title="Belum ada laporan produk" description="Tidak ada laporan produk yang perlu ditinjau saat ini." />
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Pelapor</th><th>Produk</th><th>Alasan</th><th>Detail</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($reports as $r)
                        <tr>
                            <td class="font-medium">{{ $r->user->name }}</td>
                            <td>
                                <a href="{{ route('catalog.show', $r->product->slug) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-accent hover:underline">{{ $r->product->name }}</a>
                                <p class="text-xs text-ink-muted">{{ $r->product->partner?->store_name }}</p>
                            </td>
                            <td class="whitespace-nowrap text-xs font-semibold">{{ $reasonLabels[$r->reason] ?? $r->reason }}</td>
                            <td class="max-w-xs text-xs text-ink-muted">{{ $r->detail ?? '—' }}</td>
                            <td><span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold uppercase">{{ $r->status }}</span></td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $r->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    <a href="{{ route('admin.reports.show', $r) }}" class="btn-editorial-sm bg-charcoal text-white">Detail</a>
                                    @if($r->status === 'pending')
                                        <form method="POST" action="{{ route('admin.reports.resolve', $r) }}">
                                            @csrf @method('PUT')
                                            <button type="submit" class="btn-editorial-sm bg-sage text-white">✓ Selesai</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.reports.ignore', $r) }}">
                                            @csrf @method('PUT')
                                            <button type="submit" class="btn-editorial-sm border border-border-strong bg-surface text-ink-muted">Abaikan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $reports->links() }}
    @endif
</x-layouts.dashboard>
