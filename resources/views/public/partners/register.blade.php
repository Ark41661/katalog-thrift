<x-layouts.public
    title="Daftar Jadi Mitra"
    description="Promosikan produk thrift & fashion kamu ke lebih banyak pembeli melalui platform kami."
    active-nav="mitra"
    :store-name="$storeName"
>
    <div class="container-editorial max-w-3xl py-10">
        <section class="rounded-2xl bg-charcoal p-6 text-[#FAFAF9] sm:p-8">
            <p class="text-xs font-bold tracking-[0.22em] text-[#D6D3D1] uppercase">Program Mitra Toko</p>
            <h1 class="mt-2 text-3xl font-extrabold tracking-tight text-white sm:text-4xl">Daftar Jadi Mitra</h1>
            <p class="mt-2 text-sm leading-relaxed text-[#E7E5E4]">Promosikan koleksi thrift & preloved toko kamu ke lebih banyak pembeli dengan dashboard lengkap.</p>
        </section>

        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <div class="card-surface p-4"><p class="text-sm font-bold text-ink">🆓 Daftar Gratis</p><p class="mt-1 text-xs text-ink-muted">Tidak ada biaya pendaftaran awal untuk membuka toko.</p></div>
            <div class="card-surface p-4"><p class="text-sm font-bold text-ink">📦 Kelola Mandiri</p><p class="mt-1 text-xs text-ink-muted">Upload produk, stok, varian, dan size chart kapan saja.</p></div>
            <div class="card-surface p-4"><p class="text-sm font-bold text-ink">🔗 Multi Channel</p><p class="mt-1 text-xs text-ink-muted">Terhubung langsung ke WhatsApp, Shopee, dan Tokopedia.</p></div>
            <div class="card-surface p-4"><p class="text-sm font-bold text-ink">⭐ Bangun Reputasi</p><p class="mt-1 text-xs text-ink-muted">Tingkatkan kepercayaan lewat review & tier toko terverifikasi.</p></div>
        </div>

        @if($errors->any())
            <div role="alert" class="mt-6 rounded-xl border border-accent/30 bg-accent-tint px-4 py-3 text-sm text-accent">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('partner.register.submit') }}" class="mt-6 space-y-6">
            @csrf

            <section class="card-surface p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Toko</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="store_name" class="label-editorial">Nama Toko *</label>
                        <input id="store_name" type="text" name="store_name" value="{{ old('store_name') }}" required placeholder="Contoh: Vintage Corner" class="input-editorial">
                    </div>
                    <div>
                        <label for="description" class="label-editorial">Deskripsi Toko</label>
                        <textarea id="description" name="description" rows="3" placeholder="Ceritakan tentang toko kamu..." class="input-editorial">{{ old('description') }}</textarea>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="location" class="label-editorial">Lokasi</label>
                            <input id="location" type="text" name="location" value="{{ old('location') }}" placeholder="Kota, Provinsi" class="input-editorial">
                        </div>
                        <div>
                            <label for="whatsapp" class="label-editorial">Nomor WhatsApp *</label>
                            <input id="whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp') }}" required placeholder="628xxxxxxxxxx" class="input-editorial">
                        </div>
                    </div>
                </div>
            </section>

            <section class="card-surface p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Akun Login</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="owner_name" class="label-editorial">Nama Pemilik *</label>
                        <input id="owner_name" type="text" name="owner_name" value="{{ old('owner_name') }}" required class="input-editorial">
                    </div>
                    <div>
                        <label for="email" class="label-editorial">Email *</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required class="input-editorial">
                    </div>
                    <div>
                        <label for="password" class="label-editorial">Password * (min. 8 karakter)</label>
                        <input id="password" type="password" name="password" required class="input-editorial">
                    </div>
                    <div>
                        <label for="password_confirmation" class="label-editorial">Konfirmasi Password *</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" required class="input-editorial">
                    </div>
                </div>
            </section>

            <section class="card-surface p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Link Toko (Opsional)</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label for="shopee_url" class="label-editorial">Shopee</label>
                        <input id="shopee_url" type="url" name="shopee_url" value="{{ old('shopee_url') }}" placeholder="https://shopee.co.id/..." class="input-editorial">
                    </div>
                    <div>
                        <label for="tokopedia_url" class="label-editorial">Tokopedia</label>
                        <input id="tokopedia_url" type="url" name="tokopedia_url" value="{{ old('tokopedia_url') }}" placeholder="https://tokopedia.com/..." class="input-editorial">
                    </div>
                    <div>
                        <label for="instagram_url" class="label-editorial">Instagram</label>
                        <input id="instagram_url" type="url" name="instagram_url" value="{{ old('instagram_url') }}" placeholder="https://instagram.com/..." class="input-editorial">
                    </div>
                </div>
            </section>

            <button type="submit" class="btn-primary w-full">Kirim Pendaftaran Mitra →</button>
            <p class="text-center text-xs text-ink-muted">Pendaftaran akan diverifikasi oleh tim admin dalam 1×24 jam.</p>
        </form>
    </div>
</x-layouts.public>
