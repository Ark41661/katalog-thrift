@php
    $catMap = ['mix-match' => 'Mix & Match', 'tips-perawatan' => 'Tips Perawatan', 'tren' => 'Tren Fashion', 'panduan' => 'Panduan'];
@endphp
<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    :title="'Editorial / Artikel (' . $articles->total() . ')'"
    subtitle="Kelola artikel fashion, panduan perawatan, dan tips gaya."
    active="articles"
>
    <x-slot:actions>
        <a href="{{ route('admin.articles.create') }}" class="btn-primary">+ Tulis Artikel</a>
    </x-slot:actions>

    @if($articles->isEmpty())
        <x-empty-state icon="📖" title="Belum ada artikel" description="Tulis artikel editorial pertama untuk menarik pengunjung organik.">
            <a href="{{ route('admin.articles.create') }}" class="btn-primary">+ Tulis Sekarang</a>
        </x-empty-state>
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Judul</th><th>Kategori</th><th>Penulis</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($articles as $a)
                        <tr>
                            <td class="font-bold">{{ $a->title }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $catMap[$a->category] ?? $a->category }}</td>
                            <td>{{ $a->author }}</td>
                            <td>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $a->is_published ? 'bg-sage-tint text-sage' : 'bg-surface-muted text-ink-muted' }}">
                                    {{ $a->is_published ? 'Terbit' : 'Draft' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $a->published_at?->format('d M Y') ?? '—' }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    <a href="{{ route('admin.articles.edit', $a) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Edit</a>
                                    @if($a->is_published)
                                        <a href="{{ route('articles.show', $a->slug) }}" target="_blank" rel="noopener noreferrer" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Lihat ↗</a>
                                    @endif
                                    <form method="POST" action="{{ route('admin.articles.destroy', $a) }}" onsubmit="return confirm('Hapus artikel ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-editorial-sm bg-accent text-white">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $articles->links() }}
    @endif
</x-layouts.dashboard>
