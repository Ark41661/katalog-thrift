@php
    $steps = [
        'pending'   => ['label' => 'Pending',   'icon' => '📝'],
        'paid'      => ['label' => 'Dibayar',   'icon' => '💰'],
        'processed' => ['label' => 'Diproses',  'icon' => '🔄'],
        'shipped'   => ['label' => 'Dikirim',   'icon' => '📦'],
        'delivered' => ['label' => 'Selesai',   'icon' => '🎉'],
    ];
    $statusOrder = array_keys($steps);
    $curIdx = array_search($order->status, $statusOrder, true);
    $itemsSubtotal = $order->items->sum('subtotal');
    $totalCommission = $order->items->sum('commission_amount');
    $totalPartnerEarnings = $order->items->sum('partner_earnings');
@endphp
<x-layouts.dashboard
    role="admin"
    :brand-name="$storeName"
    :title="'Pesanan #' . $order->order_number"
    :subtitle="'Dibuat ' . $order->created_at->format('d M Y, H:i') . ' · Pembeli: ' . ($order->user->name ?? $order->recipient)"
    active="orders"
>
    <x-slot:actions>
        <a href="{{ route('admin.sales.receipt', $order) }}" target="_blank" rel="noopener noreferrer" class="btn-secondary">🖨 Struk</a>
        <a href="{{ route('admin.orders.index') }}" class="btn-secondary">← Semua Pesanan</a>
    </x-slot:actions>

    <div class="max-w-4xl space-y-6">
        {{-- STATUS & ADMIN OVERRIDE --}}
        <section class="card-surface p-5 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3 border-b border-border pb-3">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Status Pesanan</h2>
                <div class="flex items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-bold uppercase {{ $order->status === 'cancelled' ? 'bg-accent-tint text-accent' : ($order->status === 'delivered' ? 'bg-sage-tint text-sage' : 'bg-surface-muted text-ink') }}">
                        {{ $order->status }}
                    </span>
                    @if($order->paid_at)
                        <span class="text-xs text-ink-muted">Dibayar {{ $order->paid_at->format('d M Y H:i') }}</span>
                    @endif
                </div>
            </div>

            @if($order->status !== 'cancelled')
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
            @else
                <div class="rounded-xl border border-accent/25 bg-accent-tint px-4 py-3 text-xs font-semibold text-accent">
                    ❌ Pesanan ini telah dibatalkan.@if($order->cancel_reason) Alasan: {{ $order->cancel_reason }}@endif
                </div>
            @endif

            @if($order->payment_proof_path)
                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-sage/30 bg-sage-tint/50 p-3.5 text-xs">
                    <div>
                        <p class="font-bold text-sage">💳 Bukti Transfer Pembeli Tersedia</p>
                        @if($order->payment_proof_uploaded_at)
                            <p class="text-ink-muted">Diunggah {{ $order->payment_proof_uploaded_at->format('d M Y, H:i') }}</p>
                        @endif
                    </div>
                    <a href="{{ $order->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary text-xs">Lihat Bukti →</a>
                </div>
            @endif

            @if($order->tracking_number)
                <div class="mt-3 rounded-xl border border-cobalt/30 bg-cobalt-tint/50 px-4 py-3 text-xs text-cobalt">
                    📦 <strong>Nomor Resi:</strong> <span class="font-mono font-extrabold">{{ $order->tracking_number }}</span>
                    @if($order->shipped_at) · Dikirim {{ $order->shipped_at->format('d M Y, H:i') }} @endif
                </div>
            @endif

            <form method="POST" action="{{ route('admin.orders.update-status', $order) }}" class="mt-5 flex flex-wrap items-end gap-3 border-t border-border pt-4">
                @csrf
                @method('PUT')
                <div class="min-w-[200px] flex-1">
                    <label for="admin-order-status" class="mb-1 block text-xs font-bold text-ink-muted">Ubah Status Pesanan (Kontrol Admin)</label>
                    <select id="admin-order-status" name="status" class="input-editorial">
                        @foreach(['pending' => 'Pending', 'paid' => 'Paid (Dibayar)', 'processed' => 'Processed (Diproses)', 'shipped' => 'Shipped (Dikirim)', 'delivered' => 'Delivered (Selesai)', 'cancelled' => 'Cancelled (Batalkan & Kembalikan Stok)'] as $val => $lbl)
                            <option value="{{ $val }}" @selected($order->status === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-charcoal">Simpan Status</button>
            </form>
        </section>

        {{-- ITEMS --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Item Pesanan</h2>
            <div class="divide-y divide-border">
                @foreach($order->items as $item)
                    <div class="flex items-center gap-3.5 py-3">
                        <img
                            src="{{ $item->product_image ? (\Illuminate\Support\Str::startsWith($item->product_image, 'http') ? $item->product_image : \Illuminate\Support\Facades\Storage::url($item->product_image)) : '' }}"
                            alt="{{ $item->product_name }}"
                            loading="lazy"
                            width="56"
                            height="70"
                            class="h-16 w-14 shrink-0 rounded-lg border border-border bg-surface-muted object-cover"
                        >
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-ink">{{ $item->product_name }}</p>
                            <p class="text-xs text-ink-muted">
                                Size {{ $item->size ?? '—' }} × {{ $item->quantity }}
                                @if($item->product?->partner)
                                    · <span class="font-semibold text-ink">🏪 {{ $item->product->partner->store_name }}</span>
                                @endif
                            </p>
                        </div>
                        <p class="shrink-0 font-bold text-accent tabular-nums">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-4 space-y-1.5 border-t border-border pt-4 text-sm">
                <div class="flex justify-between text-ink-muted">
                    <span>Subtotal Produk</span>
                    <span class="tabular-nums">Rp {{ number_format((float) $itemsSubtotal, 0, ',', '.') }}</span>
                </div>
                @if($order->shipping_cost > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>Ongkir Kurir Toko ({{ $order->distance_km }} km)</span>
                        <span class="tabular-nums">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($order->expedition_cost > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>
                            Ongkir Ekspedisi ({{ strtoupper($order->expedition_courier ?? 'Ekspedisi') }}
                            {{ $order->expedition_service ? strtoupper($order->expedition_service) : '' }}
                            @if($order->expedition_etd) · Est. {{ $order->expedition_etd }} @endif)
                        </span>
                        <span class="tabular-nums">Rp {{ number_format((float) $order->expedition_cost, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between border-t border-charcoal pt-2.5 text-lg font-extrabold text-ink">
                    <span>Total Pesanan</span>
                    <span class="tabular-nums">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                </div>
                @if($totalCommission > 0 || $totalPartnerEarnings > 0)
                    <div class="flex justify-between pt-1 text-xs text-ink-muted">
                        <span>Komisi Platform / Pendapatan Mitra</span>
                        <span class="tabular-nums">Rp {{ number_format((float) $totalCommission, 0, ',', '.') }} / Rp {{ number_format((float) $totalPartnerEarnings, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </section>

        {{-- BUYER & SHIPPING DETAILS --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Informasi Pembeli & Pengiriman</h2>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-semibold text-ink-muted uppercase">Akun Pembeli</dt>
                    <dd class="mt-0.5 font-bold">{{ $order->user->name ?? 'Guest' }}</dd>
                    <dd class="text-xs text-ink-muted">{{ $order->user->email ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-ink-muted uppercase">Penerima & No. HP</dt>
                    <dd class="mt-0.5 font-bold">{{ $order->recipient }}</dd>
                    <dd class="text-xs text-ink-muted">{{ $order->phone }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-ink-muted uppercase">Alamat Pengiriman</dt>
                    <dd class="mt-0.5 font-medium">{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-ink-muted uppercase">Zona & Kurir</dt>
                    <dd class="mt-0.5 font-bold">
                        {{ ucfirst(str_replace('_', ' ', (string) $order->delivery_zone)) }} ·
                        {{ $order->courier_type === 'ekspedisi' ? 'Ekspedisi (' . strtoupper($order->expedition_courier ?? '-') . ' ' . strtoupper($order->expedition_service ?? '') . ')' : 'Kurir Toko (' . $order->distance_km . ' km)' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-ink-muted uppercase">Metode Pembayaran</dt>
                    <dd class="mt-0.5 font-bold">{{ $order->payment_method === 'cod' ? '💵 COD (Bayar di Tempat)' : '🏦 Transfer Bank' }}</dd>
                </div>
                @if($order->notes)
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-ink-muted uppercase">Catatan Pembeli</dt>
                        <dd class="mt-0.5 font-medium">{{ $order->notes }}</dd>
                    </div>
                @endif
            </dl>
        </section>
    </div>
</x-layouts.dashboard>
