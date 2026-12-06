<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    title="Pengaturan Toko"
    subtitle="Pengaturan ringkas identitas platform, kontak WhatsApp, dan rekening transfer resmi."
    active="settings"
>
    @if($errors->any())
        <div role="alert" class="mb-6 rounded-xl border border-accent/30 bg-accent-tint p-4 text-xs text-accent">
            <ul class="list-disc space-y-0.5 pl-4">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-2xl space-y-5">
        @csrf
        @method('PUT')

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Identitas & Kontak</h2>
            <div class="space-y-4">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s-name" class="label-editorial">Nama Platform *</label>
                        <input id="s-name" type="text" name="store_name" value="{{ old('store_name', $settings['store_name']) }}" required class="input-editorial">
                    </div>
                    <div>
                        <label for="s-wa" class="label-editorial">No. WhatsApp Admin (62...) *</label>
                        <input id="s-wa" type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $settings['whatsapp_number']) }}" placeholder="6281234567890" required class="input-editorial font-mono">
                    </div>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="s-tagline" class="label-editorial">Tagline *</label>
                        <input id="s-tagline" type="text" name="store_tagline" value="{{ old('store_tagline', $settings['store_tagline']) }}" required class="input-editorial">
                    </div>
                    <div>
                        <label for="s-city" class="label-editorial">Kota Asal Toko *</label>
                        <input id="s-city" type="text" name="store_city" value="{{ old('store_city', $settings['store_city']) }}" placeholder="Jakarta Pusat" required class="input-editorial">
                    </div>
                </div>
            </div>
        </section>

        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Rekening Transfer Resmi</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="s-bank-name" class="label-editorial">Bank *</label>
                    <input id="s-bank-name" type="text" name="bank_name" value="{{ old('bank_name', $settings['bank_name']) }}" placeholder="BCA" required class="input-editorial">
                </div>
                <div>
                    <label for="s-bank-acc" class="label-editorial">No. Rekening *</label>
                    <input id="s-bank-acc" type="text" name="bank_account" value="{{ old('bank_account', $settings['bank_account']) }}" required class="input-editorial font-mono">
                </div>
                <div>
                    <label for="s-bank-holder" class="label-editorial">Atas Nama *</label>
                    <input id="s-bank-holder" type="text" name="bank_holder" value="{{ old('bank_holder', $settings['bank_holder']) }}" required class="input-editorial">
                </div>
            </div>
        </section>

        <button type="submit" class="btn-primary px-6 py-2.5 text-sm">Simpan Pengaturan</button>
    </form>
</x-layouts.dashboard>
