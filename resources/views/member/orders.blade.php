<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - {{ $storeName }}</title>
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
        h1{font-size:24px;font-weight:900;margin-bottom:20px}
        .order-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:20px;margin-bottom:12px;box-shadow:var(--shadow)}
        .order-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;padding-bottom:12px;border-bottom:1px solid var(--border)}
        .order-number{font-size:14px;font-weight:700}
        .order-date{font-size:12px;color:var(--text2)}
        .order-status{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:700}
        .status-pending{background:#fef3c7;color:#92400e}
        .status-paid{background:#dbeafe;color:#1e40af}
        .status-processed{background:#e0e7ff;color:#3730a3}
        .status-shipped{background:#ede9fe;color:#5b21b6}
        .status-delivered{background:var(--greenbg);color:var(--green)}
        .status-cancelled{background:#fef2f2;color:#991b1b}
        .order-item{display:flex;gap:10px;padding:8px 0;font-size:13px;align-items:center}
        .order-item img{width:40px;height:50px;object-fit:cover;border-radius:6px}
        .order-item .oi-name{font-weight:600;flex:1}
        .order-total{text-align:right;font-size:16px;font-weight:900;color:var(--accent);padding-top:10px;border-top:1px solid var(--border);margin-top:8px}
        .order-footer{display:flex;justify-content:space-between;align-items:center;margin-top:12px}
        .btn{display:inline-flex;align-items:center;justify-content:center;padding:8px 16px;border-radius:8px;font-size:12px;font-weight:700;border:0;cursor:pointer;text-decoration:none;transition:all .15s}
        .btn-outline{background:transparent;color:var(--text2);border:1px solid var(--border)}
        .btn-outline:hover{background:var(--surface2)}
        .empty{text-align:center;padding:80px 20px;color:var(--text2)}
        .empty h2{font-size:24px;color:var(--text);margin-bottom:8px}
        .empty a{color:var(--accent);font-weight:700;display:inline-block;margin-top:12px}
        .pagination{display:flex;justify-content:center;gap:6px;margin-top:24px}
        .pagination a,.pagination span{padding:8px 14px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;background:var(--surface);border:1px solid var(--border);color:var(--text2)}
        .pagination a:hover{background:var(--surface2)}
        .pagination span:first-child{background:var(--dark)!important;color:#fff;border-color:var(--dark)}
    </style>
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('catalog.index') }}" class="topbar-brand">{{ $storeName }}</a>
            <nav class="topbar-nav">
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="{{ route('member.profile') }}">Profil</a>
            </nav>
        </div>
    </header>

    <div class="container">
        <h1>📋 Pesanan Saya</h1>

        @if($orders->isEmpty())
            <div class="empty">
                <h2>Belum ada pesanan</h2>
                <p>Kamu belum melakukan pemesanan apapun.</p>
                <a href="{{ route('catalog.index') }}">Mulai Belanja →</a>
            </div>
        @else
            @foreach($orders as $order)
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-number">{{ $order->order_number }}</div>
                        <div class="order-date">{{ $order->created_at->format('d M Y, H:i') }}</div>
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

                @foreach($order->items as $item)
                <div class="order-item">
                    <img src="{{ $item->product_image ? \Illuminate\Support\Facades\Storage::url($item->product_image) : 'https://placehold.co/40x50?text=N/A' }}" alt="{{ $item->product_name }}">
                    <div class="oi-name">{{ $item->product_name }} × {{ $item->quantity }}</div>
                    <div>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                </div>
                @endforeach

                <div class="order-total">Total: Rp {{ number_format($order->total_amount, 0, ',', '.') }}</div>

                <div class="order-footer">
                    <span style="font-size:12px;color:var(--text2);">{{ $order->recipient }} · {{ $order->city }}</span>
                    <a href="{{ route('orders.show', $order) }}" class="btn btn-outline">Detail</a>
                </div>
            </div>
            @endforeach

            <div class="pagination">
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</body>
</html>
