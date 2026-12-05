<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Pengaturan Toko"
    subtitle="Kelola identitas toko, rekening pembayaran resmi, nomor WhatsApp konfirmasi, dan titik asal pengiriman."
    active="settings"
>
    @if($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-accent/30 bg-accent-tint p-4 text-xs text-accent">
            <p class="font-bold">Periksa kembali input berikut:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        {{-- Identitas Toko --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Identitas & Kontak</h2>
            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s-name" class="mb-1 block text-xs font-bold text-ink">Nama Platform / Toko <span class="text-accent">*</span></label>
                        <input id="s-name" type="text" name="store_name" value="{{ old('store_name', $settings['store_name']) }}" required class="input-editorial">
                    </div>
                    <div>
                        <label for="s-wa" class="mb-1 block text-xs font-bold text-ink">No. WhatsApp Admin (format 62...) <span class="text-accent">*</span></label>
                        <input id="s-wa" type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}" placeholder="6281234567890" required class="input-editorial font-mono">
                    </div>
                </div>
                <div>
                    <label for="s-tagline" class="mb-1 block text-xs font-bold text-ink">Tagline Toko <span class="text-accent">*</span></label>
                    <input id="s-tagline" type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline']) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="s-about" class="mb-1 block text-xs font-bold text-ink">Deskripsi Tentang Toko</label>
                    <textarea id="s-about" name="store_about" rows="3" class="input-editorial">{{ old('store_about', $settings['store_about']) }}</textarea>
                </div>
            </div>
        </section>

        {{-- Rekening Transfer Pembayaran --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Rekening Transfer Pembayaran (Checkout)</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="s-bank-name" class="mb-1 block text-xs font-bold text-ink">Nama Bank <span class="text-accent">*</span></label>
                    <input id="s-bank-name" type="text" name="bank_name" value="{{ old('bank_name', $settings['bank_name']) }}" placeholder="BCA / Mandiri / BRI" required class="input-editorial">
                </div>
                <div>
                    <label for="s-bank-acc" class="mb-1 block text-xs font-bold text-ink">Nomor Rekening <span class="text-accent">*</span></label>
                    <input id="s-bank-acc" type="text" name="bank_account" value="{{ old('bank_account', $settings['bank_account']) }}" required class="input-editorial font-mono">
                </div>
                <div>
                    <label for="s-bank-holder" class="mb-1 block text-xs font-bold text-ink">Atas Nama <span class="text-accent">*</span></label>
                    <input id="s-bank-holder" type="text" name="bank_holder" value="{{ old('bank_holder', $settings['bank_holder']) }}" required class="input-editorial">
                </div>
            </div>
            <p class="mt-2.5 text-xs text-ink-muted">Rekening ini langsung tampil di halaman Checkout dan Detail Pesanan pembeli (tanpa perlu ubah file <code>.env</code>).</p>
        </section>

        {{-- Titik Asal Pengiriman & Berat Default --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Titik Asal Pengiriman & Berat Item</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="s-city" class="mb-1 block text-xs font-bold text-ink">Kota / Area Toko <span class="text-accent">*</span></label>
                    <input id="s-city" type="text" name="store_city" value="{{ old('store_city', $settings['store_city']) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="s-weight" class="mb-1 block text-xs font-bold text-ink">Berat Default per Item (gram) <span class="text-accent">*</span></label>
                    <input id="s-weight" type="number" name="item_weight_grams" min="100" max="10000" value="{{ old('item_weight_grams', $settings['item_weight_grams']) }}" required class="input-editorial">
                </div>
                <div>
                    <label for="s-lat" class="mb-1 block text-xs font-bold text-ink">Latitude Toko <span class="text-accent">*</span></label>
                    <input id="s-lat" type="text" name="store_lat" value="{{ old('store_lat', $settings['store_lat']) }}" required class="input-editorial font-mono">
                </div>
                <div>
                    <label for="s-lng" class="mb-1 block text-xs font-bold text-ink">Longitude Toko <span class="text-accent">*</span></label>
                    <input id="s-lng" type="text" name="store_lng" value="{{ old('store_lng', $settings['store_lng']) }}" required class="input-editorial font-mono">
                </div>
            </div>
        </section>

        <div class="flex items-center gap-3">
            <button type="submit" class="btn-primary px-6 py-3">Simpan Pengaturan</button>
        </div>
    </form>
</x-layouts.dashboard>
