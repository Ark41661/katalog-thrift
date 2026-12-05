<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Tulis Artikel Baru"
    subtitle="Buat artikel editorial, panduan mix & match, atau tips perawatan thrift."
    active="articles"
>
    <x-slot:actions>
        <a href="{{ route('admin.articles.index') }}" class="btn-secondary">← Daftar Artikel</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('admin.articles.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Artikel</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="a-title" class="label-editorial">Judul Artikel *</label>
                    <input id="a-title" type="text" name="title" value="{{ old('title') }}" required placeholder="Contoh: 5 Cara Styling Hoodie untuk Sehari-hari" class="input-editorial">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="a-cat" class="label-editorial">Kategori *</label>
                        <select id="a-cat" name="category" required class="input-editorial">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $val => $label)
                                <option value="{{ $val }}" @selected(old('category') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="a-author" class="label-editorial">Penulis</label>
                        <input id="a-author" type="text" name="author" value="{{ old('author', 'Admin') }}" class="input-editorial">
                    </div>
                </div>

                <div>
                    <p class="label-editorial">Cover Image</p>
                    <div class="mb-3 flex gap-2">
                        <button type="button" id="tab-file-btn" onclick="switchCoverTab('file')" class="btn-editorial-sm flex-1 bg-charcoal text-white">Upload File</button>
                        <button type="button" id="tab-url-btn" onclick="switchCoverTab('url')" class="btn-editorial-sm flex-1 border border-border-strong bg-surface text-ink-muted">Pakai URL</button>
                    </div>
                    <div id="cover-file-wrap">
                        <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewCover(this)" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        <p class="mt-1 text-xs text-ink-muted">JPG/PNG/WEBP, maks 10MB. File besar otomatis dikompresi saat disimpan.</p>
                        <img id="cover-preview" src="" alt="Preview" class="mt-3 hidden max-h-36 rounded-lg border border-border object-cover">
                    </div>
                    <div id="cover-url-wrap" class="hidden">
                        <input type="url" name="cover_image" value="{{ old('cover_image') }}" placeholder="https://..." oninput="previewCoverUrl(this.value)" class="input-editorial">
                        <img id="cover-url-preview" src="" alt="Preview" class="mt-3 hidden max-h-36 rounded-lg border border-border object-cover">
                    </div>
                </div>

                <div>
                    <label for="a-excerpt" class="label-editorial">Excerpt / Ringkasan (maks 300 karakter)</label>
                    <textarea id="a-excerpt" name="excerpt" rows="2" maxlength="300" class="input-editorial">{{ old('excerpt') }}</textarea>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Isi Artikel</h2>
            <p class="mt-3 text-xs text-ink-muted">Tulis dengan teks biasa. Tekan Enter untuk baris baru.</p>
            <textarea name="content" rows="12" required oninput="updatePreview(this.value)" placeholder="Tulis isi artikel di sini..." class="input-editorial mt-3">{{ old('content') }}</textarea>
            <p class="label-editorial mt-4">Live Preview</p>
            <div id="preview" class="max-h-72 overflow-y-auto rounded-xl border border-border bg-canvas p-4 text-sm leading-relaxed whitespace-pre-line text-ink">Preview akan muncul di sini...</div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published')) class="h-4 w-4 accent-accent">
                <span>Terbitkan sekarang (tampil ke publik)</span>
            </label>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary px-6">Simpan Artikel</button>
            <a href="{{ route('admin.articles.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    @push('scripts')
    <script>
        function updatePreview(text) {
            document.getElementById('preview').textContent = text || 'Preview akan muncul di sini...';
        }
        function switchCoverTab(tab) {
            const isFile = tab === 'file';
            document.getElementById('cover-file-wrap').classList.toggle('hidden', !isFile);
            document.getElementById('cover-url-wrap').classList.toggle('hidden', isFile);
            document.getElementById('tab-file-btn').className = 'btn-editorial-sm flex-1 ' + (isFile ? 'bg-charcoal text-white' : 'border border-border-strong bg-surface text-ink-muted');
            document.getElementById('tab-url-btn').className  = 'btn-editorial-sm flex-1 ' + (!isFile ? 'bg-charcoal text-white' : 'border border-border-strong bg-surface text-ink-muted');
        }
        function previewCover(input) {
            const img = document.getElementById('cover-preview');
            if (input.files && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.classList.remove('hidden'); }
        }
        function previewCoverUrl(url) {
            const img = document.getElementById('cover-url-preview');
            if (url) { img.src = url; img.classList.remove('hidden'); } else img.classList.add('hidden');
        }
    </script>
    @endpush
</x-layouts.dashboard>
