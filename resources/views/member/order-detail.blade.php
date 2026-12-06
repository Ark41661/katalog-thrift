@php
    $steps = [
        'pending'   => ['label' => 'Dibuat',     'icon' => '📝'],
        'paid'      => ['label' => 'Dibayar',    'icon' => '💰'],
        'processed' => ['label' => 'Diproses',   'icon' => '🔄'],
        'shipped'   => ['label' => 'Dikirim',    'icon' => '📦'],
        'delivered' => ['label' => 'Diterima',   'icon' => '🎉'],
    ];
    $statusOrder = array_keys($steps);
    $curIdx = array_search($order->status, $statusOrder, true);

    $statusBadge = match($order->status) {
        'pending'   => ['label' => $order->payment_method === 'cod' ? '⏳ Menunggu Konfirmasi COD' : '⏳ Menunggu Pembayaran', 'cls' => 'bg-amber-100 text-amber-800'],
        'paid'      => ['label' => '✅ Dibayar',    'cls' => 'bg-cobalt-tint text-cobalt'],
        'processed' => ['label' => '🔄 Diproses',   'cls' => 'bg-cobalt-tint text-cobalt'],
        'shipped'   => ['label' => '📦 Dikirim',    'cls' => 'bg-surface-muted text-ink'],
        'delivered' => ['label' => '🎉 Diterima',   'cls' => 'bg-sage-tint text-sage'],
        'cancelled' => ['label' => '❌ Dibatalkan', 'cls' => 'bg-accent-tint text-accent'],
        default     => ['label' => ucfirst($order->status), 'cls' => 'bg-surface-muted text-ink'],
    };

    $bankName = config('catalog.bank_name', 'BCA');
    $bankAccount = config('catalog.bank_account', '1234567890');
    $bankHolder = config('catalog.bank_holder', 'Katalog Thrift');
    $waNumber = preg_replace('/[^0-9]/', '', (string) config('catalog.whatsapp_number', '6281234567890'));
    $waMessage = rawurlencode(
        "Halo Admin {$storeName}, saya ingin konfirmasi pembayaran pesanan:\n" .
        "• Invoice: {$order->order_number}\n" .
        "• Penerima: {$order->recipient}\n" .
        "• Total: Rp " . number_format($order->total_amount, 0, ',', '.') . "\n" .
        "• Transfer ke: {$bankName} ({$bankAccount})\n\n" .
        "Berikut saya lampirkan bukti transfernya."
    );
    $waUrl = "https://wa.me/{$waNumber}?text={$waMessage}";
    $itemsSubtotal = $order->items->sum('subtotal');
    $isProofPdf = $order->payment_proof_path && str_ends_with(strtolower($order->payment_proof_path), '.pdf');
    $midtransReady = \App\Services\MidtransService::isConfigured();
