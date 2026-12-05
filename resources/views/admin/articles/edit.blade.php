<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Edit Artikel"
    :subtitle="$article->title"
    active="articles"
>
    <x-slot:actions>
        <a href="{{ route('admin.articles.index') }}" class="btn-secondary">← Daftar Artikel</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('admin.articles.update', $article) }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Artikel</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="ea-title" class="label-editorial">Judul Artikel *</label>
                    <input id="ea-title" type="text" name="title" value="{{ old('title', $article->title) }}" required class="input-editorial">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ea-cat" class="label-editorial">Kategori *</label>
                        <select id="ea-cat" name="category" required class="input-editorial">
                            @foreach($categories as $val => $label)
                                <option value="{{ $val }}" @selected(old('category', $article->category) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ea-author" class="label-editorial">Penulis</label>
                        <input id="ea-author" type="text" name="author" value="{{ old('author', $article->author) }}" class="input-editorial">
                    </div>
                </div>

                <div>
                    <p class="label-editorial">Cover Image</p>
                    @if($article->cover_image_url)
                        <img src="{{ $article->cover_image_url }}" alt="Cover saat ini" class="mb-3 max-h-36 rounded-lg border border-border object-cover">
                    @elseif($article->cover_image)
                        <div class="mb-3 rounded-lg border border-amber/30 bg-amber-tint/70 px-3 py-2 text-xs text-amber">Cover saat ini tidak valid. Unggah gambar baru di bawah.</div>
                    @endif
                    <div class="mb-3 flex gap-2">
                        <button type="button" id="tab-file-btn" onclick="switchCoverTab('file')" class="btn-editorial-sm flex-1 bg-charcoal text-white">Upload File Baru</button>
                        <button type="button" id="tab-url-btn" onclick="switchCoverTab('url')" class="btn-editorial-sm flex-1 border border-border-strong bg-surface text-ink-muted">Pakai URL</button>
                    </div>
                    <div id="cover-file-wrap">
                        <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewCover(this)" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                        <img id="cover-preview" src="" alt="Preview" class="mt-3 hidden max-h-36 rounded-lg border border-border object-cover">
                    </div>
                    <div id="cover-url-wrap" class="hidden">
                        <input type="url" name="cover_image" value="{{ old('cover_image', str_starts_with($article->cover_image ?? '', 'http') ? $article->cover_image : '') }}" placeholder="https://..." oninput="previewCoverUrl(this.value)" class="input-editorial">
                        <img id="cover-url-preview" src="{{ $article->cover_image_url }}" alt="Preview" class="mt-3 max-h-36 rounded-lg border border-border object-cover {{ $article->cover_image_url ? '' : 'hidden' }}">
                    </div>
                </div>

                <div>
                    <label for="ea-excerpt" class="label-editorial">Excerpt</label>
                    <textarea id="ea-excerpt" name="excerpt" rows="2" maxlength="300" class="input-editorial">{{ old('excerpt', $article->excerpt) }}</textarea>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Isi Artikel</h2>
            <textarea name="content" rows="12" required oninput="updatePreview(this.value)" class="input-editorial mt-4">{{ old('content', $article->content) }}</textarea>
            <p class="label-editorial mt-4">Live Preview</p>
            <div id="preview" class="max-h-72 overflow-y-auto rounded-xl border border-border bg-canvas p-4 text-sm leading-relaxed whitespace-pre-line text-ink">{{ $article->content }}</div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                <input type="checkbox" id="is_published" name="is_published" value="1" @checked(old('is_published', $article->is_published)) class="h-4 w-4 accent-accent">
                <span>Terbitkan (tampil ke publik)</span>
            </label>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn-primary px-6">Simpan Perubahan</button>
            <a href="{{ route('admin.articles.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    @push('scripts')
    <script>
        function updatePreview(text) { document.getElementById('preview').textContent = text; }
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
