<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    :title="'Produk Saya (' . $products->total() . ')'"
    subtitle="Kelola stok, harga, varian, dan status produk toko Anda."
    active="products"
>
    <x-slot:actions>
        <a href="{{ route('partner.products.create') }}" class="btn-primary">+ Tambah Produk</a>
    </x-slot:actions>

    @php
        $activeStatus = $activeStatus ?? 'all';
        $search = $search ?? '';
    @endphp
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-1.5">
            @foreach(['all' => 'Semua', 'available' => 'Tersedia', 'sold' => 'Terjual', 'inactive' => 'Nonaktif'] as $key => $label)
                <a
                    href="{{ route('partner.products.index', array_filter(['status' => $key, 'q' => $search])) }}"
                    class="inline-flex min-h-[36px] items-center rounded-full px-3.5 text-xs font-bold transition-colors {{ $activeStatus === $key ? 'bg-accent text-white' : 'border border-border bg-surface text-ink-muted hover:text-ink' }}"
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('partner.products.index') }}" class="flex items-center gap-2">
            @if($activeStatus !== 'all')
                <input type="hidden" name="status" value="{{ $activeStatus }}">
            @endif
            <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / brand produk..." class="input-editorial w-full py-2 text-xs sm:w-60">
            <button type="submit" class="btn-charcoal py-2 text-xs">Cari</button>
            @if($search !== '' || $activeStatus !== 'all')
                <a href="{{ route('partner.products.index') }}" class="btn-secondary py-2 text-xs">Reset</a>
            @endif
        </form>
    </div>

    @if($products->isEmpty())
        <x-empty-state icon="📦" title="Belum ada produk" description="Tambahkan produk preloved pertamamu agar tampil di katalog utama.">
            <a href="{{ route('partner.products.create') }}" class="btn-primary">+ Tambah Produk Sekarang</a>
        </x-empty-state>
    @else
        <div class="card-surface overflow-hidden">
            <form id="bulk-form" method="POST" action="{{ route('partner.products.bulk-update') }}">
                @csrf
                <input type="hidden" name="action" id="bulk-action" value="">

                <div id="bulk-bar" class="hidden flex-wrap items-center gap-3 border-b border-border bg-surface-muted/70 px-4 py-3">
                    <span id="bulk-count" class="text-xs font-bold text-ink">0 terpilih</span>
                    <select id="bulk-action-select" class="rounded-lg border border-border-strong bg-surface px-3 py-1.5 text-xs font-semibold text-ink">
                        <option value="">-- Aksi Massal --</option>
                        <option value="activate">Aktifkan</option>
                        <option value="deactivate">Nonaktifkan</option>
                        <option value="mark_sold">Tandai Terjual</option>
                        <option value="delete">Hapus</option>
                        <option value="export_csv">Export CSV</option>
                    </select>
                    <button type="button" onclick="bulkAction()" class="btn-editorial-sm bg-charcoal text-white hover:bg-charcoal-soft">Jalankan</button>
                    <button type="button" onclick="clearBulk()" class="btn-editorial-sm border border-border-strong bg-surface text-ink">Batal</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="table-editorial">
                        <thead>
                            <tr>
                                <th class="w-10"><input type="checkbox" id="select-all" aria-label="Pilih semua produk" onchange="toggleAll(this)"></th>
                                <th>Foto</th>
                                <th>Nama</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Size</th>
                                <th>Stok</th>
                                <th>Varian</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($products as $p)
                                <tr>
                                    <td><input type="checkbox" name="product_ids[]" value="{{ $p->id }}" class="bulk-check" aria-label="Pilih {{ $p->name }}" onchange="updateBulkBar()"></td>
                                    <td>
                                        <img src="{{ $p->image_url }}" alt="{{ $p->name }}" loading="lazy" width="48" height="48" class="h-12 w-12 rounded-lg border border-border object-cover">
                                    </td>
                                    <td>
                                        <p class="font-bold text-ink">{{ $p->name }}</p>
                                        <p class="text-xs text-ink-muted">{{ $p->brand }}</p>
                                    </td>
                                    <td class="whitespace-nowrap text-xs">
                                        {{ $productTypes[$p->product_type]['emoji'] ?? '' }} {{ $productTypes[$p->product_type]['label'] ?? $p->product_type }}
                                    </td>
                                    <td class="whitespace-nowrap font-bold text-ink tabular-nums">Rp {{ number_format((float) $p->price, 0, ',', '.') }}</td>
                                    <td>{{ $p->size }}</td>
                                    <td>
                                        @if($p->stock > 0 && $p->stock <= 3)
                                            <span class="rounded-full bg-amber-tint px-2.5 py-0.5 text-xs font-bold text-amber tabular-nums">{{ $p->stock }}</span>
                                        @elseif($p->stock > 0)
                                            <span class="rounded-full bg-sage-tint px-2.5 py-0.5 text-xs font-bold text-sage tabular-nums">{{ $p->stock }}</span>
                                        @else
                                            <span class="rounded-full bg-accent-tint px-2.5 py-0.5 text-xs font-bold text-accent">Habis</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap">
                                        @if($p->has_variants)
                                            <button type="button" onclick="showVariants({{ $p->id }})" class="rounded-full bg-amber-tint px-2.5 py-1 text-xs font-bold text-amber hover:underline">
                                                {{ $p->variants->count() }} varian
                                            </button>
                                        @else
                                            <span class="text-ink-muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($p->is_sold)
                                            <span class="rounded-full bg-accent-tint px-2.5 py-0.5 text-xs font-bold text-accent">SOLD</span>
                                        @elseif($p->is_active)
                                            <span class="rounded-full bg-sage-tint px-2.5 py-0.5 text-xs font-bold text-sage">Aktif</span>
                                        @else
                                            <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-xs font-bold text-ink-muted">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button type="button" onclick="openPromoAiModal({{ $p->id }}, {{ Js::from($p->name) }}, '{{ route('partner.products.ai-promo', $p) }}')" class="btn-editorial-sm bg-charcoal text-white hover:bg-charcoal-soft">Promo AI</button>
                                            <a href="{{ route('partner.products.edit', $p) }}" class="btn-editorial-sm border border-border-strong bg-surface text-ink hover:bg-surface-muted">Edit</a>
                                            <button type="button" onclick="deleteSingleProduct('{{ route('partner.products.destroy', $p) }}')" class="btn-editorial-sm bg-accent text-white hover:bg-accent-hover">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        </div>

        {{ $products->links() }}

        <form id="single-delete-form" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endif

    {{-- Variants Modal --}}
    <div id="variants-popup" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/55 p-4 backdrop-blur-xs">
        <div class="card-surface max-h-[80vh] w-full max-w-lg overflow-y-auto overscroll-contain p-6 shadow-2xl">
            <div class="mb-4 flex items-center justify-between">
                <h3 id="vars-title" class="text-lg font-extrabold text-ink">Varian Produk</h3>
                <button type="button" onclick="closeVariants()" aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-muted hover:text-ink">✕</button>
            </div>
            <div id="vars-content"></div>
        </div>
    </div>

    {{-- AI Promo Caption Generator Modal (Minggu 5 UMKM) --}}
    <div id="promo-ai-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-charcoal/55 p-4 backdrop-blur-xs">
        <div class="card-surface max-h-[85vh] w-full max-w-xl overflow-y-auto overscroll-contain p-6 shadow-2xl">
            <div class="mb-4 flex items-center justify-between border-b border-border pb-3">
                <div>
                    <p class="text-[10px] font-extrabold tracking-widest text-accent uppercase">AI Konten Promosi UMKM</p>
                    <h3 id="promo-ai-title" class="text-base font-extrabold text-ink">Buat Caption Promosi</h3>
                </div>
                <button type="button" onclick="closePromoAiModal()" aria-label="Tutup modal" class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-ink-muted hover:bg-surface-muted hover:text-ink">✕</button>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="promo-ai-platform" class="label-editorial">Platform Tujuan</label>
                    <select id="promo-ai-platform" class="input-editorial text-xs">
                        <option value="instagram">Instagram Feed / Story</option>
                        <option value="tiktok">TikTok Video / Caption</option>
                        <option value="whatsapp">WhatsApp Broadcast / Status</option>
                    </select>
                </div>
                <div>
                    <label for="promo-ai-tone" class="label-editorial">Gaya Bahasa</label>
                    <select id="promo-ai-tone" class="input-editorial text-xs">
                        <option value="santai">Santai & Ramah Mahasiswa</option>
                        <option value="persuasif">Persuasif & Cepat Closing</option>
                        <option value="profesional">Rapi & Profesional</option>
                    </select>
                </div>
            </div>

            <div class="mt-3 flex items-center gap-2">
                <button type="button" id="promo-ai-generate-btn" onclick="generatePromoAiCaption()" class="btn-primary text-xs">
                    Buat Caption Promosi AI
                </button>
                <button type="button" id="promo-ai-copy-btn" onclick="copyPromoAiCaption()" class="btn-secondary hidden text-xs">
                    Salin Caption
                </button>
            </div>

            <div id="promo-ai-output" class="mt-4 hidden space-y-3 border-t border-border pt-4">
                <div class="flex items-center justify-between text-[11px]">
                    <span id="promo-ai-engine" class="rounded-full bg-sage-tint px-2.5 py-0.5 font-extrabold text-sage uppercase">AI Ready</span>
                    <span id="promo-ai-copy-status" class="font-semibold text-sage"></span>
                </div>
                <textarea id="promo-ai-textarea" rows="8" class="input-editorial w-full text-xs leading-relaxed"></textarea>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const variantsData = @json($products->getCollection()->pluck('variants', 'id'));
        function toggleAll(el) {
            document.querySelectorAll('.bulk-check').forEach((c) => { c.checked = el.checked; });
            updateBulkBar();
        }
        function updateBulkBar() {
            const checked = document.querySelectorAll('.bulk-check:checked');
            const bar = document.getElementById('bulk-bar');
            if (!bar) return;
            if (checked.length > 0) {
                bar.classList.remove('hidden');
                bar.classList.add('flex');
                document.getElementById('bulk-count').textContent = checked.length + ' terpilih';
            } else {
                bar.classList.add('hidden');
                bar.classList.remove('flex');
            }
        }
        function bulkAction() {
            const action = document.getElementById('bulk-action-select').value;
            if (!action) { alert('Pilih aksi terlebih dahulu.'); return; }
            const form = document.getElementById('bulk-form');
            const actionInput = document.getElementById('bulk-action');
            if (action === 'delete') {
                if (!confirm('Hapus semua produk terpilih?')) return;
                form.action = '{{ route("partner.products.bulk-delete") }}';
                actionInput.name = '_dummy';
                form.submit();
                return;
            }
            if (action === 'export_csv') {
                form.action = '{{ route("partner.products.export") }}';
                actionInput.name = '_dummy';
                form.submit();
                return;
            }
            form.action = '{{ route("partner.products.bulk-update") }}';
            actionInput.name = 'action';
            actionInput.value = action;
            form.submit();
        }
        function clearBulk() {
            document.querySelectorAll('.bulk-check, #select-all').forEach((c) => { c.checked = false; });
            updateBulkBar();
        }
        function deleteSingleProduct(url) {
            if (!confirm('Hapus produk ini?')) return;
            const form = document.getElementById('single-delete-form');
            form.action = url;
            form.submit();
        }
        function showVariants(productId) {
            const vars = variantsData[productId] || [];
            const content = document.getElementById('vars-content');
            if (!vars.length) {
                content.innerHTML = '<p class="text-sm text-ink-muted">Tidak ada varian.</p>';
            } else {
                let html = '<div class="table-wrap"><table class="table-editorial"><thead><tr><th>Size</th><th>Harga</th><th>Stok</th></tr></thead><tbody>';
                vars.forEach((v) => {
                    html += `<tr><td class="font-bold">${v.size}</td><td class="tabular-nums">Rp ${new Intl.NumberFormat('id-ID').format(v.price)}</td><td>${v.stock ?? '—'}</td></tr>`;
                });
                html += '</tbody></table></div>';
                content.innerHTML = html;
            }
            const modal = document.getElementById('variants-popup');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeVariants() {
            const modal = document.getElementById('variants-popup');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        let currentPromoAiUrl = '';
        function openPromoAiModal(productId, productName, endpointUrl) {
            currentPromoAiUrl = endpointUrl;
            document.getElementById('promo-ai-title').textContent = productName;
            document.getElementById('promo-ai-output').classList.add('hidden');
            document.getElementById('promo-ai-copy-btn').classList.add('hidden');
            document.getElementById('promo-ai-copy-status').textContent = '';
            const modal = document.getElementById('promo-ai-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closePromoAiModal() {
            const modal = document.getElementById('promo-ai-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        async function generatePromoAiCaption() {
            if (!currentPromoAiUrl) return;
            const btn = document.getElementById('promo-ai-generate-btn');
            const copyBtn = document.getElementById('promo-ai-copy-btn');
            const out = document.getElementById('promo-ai-output');
            const ta = document.getElementById('promo-ai-textarea');
            const engineEl = document.getElementById('promo-ai-engine');
            const statusEl = document.getElementById('promo-ai-copy-status');

            btn.disabled = true;
            btn.textContent = 'Menyusun caption...';
            statusEl.textContent = '';
            try {
                const res = await fetch(currentPromoAiUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        platform: document.getElementById('promo-ai-platform').value,
                        tone: document.getElementById('promo-ai-tone').value,
                    }),
                });
                const json = await res.json();
                if (!res.ok || !json.ok) throw new Error(json.message || 'Gagal membuat caption.');

                ta.value = json.data.full_copy || '';
                engineEl.textContent = json.data.engine === 'gemini' ? 'Gemini Copywriter AI' : 'Smart Promo Generator';
                out.classList.remove('hidden');
                copyBtn.classList.remove('hidden');
            } catch (err) {
                alert(err.message || 'Gagal membuat caption promosi.');
            } finally {
                btn.disabled = false;
                btn.textContent = 'Buat Caption Promosi AI';
            }
        }
        async function copyPromoAiCaption() {
            const ta = document.getElementById('promo-ai-textarea');
            const statusEl = document.getElementById('promo-ai-copy-status');
            if (!ta.value) return;
            try {
                await navigator.clipboard.writeText(ta.value);
                statusEl.textContent = 'Caption tersalin!';
            } catch {
                ta.select();
                document.execCommand('copy');
                statusEl.textContent = 'Caption tersalin!';
            }
        }
    </script>
    @endpush
</x-layouts.dashboard>
