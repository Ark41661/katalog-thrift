@php
    $partnerModel = auth('partner')->user()->partner;
    $steps = ['pending' => '📝', 'paid' => '💰', 'processed' => '🔄', 'shipped' => '📦', 'delivered' => '🎉'];
    $labels = ['pending' => 'Pesanan Baru', 'paid' => 'Dibayar', 'processed' => 'Diproses', 'shipped' => 'Dikirim', 'delivered' => 'Selesai', 'cancelled' => 'Dibatalkan'];
    $statusOrder = array_keys($steps);
    $curIdx = array_search($order->status, $statusOrder, true);
    $nextStatus = match($order->status) {
        'pending'   => ['label' => 'Konfirmasi Pembayaran', 'cls' => 'btn-sage'],
        'paid'      => ['label' => 'Proses Pesanan',        'cls' => 'btn-charcoal'],
        'processed' => ['label' => 'Kirim Pesanan',         'cls' => 'btn-primary'],
        'shipped'   => ['label' => 'Tandai Selesai',        'cls' => 'btn-sage'],
        default     => null,
    };
    $commissionItems = $order->items->filter(fn($item) => $item->product && $item->product->partner_id === $partnerModel->id);
    $subtotal = $commissionItems->sum('subtotal');
    $commission = $commissionItems->sum('commission_amount');
    $earnings = $commissionItems->sum('partner_earnings');
    $isProofPdf = $order->payment_proof_path && str_ends_with(strtolower($order->payment_proof_path), '.pdf');
@endphp
<x-layouts.dashboard
    role="partner"
    :partner="$partnerModel"
    :brand-name="$partnerModel->store_name"
    :title="'Pesanan #' . $order->order_number"
    :subtitle="'Dibuat ' . $order->created_at->format('d M Y, H:i')"
    active="orders"
