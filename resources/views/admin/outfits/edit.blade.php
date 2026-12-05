<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    :title="'Edit Outfit: ' . $outfit->title"
    subtitle="Perbarui produk, foto cover, video, dan titik hotspot lookbook."
    active="outfits"
>
    <x-slot:actions>
        <a href="{{ route('admin.outfits.index') }}" class="btn-secondary">← Daftar Outfit</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('admin.outfits.update', $outfit) }}" id="outfit-form" enctype="multipart/form-data" class="max-w-4xl space-y-6">
        @csrf
        @method('PUT')

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Outfit</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="eo-title" class="label-editorial">Judul Outfit *</label>
                    <input id="eo-title" type="text" name="title" value="{{ old('title', $outfit->title) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="eo-desc" class="label-editorial">Deskripsi</label>
                    <textarea id="eo-desc" name="description" rows="2" class="input-editorial">{{ old('description', $outfit->description) }}</textarea>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="eo-style" class="label-editorial">Gaya</label>
                        <select id="eo-style" name="style_type" class="input-editorial">
                            <option value="">-- Pilih Gaya --</option>
                            @foreach($styleTypes as $val => $label)
                                <option value="{{ $val }}" @selected(old('style_type', $outfit->style_type) === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end pb-2">
                        <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
                            <input type="checkbox" id="is_active" name="is_active" value="1" @checked($outfit->is_active) class="h-4 w-4 accent-accent">
                            <span>Tampilkan di Lookbook</span>
                        </label>
                    </div>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pilih Produk (2–6 item)</h2>
            <input type="search" placeholder="Cari nama produk atau brand..." oninput="filterProducts(this.value)" class="input-editorial my-3">
            <div class="grid max-h-[400px] grid-cols-2 gap-3 overflow-y-auto rounded-xl border border-border bg-canvas p-3 sm:grid-cols-3 md:grid-cols-4">
                @foreach($products as $p)
                    @php $isSel = $outfit->products->contains($p->id); @endphp
                    <button
                        type="button"
                        id="item-{{ $p->id }}"
                        class="product-item relative overflow-hidden rounded-xl border-2 text-left transition-all hover:border-charcoal {{ $isSel ? 'border-accent bg-accent-tint/40' : 'border-border bg-surface' }}"
                        data-id="{{ $p->id }}"
                        data-name="{{ strtolower($p->name) }}"
                        data-brand="{{ strtolower($p->brand) }}"
                        onclick="toggleProduct({{ $p->id }}, '{{ addslashes($p->name) }}', '{{ addslashes($p->brand) }}', '{{ $p->size }}', '{{ $p->image_url }}', '{{ addslashes($p->partner?->store_name ?? '') }}', this)"
                    >
                        <span class="product-item-badge absolute top-2 right-2 h-6 w-6 items-center justify-center rounded-full bg-accent text-xs font-extrabold text-white {{ $isSel ? 'flex' : 'hidden' }}" id="badge-{{ $p->id }}">✓</span>
                        <div class="aspect-square bg-surface-muted"><img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" class="h-full w-full object-cover"></div>
                        <div class="p-2.5">
                            <p class="line-clamp-2 text-xs font-bold text-ink">{{ $p->name }}</p>
                            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $p->brand }} · {{ $p->size }}</p>
                            <p class="mt-0.5 truncate text-[11px] font-semibold text-cobalt">{{ $p->partner?->store_name }}</p>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Produk Terpilih</h2>
            <div class="mt-4 space-y-2" id="selected-list"></div>
            <div id="hidden-inputs"></div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Foto / Video Sinematik</h2>
            <div class="mt-4 space-y-4">
                @if($outfit->cover_image)
                    <img src="{{ Str::startsWith($outfit->cover_image, 'http') ? $outfit->cover_image : asset('storage/'.$outfit->cover_image) }}" alt="Cover saat ini" class="max-h-48 rounded-xl border border-border object-cover" id="existing-cover">
                @endif
                <div>
                    <label for="cover-input" class="label-editorial">Ganti Cover Image</label>
                    <input type="file" name="cover_image" accept="image/*" id="cover-input" onchange="previewCover(this)" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                </div>
                <div>
                    <label for="eo-video" class="label-editorial">URL Video</label>
                    <input id="eo-video" type="url" name="cover_video" value="{{ old('cover_video', $outfit->cover_video) }}" placeholder="https://..." class="input-editorial">
                </div>
                <div id="hotspot-section" class="{{ $outfit->cover_image ? '' : 'hidden' }} pt-2">
                    <p class="label-editorial">Hotspot Interaktif</p>
                    <div class="mb-3 flex flex-wrap gap-2" id="hotspot-product-list"></div>
                    <div class="relative max-w-md cursor-crosshair overflow-hidden rounded-xl border-2 border-border-strong bg-charcoal" id="hotspot-canvas" onclick="placeHotspot(event)">
                        <img id="cover-preview" src="{{ $outfit->cover_image ? (Str::startsWith($outfit->cover_image, 'http') ? $outfit->cover_image : asset('storage/'.$outfit->cover_image)) : '' }}" alt="Cover" class="aspect-[4/5] w-full object-cover">
                        <div id="hotspot-dots"></div>
                    </div>
                    <div id="hotspot-hidden"></div>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" id="submit-btn" class="btn-primary px-6">Simpan Perubahan</button>
            <a href="{{ route('admin.outfits.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    @php
        $existingItems = $outfit->items
            ->filter(fn($i) => $i->product !== null)
            ->map(fn($i) => [
                'id'    => $i->product->id,
                'name'  => $i->product->name,
                'brand' => $i->product->brand,
                'size'  => $i->product->size,
                'image' => $i->product->image_url,
                'store' => $i->product->partner?->store_name,
                'note'  => $i->note,
            ])
            ->values();

        $existingHotspots = $outfit->items
            ->filter(fn($i) => $i->hotspot_x !== null && $i->hotspot_y !== null)
            ->mapWithKeys(fn($i) => [
                $i->product_id => ['x' => $i->hotspot_x, 'y' => $i->hotspot_y],
            ]);
    @endphp

    @push('scripts')
    <script>
        const existingItems = @json($existingItems);
        const existingHotspots = @json($existingHotspots);

        const selected = [...existingItems];
        const hotspots = { ...existingHotspots };
        let activeHotspotProduct = null;
        renderSelected();
        renderHotspotProducts();

        function toggleProduct(id, name, brand, size, image, store, cardEl) {
            const idx = selected.findIndex((p) => p.id === id);
            const badge = document.getElementById('badge-' + id);
            if (idx > -1) {
                selected.splice(idx, 1);
                cardEl.classList.remove('border-accent', 'bg-accent-tint/40');
                badge.classList.add('hidden'); badge.classList.remove('flex');
            } else {
                if (selected.length >= 6) { alert('Maksimal 6 produk per outfit.'); return; }
                selected.push({ id, name, brand, size, image, store, note: '' });
                cardEl.classList.add('border-accent', 'bg-accent-tint/40');
                badge.classList.remove('hidden'); badge.classList.add('flex');
            }
            renderSelected();
            renderHotspotProducts();
        }
        function previewCover(input) {
            const section = document.getElementById('hotspot-section');
            const img = document.getElementById('cover-preview');
            if (input.files && input.files[0]) {
                img.src = URL.createObjectURL(input.files[0]);
                section.classList.remove('hidden');
                renderHotspotProducts();
            }
        }
        function renderHotspotProducts() {
            const list = document.getElementById('hotspot-product-list');
            if (!list || selected.length === 0) return;
            list.innerHTML = selected.map((p, i) => `
                <button type="button" onclick="setActiveHotspot(${p.id})"
                    class="rounded-lg border px-3 py-1.5 text-xs font-bold ${activeHotspotProduct === p.id ? 'border-accent bg-accent text-white' : (hotspots[p.id] ? 'border-sage bg-sage-tint/60 text-sage' : 'border-border-strong bg-surface text-ink')}">
                    ${i + 1}. ${p.name.substring(0, 22)}${hotspots[p.id] ? ' ✓' : ''}
                </button>
            `).join('');
            renderHotspotDots();
        }
        function setActiveHotspot(id) { activeHotspotProduct = id; renderHotspotProducts(); }
        function placeHotspot(e) {
            if (!activeHotspotProduct) { alert('Pilih produk dulu, lalu klik pada foto.'); return; }
            const rect = e.currentTarget.getBoundingClientRect();
            hotspots[activeHotspotProduct] = {
                x: ((e.clientX - rect.left) / rect.width * 100).toFixed(1),
                y: ((e.clientY - rect.top) / rect.height * 100).toFixed(1),
            };
            renderHotspotProducts();
            syncHotspotInputs();
        }
        function renderHotspotDots() {
            const dots = document.getElementById('hotspot-dots');
            if (!dots) return;
            dots.innerHTML = '';
            selected.forEach((p, i) => {
                if (hotspots[p.id]) {
                    const dot = document.createElement('div');
                    dot.className = 'pointer-events-none absolute flex h-6 w-6 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-white text-[11px] font-extrabold text-charcoal shadow-lg ring-4 ring-white/40';
                    dot.style.left = hotspots[p.id].x + '%';
                    dot.style.top = hotspots[p.id].y + '%';
                    dot.textContent = i + 1;
                    dots.appendChild(dot);
                }
            });
        }
        function syncHotspotInputs() {
            const hidden = document.getElementById('hotspot-hidden');
            hidden.innerHTML = '';
            Object.entries(hotspots).forEach(([id, pos]) => {
                hidden.innerHTML += `<input type="hidden" name="hotspots[${id}][x]" value="${pos.x}">`;
                hidden.innerHTML += `<input type="hidden" name="hotspots[${id}][y]" value="${pos.y}">`;
            });
        }
        function renderSelected() {
            const list = document.getElementById('selected-list');
            const hidden = document.getElementById('hidden-inputs');
            hidden.innerHTML = '';
            if (selected.length === 0) {
                list.innerHTML = '<p class="py-4 text-center text-sm text-ink-muted">Belum ada produk dipilih.</p>';
                renderHotspotProducts();
                return;
            }
            list.innerHTML = selected.map((p) => `
                <div class="flex flex-wrap items-center gap-3 rounded-xl border border-border bg-canvas p-3">
                    <img src="${p.image}" alt="${p.name}" class="h-11 w-11 rounded-lg border border-border object-cover">
                    <div class="min-w-[160px] flex-1">
                        <p class="text-sm font-bold text-ink">${p.name}</p>
                        <p class="text-xs text-ink-muted">${p.brand} · Size ${p.size} · ${p.store || ''}</p>
                    </div>
                    <input type="text" placeholder="Catatan (opsional)" id="note-${p.id}" value="${p.note || ''}" class="min-w-[160px] flex-1 rounded-lg border border-border-strong bg-surface px-3 py-1.5 text-xs">
                    <button type="button" onclick="removeProduct(${p.id})" class="btn-editorial-sm bg-accent-tint text-accent">✕</button>
                </div>
            `).join('');
            selected.forEach((p) => { hidden.innerHTML += `<input type="hidden" name="products[]" value="${p.id}">`; });
            renderHotspotProducts();
        }
        function removeProduct(id) {
            const idx = selected.findIndex((p) => p.id === id);
            if (idx > -1) selected.splice(idx, 1);
            delete hotspots[id];
            const badge = document.getElementById('badge-' + id);
            if (badge) {
                badge.classList.add('hidden'); badge.classList.remove('flex');
                badge.closest('.product-item')?.classList.remove('border-accent', 'bg-accent-tint/40');
            }
            renderSelected();
            syncHotspotInputs();
        }
        function filterProducts(q) {
            const term = q.toLowerCase();
            document.querySelectorAll('.product-item').forEach((item) => {
                item.style.display = (item.dataset.name.includes(term) || item.dataset.brand.includes(term)) ? '' : 'none';
            });
        }
        document.getElementById('outfit-form').addEventListener('submit', () => {
            const hidden = document.getElementById('hidden-inputs');
            selected.forEach((p) => {
                const noteEl = document.getElementById('note-' + p.id);
                if (noteEl && noteEl.value) {
                    hidden.innerHTML += `<input type="hidden" name="notes[${p.id}]" value="${noteEl.value}">`;
                }
            });
            syncHotspotInputs();
        });
    </script>
    @endpush
</x-layouts.dashboard>
