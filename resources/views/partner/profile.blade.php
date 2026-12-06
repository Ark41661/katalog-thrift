@php
    $originProvince = old('origin_province', $partner->origin_province ?? '');
    $originCity = old('origin_city', $partner->origin_city ?? '');
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partner"
    :brand-name="$partner->store_name"
    title="Profil Toko"
    subtitle="Perbarui identitas, logo, kota asal pengiriman, kontak WhatsApp, dan tautan marketplace toko Anda."
    active="profile"
>
    <div class="max-w-2xl">
        <form method="POST" action="{{ route('partner.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Info Toko</h2>

                <div class="mt-4 flex items-center gap-4">
                    <img src="{{ $partner->logo_url }}" alt="Logo {{ $partner->store_name }}" class="h-20 w-20 rounded-full border-2 border-border bg-surface-muted object-cover">
                    <div class="flex-1">
                        <label for="logo_file" class="label-editorial">Logo Toko (opsional, maks 1MB)</label>
                        <input id="logo_file" type="file" name="logo_file" accept=".jpg,.jpeg,.png,.webp" class="input-editorial file:mr-3 file:rounded-md file:border-0 file:bg-charcoal file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white">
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
                            <label for="location" class="label-editorial">Label Lokasi Tampil</label>
                            <input id="location" type="text" name="location" value="{{ old('location', $partner->location) }}" placeholder="Contoh: Bandung" class="input-editorial">
                        </div>
                        <div>
                            <label for="whatsapp" class="label-editorial">Nomor WhatsApp</label>
                            <input id="whatsapp" type="text" name="whatsapp" value="{{ old('whatsapp', $partner->whatsapp) }}" placeholder="628xxxxxxxxxx" class="input-editorial">
                        </div>
                    </div>
                </div>
            </section>

            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Kota Asal Pengiriman (Ongkir)</h2>
                <p class="mt-2 text-xs text-ink-muted">Digunakan otomatis untuk menghitung ongkos kirim pembeli yang membeli produk dari toko Anda.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="origin_province" class="label-editorial">Provinsi Asal</label>
                        <select id="origin_province" name="origin_province" onchange="populateOriginCities(this.value)" class="input-editorial">
                            <option value="">— Ikuti default platform —</option>
                            @foreach(array_keys($provinceCityMap ?? []) as $prov)
                                <option value="{{ $prov }}" @selected($originProvince === $prov)>{{ $prov }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="origin_city" class="label-editorial">Kota / Kabupaten Asal</label>
                        <select id="origin_city" name="origin_city" class="input-editorial">
                            <option value="">— Pilih Kota/Kab —</option>
                        </select>
                    </div>
                </div>
            </section>

            <section class="card-surface p-5 sm:p-6">
                <h2 class="border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Rekening Bank Pencairan Default</h2>
                <p class="mt-2 text-xs text-ink-muted">Rekening ini otomatis terisi saat Anda mengajukan pencairan dana.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="bank_name" class="label-editorial">Nama Bank</label>
                        <input id="bank_name" type="text" name="bank_name" value="{{ old('bank_name', $partner->bank_name) }}" placeholder="BCA / Mandiri / BRI" class="input-editorial">
                    </div>
                    <div>
                        <label for="bank_account" class="label-editorial">No. Rekening</label>
                        <input id="bank_account" type="text" name="bank_account" value="{{ old('bank_account', $partner->bank_account) }}" placeholder="1234567890" class="input-editorial font-mono">
                    </div>
                    <div>
                        <label for="bank_holder" class="label-editorial">Atas Nama</label>
                        <input id="bank_holder" type="text" name="bank_holder" value="{{ old('bank_holder', $partner->bank_holder) }}" placeholder="Sesuai buku tabungan" class="input-editorial">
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

    @push('scripts')
        <script>
            const provinceCityMap = @json($provinceCityMap ?? []);
            const initialOriginProvince = @json($originProvince);
            const initialOriginCity = @json($originCity);

            function populateOriginCities(prov, selectedCity = '') {
                const el = document.getElementById('origin_city');
                const list = provinceCityMap[prov] || [];
                el.innerHTML = '<option value="">— Pilih Kota/Kab —</option>';
                let matched = false;
                list.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (selectedCity && c.toLowerCase() === selectedCity.toLowerCase()) {
                        opt.selected = true;
                        matched = true;
                    }
                    el.appendChild(opt);
                });
                if (selectedCity && !matched) {
                    const opt = document.createElement('option');
                    opt.value = selectedCity;
                    opt.textContent = selectedCity;
                    opt.selected = true;
                    el.appendChild(opt);
                }
            }

            document.addEventListener('DOMContentLoaded', () => {
                if (initialOriginProvince) {
                    populateOriginCities(initialOriginProvince, initialOriginCity);
                }
            });
        </script>
    @endpush
</x-layouts.dashboard>