@endphp
<x-layouts.public :title="'Pesanan #' . $order->order_number" :store-name="$storeName">
    @if($midtransReady && $order->status === 'pending' && $order->payment_method !== 'cod')
        @push('head')
            <script src="{{ \App\Services\MidtransService::snapJsUrl() }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
        @endpush
    @endif
    <section class="container-editorial max-w-3xl py-8 lg:py-10">
        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-ink">
            ← Kembali ke Semua Pesanan
        </a>

        @if($errors->any())
            <div role="alert" class="mt-4 rounded-xl border border-accent/30 bg-accent-tint p-4 text-xs text-accent">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Header --}}
        <div class="card-surface mt-4 flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
            <div>
                <p class="text-xs font-bold tracking-widest text-ink-muted uppercase">Invoice Pesanan</p>
                <h1 class="mt-0.5 font-mono text-lg font-extrabold text-ink sm:text-xl">#{{ $order->order_number }}</h1>
                <p class="mt-0.5 text-xs text-ink-muted">{{ $order->created_at->format('d M Y, H:i') }}</p>
            </div>
            <span class="inline-flex rounded-full px-3.5 py-1.5 text-xs font-bold {{ $statusBadge['cls'] }}">
                {{ $statusBadge['label'] }}
            </span>
        </div>

        {{-- Cancelled Notice --}}
        @if($order->status === 'cancelled')
            <div class="mt-4 rounded-xl border border-accent/30 bg-accent-tint p-5 text-sm text-accent">
                <p class="font-extrabold">❌ Pesanan Dibatalkan</p>
                @if($order->cancel_reason)
                    <p class="mt-1 text-xs">Alasan: {{ $order->cancel_reason }}</p>
                @endif
                @if($order->cancelled_at)
                    <p class="mt-1 text-[11px] opacity-80">Dibatalkan pada {{ $order->cancelled_at->format('d M Y, H:i') }}</p>
                @endif
            </div>
        @else
            {{-- Timeline --}}
            <div class="card-surface mt-4 p-5 sm:p-6">
                <ol class="grid grid-cols-5 gap-2">
                    @foreach($steps as $key => $step)
                        @php
                            $idx = array_search($key, $statusOrder, true);
                            $isDone = $curIdx !== false && $idx < $curIdx;
                            $isActive = $curIdx !== false && $idx === $curIdx;
                        @endphp
                        <li class="flex flex-col items-center text-center">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full border-2 text-base {{ $isActive ? 'border-accent bg-accent text-white' : ($isDone ? 'border-sage bg-sage text-white' : 'border-border bg-canvas text-ink-muted') }}">
                                {{ $step['icon'] }}
                            </span>
                            <span class="mt-2 text-[11px] font-bold {{ $isActive ? 'text-accent' : ($isDone ? 'text-sage' : 'text-ink-muted') }}">
                                {{ $step['label'] }}
                            </span>
                        </li>
                    @endforeach
                </ol>

                {{-- Buyer Confirm Received CTA when Shipped --}}
                @if($order->status === 'shipped')
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-border pt-4">
                        <p class="text-xs text-ink-muted">Paket sudah sampai di alamatmu dalam kondisi baik?</p>
                        <form method="POST" action="{{ route('orders.confirm-received', $order) }}">
                            @csrf
                            <button type="submit" class="btn-sage py-2.5 text-xs">✓ Pesanan Diterima</button>
                        </form>
                    </div>
                @endif
            </div>
        @endif

        {{-- Tracking Number Card --}}
        @if($order->tracking_number)
            <div class="card-surface mt-4 flex flex-wrap items-center justify-between gap-3 border-l-4 border-l-cobalt p-4 sm:p-5">
                <div>
                    <p class="text-[11px] font-bold tracking-wider text-ink-muted uppercase">📦 Nomor Resi Pengiriman</p>
                    <p id="tracking-code" class="mt-0.5 font-mono text-base font-extrabold tracking-wider text-ink">{{ $order->tracking_number }}</p>
                    <p class="mt-0.5 text-xs text-ink-muted">
                        {{ $order->courier_type === 'ekspedisi' ? strtoupper($order->expedition_courier ?? 'Ekspedisi') . ' ' . strtoupper($order->expedition_service ?? '') : 'Kurir Toko' }}
                        @if($order->shipped_at) · Dikirim {{ $order->shipped_at->format('d M Y, H:i') }} @endif
                    </p>
                </div>
                <button type="button" onclick="copyTracking()" id="copy-resi-btn" class="btn-secondary text-xs">
                    📋 Salin Resi
                </button>
            </div>
        @endif

        {{-- Conditional Payment Info (Transfer + Proof Upload vs COD) --}}
        @if($order->status === 'pending')
            @if($order->payment_method === 'cod')
                <div class="mt-4 rounded-xl border border-sage/30 bg-sage-tint/70 p-5 text-sm text-sage">
                    <p class="font-extrabold">💵 Pesanan COD (Bayar di Tempat)</p>
                    <p class="mt-1 text-xs leading-relaxed">
                        Kamu tidak perlu transfer terlebih dahulu. Siapkan uang tunai pas sebesar
                        <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong> saat kurir toko mengantarkan pesanan ke alamatmu.
                    </p>
                </div>
            @else
                <div class="mt-4 rounded-xl border border-amber-300 bg-amber-50 p-5 text-sm text-amber-950">
                    @if($midtransReady)
                        <div class="mb-4 rounded-xl border border-cobalt/30 bg-white p-4">
                            <p class="text-xs font-extrabold text-cobalt">⚡ Bayar Instan Otomatis (QRIS · Virtual Account · E-Wallet)</p>
                            <p class="mt-1 text-[11px] text-ink-muted">Pembayaran terverifikasi otomatis tanpa perlu unggah bukti transfer.</p>
                            <form method="POST" action="{{ route('orders.pay-midtrans', $order) }}" class="mt-3">
                                @csrf
                                <button type="button" onclick="payWithMidtrans()" id="midtrans-pay-btn" class="btn-primary py-2.5 text-xs">
                                    ⚡ Bayar Sekarang via Midtrans
                                </button>
                            </form>
                        </div>
                    @endif

                    <p class="font-extrabold">💳 Instruksi Transfer Bank</p>
                    <dl class="mt-3 space-y-1.5 text-xs">
                        <div class="flex justify-between"><dt class="text-amber-800">Bank</dt><dd class="font-bold">{{ $bankName }}</dd></div>
                        <div class="flex justify-between"><dt class="text-amber-800">No. Rekening</dt><dd class="font-mono text-sm font-extrabold tracking-wider">{{ $bankAccount }}</dd></div>
                        <div class="flex justify-between"><dt class="text-amber-800">Atas Nama</dt><dd class="font-bold">{{ $bankHolder }}</dd></div>
                        <div class="flex justify-between border-t border-amber-200 pt-2"><dt class="text-amber-800">Total Transfer</dt><dd class="text-base font-extrabold text-accent tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd></div>
                    </dl>

                    {{-- Upload Bukti Transfer --}}
                    <div class="mt-4 rounded-lg border border-amber-200 bg-white p-4">
                        <p class="text-xs font-extrabold text-ink">Unggah Bukti Transfer</p>
                        @if($order->payment_proof_path)
                            <div class="mt-2.5 flex flex-wrap items-center gap-3 rounded-lg border border-sage/30 bg-sage-tint/50 p-3 text-xs text-sage">
                                <span class="font-bold">✅ Bukti transfer sudah diunggah</span>
                                @if($order->payment_proof_uploaded_at)
                                    <span>({{ $order->payment_proof_uploaded_at->format('d M Y, H:i') }})</span>
                                @endif
                                <a href="{{ $order->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="ml-auto font-bold underline">
                                    {{ $isProofPdf ? 'Buka PDF' : 'Lihat Foto' }} →
                                </a>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('orders.payment-proof', $order) }}" enctype="multipart/form-data" class="mt-3 flex flex-wrap items-center gap-2.5">
                            @csrf
                            <input
                                type="file"
                                name="payment_proof"
                                accept=".jpg,.jpeg,.png,.webp,.pdf"
                                required
                                class="block flex-1 text-xs text-ink file:mr-3 file:rounded-lg file:border-0 file:bg-charcoal file:px-3 file:py-2 file:text-xs file:font-bold file:text-white hover:file:bg-charcoal-soft"
                            >
                            <button type="submit" class="btn-primary py-2 text-xs">
                                {{ $order->payment_proof_path ? 'Ganti Bukti' : 'Upload Bukti' }}
                            </button>
                        </form>
                        <p class="mt-1.5 text-[11px] text-ink-muted">Format JPG, PNG, WEBP, atau PDF (maks. 4 MB).</p>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn-sage py-2 text-xs">
                            💬 Konfirmasi Transfer via WhatsApp
                        </a>
                    </div>
                </div>
            @endif
        @elseif($order->payment_proof_path)
            <div class="card-surface mt-4 flex flex-wrap items-center justify-between gap-3 p-4 text-xs">
                <div>
                    <p class="font-bold text-ink">🧾 Bukti Transfer Tersimpan</p>
                    @if($order->payment_proof_uploaded_at)
                        <p class="text-ink-muted">Diunggah {{ $order->payment_proof_uploaded_at->format('d M Y, H:i') }}</p>
                    @endif
                </div>
                <a href="{{ $order->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary text-xs">
                    Lihat Bukti →
                </a>
            </div>
        @endif

        {{-- Items --}}
        <section class="card-surface mt-4 p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Item Pesanan</h2>
            <div class="divide-y divide-border">
                @foreach($order->items as $item)
                    <div class="flex items-center gap-3.5 py-3">
                        <img
                            src="{{ $item->product_image ? (\Illuminate\Support\Str::startsWith($item->product_image, 'http') ? $item->product_image : \Illuminate\Support\Facades\Storage::url($item->product_image)) : '' }}"
                            alt="{{ $item->product_name }}"
                            width="56"
                            height="70"
                            class="h-16 w-14 shrink-0 rounded-lg border border-border bg-surface-muted object-cover"
                        >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-ink">{{ $item->product_name }}</p>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Size {{ $item->size ?? '—' }} × {{ $item->quantity }}
                                @if($item->product && $item->product->partner)
                                    · 🏪 {{ $item->product->partner->store_name }}
                                @endif
                            </p>
                        </div>
                        <p class="shrink-0 text-sm font-extrabold text-accent tabular-nums">
                            Rp {{ number_format($item->subtotal, 0, ',', '.') }}
                        </p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 space-y-1.5 border-t border-border pt-4 text-xs">
                <div class="flex justify-between text-ink-muted">
                    <span>Subtotal Produk</span>
                    <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($itemsSubtotal, 0, ',', '.') }}</span>
                </div>
                @if($order->shipping_cost > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>Ongkir Kurir Toko ({{ $order->distance_km }} km)</span>
                        <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($order->expedition_cost > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>
                            Ongkir Ekspedisi ({{ strtoupper($order->expedition_courier ?? 'Ekspedisi') }}
                            {{ $order->expedition_service ? strtoupper($order->expedition_service) : '' }}
                            @if($order->expedition_etd) · Est. {{ $order->expedition_etd }} @endif)
                        </span>
                        <span class="font-semibold text-ink tabular-nums">Rp {{ number_format($order->expedition_cost, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($order->discount_amount > 0)
                    <div class="flex justify-between text-sage">
                        <span>Diskon Voucher {{ $order->voucher_code ? '(' . $order->voucher_code . ')' : '' }}</span>
                        <span class="font-bold tabular-nums">-Rp {{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex items-baseline justify-between border-t border-charcoal pt-3 text-base font-extrabold text-ink">
                    <span>Total Pembayaran</span>
                    <span class="text-lg text-accent tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </section>

        {{-- Shipping Address Info --}}
        <section class="card-surface mt-4 p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Detail Pengiriman</h2>
            <dl class="grid gap-3 text-xs sm:grid-cols-2">
                <div><dt class="text-ink-muted">Penerima</dt><dd class="mt-0.5 font-bold text-ink">{{ $order->recipient }}</dd></div>
                <div><dt class="text-ink-muted">No. HP</dt><dd class="mt-0.5 font-bold text-ink">{{ $order->phone }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-ink-muted">Alamat Lengkap</dt><dd class="mt-0.5 font-medium text-ink">{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</dd></div>
                <div><dt class="text-ink-muted">Zona Pengiriman</dt><dd class="mt-0.5 font-bold text-ink">{{ ucfirst(str_replace('_', ' ', (string) $order->delivery_zone)) }}</dd></div>
                <div>
                    <dt class="text-ink-muted">Kurir</dt>
                    <dd class="mt-0.5 font-bold text-ink">
                        @if($order->courier_type === 'ekspedisi')
                            🚚 Ekspedisi — {{ strtoupper($order->expedition_courier ?? '') }} {{ strtoupper($order->expedition_service ?? '') }}
                            @if($order->expedition_etd) ({{ $order->expedition_etd }}) @endif
                        @else
                            🏍 Kurir Toko ({{ $order->distance_km }} km)
                        @endif
                    </dd>
                </div>
                <div><dt class="text-ink-muted">Metode Pembayaran</dt><dd class="mt-0.5 font-bold text-ink">{{ $order->payment_method === 'cod' ? '💵 COD (Bayar di Tempat)' : '🏦 Transfer Bank' }}</dd></div>
                @if($order->notes)
                    <div><dt class="text-ink-muted">Catatan</dt><dd class="mt-0.5 font-medium text-ink">{{ $order->notes }}</dd></div>
                @endif
            </dl>
        </section>

        {{-- Cancel Order Section (only when pending) --}}
        @if($order->status === 'pending')
            <section class="card-surface mt-4 p-5">
                <details>
                    <summary class="cursor-pointer text-xs font-bold text-accent">Ingin membatalkan pesanan ini?</summary>
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="mt-3 space-y-3" onsubmit="return confirm('Batalkan pesanan #{{ $order->order_number }}? Stok produk akan dikembalikan.');">
                        @csrf
                        <div>
                            <label for="buyer-cancel-reason" class="mb-1 block text-xs font-semibold text-ink-muted">Alasan pembatalan (opsional)</label>
                            <input id="buyer-cancel-reason" type="text" name="cancel_reason" maxlength="300" class="input-editorial" placeholder="Misal: salah alamat / ingin ubah metode bayar">
                        </div>
                        <button type="submit" class="rounded-lg border border-accent/30 bg-accent-tint px-4 py-2 text-xs font-bold text-accent hover:bg-accent hover:text-white">
                            Batalkan Pesanan
                        </button>
                    </form>
                </details>
            </section>
        @endif

        {{-- Dispute / Return Section --}}
        @if($order->dispute)
            <section class="card-surface mt-4 border-l-4 border-l-amber-500 p-5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <p class="font-extrabold text-ink">⚖️ Status Komplain / Retur</p>
                    <span class="rounded-full bg-surface-muted px-2.5 py-0.5 text-[10px] font-bold uppercase">{{ str_replace('_', ' ', $order->dispute->status) }}</span>
                </div>
                <p class="mt-2 font-semibold text-ink">Alasan: {{ $order->dispute->reason }}</p>
                <p class="mt-1 text-ink-muted">{{ $order->dispute->description }}</p>
                @if($order->dispute->admin_notes)
                    <p class="mt-2 rounded-lg bg-canvas p-2.5 text-ink"><strong>Keputusan Admin:</strong> {{ $order->dispute->admin_notes }}</p>
                @endif
            </section>
        @elseif(in_array($order->status, ['shipped', 'delivered'], true))
            <section class="card-surface mt-4 p-5">
                <details>
                    <summary class="cursor-pointer text-xs font-bold text-amber-800">⚠️ Barang tidak sesuai / ada minus tak disebutkan? Ajukan Komplain / Retur</summary>
                    <form method="POST" action="{{ route('orders.dispute', $order) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="dispute-reason" class="mb-1 block text-xs font-bold text-ink">Alasan Komplain *</label>
                            <select id="dispute-reason" name="reason" required class="input-editorial text-xs">
                                <option value="">— Pilih Alasan —</option>
                                <option value="Kondisi/minus tidak sesuai deskripsi">Kondisi/minus tidak sesuai deskripsi</option>
                                <option value="Salah kirim ukuran atau produk">Salah kirim ukuran atau produk</option>
                                <option value="Barang rusak saat diterima">Barang rusak saat diterima</option>
                                <option value="Paket tidak lengkap">Paket tidak lengkap</option>
                            </select>
                        </div>
                        <div>
                            <label for="dispute-desc" class="mb-1 block text-xs font-bold text-ink">Detail Kronologi *</label>
                            <textarea id="dispute-desc" name="description" rows="3" required maxlength="1500" placeholder="Jelaskan kendala barang yang diterima..." class="input-editorial text-xs"></textarea>
                        </div>
                        <div>
                            <label for="dispute-evidence" class="mb-1 block text-xs font-bold text-ink">Foto Bukti (opsional, JPG/PNG/WEBP maks 4MB)</label>
                            <input id="dispute-evidence" type="file" name="evidence" accept=".jpg,.jpeg,.png,.webp" class="input-editorial text-xs">
                        </div>
                        <button type="submit" class="btn-primary py-2 text-xs">Kirim Komplain ke Admin</button>
                    </form>
                </details>
            </section>
        @endif

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('orders.index') }}" class="btn-secondary">← Semua Pesanan</a>
            <a href="{{ route('catalog.index') }}" class="btn-charcoal">Belanja Lagi</a>
        </div>
    </section>

    @push('scripts')
        <script>
            function copyTracking() {
                const code = document.getElementById('tracking-code')?.textContent?.trim();
                if (!code || !navigator.clipboard) return;
                navigator.clipboard.writeText(code).then(() => {
                    const btn = document.getElementById('copy-resi-btn');
                    if (btn) {
                        btn.textContent = '✓ Tersalin';
                        setTimeout(() => btn.textContent = '📋 Salin Resi', 2000);
                    }
                });
            }

            async function payWithMidtrans() {
                const btn = document.getElementById('midtrans-pay-btn');
                if (btn) { btn.disabled = true; btn.textContent = 'Membuka Pembayaran...'; }
                try {
                    const res = await fetch('{{ route("orders.pay-midtrans", $order) }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                    });
                    const data = await res.json();
                    if (data.success && data.snap_token && window.snap) {
                        window.snap.pay(data.snap_token, {
                            onSuccess: () => window.location.reload(),
                            onPending: () => window.location.reload(),
                            onError: () => { if (btn) { btn.disabled = false; btn.textContent = '⚡ Bayar Sekarang via Midtrans'; } },
                            onClose: () => { if (btn) { btn.disabled = false; btn.textContent = '⚡ Bayar Sekarang via Midtrans'; } },
                        });
                    } else if (data.redirect_url) {
                        window.location.href = data.redirect_url;
                    } else {
                        alert(data.message || 'Gagal membuka Midtrans.');
                        if (btn) { btn.disabled = false; btn.textContent = '⚡ Bayar Sekarang via Midtrans'; }
                    }
                } catch (e) {
                    alert('Gagal terhubung ke server pembayaran.');
                    if (btn) { btn.disabled = false; btn.textContent = '⚡ Bayar Sekarang via Midtrans'; }
                }
            }
        </script>
    @endpush
</x-layouts.public>
