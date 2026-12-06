@php
    $firstAddr = $addresses->first();
    $defaultProvince = old('province', $firstAddr?->province ?? '');
    $defaultCity = old('city', $firstAddr?->city ?? '');
    $addressesPayload = $addresses->map(fn($a) => [
        'id'          => $a->id,
        'label'       => $a->label,
        'recipient'   => $a->recipient,
        'phone'       => $a->phone,
        'street'      => $a->street,
        'city'        => $a->city,
        'province'    => $a->province,
        'postal_code' => $a->postal_code,
    ])->values();
@endphp
<x-layouts.public title="Checkout" :store-name="$storeName">
    @push('head')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <style>
            #map { height: 260px; z-index: 1; }
            .leaflet-container { font-family: inherit; }
        </style>
    @endpush

    <section class="container-editorial py-6 pb-24 lg:py-10 lg:pb-12">
        {{-- Breadcrumb / Header --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-ink">
                    ← Kembali ke Keranjang
                </a>
                <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-ink sm:text-3xl">Checkout Pesanan</h1>
            </div>
            <div class="text-xs font-semibold text-ink-muted">
                Total Berat: <span class="font-bold text-ink">{{ number_format($totalWeightGrams / 1000, 1, ',', '.') }} kg</span>
                ({{ $cartItems->sum('quantity') }} item)
            </div>
        </div>

        {{-- Validation Errors Banner --}}
        @if($errors->any())
            <div role="alert" class="mb-6 rounded-xl border border-accent/30 bg-accent-tint p-4 text-sm text-accent">
                <p class="font-bold">Periksa kembali data pesanan kamu:</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-5 text-xs">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($partnerCount > 1)
            <div role="status" class="mb-6 rounded-xl border border-cobalt/30 bg-cobalt-tint/70 px-4 py-3 text-xs leading-relaxed text-cobalt">
                <strong>Info Multi-Toko:</strong> Keranjang kamu berisi produk dari <strong>{{ $partnerCount }} toko mitra</strong> berbeda. Saat checkout, sistem otomatis memisahkan menjadi <strong>{{ $partnerCount }} invoice terpisah</strong> agar pelacakan pengiriman & komisi tiap toko akurat.
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" id="co-form" class="grid items-start gap-6 lg:grid-cols-[1fr_380px]">
            @csrf

            {{-- Hidden coordinates & authoritative selection keys --}}
            <input type="hidden" name="delivery_lat" id="f-lat" value="{{ old('delivery_lat') }}">
            <input type="hidden" name="delivery_lng" id="f-lng" value="{{ old('delivery_lng') }}">
            <input type="hidden" name="expedition_courier" id="f-exp-courier" value="{{ old('expedition_courier') }}">
            <input type="hidden" name="expedition_service" id="f-exp-service" value="{{ old('expedition_service') }}">
            <input type="hidden" name="voucher_code" id="f-voucher-code" value="{{ old('voucher_code') }}">

            {{-- LEFT COLUMN: STEPS --}}
            <div class="space-y-6">

                {{-- STEP 1: ALAMAT PENGIRIMAN --}}
                <section class="card-surface p-5 sm:p-6">
                    <div class="mb-4 flex items-center gap-3 border-b border-border pb-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-charcoal text-xs font-extrabold text-white">1</span>
                        <div>
                            <h2 class="text-base font-extrabold text-ink">Alamat Pengiriman</h2>
                            <p class="text-xs text-ink-muted">Pilih wilayah Indonesia untuk hitung ongkir otomatis, lalu lengkapi alamat.</p>
                        </div>
                    </div>

                    {{-- Saved Addresses --}}
                    @if($addresses->isNotEmpty())
                        <div class="mb-5">
                            <p class="mb-2 text-xs font-bold tracking-wider text-ink-muted uppercase">Alamat Tersimpan</p>
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach($addresses as $idx => $addr)
                                    <button
                                        type="button"
                                        data-addr-idx="{{ $idx }}"
                                        onclick="pickAddr(this, {{ $idx }})"
                                        class="addr-card flex items-start gap-2.5 rounded-xl border p-3 text-left transition-all {{ $loop->first ? 'border-accent bg-accent-tint/40 ring-1 ring-accent/20' : 'border-border bg-canvas hover:border-border-strong' }}"
                                    >
                                        <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full border-2 {{ $loop->first ? 'border-accent' : 'border-border-strong' }}">
                                            <span class="addr-dot h-2 w-2 rounded-full {{ $loop->first ? 'bg-accent' : 'bg-transparent' }}"></span>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-bold text-ink">{{ $addr->label }} · {{ $addr->recipient }}</span>
                                            <span class="mt-0.5 block line-clamp-2 text-[11px] text-ink-muted">
                                                {{ $addr->street }}, {{ $addr->city }}, {{ $addr->province }} {{ $addr->postal_code }}
                                            </span>
                                            <span class="mt-0.5 block text-[11px] font-medium text-ink-muted">{{ $addr->phone }}</span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Recipient & Phone --}}
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f-recipient" class="mb-1.5 block text-xs font-bold text-ink">Nama Penerima <span class="text-accent">*</span></label>
                            <input type="text" name="recipient" id="f-recipient" class="input-editorial" value="{{ old('recipient', $firstAddr?->recipient ?? auth()->user()->name) }}" required>
                        </div>
                        <div>
                            <label for="f-phone" class="mb-1.5 block text-xs font-bold text-ink">No. HP / WhatsApp <span class="text-accent">*</span></label>
                            <input type="tel" name="phone" id="f-phone" class="input-editorial" placeholder="08xxxxxxxxxx" value="{{ old('phone', $firstAddr?->phone ?? auth()->user()->phone) }}" required>
                        </div>
                    </div>

                    {{-- Indonesia Region Dropdowns (Always visible & authoritative) --}}
                    <div class="mt-4 grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="f-province" class="mb-1.5 block text-xs font-bold text-ink">Provinsi <span class="text-accent">*</span></label>
                            <select name="province" id="f-province" class="input-editorial" required onchange="onProvinceChange()">
                                <option value="">— Pilih Provinsi —</option>
                                @foreach(array_keys($provinceCityMap) as $prov)
                                    <option value="{{ $prov }}" @selected($defaultProvince === $prov)>{{ $prov }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="f-city" class="mb-1.5 block text-xs font-bold text-ink">Kota / Kabupaten <span class="text-accent">*</span></label>
                            <select name="city" id="f-city" class="input-editorial" required onchange="onCitySelected()">
                                <option value="">— Pilih Kota/Kab —</option>
                            </select>
                        </div>
                        <div>
                            <label for="f-postal" class="mb-1.5 block text-xs font-bold text-ink">Kode Pos <span class="text-accent">*</span></label>
                            <input type="text" name="postal_code" id="f-postal" class="input-editorial" placeholder="Contoh: 10510" maxlength="10" value="{{ old('postal_code', $firstAddr?->postal_code ?? '') }}" required>
                        </div>
                    </div>

                    {{-- Detailed Street Address (Always visible — never hidden by map!) --}}
                    <div class="mt-4">
                        <label for="f-address" class="mb-1.5 block text-xs font-bold text-ink">Alamat Lengkap (Jalan, No. Rumah, RT/RW, Patokan) <span class="text-accent">*</span></label>
                        <textarea name="address" id="f-address" rows="3" class="input-editorial" placeholder="Jl. Contoh No. 12, RT 03/RW 05, dekat minimarket..." required>{{ old('address', $firstAddr?->street ?? '') }}</textarea>
                    </div>

                    {{-- Optional Collapsible Pin Map (Leaflet + Backend-Proxied Geocoder) --}}
                    <div class="mt-4 rounded-xl border border-border bg-canvas/70">
                        <button
                            type="button"
                            id="map-toggle-btn"
                            onclick="toggleMapPanel()"
                            class="flex w-full items-center justify-between gap-2 px-4 py-3 text-left text-xs font-bold text-ink hover:bg-surface-muted/60"
                        >
                            <span>📍 Tandai Pin di Peta <span class="font-normal text-ink-muted">(Opsional — hitung jarak presisi untuk Kurir Toko / COD)</span></span>
                            <span id="map-toggle-icon" class="text-ink-muted">Buka ▾</span>
                        </button>

                        <div id="map-panel" class="hidden border-t border-border p-4">
                            <div class="relative mb-3 flex flex-wrap gap-2">
                                <div class="relative min-w-[200px] flex-1">
                                    <input
                                        type="text"
                                        id="map-search"
                                        class="input-editorial"
                                        placeholder="Cari nama jalan, kelurahan, atau gedung..."
                                        oninput="suggestMap()"
                                        onkeydown="if(event.key==='Enter'){event.preventDefault();searchMap();}"
                                    >
                                    <div id="sg-box" class="absolute right-0 left-0 top-full z-[1000] mt-1 hidden max-h-52 overflow-y-auto rounded-lg border border-border bg-surface shadow-lg"></div>
                                </div>
                                <button type="button" onclick="searchMap()" class="btn-secondary">Cari</button>
                                <button type="button" onclick="useMyLocation()" class="btn-secondary" title="Gunakan GPS perangkat">📡 GPS Saya</button>
                            </div>

                            <div class="overflow-hidden rounded-lg border border-border">
                                <div id="map"></div>
                            </div>

                            <div id="loc-result" class="mt-2.5 hidden rounded-lg border border-sage/30 bg-sage-tint/70 px-3 py-2 text-xs text-sage"></div>
                            <p class="mt-2 text-[11px] text-ink-muted">Klik peta atau geser pin biru untuk mengisi koordinat. Kamu tetap bisa menyunting alamat lengkap di atas.</p>
                        </div>
                    </div>

                    {{-- Notes & Save Address --}}
                    <div class="mt-4">
                        <label for="f-notes" class="mb-1.5 block text-xs font-bold text-ink">Catatan untuk Penjual <span class="font-normal text-ink-muted">(opsional)</span></label>
                        <input type="text" name="notes" id="f-notes" class="input-editorial" placeholder="Misal: titip ke satpam / kirim sore hari" value="{{ old('notes') }}">
                    </div>

                    <label class="mt-4 inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-ink-muted">
                        <input type="checkbox" name="save_address" value="1" class="h-4 w-4 rounded border-border accent-accent" @checked(old('save_address'))>
                        <span>Simpan alamat ini ke buku alamat akun saya</span>
                    </label>
                </section>

                {{-- STEP 2: PENGIRIMAN --}}
                <section class="card-surface p-5 sm:p-6">
                    <div class="mb-4 flex items-center gap-3 border-b border-border pb-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-charcoal text-xs font-extrabold text-white">2</span>
                        <div>
                            <h2 class="text-base font-extrabold text-ink">Metode Pengiriman</h2>
                            <p class="text-xs text-ink-muted">Ongkir dihitung otomatis di server berdasarkan wilayah, jarak & berat paket.</p>
                        </div>
                    </div>

                    {{-- Zone & Distance Status Box --}}
                    <div id="zone-box" class="rounded-xl border border-border bg-canvas px-4 py-3 text-xs leading-relaxed text-ink">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold">📍 Zona & Estimasi Jarak</span>
                            <span id="quote-loading" class="hidden font-semibold text-accent">Menghitung ongkir...</span>
                        </div>
                        <div id="zone-text" class="mt-1 text-ink-muted">Pilih Provinsi & Kota/Kabupaten terlebih dahulu untuk melihat pilihan kurir.</div>
                    </div>

                    {{-- Courier Type Selection --}}
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <label id="l-toko" class="hidden cursor-pointer items-start gap-3 rounded-xl border-2 border-border bg-surface p-3.5 transition-all hover:border-border-strong">
                            <input type="radio" name="courier_type" value="toko" class="mt-1 h-4 w-4 accent-accent" onchange="onCourierTypeChange()">
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-ink">🏍 Kurir Toko</span>
                                <span class="mt-0.5 block text-xs text-ink-muted">Armada motor (≤25 km dari {{ $storeCity }})</span>
                                <span id="toko-price-badge" class="mt-1.5 inline-block text-sm font-extrabold text-accent tabular-nums">—</span>
                            </span>
                        </label>

                        <label id="l-ekspedisi" class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-accent bg-accent-tint/30 p-3.5 transition-all hover:border-border-strong">
                            <input type="radio" name="courier_type" value="ekspedisi" checked class="mt-1 h-4 w-4 accent-accent" onchange="onCourierTypeChange()">
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold text-ink">🚚 Ekspedisi Reguler</span>
                                <span class="mt-0.5 block text-xs text-ink-muted">JNE / J&T / SiCepat ke seluruh Indonesia</span>
                                <span id="exp-price-badge" class="mt-1.5 inline-block text-sm font-extrabold text-accent tabular-nums">—</span>
                            </span>
                        </label>
                    </div>

                    {{-- Kurir Toko Detail --}}
                    <div id="toko-section" class="mt-4 hidden rounded-xl border border-border bg-canvas/70 p-4 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-bold text-ink">Detail Kurir Toko</p>
                                <p id="dist-text" class="mt-0.5 text-ink-muted">Jarak belum dihitung</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-ink-muted">Ongkir Kurir Toko</p>
                                <p id="shipping-cost" class="text-lg font-extrabold text-accent tabular-nums">Rp 0</p>
                            </div>
                        </div>
                        <p class="mt-2 border-t border-border pt-2 text-[11px] text-ink-muted">
                            Tarif resmi: 0–4 km flat Rp7.000, selanjutnya +Rp2.500/km. COD tersedia hingga 20 km.
                        </p>
                    </div>

                    {{-- Ekspedisi Services List --}}
                    <div id="exp-section" class="mt-4 rounded-xl border border-border bg-canvas/70 p-4">
                        <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
                            <p class="text-xs font-bold text-ink">Pilih Layanan Ekspedisi</p>
                            <span id="exp-source-badge" class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[10px] font-semibold text-ink-muted"></span>
                        </div>
                        <div id="exp-services-container" class="space-y-2">
                            <p class="text-xs text-ink-muted">Pilih Provinsi & Kota/Kabupaten di atas untuk menampilkan tarif ekspedisi.</p>
                        </div>
                    </div>
                </section>

                {{-- STEP 3: PEMBAYARAN --}}
                <section class="card-surface p-5 sm:p-6">
                    <div class="mb-4 flex items-center gap-3 border-b border-border pb-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-charcoal text-xs font-extrabold text-white">3</span>
                        <div>
                            <h2 class="text-base font-extrabold text-ink">Metode Pembayaran</h2>
                            <p class="text-xs text-ink-muted">Pilih Transfer Bank atau COD (khusus Kurir Toko ≤20 km).</p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div id="pay-transfer" role="button" tabindex="0" onclick="payMethod('transfer')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();payMethod('transfer');}" class="pay-card flex cursor-pointer items-center gap-3 rounded-xl border-2 border-accent bg-accent-tint/30 p-3.5 transition-all">
                            <span class="text-2xl" aria-hidden="true">🏦</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink">Transfer Bank</p>
                                <p class="text-xs text-ink-muted">{{ $bankInfo['name'] }} · Semua wilayah</p>
                            </div>
                            <input type="radio" name="payment_method" value="transfer" checked class="sr-only">
                        </div>

                        <div id="pay-cod" role="button" tabindex="0" onclick="payMethod('cod')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();payMethod('cod');}" class="pay-card disabled flex cursor-not-allowed items-center gap-3 rounded-xl border-2 border-border bg-canvas p-3.5 opacity-50 transition-all">
                            <span class="text-2xl" aria-hidden="true">💵</span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-bold text-ink">COD (Bayar di Tempat)</p>
                                <p id="cod-hint" class="text-xs text-ink-muted">Khusus Kurir Toko ≤20 km</p>
                            </div>
                            <input type="radio" name="payment_method" value="cod" class="sr-only">
                        </div>
                    </div>

                    <div id="bank-info" class="mt-4 rounded-xl border border-border bg-canvas p-4 text-xs">
                        <p class="mb-2 font-bold text-ink">Rekening Transfer Resmi</p>
                        <dl class="space-y-1.5">
                            <div class="flex justify-between"><dt class="text-ink-muted">Bank</dt><dd class="font-bold text-ink">{{ $bankInfo['name'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-muted">No. Rekening</dt><dd class="font-mono text-sm font-extrabold tracking-wider text-ink">{{ $bankInfo['account'] }}</dd></div>
                            <div class="flex justify-between"><dt class="text-ink-muted">Atas Nama</dt><dd class="font-bold text-ink">{{ $bankInfo['holder'] }}</dd></div>
                        </dl>
                        <p class="mt-2.5 border-t border-border pt-2 text-[11px] text-ink-muted">Setelah pesanan dibuat, kamu bisa langsung konfirmasi transfer lewat tombol WhatsApp di halaman detail pesanan.</p>
                    </div>

                    <div id="cod-info" class="mt-4 hidden rounded-xl border border-sage/30 bg-sage-tint/60 p-4 text-xs text-sage">
                        <p class="font-bold">💵 Bayar di Tempat (COD) Aktif</p>
                        <p class="mt-1">Siapkan uang pas saat kurir toko mengantarkan pesanan ke lokasimu.</p>
                    </div>
                </section>

                <button type="submit" id="submit-btn" class="btn-primary hidden w-full py-3.5 text-sm lg:inline-flex">
                    Buat Pesanan Sekarang
                </button>
            </div>

            {{-- RIGHT COLUMN: ORDER SUMMARY --}}
            <aside class="lg:sticky lg:top-20 lg:max-h-[calc(100vh-6rem)] lg:overflow-y-auto lg:overscroll-contain lg:pr-1">
                <div class="card-surface p-5 sm:p-6">
                    <h2 class="mb-4 border-b border-border pb-3 text-sm font-extrabold tracking-wider text-ink uppercase">
                        Ringkasan Pesanan
                    </h2>

                    <div class="space-y-4">
                        @foreach($partnerGroups as $partnerId => $items)
                            @php
                                $storePartner = $items->first()->product->partner;
                                $storeLabel = $storePartner->store_name ?? $storeName;
                                $originText = $storePartner?->origin_city ?? $storeCity;
                            @endphp
                            <div class="space-y-2.5">
                                <p class="text-[11px] font-bold tracking-wider text-ink-muted uppercase">
                                    🏪 {{ $storeLabel }} <span class="font-normal normal-case">· Dikirim dari {{ $originText }}</span>
                                </p>
                                @foreach($items as $item)
                                    @php
                                        $p = $item->product;
                                        $dealOffer = ($acceptedOffers ?? collect())->get($p->id);
                                        $unitPrice = $dealOffer ? (int) $dealOffer->offered_price : (int) ($item->variant?->price ?? $p->price);
                                    @endphp
                                    <div class="flex items-start gap-3">
                                        <img
                                            src="{{ $p->image_url }}"
                                            alt="{{ $p->name }}"
                                            width="52"
                                            height="64"
                                            class="h-16 w-13 shrink-0 rounded-lg border border-border bg-surface-muted object-cover"
                                        >
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-bold text-ink">{{ $p->name }}</p>
                                            <p class="mt-0.5 text-[11px] text-ink-muted">
                                                {{ $item->variant?->size ?? $p->size }} × {{ $item->quantity }}
                                                @if($dealOffer) <span class="rounded bg-sage-tint px-1.5 py-0.5 text-[10px] font-bold text-sage">Harga Nego</span> @endif
                                            </p>
                                            <p class="mt-1 text-xs font-extrabold text-accent tabular-nums">Rp {{ number_format($unitPrice * $item->quantity, 0, ',', '.') }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    {{-- Kode Promo / Voucher --}}
                    <div class="mt-5 border-t border-border pt-4">
                        <label for="voucher-input" class="mb-1.5 block text-[11px] font-bold tracking-wider text-ink-muted uppercase">🎟 Kode Promo / Voucher</label>
                        <div class="flex gap-2">
                            <input id="voucher-input" type="text" value="{{ old('voucher_code') }}" placeholder="Masukkan kode promo" class="input-editorial flex-1 py-2 font-mono text-xs uppercase">
                            <button type="button" onclick="applyVoucherCode()" class="btn-charcoal py-2 text-xs">Pakai</button>
                        </div>
                        <p id="voucher-feedback" class="mt-1.5 hidden text-[11px] font-semibold"></p>
                    </div>

                    <div class="mt-4 space-y-2 border-t border-border pt-4 text-xs">
                        <div class="flex justify-between text-ink-muted">
                            <span>Subtotal ({{ $cartItems->sum('quantity') }} item)</span>
                            <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-ink-muted">
                            <span id="summary-ship-label">Ongkos Kirim</span>
                            <span id="d-ship-total" class="font-semibold text-ink tabular-nums">Rp 0</span>
                        </div>
                        <div id="voucher-discount-row" class="hidden justify-between text-sage">
                            <span>Diskon Voucher</span>
                            <span id="d-discount" class="font-bold tabular-nums">-Rp 0</span>
                        </div>
                        @if($partnerCount > 1)
                            <p class="text-[11px] text-ink-muted">* Estimasi untuk {{ $partnerCount }} paket toko terpisah.</p>
                        @endif
                        <div class="flex items-baseline justify-between border-t border-charcoal pt-3 text-base font-extrabold text-ink">
                            <span>Total Pembayaran</span>
                            <span id="d-total" class="text-lg text-accent tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </aside>
        </form>
    </section>

    {{-- Mobile Sticky Submit Bar --}}
    <div class="fixed inset-x-0 bottom-0 z-40 flex items-center justify-between gap-3 border-t border-border bg-surface/95 px-4 py-3 shadow-lg backdrop-blur-md lg:hidden">
        <div>
            <p class="text-[11px] font-semibold text-ink-muted">Total Pembayaran</p>
            <p id="st-total" class="text-base font-extrabold text-accent tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</p>
        </div>
        <button type="button" id="mobile-submit-btn" onclick="submitCheckoutForm()" class="btn-primary px-5 py-2.5 text-sm">
            Buat Pesanan
        </button>
    </div>

    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            const subtotal = {{ (int) $subtotal }};
            const partnerCount = {{ (int) $partnerCount }};
            const storeLat = {{ (float) $storeLat }};
            const storeLng = {{ (float) $storeLng }};
            const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
            const provinceCityMap = @json($provinceCityMap);
            const savedAddresses = @json($addressesPayload);
            const initialProvince = @json($defaultProvince);
            const initialCity = @json($defaultCity);

            let map = null;
            let marker = null;
            let mapInitialized = false;
            let sgTimeout = null;
            let currentQuote = null;
            let selectedExpCost = 0;
            let voucherDiscount = 0;

            async function applyVoucherCode() {
                const input = document.getElementById('voucher-input');
                const fb = document.getElementById('voucher-feedback');
                const code = (input?.value || '').trim().toUpperCase();
                if (!code) {
                    voucherDiscount = 0;
                    document.getElementById('f-voucher-code').value = '';
                    fb.classList.add('hidden');
                    calcTotal();
                    return;
                }

                const isToko = document.querySelector('#l-toko input').checked && currentQuote?.toko_available;
                const shipCost = isToko ? (currentQuote?.toko_shipping?.cost || 0) : (selectedExpCost || 0);

                try {
                    const r = await fetch('{{ route("checkout.apply-voucher") }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ code, shipping_cost: shipCost }),
                    });
                    const d = await r.json();
                    fb.classList.remove('hidden', 'text-sage', 'text-accent');
                    if (d.valid) {
                        voucherDiscount = parseInt(d.discount_amount || 0, 10);
                        document.getElementById('f-voucher-code').value = d.code;
                        fb.classList.add('text-sage');
                        fb.textContent = '✓ ' + d.message + ' (-' + fmt(voucherDiscount) + ')';
                    } else {
                        voucherDiscount = 0;
                        document.getElementById('f-voucher-code').value = '';
                        fb.classList.add('text-accent');
                        fb.textContent = '✕ ' + (d.message || 'Voucher tidak valid.');
                    }
                    calcTotal();
                } catch (e) {
                    fb.classList.remove('hidden');
                    fb.classList.add('text-accent');
                    fb.textContent = 'Gagal memvalidasi voucher.';
                }
            }

            function fmt(n) {
                return 'Rp ' + Math.round(n || 0).toLocaleString('id-ID');
            }

            // 1. Populate Cities Dropdown from Province
            function populateCities(province, targetCity = '') {
                const citySelect = document.getElementById('f-city');
                const cities = provinceCityMap[province] || [];
                citySelect.innerHTML = '<option value="">— Pilih Kota/Kab —</option>';

                let matched = false;
                const needle = (targetCity || '').trim().toLowerCase();

                cities.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c;
                    opt.textContent = c;
                    if (needle && (c.toLowerCase() === needle || c.toLowerCase().includes(needle) || needle.includes(c.toLowerCase().replace(/^(kota|kabupaten)\s+/i, '')))) {
                        opt.selected = true;
                        matched = true;
                    }
                    citySelect.appendChild(opt);
                });

                // Keep custom city value if saved address or reverse geocode returned a sub-city not in list
                if (targetCity && !matched) {
                    const customOpt = document.createElement('option');
                    customOpt.value = targetCity;
                    customOpt.textContent = targetCity;
                    customOpt.selected = true;
                    citySelect.appendChild(customOpt);
                }
            }

            function selectProvinceAndCity(province, city = '') {
                const provSelect = document.getElementById('f-province');
                if (province) {
                    let foundProv = '';
                    const pLower = province.trim().toLowerCase();
                    for (const key of Object.keys(provinceCityMap)) {
                        if (key.toLowerCase() === pLower || pLower.includes(key.toLowerCase())) {
                            foundProv = key;
                            break;
                        }
                    }
                    if (!foundProv && pLower.includes('jakarta')) foundProv = 'DKI Jakarta';
                    if (!foundProv && pLower.includes('yogyakarta')) foundProv = 'DI Yogyakarta';

                    if (foundProv) {
                        provSelect.value = foundProv;
                        populateCities(foundProv, city);
                        return;
                    }
                }
                populateCities(provSelect.value, city);
            }

            function onProvinceChange() {
                // Reset pin coords when user manually changes province
                document.getElementById('f-lat').value = '';
                document.getElementById('f-lng').value = '';
                populateCities(document.getElementById('f-province').value);
                currentQuote = null;
                selectedExpCost = 0;
                calcTotal();
            }

            function onCitySelected() {
                document.getElementById('f-lat').value = '';
                document.getElementById('f-lng').value = '';
                fetchQuote();
            }

            // 2. Saved Address Picker (FIXED: fills all inputs & recalculates shipping!)
            function pickAddr(el, idx) {
                const addr = savedAddresses[idx];
                if (!addr) return;

                document.querySelectorAll('.addr-card').forEach(card => {
                    card.classList.remove('border-accent', 'bg-accent-tint/40', 'ring-1', 'ring-accent/20');
                    card.classList.add('border-border', 'bg-canvas');
                    const dot = card.querySelector('.addr-dot');
                    if (dot) { dot.classList.remove('bg-accent'); dot.classList.add('bg-transparent'); }
                });

                el.classList.remove('border-border', 'bg-canvas');
                el.classList.add('border-accent', 'bg-accent-tint/40', 'ring-1', 'ring-accent/20');
                const activeDot = el.querySelector('.addr-dot');
                if (activeDot) { activeDot.classList.remove('bg-transparent'); activeDot.classList.add('bg-accent'); }

                document.getElementById('f-recipient').value = addr.recipient || '';
                document.getElementById('f-phone').value = addr.phone || '';
                document.getElementById('f-postal').value = addr.postal_code || '';
                document.getElementById('f-address').value = addr.street || '';
                document.getElementById('f-lat').value = '';
                document.getElementById('f-lng').value = '';

                selectProvinceAndCity(addr.province || '', addr.city || '');
                fetchQuote();
            }

            // 3. Optional Map Panel (Leaflet + Backend Proxy Search + GPS)
            function toggleMapPanel() {
                const panel = document.getElementById('map-panel');
                const icon = document.getElementById('map-toggle-icon');
                const willOpen = panel.classList.contains('hidden');
                panel.classList.toggle('hidden');
                icon.textContent = willOpen ? 'Tutup ▴' : 'Buka ▾';

                if (willOpen) {
                    if (!mapInitialized) {
                        initMap();
                    }
                    setTimeout(() => { if (map) map.invalidateSize(); }, 150);
                }
            }

            function initMap() {
                mapInitialized = true;
                map = L.map('map').setView([storeLat, storeLng], 12);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap',
                    maxZoom: 19,
                }).addTo(map);

                L.marker([storeLat, storeLng], {
                    icon: L.divIcon({ className: '', html: '<div style="font-size:20px;line-height:1;">🏪</div>', iconSize: [24, 24], iconAnchor: [12, 12] })
                }).addTo(map).bindTooltip('Lokasi Toko', { permanent: true, direction: 'top' });

                map.on('click', e => {
                    placeMarker(e.latlng.lat, e.latlng.lng);
                    revGeo(e.latlng.lat, e.latlng.lng);
                });

                document.addEventListener('click', e => {
                    if (!e.target.closest('#map-panel')) {
                        document.getElementById('sg-box').classList.add('hidden');
                    }
                });
            }

            function placeMarker(lat, lng) {
                if (!mapInitialized) initMap();
                if (marker) {
                    marker.setLatLng([lat, lng]);
                } else {
                    marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                    marker.on('dragend', () => {
                        const p = marker.getLatLng();
                        revGeo(p.lat, p.lng);
                    });
                }
                document.getElementById('f-lat').value = Number(lat).toFixed(6);
                document.getElementById('f-lng').value = Number(lng).toFixed(6);
                map.setView([lat, lng], Math.max(14, map.getZoom()));
            }

            // Debounced backend-proxied search (never calls public Nominatim directly from browser!)
            function suggestMap() {
                const q = document.getElementById('map-search').value.trim();
                const bx = document.getElementById('sg-box');
                if (q.length < 3) {
                    bx.classList.add('hidden');
                    return;
                }

                clearTimeout(sgTimeout);
                sgTimeout = setTimeout(() => {
                    fetch('{{ route("checkout.search-location") }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ q }),
                    })
                    .then(r => r.json())
                    .then(data => {
                        const items = data.results || [];
                        if (!items.length) {
                            bx.classList.add('hidden');
                            return;
                        }
                        bx.innerHTML = '';
                        items.forEach(item => {
                            const div = document.createElement('button');
                            div.type = 'button';
                            div.className = 'block w-full border-b border-border px-3 py-2 text-left text-xs text-ink hover:bg-surface-muted last:border-0';
                            div.textContent = item.display_name;
                            div.onclick = () => {
                                bx.classList.add('hidden');
                                applyGeocodeResult(item.lat, item.lng, item);
                            };
                            bx.appendChild(div);
                        });
                        bx.classList.remove('hidden');
                    })
                    .catch(() => bx.classList.add('hidden'));
                }, 450);
            }

            function searchMap() {
                const q = document.getElementById('map-search').value.trim();
                if (!q) return;
                document.getElementById('quote-loading').classList.remove('hidden');
                fetch('{{ route("checkout.search-location") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ q }),
                })
                .then(r => r.json())
                .then(d => {
                    document.getElementById('quote-loading').classList.add('hidden');
                    if (d.lat && d.lng) {
                        applyGeocodeResult(d.lat, d.lng, d);
                    } else {
                        alert('Lokasi tidak ditemukan. Silakan pilih Provinsi & Kota secara manual.');
                    }
                })
                .catch(() => {
                    document.getElementById('quote-loading').classList.add('hidden');
                });
            }

            function useMyLocation() {
                if (!navigator.geolocation) {
                    alert('Browser tidak mendukung GPS.');
                    return;
                }
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        placeMarker(pos.coords.latitude, pos.coords.longitude);
                        revGeo(pos.coords.latitude, pos.coords.longitude);
                    },
                    () => alert('Izin lokasi ditolak. Kamu tetap bisa memilih alamat lewat dropdown.')
                );
            }

            function revGeo(lat, lng) {
                document.getElementById('quote-loading').classList.remove('hidden');
                fetch('{{ route("checkout.reverse-geocode") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ lat, lng }),
                })
                .then(r => r.json())
                .then(d => {
                    document.getElementById('quote-loading').classList.add('hidden');
                    applyGeocodeResult(lat, lng, d, true);
                })
                .catch(() => document.getElementById('quote-loading').classList.add('hidden'));
            }

            function applyGeocodeResult(lat, lng, d, fromReverse = false) {
                placeMarker(lat, lng);
                if (d.province || d.city) {
                    selectProvinceAndCity(d.province || '', d.city || '');
                }
                if (d.postal_code) {
                    document.getElementById('f-postal').value = d.postal_code;
                }
                if (d.display_name) {
                    const addrEl = document.getElementById('f-address');
                    if (!addrEl.value.trim() || fromReverse) {
                        addrEl.value = d.display_name;
                    }
                    const locRes = document.getElementById('loc-result');
                    locRes.textContent = '✅ Pin terpasang: ' + d.display_name;
                    locRes.classList.remove('hidden');
                }
                fetchQuote();
            }

            // 4. Unified Authoritative Quote Fetch
            function fetchQuote() {
                const city = document.getElementById('f-city').value.trim();
                const province = document.getElementById('f-province').value.trim();
                if (!city) return;

                const latVal = document.getElementById('f-lat').value;
                const lngVal = document.getElementById('f-lng').value;

                const payload = { city, province: province || null };
                if (latVal && lngVal) {
                    payload.lat = parseFloat(latVal);
                    payload.lng = parseFloat(lngVal);
                }

                document.getElementById('quote-loading').classList.remove('hidden');

                fetch('{{ route("checkout.quote") }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify(payload),
                })
                .then(r => r.json())
                .then(res => {
                    document.getElementById('quote-loading').classList.add('hidden');
                    if (!res.success || !res.quote) return;
                    renderQuote(res.quote);
                })
                .catch(() => {
                    document.getElementById('quote-loading').classList.add('hidden');
                    document.getElementById('zone-text').textContent = 'Gagal menghubungi server ongkir. Coba pilih ulang kota.';
                });
            }

            function renderQuote(q) {
                currentQuote = q;
                const z = q.zone || {};
                const km = q.distance_km || 0;
                const dur = q.duration && q.duration !== '-' ? ` (${q.duration})` : '';

                // Zone summary banner
                const codBadge = q.cod_available
                    ? '<span class="ml-1 inline-flex rounded-full bg-sage-tint px-2 py-0.5 text-[10px] font-bold text-sage">✅ COD Tersedia</span>'
                    : '<span class="ml-1 inline-flex rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-bold text-ink-muted">Transfer Bank</span>';

                document.getElementById('zone-text').innerHTML =
                    `<span class="inline-flex rounded-full bg-charcoal px-2.5 py-0.5 text-[10px] font-bold text-white">${z.label || 'Indonesia'}</span>` +
                    ` · Estimasi jarak <strong>${km} km</strong>${dur} ${codBadge}`;

                // Kurir Toko card
                const lToko = document.getElementById('l-toko');
                const tokoRadio = lToko.querySelector('input');
                const expRadio = document.querySelector('#l-ekspedisi input');

                if (q.toko_available) {
                    lToko.classList.remove('hidden');
                    lToko.classList.add('flex');
                    document.getElementById('toko-price-badge').textContent = fmt(q.toko_shipping.cost);
                    document.getElementById('shipping-cost').textContent = fmt(q.toko_shipping.cost);
                    document.getElementById('dist-text').textContent = `🏍 ${km} km${dur} dari toko`;
                } else {
                    lToko.classList.add('hidden');
                    lToko.classList.remove('flex');
                    if (tokoRadio.checked) {
                        expRadio.checked = true;
                    }
                }

                // Render Expedition options (always guaranteed available)
                const exp = q.expedition || {};
                const services = exp.services || [];
                const container = document.getElementById('exp-services-container');
                document.getElementById('exp-source-badge').textContent =
                    (exp.source === 'rajaongkir_v2' ? 'Tarif Live Komerce' : 'Tarif Zona Resmi') +
                    ` · ${exp.billable_kg || 1} kg`;

                container.innerHTML = '';
                services.forEach((s, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `srv-item flex w-full items-center justify-between gap-3 rounded-lg border p-3 text-left transition-all ${idx === 0 ? 'border-accent bg-surface ring-1 ring-accent/20' : 'border-border bg-surface hover:border-border-strong'}`;
                    btn.innerHTML = `
                        <div>
                            <p class="text-xs font-extrabold text-ink">${s.courier_name} · ${s.service}</p>
                            <p class="text-[11px] text-ink-muted">${s.description} · Est. ${s.etd}</p>
                        </div>
                        <p class="shrink-0 text-sm font-extrabold text-accent tabular-nums">${fmt(s.cost)}</p>
                    `;
                    btn.onclick = () => selectExpedition(btn, s);
                    container.appendChild(btn);

                    if (idx === 0) {
                        selectedExpCost = s.cost;
                        document.getElementById('f-exp-courier').value = s.courier;
                        document.getElementById('f-exp-service').value = s.service;
                        document.getElementById('exp-price-badge').textContent = 'Mulai ' + fmt(s.cost);
                    }
                });

                // Default courier selection
                if (q.toko_available && q.default_courier === 'toko') {
                    tokoRadio.checked = true;
                } else {
                    expRadio.checked = true;
                }

                onCourierTypeChange();
            }

            function selectExpedition(btn, s) {
                document.querySelectorAll('.srv-item').forEach(el => {
                    el.classList.remove('border-accent', 'ring-1', 'ring-accent/20');
                    el.classList.add('border-border');
                });
                btn.classList.remove('border-border');
                btn.classList.add('border-accent', 'ring-1', 'ring-accent/20');

                selectedExpCost = s.cost;
                document.getElementById('f-exp-courier').value = s.courier;
                document.getElementById('f-exp-service').value = s.service;
                calcTotal();
            }

            function onCourierTypeChange() {
                const isToko = document.querySelector('#l-toko input').checked && currentQuote?.toko_available;
                const lToko = document.getElementById('l-toko');
                const lExp = document.getElementById('l-ekspedisi');

                lToko.classList.toggle('border-accent', isToko);
                lToko.classList.toggle('bg-accent-tint/30', isToko);
                lToko.classList.toggle('border-border', !isToko);

                lExp.classList.toggle('border-accent', !isToko);
                lExp.classList.toggle('bg-accent-tint/30', !isToko);
                lExp.classList.toggle('border-border', isToko);

                document.getElementById('toko-section').classList.toggle('hidden', !isToko);
                document.getElementById('exp-section').classList.toggle('hidden', isToko);

                // COD only allowed when Kurir Toko AND distance <= 20 km
                const codEligible = Boolean(isToko && currentQuote?.cod_available);
                const codCard = document.getElementById('pay-cod');
                const codHint = document.getElementById('cod-hint');

                if (codEligible) {
                    codCard.classList.remove('disabled', 'opacity-50', 'cursor-not-allowed', 'bg-canvas');
                    codCard.classList.add('cursor-pointer', 'bg-surface');
                    codHint.textContent = 'Tersedia untuk lokasi kamu (≤20 km)';
                } else {
                    codCard.classList.add('disabled', 'opacity-50', 'cursor-not-allowed', 'bg-canvas');
                    codCard.classList.remove('cursor-pointer', 'bg-surface');
                    codHint.textContent = isToko ? 'Jarak melebihi batas COD (20 km)' : 'Hanya untuk Kurir Toko ≤20 km';
                    if (document.querySelector('input[name="payment_method"][value="cod"]').checked) {
                        payMethod('transfer');
                    }
                }

                calcTotal();
            }

            // 5. Payment Method Switcher (FIXED: both pay-transfer & pay-cod exist!)
            function payMethod(m) {
                const target = document.getElementById('pay-' + m);
                if (!target) return;
                if (m === 'cod' && target.classList.contains('disabled')) return;

                document.querySelectorAll('.pay-card').forEach(c => {
                    c.classList.remove('border-accent', 'bg-accent-tint/30');
                    c.classList.add('border-border');
                });

                target.classList.remove('border-border');
                target.classList.add('border-accent', 'bg-accent-tint/30');

                const radio = document.querySelector(`input[name="payment_method"][value="${m}"]`);
                if (radio) radio.checked = true;

                document.getElementById('bank-info').classList.toggle('hidden', m !== 'transfer');
                document.getElementById('cod-info').classList.toggle('hidden', m !== 'cod');
            }

            function calcTotal() {
                const isToko = document.querySelector('#l-toko input').checked && currentQuote?.toko_available;
                const unitShip = isToko
                    ? (currentQuote?.toko_shipping?.cost || 0)
                    : (selectedExpCost || 0);
                const totalShip = unitShip * partnerCount;
                const grandTotal = Math.max(0, subtotal + totalShip - voucherDiscount);

                const discRow = document.getElementById('voucher-discount-row');
                if (discRow) {
                    discRow.classList.toggle('hidden', voucherDiscount <= 0);
                    discRow.classList.toggle('flex', voucherDiscount > 0);
                }
                const discEl = document.getElementById('d-discount');
                if (discEl) discEl.textContent = '-' + fmt(voucherDiscount);

                document.getElementById('summary-ship-label').textContent = isToko
                    ? (partnerCount > 1 ? `Ongkir Kurir Toko (×${partnerCount} toko)` : 'Ongkir Kurir Toko')
                    : (partnerCount > 1 ? `Ongkir Ekspedisi (×${partnerCount} toko)` : 'Ongkir Ekspedisi');
                document.getElementById('d-ship-total').textContent = fmt(totalShip);
                document.getElementById('d-total').textContent = fmt(grandTotal);
                document.getElementById('st-total').textContent = fmt(grandTotal);
            }

            function submitCheckoutForm() {
                const form = document.getElementById('co-form');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }

            document.getElementById('co-form').addEventListener('submit', function () {
                const btn = document.getElementById('submit-btn');
                const mBtn = document.getElementById('mobile-submit-btn');
                if (btn) { btn.disabled = true; btn.textContent = 'Memproses Pesanan...'; }
                if (mBtn) { mBtn.disabled = true; mBtn.textContent = 'Memproses...'; }
            });

            document.addEventListener('DOMContentLoaded', () => {
                if (initialProvince || initialCity) {
                    selectProvinceAndCity(initialProvince, initialCity);
                    if (document.getElementById('f-city').value) {
                        fetchQuote();
                    }
                }
                calcTotal();
            });
        </script>
    @endpush
</x-layouts.public>
