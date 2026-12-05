<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    :title="'Outfit Kurasi (' . $outfits->count() . ')'"
    subtitle="Kelola outfit lookbook kurasi yang tampil di storefront publik."
    active="outfits"
>
    <x-slot:actions>
        <a href="{{ route('admin.outfits.create') }}" class="btn-primary">+ Buat Outfit Baru</a>
    </x-slot:actions>

    @if($outfits->isEmpty())
        <x-empty-state icon="✦" title="Belum ada outfit kurasi" description="Buat kombinasi outfit pertama untuk tampil di halaman Lookbook publik.">
            <a href="{{ route('admin.outfits.create') }}" class="btn-primary">+ Buat Sekarang</a>
        </x-empty-state>
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Foto Produk</th><th>Judul</th><th>Gaya</th><th>Produk</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($outfits as $outfit)
                        <tr>
                            <td>
                                <div class="flex -space-x-2">
                                    @foreach($outfit->products->take(4) as $p)
                                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" width="38" height="38" class="h-10 w-10 rounded-lg border-2 border-surface object-cover">
                                    @endforeach
                                </div>
                            </td>
                            <td>
                                <p class="font-bold text-ink">{{ $outfit->title }}</p>
                                @if($outfit->description)
                                    <p class="text-xs text-ink-muted">{{ Str::limit($outfit->description, 55) }}</p>
                                @endif
                            </td>
                            <td class="text-xs text-ink-muted">{{ $outfit->style_type ? ucfirst($outfit->style_type) : '—' }}</td>
                            <td class="tabular-nums text-xs font-semibold">{{ $outfit->products->count() }} item</td>
                            <td>
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $outfit->is_active ? 'bg-sage-tint text-sage' : 'bg-accent-tint text-accent' }}">
                                    {{ $outfit->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $outfit->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    <a href="{{ route('admin.outfits.edit', $outfit) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Edit</a>
                                    <form method="POST" action="{{ route('admin.outfits.toggle', $outfit) }}">
                                        @csrf @method('PUT')
                                        <button type="submit" class="btn-editorial-sm bg-amber text-white">{{ $outfit->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.outfits.destroy', $outfit) }}" onsubmit="return confirm('Hapus outfit ini?')">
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
    @endif
</x-layouts.dashboard>
