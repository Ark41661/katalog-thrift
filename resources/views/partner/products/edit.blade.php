@php
    $existingChart = old('size_chart', $product->size_chart ?? []);
    $hasChart = !empty($existingChart);
    $hasVars = (bool) old('has_variants', $product->has_variants);
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Edit Produk"
    :subtitle="$product->name"
    active="products"
>
    <x-slot:actions>
        <a href="{{ route('partner.products.index') }}" class="btn-secondary">← Kembali</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('partner.products.update', $product) }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Dasar</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="ep-name" class="label-editorial">Nama Produk *</label>
                    <input id="ep-name" type="text" name="name" value="{{ old('name', $product->name) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="ep-brand" class="label-editorial">Brand *</label>
                    <input id="ep-brand" type="text" name="brand" value="{{ old('brand', $product->brand) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="ep-type" class="label-editorial">Tipe Produk *</label>
                    <select id="ep-type" name="product_type" required class="input-editorial">
                        @foreach($productTypes as $val => $type)
                            <option value="{{ $val }}" @selected(old('product_type', $product->product_type) === $val)>{{ $type['emoji'] }} {{ $type['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ep-style" class="label-editorial">Gaya</label>
                    <select id="ep-style" name="style_type" class="input-editorial">
                        <option value="">-- Pilih Gaya --</option>
                        @foreach($styleTypes as $val => $label)
                            <option value="{{ $val }}" @selected(old('style_type', $product->style_type) === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ep-price" class="label-editorial">Harga (Rp) *</label>
                    <input id="ep-price" type="number" name="price" value="{{ old('price', $product->price) }}" min="0" required class="input-editorial tabular-nums">
                </div>
                <div>
                    <label for="ep-size" class="label-editorial">Ukuran *</label>
                    <input id="ep-size" type="text" name="size" value="{{ old('size', $product->size) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="ep-cond" class="label-editorial">Kondisi *</label>
                    <input id="ep-cond" type="text" name="condition" value="{{ old('condition', $product->condition) }}" required class="input-editorial">
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Deskripsi & Cerita</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="ep-desc" class="label-editorial">Deskripsi Produk *</label>
                    <textarea id="ep-desc" name="description" rows="4" required class="input-editorial">{{ old('description', $product->description) }}</textarea>
                </div>
                <div>
                    <label for="ep-story" class="label-editorial">Cerita di Balik Produk (opsional)</label>
                    <textarea id="ep-story" name="story" rows="2" class="input-editorial">{{ old('story', $product->story) }}</textarea>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Panduan Ukuran (Size Chart)</h2>
            <label class="mt-4 inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" id="has_size_chart" name="has_size_chart" value="1" @checked($hasChart) onchange="toggleSizeChart(this)" class="h-4 w-4 accent-accent">
                <span>Tambahkan panduan ukuran</span>
            </label>
            <div id="size-chart-wrap" class="mt-4 {{ $hasChart ? '' : 'hidden' }}">
                <div class="table-wrap">
                    <table class="table-editorial text-xs">
                        <thead>
                            <tr>
                                @foreach($sizeChartColumns as $key => $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="size-chart-body">
                            @forelse($existingChart ?: $sizeChartDefaults as $i => $row)
                                <tr>
                                    @foreach($sizeChartColumns as $key => $label)
                                        <td><input type="text" name="size_chart[{{ $i }}][{{ $key }}]" value="{{ $row[$key] ?? '' }}" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-center text-xs"></td>
                                    @endforeach
                                    <td><button type="button" onclick="this.closest('tr').remove()" class="font-bold text-accent">✕</button></td>
                                </tr>
                            @empty
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <button type="button" onclick="addSizeRow()" class="btn-editorial-sm mt-3 border border-border-strong bg-surface text-ink">+ Tambah Baris</button>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Foto Produk</h2>
            <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start">
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-32 w-28 shrink-0 rounded-xl border border-border object-cover bg-surface-muted">
                <div class="flex-1 space-y-3">
                    <div>
                        <label for="ep-img-file" class="label-editorial">Ganti dengan File Baru (opsional)</label>
                        <input id="ep-img-file" type="file" name="image_file" accept="image/*" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    </div>
                    <div>
                        <label for="ep-img-url" class="label-editorial">Atau Ganti dengan URL (opsional)</label>
                        <input id="ep-img-url" type="url" name="image" value="{{ old('image', $product->image) }}" placeholder="https://..." class="input-editorial">
                    </div>
                </div>
            </div>

            {{-- Existing Gallery Images + Upload More --}}
            <div class="mt-5 border-t border-border pt-4">
                <p class="label-editorial">Galeri Foto Tambahan ({{ $product->images->count() }}/5)</p>
                @if($product->images->isNotEmpty())
                    <div class="mt-2 grid grid-cols-3 gap-3 sm:grid-cols-5">
                        @foreach($product->images as $img)
                            <div class="rounded-lg border border-border bg-canvas p-1.5 text-center">
                                <img src="{{ $img->url }}" alt="Galeri" class="h-20 w-full rounded object-cover">
                                <label class="mt-1.5 inline-flex cursor-pointer items-center gap-1 text-[11px] font-bold text-accent">
                                    <input type="checkbox" name="delete_image_ids[]" value="{{ $img->id }}" class="accent-accent">
                                    Hapus
                                </label>
                            </div>
                        @endforeach
                    </div>
                @endif
                <div class="mt-3">
                    <label for="ep-gallery" class="label-editorial">Tambah Foto Galeri Baru (maks 5 total)</label>
                    <input id="ep-gallery" type="file" name="gallery_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Detail Kondisi Thrift & Pengukuran Cepat</h2>
            <div class="mt-4 space-y-4">
                <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                    <input type="checkbox" name="is_washed" value="1" @checked(old('is_washed', $product->is_washed ?? true)) class="h-4 w-4 accent-accent">
                    <span>✓ Sudah dicuci / laundry & siap pakai</span>
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ep-chest" class="label-editorial">Lebar Dada / LD (cm)</label>
                        <input id="ep-chest" type="number" name="chest_cm" min="20" max="200" value="{{ old('chest_cm', $product->chest_cm) }}" placeholder="Contoh: 56" class="input-editorial">
                    </div>
                    <div>
                        <label for="ep-length" class="label-editorial">Panjang / P (cm)</label>
                        <input id="ep-length" type="number" name="length_cm" min="20" max="220" value="{{ old('length_cm', $product->length_cm) }}" placeholder="Contoh: 70" class="input-editorial">
                    </div>
                </div>
                <div>
                    <label for="ep-defects" class="label-editorial">Catatan Minus / Defect (kosongkan jika mulus)</label>
                    <textarea id="ep-defects" name="defect_notes" rows="2" placeholder="Misal: sedikit fading natural di lengan kiri." class="input-editorial">{{ old('defect_notes', $product->defect_notes) }}</textarea>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Link Marketplace</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="ep-shopee" class="label-editorial">Link Produk Shopee</label>
                    <input id="ep-shopee" type="url" name="shopee_url" value="{{ old('shopee_url', $product->shopee_url) }}" placeholder="https://shopee.co.id/..." class="input-editorial">
                </div>
                <div>
                    <label for="ep-tokped" class="label-editorial">Link Produk Tokopedia</label>
                    <input id="ep-tokped" type="url" name="tokopedia_url" value="{{ old('tokopedia_url', $product->tokopedia_url) }}" placeholder="https://tokopedia.com/..." class="input-editorial">
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Varian Produk</h2>
            <label class="mt-4 inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" id="has_variants" name="has_variants" value="1" @checked($hasVars) onchange="toggleVariants(this)" class="h-4 w-4 accent-accent">
                <span>Produk ini memiliki varian (size/harga berbeda)</span>
            </label>
            <div id="variants-wrap" class="mt-4 {{ $hasVars ? '' : 'hidden' }}">
                <div class="table-wrap">
                    <table class="table-editorial text-xs">
                        <thead><tr><th>Ukuran</th><th>Harga (Rp)</th><th>Stok</th><th></th></tr></thead>
                        <tbody id="variants-body">
                            @forelse(old('variants', $product->variants ?? []) as $vi => $v)
                                <tr>
                                    <td><input type="text" name="variants[{{ $vi }}][size]" value="{{ $v['size'] ?? $v->size ?? '' }}" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                    <td><input type="number" name="variants[{{ $vi }}][price]" value="{{ $v['price'] ?? $v->price ?? '' }}" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                    <td><input type="number" name="variants[{{ $vi }}][stock]" value="{{ $v['stock'] ?? $v->stock ?? '' }}" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                    <td><button type="button" onclick="this.closest('tr').remove()" class="font-bold text-accent">✕</button></td>
                                </tr>
                            @empty
                                <tr>
                                    <td><input type="text" name="variants[0][size]" placeholder="M" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                    <td><input type="number" name="variants[0][price]" placeholder="150000" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                    <td><input type="number" name="variants[0][stock]" placeholder="1" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                    <td><button type="button" onclick="this.closest('tr').remove()" class="font-bold text-accent">✕</button></td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <button type="button" onclick="addVariantRow()" class="btn-editorial-sm mt-3 border border-border-strong bg-surface text-ink">+ Tambah Varian</button>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">SEO (Opsional)</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="ep-mtitle" class="label-editorial">Meta Title</label>
                    <input id="ep-mtitle" type="text" name="meta_title" value="{{ old('meta_title', $product->meta_title) }}" class="input-editorial">
                </div>
                <div>
                    <label for="ep-mdesc" class="label-editorial">Meta Description</label>
                    <textarea id="ep-mdesc" name="meta_description" rows="2" class="input-editorial">{{ old('meta_description', $product->meta_description) }}</textarea>
                </div>
                <div>
                    <label for="ep-mkey" class="label-editorial">Meta Keywords (pisahkan dengan koma)</label>
                    <input id="ep-mkey" type="text" name="meta_keywords" value="{{ old('meta_keywords', $product->meta_keywords) }}" placeholder="thrift, hoodie, preloved" class="input-editorial">
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Status & Stok</h2>
            <div class="mt-4 max-w-xs">
                <label for="stock" class="label-editorial">Jumlah Stok</label>
                <input type="number" id="stock" name="stock" value="{{ old('stock', $product->stock ?? 1) }}" min="0" class="input-editorial tabular-nums">
                <p class="mt-1 text-xs text-ink-muted">Set 0 jika habis; ketika stok diisi lagi, sistem dapat mengirim notifikasi restock.</p>
            </div>
            <div class="mt-4 flex flex-wrap gap-6">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', $product->is_active)) class="h-4 w-4 accent-accent">
                    <span>Aktif di Katalog</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                    <input type="checkbox" id="is_new_arrival" name="is_new_arrival" value="1" @checked(old('is_new_arrival', $product->is_new_arrival)) class="h-4 w-4 accent-accent">
                    <span>New Arrival</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-accent">
                    <input type="checkbox" id="is_sold" name="is_sold" value="1" @checked(old('is_sold', $product->is_sold)) class="h-4 w-4 accent-accent">
                    <span>Tandai SOLD</span>
                </label>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary px-6">Simpan Perubahan</button>
            <a href="{{ route('partner.products.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    @push('scripts')
    <script>
        const sizeColumns = @json(array_keys($sizeChartColumns));
        let sizeRowIndex = {{ max(count($existingChart ?: $sizeChartDefaults), count($sizeChartDefaults)) }};
        let varRowIndex = {{ max(($product->variants->count() ?? 0), 1) }};

        function toggleSizeChart(cb) {
            document.getElementById('size-chart-wrap').classList.toggle('hidden', !cb.checked);
        }
        function toggleVariants(cb) {
            document.getElementById('variants-wrap').classList.toggle('hidden', !cb.checked);
        }
        function addVariantRow() {
            const tbody = document.getElementById('variants-body');
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td><input type="text" name="variants[${varRowIndex}][size]" placeholder="L" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                <td><input type="number" name="variants[${varRowIndex}][price]" placeholder="150000" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                <td><input type="number" name="variants[${varRowIndex}][stock]" placeholder="1" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                <td><button type="button" onclick="this.closest('tr').remove()" class="font-bold text-accent">✕</button></td>`;
            tbody.appendChild(tr);
            varRowIndex++;
        }
        function addSizeRow() {
            const tbody = document.getElementById('size-chart-body');
            const tr = document.createElement('tr');
            sizeColumns.forEach((key) => {
                const td = document.createElement('td');
                td.innerHTML = `<input type="text" name="size_chart[${sizeRowIndex}][${key}]" value="" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-center text-xs">`;
                tr.appendChild(td);
            });
            const tdDel = document.createElement('td');
            tdDel.innerHTML = '<button type="button" onclick="this.closest(\'tr\').remove()" class="font-bold text-accent">✕</button>';
            tr.appendChild(tdDel);
            tbody.appendChild(tr);
            sizeRowIndex++;
        }
    </script>
    @endpush
</x-layouts.dashboard>
