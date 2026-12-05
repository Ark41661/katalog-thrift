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
@endphp
<x-layouts.public :title="'Pesanan #' . $order->order_number" :store-name="$storeName">
    <section class="container-editorial max-w-3xl py-8 lg:py-10">
        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-ink-muted hover:text-ink">
            ← Kembali ke Semua Pesanan
        </a>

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

        {{-- Timeline --}}
        @if($order->status !== 'cancelled')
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
            </div>
        @endif

        {{-- Conditional Payment Info (Transfer vs COD) --}}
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
                    <p class="font-extrabold">💳 Instruksi Transfer Bank</p>
                    <dl class="mt-3 space-y-1.5 text-xs">
                        <div class="flex justify-between"><dt class="text-amber-800">Bank</dt><dd class="font-bold">{{ $bankName }}</dd></div>
                        <div class="flex justify-between"><dt class="text-amber-800">No. Rekening</dt><dd class="font-mono text-sm font-extrabold tracking-wider">{{ $bankAccount }}</dd></div>
                        <div class="flex justify-between"><dt class="text-amber-800">Atas Nama</dt><dd class="font-bold">{{ $bankHolder }}</dd></div>
                        <div class="flex justify-between border-t border-amber-200 pt-2"><dt class="text-amber-800">Total Transfer</dt><dd class="text-base font-extrabold text-accent tabular-nums">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</dd></div>
                    </dl>
                    <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer" class="btn-sage mt-4 w-full py-2.5 text-xs sm:w-auto">
                        💬 Konfirmasi Transfer via WhatsApp
                    </a>
                </div>
            @endif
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

        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <a href="{{ route('orders.index') }}" class="btn-secondary">← Semua Pesanan</a>
            <a href="{{ route('catalog.index') }}" class="btn-charcoal">Belanja Lagi</a>
        </div>
    </section>
</x-layouts.public>
