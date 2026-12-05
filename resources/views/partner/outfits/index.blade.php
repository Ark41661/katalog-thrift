<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    :title="'Lookbook / Outfit Saya (' . $outfits->count() . ')'"
    subtitle="Buat kombinasi outfit dari produk tokomu atau lintas mitra untuk tampil di halaman Lookbook publik."
    active="outfits"
>
    <x-slot:actions>
        <a href="{{ route('partner.outfits.create') }}" class="btn-primary">+ Buat Outfit</a>
    </x-slot:actions>

    @if($outfits->isEmpty())
        <x-empty-state icon="✦" title="Belum ada outfit" description="Padukan 2–6 produk untuk membuat inspirasi gaya bagi pembeli.">
            <a href="{{ route('partner.outfits.create') }}" class="btn-primary">+ Buat Outfit Pertama</a>
        </x-empty-state>
    @else
        <div class="table-wrap">
            <table class="table-editorial">
                <thead>
                    <tr><th>Foto</th><th>Judul</th><th>Gaya</th><th>Item</th><th>Dibuat</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($outfits as $outfit)
                        <tr>
                            <td>
                                <div class="flex -space-x-2">
                                    @foreach($outfit->products->take(3) as $p)
                                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" width="38" height="38" class="h-10 w-10 rounded-lg border-2 border-surface object-cover">
                                    @endforeach
                                </div>
                            </td>
                            <td class="font-bold text-ink">{{ $outfit->title }}</td>
                            <td class="text-xs text-ink-muted">{{ $outfit->style_type ? ucfirst($outfit->style_type) : '—' }}</td>
                            <td class="tabular-nums text-xs font-semibold">{{ $outfit->products->count() }} item</td>
                            <td class="whitespace-nowrap text-xs text-ink-muted">{{ $outfit->created_at->format('d M Y') }}</td>
                            <td>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" onclick="copyShare('{{ route('outfit.share', $outfit->share_token) }}')" class="btn-editorial-sm bg-cobalt text-white hover:opacity-90">Salin Link</button>
                                    <form method="POST" action="{{ route('partner.outfits.destroy', $outfit) }}" onsubmit="return confirm('Hapus outfit ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn-editorial-sm bg-accent text-white hover:bg-accent-hover">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div id="copy-toast" class="fixed right-5 bottom-5 z-50 hidden rounded-xl bg-charcoal px-4 py-3 text-sm font-semibold text-white shadow-xl">
        Link outfit disalin!
    </div>

    @push('scripts')
    <script>
        function copyShare(url) {
            navigator.clipboard.writeText(url).then(() => {
                const t = document.getElementById('copy-toast');
                t.classList.remove('hidden');
                setTimeout(() => t.classList.add('hidden'), 2000);
            });
        }
    </script>
    @endpush
</x-layouts.dashboard>