>
    <x-slot:actions>
        <a href="{{ route('partner.sales.receipt', $order) }}" target="_blank" rel="noopener noreferrer" class="btn-secondary">🖨 Struk</a>
        <a href="{{ route('partner.orders.index') }}" class="btn-secondary">← Semua Pesanan</a>
    </x-slot:actions>

    <div class="max-w-4xl space-y-6">
        @if($errors->any())
            <div role="alert" class="rounded-xl border border-accent/30 bg-accent-tint p-4 text-xs text-accent">
                <ul class="list-disc space-y-0.5 pl-4">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- STATUS TIMELINE --}}
        <section class="card-surface p-5 sm:p-6">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                <h2 class="text-xs font-extrabold tracking-widest text-ink-muted uppercase">Status Pesanan</h2>
                <div class="flex items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-bold uppercase {{ $order->status === 'cancelled' ? 'bg-accent-tint text-accent' : ($order->status === 'delivered' ? 'bg-sage-tint text-sage' : 'bg-surface-muted text-ink') }}">
                        {{ $labels[$order->status] ?? $order->status }}
                    </span>
                    @if($order->paid_at)
                        <span class="text-xs text-ink-muted">Dibayar {{ $order->paid_at->format('d M H:i') }}</span>
                    @endif
                </div>
            </div>

            @if($order->status === 'cancelled')
                <div class="rounded-xl border border-accent/25 bg-accent-tint px-4 py-3 text-xs text-accent">
                    <p class="font-bold">❌ Pesanan Dibatalkan</p>
                    @if($order->cancel_reason)
                        <p class="mt-0.5">Alasan: {{ $order->cancel_reason }}</p>
                    @endif
                </div>
            @else
                <ol class="grid grid-cols-5 gap-2">
                    @foreach($steps as $key => $icon)
                        @php
                            $idx = array_search($key, $statusOrder, true);
                            $isDone = $curIdx !== false && ($idx < $curIdx || $idx === 0);
                            $isActive = $curIdx !== false && $idx === $curIdx;
                        @endphp
                        <li class="flex flex-col items-center text-center">
                            <span class="flex h-10 w-10 items-center justify-center rounded-full border-2 text-base {{ $isActive ? 'border-accent bg-accent text-white' : ($isDone ? 'border-sage bg-sage text-white' : 'border-border bg-canvas text-ink-muted') }}">
                                {{ $icon }}
                            </span>
                            <span class="mt-2 text-[11px] font-bold {{ $isActive ? 'text-accent' : ($isDone ? 'text-sage' : 'text-ink-muted') }}">{{ $labels[$key] }}</span>
                        </li>
                    @endforeach
                </ol>

                {{-- PAYMENT PROOF PREVIEW --}}
                @if($order->payment_proof_path)
                    <div class="mt-5 flex flex-wrap items-center gap-4 rounded-xl border border-sage/30 bg-sage-tint/50 p-4">
                        @unless($isProofPdf)
                            <a href="{{ $order->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="shrink-0">
                                <img src="{{ $order->payment_proof_url }}" alt="Bukti Transfer" class="h-16 w-16 rounded-lg border border-border object-cover">
                            </a>
                        @endunless
                        <div class="min-w-0 flex-1 text-xs">
                            <p class="font-extrabold text-sage">💳 Bukti Transfer Pembeli Tersedia</p>
                            @if($order->payment_proof_uploaded_at)
                                <p class="mt-0.5 text-ink-muted">Diunggah {{ $order->payment_proof_uploaded_at->format('d M Y, H:i') }}</p>
                            @endif
                        </div>
                        <a href="{{ $order->payment_proof_url }}" target="_blank" rel="noopener noreferrer" class="btn-secondary text-xs">
                            {{ $isProofPdf ? 'Buka PDF Bukti' : 'Lihat Bukti Penuh' }} →
                        </a>
                    </div>
                @elseif($order->status === 'pending' && $order->payment_method !== 'cod')
                    <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                        ⏳ Pembeli belum mengunggah bukti transfer. Pastikan dana sudah masuk sebelum mengonfirmasi pembayaran.
                    </div>
                @endif

                {{-- NEXT ACTION FORM (with Tracking Number when shipping!) --}}
                <div class="mt-6 border-t border-border pt-4">
                    @if($nextStatus)
                        <form method="POST" action="{{ route('partner.orders.update-status', $order) }}" class="space-y-3">
                            @csrf
                            @method('PUT')

                            @if($order->status === 'processed')
                                <div class="max-w-md">
                                    <label for="partner-tracking-number" class="mb-1 block text-xs font-bold text-ink">
                                        Nomor Resi Pengiriman
                                        @if($order->courier_type === 'ekspedisi')
                                            <span class="text-accent">* (Wajib untuk Ekspedisi {{ strtoupper($order->expedition_courier ?? '') }})</span>
                                        @else
                                            <span class="font-normal text-ink-muted">(Opsional — mis. nama kurir / catatan antar)</span>
                                        @endif
                                    </label>
                                    <input
                                        id="partner-tracking-number"
                                        type="text"
                                        name="tracking_number"
                                        value="{{ old('tracking_number', $order->tracking_number) }}"
                                        placeholder="{{ $order->courier_type === 'ekspedisi' ? 'Contoh: JP1234567890' : 'Contoh: Kurir Andi / Motor' }}"
                                        @required($order->courier_type === 'ekspedisi')
                                        class="input-editorial font-mono"
                                    >
                                </div>
                            @endif

                            <button type="submit" class="{{ $nextStatus['cls'] }}">{{ $nextStatus['label'] }} →</button>
                        </form>
                    @else
                        <p class="text-sm font-semibold text-sage">✓ Pesanan sudah selesai.</p>
                    @endif

                    {{-- Cancel Pending Order --}}
                    @if($order->status === 'pending')
                        <details class="mt-4 border-t border-border pt-3">
                            <summary class="cursor-pointer text-xs font-bold text-accent">Batalkan pesanan ini (stok akan dikembalikan)</summary>
                            <form method="POST" action="{{ route('partner.orders.cancel', $order) }}" class="mt-3 flex flex-wrap items-end gap-2.5" onsubmit="return confirm('Batalkan pesanan #{{ $order->order_number }} dan kembalikan stok?');">
                                @csrf
                                <div class="min-w-[220px] flex-1">
                                    <label for="partner-cancel-reason" class="mb-1 block text-xs font-semibold text-ink-muted">Alasan pembatalan</label>
                                    <input id="partner-cancel-reason" type="text" name="cancel_reason" maxlength="300" class="input-editorial" placeholder="Misal: pembeli tidak transfer >24 jam">
                                </div>
                                <button type="submit" class="rounded-lg border border-accent/30 bg-accent-tint px-4 py-2.5 text-xs font-bold text-accent hover:bg-accent hover:text-white">
                                    Batalkan Pesanan
                                </button>
                            </form>
                        </details>
                    @endif
                </div>
            @endif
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
                            <p class="text-xs text-ink-muted">Size {{ $item->size ?? '—' }} × {{ $item->quantity }}</p>
                        </div>
                        <p class="shrink-0 font-bold text-accent tabular-nums">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-3 space-y-1.5 border-t border-border pt-3 text-sm">
                @if($order->shipping_cost > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>Ongkos Kirim Kurir Toko ({{ $order->distance_km }} km)</span>
                        <span class="tabular-nums">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</span>
                    </div>
                @endif
                @if($order->expedition_cost > 0)
                    <div class="flex justify-between text-ink-muted">
                        <span>Ongkos Ekspedisi {{ $order->expedition_courier ? strtoupper($order->expedition_courier) : '' }} {{ $order->expedition_service ? strtoupper($order->expedition_service) : '' }}</span>
                        <span class="tabular-nums">Rp {{ number_format((float) $order->expedition_cost, 0, ',', '.') }}</span>
                    </div>
                @endif
                <div class="flex justify-between border-t border-charcoal pt-2.5 text-lg font-extrabold text-ink">
                    <span>Total Pesanan</span>
                    <span class="tabular-nums">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</span>
                </div>
            </div>
        </section>

        {{-- COMMISSION SUMMARY --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Ringkasan Komisi & Pendapatan</h2>
            <div class="table-wrap">
                <table class="table-editorial">
                    <thead>
                        <tr><th>Item</th><th class="text-right">Subtotal</th><th class="text-right">Komisi ({{ $partnerModel->commission_rate }}%)</th><th class="text-right">Pendapatan</th></tr>
                    </thead>
                    <tbody>
                        @foreach($commissionItems as $item)
                            <tr>
                                <td class="font-medium">{{ $item->product_name }} × {{ $item->quantity }}</td>
                                <td class="text-right tabular-nums">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                                <td class="text-right text-accent tabular-nums">-Rp {{ number_format((float) $item->commission_amount, 0, ',', '.') }}</td>
                                <td class="text-right font-bold text-sage tabular-nums">Rp {{ number_format((float) $item->partner_earnings, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="border-t-2 border-charcoal font-extrabold">
                            <td class="px-4 py-3">Total</td>
                            <td class="px-4 py-3 text-right tabular-nums">Rp {{ number_format((float) $subtotal, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-accent tabular-nums">-Rp {{ number_format((float) $commission, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right text-sage tabular-nums">Rp {{ number_format((float) $earnings, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        {{-- CUSTOMER INFO --}}
        <section class="card-surface p-5 sm:p-6">
            <h2 class="mb-4 border-b border-border pb-3 text-xs font-extrabold tracking-widest text-ink-muted uppercase">Informasi Pelanggan & Pengiriman</h2>
            <dl class="grid gap-4 text-sm sm:grid-cols-2">
                <div><dt class="text-xs font-semibold text-ink-muted uppercase">Penerima</dt><dd class="mt-0.5 font-bold">{{ $order->recipient }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted uppercase">No. HP</dt><dd class="mt-0.5 font-bold">{{ $order->phone }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs font-semibold text-ink-muted uppercase">Alamat</dt><dd class="mt-0.5 font-medium">{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted uppercase">Zona Kirim</dt><dd class="mt-0.5 font-bold">{{ ucfirst(str_replace('_', ' ', (string) $order->delivery_zone)) }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted uppercase">Metode Pembayaran</dt><dd class="mt-0.5 font-bold">{{ $order->payment_method === 'cod' ? 'COD' : 'Transfer Bank' }}</dd></div>
                <div><dt class="text-xs font-semibold text-ink-muted uppercase">Kurir</dt><dd class="mt-0.5 font-bold">{{ $order->courier_type === 'ekspedisi' ? 'Ekspedisi' . ($order->expedition_courier ? ' (' . strtoupper($order->expedition_courier) . ' ' . strtoupper($order->expedition_service ?? '') . ')' : '') : 'Kurir Toko' }}</dd></div>
                @if($order->tracking_number)
                    <div><dt class="text-xs font-semibold text-ink-muted uppercase">Nomor Resi</dt><dd class="mt-0.5 font-mono font-extrabold text-cobalt">{{ $order->tracking_number }}</dd></div>
                @endif
                @if($order->notes)
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold text-ink-muted uppercase">Catatan Pembeli</dt><dd class="mt-0.5 font-medium">{{ $order->notes }}</dd></div>
                @endif
            </dl>
        </section>
    </div>
</x-layouts.dashboard>
