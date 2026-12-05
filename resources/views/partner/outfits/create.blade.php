<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Buat Outfit Baru"
    subtitle="Pilih 2–6 produk dari tokomu sendiri atau produk mitra lain untuk mix & match lintas toko."
    active="outfits"
>
    <x-slot:actions>
        <a href="{{ route('partner.outfits.index') }}" class="btn-secondary">← Kembali</a>
    </x-slot:actions>

    <form method="POST" action="{{ route('partner.outfits.store') }}" id="outfit-form" class="max-w-4xl space-y-6">
        @csrf

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Outfit</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label for="outfit-title" class="label-editorial">Judul Outfit *</label>
                    <input id="outfit-title" type="text" name="title" value="{{ old('title') }}" placeholder="Contoh: Casual Street Look" required class="input-editorial">
                </div>
                <div>
                    <label for="outfit-desc" class="label-editorial">Deskripsi (opsional)</label>
                    <textarea id="outfit-desc" name="description" rows="3" placeholder="Ceritakan konsep outfit ini..." class="input-editorial">{{ old('description') }}</textarea>
                </div>
                <div>
                    <label for="outfit-style" class="label-editorial">Gaya</label>
                    <select id="outfit-style" name="style_type" class="input-editorial">
                        <option value="">-- Pilih Gaya --</option>
                        @foreach($styleTypes as $val => $label)
                            <option value="{{ $val }}" @selected(old('style_type') === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Pilih Produk (2–6 item)</h2>
            <div class="mt-4">
                <input type="search" placeholder="Cari nama produk, brand, atau toko..." oninput="filterProducts(this.value)" class="input-editorial mb-4">
                <div class="grid max-h-[420px] grid-cols-2 gap-3 overflow-y-auto rounded-xl border border-border bg-canvas p-3 sm:grid-cols-3 md:grid-cols-4">
                    @foreach($products as $p)
                        <button
                            type="button"
                            class="product-item group relative overflow-hidden rounded-xl border-2 border-border bg-surface text-left transition-all hover:border-charcoal"
                            data-id="{{ $p->id }}"
                            data-name="{{ strtolower($p->name) }}"
                            data-brand="{{ strtolower($p->brand) }}"
                            data-store="{{ strtolower($p->partner?->store_name ?? '') }}"
                            onclick="toggleProduct({{ $p->id }}, '{{ addslashes($p->name) }}', '{{ addslashes($p->brand) }}', '{{ $p->size }}', '{{ $p->image_url }}', '{{ addslashes($p->partner?->store_name ?? '') }}', {{ $p->partner_id === $partner->id ? 'true' : 'false' }}, this)"
                        >
                            <span class="product-item-badge absolute top-2 right-2 hidden h-6 w-6 items-center justify-center rounded-full bg-accent text-xs font-extrabold text-white" id="badge-{{ $p->id }}">✓</span>
                            <div class="aspect-square w-full overflow-hidden bg-surface-muted">
                                <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" class="h-full w-full object-cover">
                            </div>
                            <div class="p-2.5">
                                <p class="line-clamp-2 text-xs font-bold text-ink">{{ $p->name }}</p>
                                <p class="mt-0.5 text-[11px] text-ink-muted">{{ $p->brand }} · {{ $p->size }}</p>
                                <p class="mt-1 text-[11px] font-semibold {{ $p->partner_id === $partner->id ? 'text-sage' : 'text-cobalt' }}">
                                    {{ $p->partner_id === $partner->id ? '★ Toko Saya' : ($p->partner?->store_name ?? '') }}
                                </p>
                            </div>
                        </button>
                    @endforeach
                </div>
                <p class="mt-2 text-xs text-ink-muted">★ Hijau = produk dari toko kamu sendiri · Biru = produk mitra lain</p>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Produk Terpilih</h2>
            <div id="selected-list" class="mt-4 space-y-2">
                <p class="py-4 text-center text-sm text-ink-muted">Belum ada produk dipilih.</p>
            </div>
            <div id="hidden-inputs"></div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button type="submit" id="submit-btn" disabled class="btn-primary px-6">Pilih min. 2 produk</button>
            <a href="{{ route('partner.outfits.index') }}" class="btn-secondary">Batal</a>
        </div>
    </form>

    @push('scripts')
    <script>
        const selected = [];
        function toggleProduct(id, name, brand, size, image, store, isMine, cardEl) {
            const idx = selected.findIndex((p) => p.id === id);
            const badge = document.getElementById('badge-' + id);
            if (idx > -1) {
                selected.splice(idx, 1);
                cardEl.classList.remove('border-accent', 'bg-accent-tint/40');
                badge.classList.add('hidden');
                badge.classList.remove('flex');
            } else {
                if (selected.length >= 6) { alert('Maksimal 6 produk.'); return; }
                selected.push({ id, name, brand, size, image, store, isMine });
                cardEl.classList.add('border-accent', 'bg-accent-tint/40');
                badge.classList.remove('hidden');
                badge.classList.add('flex');
            }
            renderSelected();
        }
        function renderSelected() {
            const list = document.getElementById('selected-list');
            const hidden = document.getElementById('hidden-inputs');
            const btn = document.getElementById('submit-btn');
            hidden.innerHTML = '';
            if (!selected.length) {
                list.innerHTML = '<p class="py-4 text-center text-sm text-ink-muted">Belum ada produk dipilih.</p>';
                btn.disabled = true;
                btn.textContent = 'Pilih min. 2 produk';
                return;
            }
            list.innerHTML = selected.map((p) => `
                <div class="flex items-center gap-3 rounded-xl border border-border bg-canvas p-3">
                    <img src="${p.image}" alt="${p.name}" class="h-11 w-11 rounded-lg border border-border object-cover">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-ink">${p.name}</p>
                        <p class="text-xs text-ink-muted">${p.brand} · Size ${p.size} · <span class="${p.isMine ? 'text-sage' : 'text-cobalt'} font-semibold">${p.isMine ? '★ Toko Saya' : p.store}</span></p>
                    </div>
                    <button type="button" onclick="removeProduct(${p.id})" class="btn-editorial-sm bg-accent-tint text-accent">Hapus</button>
                </div>
            `).join('');
            selected.forEach((p) => { hidden.innerHTML += `<input type="hidden" name="products[]" value="${p.id}">`; });
            btn.disabled = selected.length < 2;
            btn.textContent = selected.length < 2 ? `Pilih min. 2 produk (${selected.length}/2)` : `Simpan Outfit (${selected.length} produk)`;
        }
        function removeProduct(id) {
            const idx = selected.findIndex((p) => p.id === id);
            if (idx > -1) {
                selected.splice(idx, 1);
                const badge = document.getElementById('badge-' + id);
                if (badge) {
                    badge.classList.add('hidden');
                    badge.classList.remove('flex');
                    badge.closest('.product-item')?.classList.remove('border-accent', 'bg-accent-tint/40');
                }
            }
            renderSelected();
        }
        function filterProducts(q) {
            const term = q.toLowerCase();
            document.querySelectorAll('.product-item').forEach((item) => {
                const match = item.dataset.name.includes(term) || item.dataset.brand.includes(term) || item.dataset.store.includes(term);
                item.style.display = match ? '' : 'none';
            });
        }
    </script>
    @endpush
</x-layouts.dashboard>
