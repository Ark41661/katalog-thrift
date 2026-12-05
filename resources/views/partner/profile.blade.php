<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Profil Toko"
    subtitle="Perbarui identitas, logo, kontak WhatsApp, dan tautan marketplace toko Anda."
    active="profile"
>
    <div class="max-w-2xl">
        <form method="POST" action="{{ route('partner.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Toko</h2>

                <div class="mt-4 flex items-center gap-4">
                    <img src="{{ $partner->logo_url }}" alt="Logo {{ $partner->store_name }}" class="h-20 w-20 rounded-full border-2 border-border object-cover bg-surface-muted">
                    <div class="flex-1">
                        <label for="logo_file" class="label-editorial">Logo Toko (opsional, maks 1MB)</label>
                        <input id="logo_file" type="file" name="logo_file" accept="image/*" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
                    </div>
                </div>

                <div class="mt-5 space-y-4">
                    <div>
                        <label for="store_name" class="label-editorial">Nama Toko *</label>
                        <input id="store_name" type="text" name="store_name" value="{{ old('store_name', $partner->store_name) }}" required class="input-editorial">
                    </div>

                    <div>
                        <label for="description" class="label-editorial">Deskripsi Toko</label>
                        <textarea id="description" name="description" rows="3" class="input-editorial">{{ old('description', $partner->description) }}</textarea>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="location" class="label-editorial">Lokasi</label>
                            <input id="location" type="text" name="location" value="{{ old('location', $partner->location) }}" placeholder="Kota, Provinsi" class="input-editorial">
                        </div>
                        <div>
                            <label for="whatsapp" class="label-editorial">Nomor WhatsApp</label>
                            <input id="whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp', $partner->whatsapp) }}" placeholder="628xxxxxxxxxx" class="input-editorial">
                        </div>
                    </div>
                </div>
            </section>

            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Link Toko & Media Sosial</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="shopee_url" class="label-editorial">Shopee</label>
                        <input id="shopee_url" type="url" name="shopee_url" value="{{ old('shopee_url', $partner->shopee_url) }}" placeholder="https://shopee.co.id/..." class="input-editorial">
                    </div>
                    <div>
                        <label for="tokopedia_url" class="label-editorial">Tokopedia</label>
                        <input id="tokopedia_url" type="url" name="tokopedia_url" value="{{ old('tokopedia_url', $partner->tokopedia_url) }}" placeholder="https://tokopedia.com/..." class="input-editorial">
                    </div>
                    <div>
                        <label for="instagram_url" class="label-editorial">Instagram</label>
                        <input id="instagram_url" type="url" name="instagram_url" value="{{ old('instagram_url', $partner->instagram_url) }}" placeholder="https://instagram.com/..." class="input-editorial">
                    </div>
                    <div>
                        <label for="tiktok_url" class="label-editorial">TikTok</label>
                        <input id="tiktok_url" type="url" name="tiktok_url" value="{{ old('tiktok_url', $partner->tiktok_url) }}" placeholder="https://tiktok.com/..." class="input-editorial">
                    </div>
                </div>
            </section>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary px-6">Simpan Perubahan</button>
                <a href="{{ route('partners.show', $partner->store_slug) }}" target="_blank" rel="noopener noreferrer" class="btn-secondary">Lihat Halaman Toko ↗</a>
            </div>
        </form>
    </div>
</x-layouts.dashboard>
