<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan #{{ $order->order_number }} - {{ $storeName }}</title>
    <style>
        :root{--bg:#f1f5f9;--surface:#fff;--surface2:#f8fafc;--text:#0f172a;--text2:#475569;--muted:#94a3b8;--border:#e2e8f0;--accent:#dc2626;--green:#16a34a;--greenbg:#dcfce7;--yellow:#f59e0b;--shadow:0 1px 3px rgba(0,0,0,.06);--radius:12px;--font:system-ui,-apple-system,'Segoe UI',sans-serif}
        [data-theme=dark]{--bg:#0f172a;--surface:#1e293b;--surface2:#334155;--text:#f1f5f9;--text2:#94a3b8;--muted:#64748b;--border:#334155;--shadow:0 1px 3px rgba(0,0,0,.3);--greenbg:#166534}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:var(--font);background:var(--bg);color:var(--text);transition:background .2s,color .2s}
        .topbar{background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:50}
        .topbar-inner{width:min(1100px,94%);margin:0 auto;display:flex;justify-content:space-between;align-items:center;height:60px}
        .topbar-brand{font-size:18px;font-weight:900;letter-spacing:2px;text-decoration:none;color:var(--text)}
        .topbar-nav{display:flex;gap:18px;align-items:center}
        .topbar-nav a{font-size:13px;font-weight:600;color:var(--text2);text-decoration:none}
        .topbar-nav a:hover{color:var(--accent)}
        .container{width:min(720px,94%);margin:28px auto}
        .back-link{display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:var(--text2);text-decoration:none;margin-bottom:16px}
        .back-link:hover{color:var(--text)}
        .header-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:24px;margin-bottom:20px;box-shadow:var(--shadow);display:flex;justify-content:space-between;align-items:center}
        .header-card .hc-number{font-size:18px;font-weight:900}
        .header-card .hc-date{font-size:12px;color:var(--text2);margin-top:2px}
        .order-status{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:14px;font-weight:700}
        .status-pending{background:#fef3c7;color:#92400e}
        .status-paid{background:#dbeafe;color:#1e40af}
        .status-processed{background:#e0e7ff;color:#3730a3}
        .status-shipped{background:#ede9fe;color:#5b21b6}
        .status-delivered{background:var(--greenbg);color:var(--green)}
        .status-cancelled{background:#fef2f2;color:#991b1b}
        .timeline{display:flex;gap:0;margin-bottom:24px;overflow-x:auto;padding:4px 0}
        .tl-step{display:flex;flex-direction:column;align-items:center;flex:1;position:relative;min-width:80px}
        .tl-step:not(:last-child)::after{content:'';position:absolute;top:16px;left:50%;width:100%;height:2px;background:var(--border);z-index:0}
        .tl-step.done:not(:last-child)::after{background:var(--green)}
        .tl-step.active:not(:last-child)::after{background:var(--green)}
        .tl-dot{width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:14px;border:2px solid var(--border);background:var(--surface);z-index:1;font-weight:700}
        .tl-step.done .tl-dot{border-color:var(--green);background:var(--green);color:#fff}
        .tl-step.active .tl-dot{border-color:var(--yellow);background:var(--yellow);color:#fff}
        .tl-label{font-size:10px;font-weight:600;color:var(--text2);margin-top:6px;text-align:center;white-space:nowrap}
        .tl-step.done .tl-label{color:var(--green)}
        .tl-step.active .tl-label{color:var(--yellow)}
        .card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:16px;box-shadow:var(--shadow)}
        .card h2{font-size:15px;font-weight:800;margin-bottom:12px;padding-bottom:8px;border-bottom:1px solid var(--border)}
        .info-row{display:flex;justify-content:space-between;padding:6px 0;font-size:13px}
        .info-row .il{color:var(--text2)}
        .info-row .ir{font-weight:600;text-align:right}
        .order-item{display:flex;gap:12px;padding:10px 0;border-bottom:1px solid var(--border);font-size:13px}
        .order-item:last-child{border-bottom:0}
        .order-item img{width:56px;height:70px;object-fit:cover;border-radius:8px;flex-shrink:0}
        .order-item .oi-info{flex:1}
        .order-item .oi-name{font-weight:700}
        .order-item .oi-meta{color:var(--text2);font-size:11px;margin-top:2px}
        .order-item .oi-price{font-weight:700;color:var(--accent)}
        .total-row{display:flex;justify-content:space-between;font-size:18px;font-weight:900;padding-top:12px;border-top:1px solid var(--border);margin-top:8px;color:var(--accent)}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:10px 20px;border-radius:8px;font-size:13px;font-weight:700;border:0;cursor:pointer;text-decoration:none;transition:all .15s}
        .btn-primary{background:var(--accent);color:#fff}
        .btn-primary:hover{opacity:.85}
        .btn-outline{background:transparent;color:var(--text2);border:1px solid var(--border)}
        .btn-outline:hover{background:var(--surface2)}
        .payment-info{background:#fef3c7;border:1px solid #fde68a;border-radius:8px;padding:16px;margin-top:16px;font-size:13px}
        .payment-info .pi-title{font-weight:700;margin-bottom:6px}
        .payment-info .pi-detail{color:var(--text2);font-size:12px}
    </style>
    @include('partials.editorial-theme-bridge')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('catalog.index') }}" class="topbar-brand">{{ $storeName }}</a>
            <nav class="topbar-nav">
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="{{ route('orders.index') }}">Pesanan</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <a href="{{ route('orders.index') }}" class="back-link">← Kembali ke Pesanan</a>

        <div class="header-card">
            <div>
                <div class="hc-number">#{{ $order->order_number }}</div>
                <div class="hc-date">{{ $order->created_at->format('d M Y, H:i') }}</div>
            </div>
            <span class="order-status status-{{ $order->status }}">
                @switch($order->status)
                    @case('pending') ⏳ Menunggu Pembayaran @break
                    @case('paid') ✅ Dibayar @break
                    @case('processed') 🔄 Diproses @break
                    @case('shipped') 📦 Dikirim @break
                    @case('delivered') 🎉 Diterima @break
                    @case('cancelled') ❌ Dibatalkan @break
                    @default {{ $order->status }}
                @endswitch
            </span>
        </div>

        {{-- Timeline --}}
        @php
            $steps = ['pending' => ['label' => 'Pesanan Dibuat', 'icon' => '📝'],
                       'paid' => ['label' => 'Pembayaran', 'icon' => '💰'],
                       'processed' => ['label' => 'Diproses', 'icon' => '🔄'],
                       'shipped' => ['label' => 'Dikirim', 'icon' => '📦'],
                       'delivered' => ['label' => 'Diterima', 'icon' => '🎉']];
            $orderStatus = $order->status;
            $found = false;
        @endphp
        <div class="card">
            <div class="timeline">
                @foreach($steps as $key => $step)
                    @php
                        $isDone = in_array($orderStatus, ['delivered']) || (!$found && $orderStatus === $key) || (!$found && in_array($orderStatus, array_keys(array_slice($steps, array_search($key, array_keys($steps)) + 1))));
                        $isActive = $orderStatus === $key;
                        if ($isActive) $found = true;
                        if (!$found && $orderStatus !== $key) $isDone = false;
                    @endphp
                    @if($key === 'pending' || $found || $isDone)
                    <div class="tl-step {{ $isDone ? 'done' : '' }} {{ $isActive ? 'active' : '' }}">
                        <div class="tl-dot">{{ $step['icon'] }}</div>
                        <div class="tl-label">{{ $step['label'] }}</div>
                    </div>
                    @endif
                @endforeach
            </div>
        </div>

        {{-- Payment Info --}}
        @if($order->status === 'pending')
        <div class="payment-info">
            <div class="pi-title">💳 Informasi Pembayaran</div>
            <div class="pi-detail">
                Transfer ke rekening berikut:<br>
                Bank BCA — 1234567890 — a.n. Katalog Thrift<br>
                Total: <strong>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</strong><br>
                Konfirmasi pembayaran melalui WhatsApp setelah transfer.
            </div>
        </div>
        @endif

        {{-- Items --}}
        <div class="card">
            <h2>🛒 Item Pesanan</h2>
            @foreach($order->items as $item)
            <div class="order-item">
                <img src="{{ $item->product_image ? (\Str::startsWith($item->product_image, 'http') ? $item->product_image : \Illuminate\Support\Facades\Storage::url($item->product_image)) : 'https://placehold.co/56x70?text=N/A' }}" alt="{{ $item->product_name }}">
                <div class="oi-info">
                    <div class="oi-name">{{ $item->product_name }}</div>
                    <div class="oi-meta">{{ $item->size }} × {{ $item->quantity }} · @if($item->product && $item->product->partner)🏪 {{ $item->product->partner->store_name }} @endif</div>
                </div>
                <div class="oi-price">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
            </div>
            @endforeach
            <div class="info-row" style="font-size:12px;color:var(--text2);"><span class="il">Subtotal</span><span class="ir">Rp {{ number_format($order->items->sum('subtotal'), 0, ',', '.') }}</span></div>
            @if($order->shipping_cost > 0)
            <div class="info-row" style="font-size:12px;color:var(--text2);">
                <span class="il">Ongkos Kirim ({{ $order->distance_km }} km · 🏍 Kurir Toko)</span>
                <span class="ir">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($order->expedition_cost > 0)
            <div class="info-row" style="font-size:12px;color:var(--text2);">
                <span class="il">Ongkos Ekspedisi ({{ strtoupper(str_replace('_', ' ', $order->expedition_courier ?? 'Ekspedisi')) }})</span>
                <span class="ir">Rp {{ number_format($order->expedition_cost, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="total-row">
                <span>Total</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Shipping Info --}}
        <div class="card">
            <h2>📍 Alamat Pengiriman</h2>
            <div class="info-row"><span class="il">Penerima</span><span class="ir">{{ $order->recipient }}</span></div>
            <div class="info-row"><span class="il">No. HP</span><span class="ir">{{ $order->phone }}</span></div>
            <div class="info-row"><span class="il">Alamat</span><span class="ir">{{ $order->address }}</span></div>
            <div class="info-row"><span class="il">Kota</span><span class="ir">{{ $order->city }}</span></div>
            <div class="info-row"><span class="il">Provinsi</span><span class="ir">{{ $order->province }}</span></div>
            <div class="info-row"><span class="il">Kode Pos</span><span class="ir">{{ $order->postal_code }}</span></div>
            <div class="info-row"><span class="il">Zona Pengiriman</span><span class="ir">{{ ucfirst(str_replace('_', ' ', $order->delivery_zone)) }}</span></div>
            <div class="info-row"><span class="il">Kurir</span><span class="ir">{{ $order->courier_type === 'ekspedisi' ? '🚚 Ekspedisi' : '🏍 Kurir Toko' }}</span></div>
            @if($order->expedition_courier)
            <div class="info-row"><span class="il">Ekspedisi</span><span class="ir">{{ strtoupper(str_replace('_', ' ', $order->expedition_courier)) }}</span></div>
            @endif
            <div class="info-row"><span class="il">Pembayaran</span><span class="ir">{{ $order->payment_method === 'cod' ? '💵 COD (Bayar di Tempat)' : '🏦 Transfer Bank' }}</span></div>
            @if($order->notes)
            <div class="info-row"><span class="il">Catatan</span><span class="ir">{{ $order->notes }}</span></div>
            @endif
        </div>

        <div style="display:flex;gap:10px;justify-content:center;margin-top:8px;">
            <a href="{{ route('orders.index') }}" class="btn btn-outline">← Semua Pesanan</a>
            <a href="{{ route('catalog.index') }}" class="btn btn-primary">Belanja Lagi</a>
        </div>
    </div>
</body>
</html>
