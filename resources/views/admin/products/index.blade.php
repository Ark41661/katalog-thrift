<x-layouts.dashboard
    role="admin"
    :title="'Semua Produk (' . $products->total() . ')'"
    subtitle="Moderasi seluruh produk dari semua toko mitra."
    active="products"
>
    @if($products->isEmpty())
        <x-empty-state icon="📦" title="Belum ada produk" description="Belum ada produk yang terdaftar pada platform." />
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Toko Mitra</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $p)
                        <tr>
                            <td>
                                <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" width="44" height="44" class="h-11 w-11 rounded-lg border border-border object-cover">
                            </td>
                            <td>
                                <p class="font-bold text-ink">{{ $p->name }}</p>
                                <p class="text-xs text-ink-muted">{{ $p->brand }}</p>
                            </td>
                            <td>{{ $p->partner?->store_name ?? '—' }}</td>
                            <td class="whitespace-nowrap text-xs">
                                {{ $productTypes[$p->product_type]['emoji'] ?? '' }} {{ $productTypes[$p->product_type]['label'] ?? $p->product_type }}
                            </td>
                            <td class="whitespace-nowrap font-bold tabular-nums">Rp {{ number_format((float) $p->price, 0, ',', '.') }}</td>
                            <td>
                                @if($p->is_sold)
                                    <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold text-ink-muted">SOLD</span>
                                @elseif($p->is_active)
                                    <span class="rounded-full bg-sage-tint px-2.5 py-0.5 text-xs font-bold text-sage">Aktif</span>
                                @else
                                    <span class="rounded-full bg-accent-tint px-2.5 py-0.5 text-xs font-bold text-accent">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    <form method="POST" action="{{ route('admin.products.suspend', $p) }}">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="btn-editorial-sm bg-amber text-white hover:opacity-90">
                                            {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.products.destroy', $p) }}" onsubmit="return confirm('Hapus produk ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-editorial-sm bg-accent text-white hover:bg-accent-hover">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    @endif
</x-layouts.dashboard>
