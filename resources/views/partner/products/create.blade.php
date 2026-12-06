<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Tambah Produk"
    subtitle="Unggah produk thrift baru lengkap dengan foto, ukuran, stok, dan panduan ukuran."
    active="products"
>
    <x-slot:actions>
        <a href="{{ route('partner.products.index') }}" class="btn-secondary">← Kembali</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('partner.products.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf

        <section class="card-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                <div>
                    <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">1. Foto Produk & AI Auto-Listing</h2>
                    <p class="mt-0.5 text-xs text-ink-muted">Unggah foto baju terlebih dahulu, lalu klik <strong>Isi Otomatis dengan AI</strong> untuk mengisi nama, kategori, warna, harga, dan deskripsi.</p>
                </div>
            </div>
            <div class="mt-4 flex gap-2">
                <button type="button" id="tab-btn-upload" onclick="switchTab('upload')" class="btn-editorial-sm flex-1 bg-charcoal text-white">Upload File</button>
                <button type="button" id="tab-btn-url" onclick="switchTab('url')" class="btn-editorial-sm flex-1 border border-border-strong bg-surface text-ink-muted">Pakai URL</button>
            </div>
            <div id="tab-upload" class="mt-4">
                <label for="p-img-file" class="label-editorial">Upload Foto Utama (maks 2MB)</label>
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                    <input id="p-img-file" type="file" name="image_file" accept="image/*" onchange="previewFile(this)" class="input-editorial flex-1 file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    <button
                        type="button"
                        id="ai-autofill-btn"
                        onclick="runAiAutoListing()"
                        class="btn-primary shrink-0 px-4 py-2.5 text-xs"
                    >
                        Isi Otomatis dengan AI
                    </button>
                </div>
                <p id="ai-autofill-status" class="mt-2 hidden rounded-lg border px-3 py-2 text-xs font-semibold"></p>
                <img id="file-preview" src="" alt="Preview" class="mt-3 hidden max-h-44 rounded-lg border border-border object-cover">
            </div>
            <div id="tab-url" class="mt-4 hidden">
                <label for="p-img-url" class="label-editorial">URL Foto</label>
                <input id="p-img-url" type="url" name="image" value="{{ old('image') }}" placeholder="https://..." oninput="previewUrl(this.value)" class="input-editorial">
                <img id="url-preview" src="" alt="Preview" class="mt-3 hidden max-h-40 rounded-lg border border-border object-cover">
            </div>

            <div class="mt-5 border-t border-border pt-4">
                <label for="p-gallery" class="label-editorial">Foto Galeri Tambahan (opsional, maks 5 foto — belakang, tag brand, detail bahan/minus)</label>
                <input id="p-gallery" type="file" name="gallery_images[]" multiple accept=".jpg,.jpeg,.png,.webp" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                <p class="mt-1 text-xs text-ink-muted">Pembeli thrift jauh lebih percaya jika ada foto tag, belakang, dan detail bahan.</p>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">2. Info Dasar</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="p-name" class="label-editorial">Nama Produk *</label>
                    <input id="p-name" type="text" name="name" value="{{ old('name') }}" required class="input-editorial">
                </div>
                <div>
                    <label for="p-brand" class="label-editorial">Brand *</label>
                    <input id="p-brand" type="text" name="brand" value="{{ old('brand') }}" required class="input-editorial">
                </div>
                <div>
                    <label for="p-type" class="label-editorial">Tipe Produk *</label>
                    <select id="p-type" name="product_type" required class="input-editorial">
                        @foreach($productTypes as $val => $type)
                            <option value="{{ $val }}" @selected(old('product_type', 'hoodie') === $val)>{{ $type['emoji'] }} {{ $type['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="p-style" class="label-editorial">Gaya</label>
                    <select id="p-style" name="style_type" class="input-editorial">
                        <option value="">-- Pilih Gaya --</option>
                        @foreach($styleTypes as $val => $label)
                            <option value="{{ $val }}" @selected(old('style_type') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="p-price" class="label-editorial">Harga (Rp) *</label>
                    <input id="p-price" type="number" name="price" value="{{ old('price') }}" min="0" required class="input-editorial tabular-nums">
                </div>
                <div>
                    <label for="p-size" class="label-editorial">Ukuran *</label>
                    <input id="p-size" type="text" name="size" value="{{ old('size') }}" placeholder="S / M / L / XL" required class="input-editorial">
                </div>
                <div>
                    <label for="p-cond" class="label-editorial">Kondisi *</label>
                    <input id="p-cond" type="text" name="condition" value="{{ old('condition') }}" placeholder="9/10 atau Sangat Baik" required class="input-editorial">
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Deskripsi & Cerita</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="p-desc" class="label-editorial">Deskripsi Produk *</label>
                    <textarea id="p-desc" name="description" rows="4" required class="input-editorial">{{ old('description') }}</textarea>
                </div>
                <div>
                    <label for="p-story" class="label-editorial">Cerita di Balik Produk (opsional)</label>
                    <textarea id="p-story" name="story" rows="2" placeholder="Cerita unik produk ini — ditemukan di mana, kondisi spesial, dll." class="input-editorial">{{ old('story') }}</textarea>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Panduan Ukuran (Size Chart)</h2>
            <label class="mt-4 inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" id="has_size_chart" name="has_size_chart" value="1" onchange="toggleSizeChart(this)" class="h-4 w-4 accent-accent">
                <span>Tambahkan panduan ukuran untuk produk ini</span>
            </label>
            <div id="size-chart-wrap" class="mt-4 hidden">
                <p class="mb-2 text-xs text-ink-muted">Isi ukuran dalam cm. Pelanggan akan melihat tabel ini di halaman detail produk.</p>
                <div class="table-wrap">
                    <table class="table-editorial text-xs" id="size-chart-table">
                        <thead>
                            <tr>
                                @foreach($sizeChartColumns as $key => $label)
                                    <th>{{ $label }}</th>
                                @endforeach
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="size-chart-body">
                            @foreach($sizeChartDefaults as $i => $row)
                                <tr>
                                    @foreach($sizeChartColumns as $key => $label)
                                        <td><input type="text" name="size_chart[{{ $i }}][{{ $key }}]" value="{{ $row[$key] ?? '' }}" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-center text-xs"></td>
                                    @endforeach
                                    <td><button type="button" onclick="this.closest('tr').remove()" class="font-bold text-accent">✕</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <button type="button" onclick="addSizeRow()" class="btn-editorial-sm mt-3 border border-border-strong bg-surface text-ink">+ Tambah Baris</button>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Detail Kondisi Thrift & Pengukuran Cepat</h2>
            <div class="mt-4 space-y-4">
                <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                    <input type="checkbox" name="is_washed" value="1" @checked(old('is_washed', true)) class="h-4 w-4 accent-accent">
                    <span>✓ Sudah dicuci / laundry & siap pakai</span>
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="p-chest" class="label-editorial">Lebar Dada / LD (cm)</label>
                        <input id="p-chest" type="number" name="chest_cm" min="20" max="200" value="{{ old('chest_cm') }}" placeholder="Contoh: 56" class="input-editorial">
                    </div>
                    <div>
                        <label for="p-length" class="label-editorial">Panjang / P (cm)</label>
                        <input id="p-length" type="number" name="length_cm" min="20" max="220" value="{{ old('length_cm') }}" placeholder="Contoh: 70" class="input-editorial">
                    </div>
                </div>
                <div>
                    <label for="p-defects" class="label-editorial">Catatan Minus / Defect (kosongkan jika mulus)</label>
                    <textarea id="p-defects" name="defect_notes" rows="2" placeholder="Misal: sedikit fading natural di lengan kiri, sablon masih utuh." class="input-editorial">{{ old('defect_notes') }}</textarea>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Varian Produk (Opsional)</h2>
            <label class="mt-4 inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" id="has_variants" name="has_variants" value="1" onchange="toggleVariants(this)" @checked(old('has_variants')) class="h-4 w-4 accent-accent">
                <span>Produk ini memiliki varian (size/harga berbeda)</span>
            </label>
            <div id="variants-wrap" class="mt-4 {{ old('has_variants') ? '' : 'hidden' }}">
                <div class="table-wrap">
                    <table class="table-editorial text-xs">
                        <thead><tr><th>Ukuran</th><th>Harga (Rp)</th><th>Stok</th><th></th></tr></thead>
                        <tbody id="variants-body">
                            <tr>
                                <td><input type="text" name="variants[0][size]" placeholder="M" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                <td><input type="number" name="variants[0][price]" placeholder="150000" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                <td><input type="number" name="variants[0][stock]" placeholder="1" min="0" class="w-full rounded-md border border-border-strong px-2 py-1.5 text-xs"></td>
                                <td><button type="button" onclick="this.closest('tr').remove()" class="font-bold text-accent">✕</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" onclick="addVariantRow()" class="btn-editorial-sm mt-3 border border-border-strong bg-surface text-ink">+ Tambah Varian</button>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Status & Stok</h2>
            <div class="mt-4 max-w-xs">
                <label for="p-stock" class="label-editorial">Jumlah Stok *</label>
                <input id="p-stock" type="number" name="stock" value="{{ old('stock', 1) }}" min="0" class="input-editorial tabular-nums">
            </div>
            <div class="mt-4 flex flex-wrap gap-6">
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                    <input type="checkbox" id="is_active" name="is_active" value="1" @checked(old('is_active', '1')) class="h-4 w-4 accent-accent">
                    <span>Aktif di Katalog</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-semibold text-ink">
                    <input type="checkbox" id="is_new_arrival" name="is_new_arrival" value="1" @checked(old('is_new_arrival')) class="h-4 w-4 accent-accent">
                    <span>Tandai New Arrival</span>
                </label>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary px-6">Simpan Produk</button>
            <a href="{{ route('partner.products.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    @push('scripts')
    <script>
        const sizeColumns = @json(array_keys($sizeChartColumns));
        let sizeRowIndex = {{ count($sizeChartDefaults) }};
        let varRowIndex = 1;

        function toggleSizeChart(cb) {
            document.getElementById('size-chart-wrap').classList.toggle('hidden', !cb.checked);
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
        function switchTab(tab) {
            const up = document.getElementById('tab-upload');
            const ur = document.getElementById('tab-url');
            const bUp = document.getElementById('tab-btn-upload');
            const bUr = document.getElementById('tab-btn-url');
            const isUpload = tab === 'upload';
            up.classList.toggle('hidden', !isUpload);
            ur.classList.toggle('hidden', isUpload);
            bUp.className = 'btn-editorial-sm flex-1 ' + (isUpload ? 'bg-charcoal text-white' : 'border border-border-strong bg-surface text-ink-muted');
            bUr.className = 'btn-editorial-sm flex-1 ' + (!isUpload ? 'bg-charcoal text-white' : 'border border-border-strong bg-surface text-ink-muted');
        }
        function previewFile(input) {
            const img = document.getElementById('file-preview');
            if (input.files && input.files[0]) {
                img.src = URL.createObjectURL(input.files[0]);
                img.classList.remove('hidden');
            }
        }
        function previewUrl(url) {
            const img = document.getElementById('url-preview');
            if (url) {
                img.src = url;
                img.classList.remove('hidden');
            } else {
                img.classList.add('hidden');
            }
        }

        async function runAiAutoListing() {
            const fileInput = document.getElementById('p-img-file');
            const statusEl = document.getElementById('ai-autofill-status');
            const btn = document.getElementById('ai-autofill-btn');

            if (!fileInput.files || !fileInput.files[0]) {
                statusEl.textContent = 'Pilih file foto produk terlebih dahulu sebelum menjalankan AI Auto-Listing.';
                statusEl.className = 'mt-2 rounded-lg border border-accent/30 bg-accent-tint px-3 py-2 text-xs font-semibold text-accent';
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Menganalisa foto...';
            statusEl.textContent = 'Sedang membaca warna, jenis pakaian, dan menyusun deskripsi...';
            statusEl.className = 'mt-2 rounded-lg border border-border bg-canvas px-3 py-2 text-xs font-semibold text-ink-muted';

            try {
                const formData = new FormData();
                formData.append('image', fileInput.files[0]);

                const res = await fetch('{{ route("partner.products.ai-analyze") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const json = await res.json();
                if (!res.ok || !json.ok) {
                    throw new Error(json.message || 'Gagal menganalisa foto.');
                }

                const d = json.data;
                if (d.name) document.getElementById('p-name').value = d.name;
                if (d.brand) document.getElementById('p-brand').value = d.brand;
                if (d.product_type) document.getElementById('p-type').value = d.product_type;
                if (d.style_type) document.getElementById('p-style').value = d.style_type;
                if (d.price) document.getElementById('p-price').value = d.price;
                if (d.size) document.getElementById('p-size').value = d.size;
                if (d.condition) document.getElementById('p-cond').value = d.condition;
                if (d.description) document.getElementById('p-desc').value = d.description;
                if (d.chest_cm) document.getElementById('p-chest').value = d.chest_cm;
                if (d.length_cm) document.getElementById('p-length').value = d.length_cm;

                const engineLbl = d.engine === 'gemini' ? 'Gemini Vision AI' : 'Smart AI ThriftHub';
                statusEl.textContent = `Form berhasil diisi otomatis oleh ${engineLbl} (warna terdeteksi: ${d.color || 'Netral'}). Silakan periksa kembali sebelum menyimpan.`;
                statusEl.className = 'mt-2 rounded-lg border border-sage/30 bg-sage-tint/70 px-3 py-2 text-xs font-semibold text-sage';
            } catch (err) {
                statusEl.textContent = err.message || 'Terjadi kesalahan saat menganalisa foto.';
                statusEl.className = 'mt-2 rounded-lg border border-accent/30 bg-accent-tint px-3 py-2 text-xs font-semibold text-accent';
            } finally {
                btn.disabled = false;
                btn.textContent = 'Isi Otomatis dengan AI';
            }
        }
    </script>
    @endpush
</x-layouts.dashboard>
