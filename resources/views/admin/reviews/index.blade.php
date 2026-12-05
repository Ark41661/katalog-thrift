<x-layouts.dashboard
    role="admin"
    :title="'Kelola Review (' . $reviews->total() . ')'"
    subtitle="Moderasi ulasan dan rating produk dari member."
    active="reviews"
>
    @if($reviews->isEmpty())
        <x-empty-state icon="⭐" title="Belum ada review" description="Ulasan produk yang ditulis oleh pembeli akan muncul di sini." />
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Member</th><th>Produk</th><th>Toko</th><th>Rating</th><th>Komentar</th><th>Tanggal</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($reviews as $r)
                        <tr>
                            <td class="font-medium">{{ $r->user->name }}</td>
                            <td>
                                <a href="{{ route('catalog.show', $r->product->slug) }}" target="_blank" rel="noopener noreferrer" class="font-bold text-accent hover:underline">{{ $r->product->name }}</a>
                            </td>
                            <td>{{ $r->product->partner?->store_name ?? '—' }}</td>
                            <td class="whitespace-nowrap font-bold text-amber">{{ str_repeat('★', (int) $r->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $r->rating)) }}</td>
                            <td class="max-w-xs text-xs text-ink-muted">{{ $r->comment ?? '—' }}</td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $r->created_at->format('d M Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" onsubmit="return confirm('Hapus review ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-editorial-sm bg-accent text-white">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $reviews->links() }}
    @endif
</x-layouts.dashboard>
