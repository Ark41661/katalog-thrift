<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - {{ $storeName }}</title>
    <style>
        :root{--bg:#f1f5f9;--surface:#fff;--surface2:#f8fafc;--text:#0f172a;--text2:#475569;--muted:#94a3b8;--border:#e2e8f0;--accent:#dc2626;--green:#16a34a;--greenbg:#dcfce7;--shadow:0 1px 3px rgba(0,0,0,.06);--radius:12px;--font:system-ui,-apple-system,'Segoe UI',sans-serif}
        [data-theme=dark]{--bg:#0f172a;--surface:#1e293b;--surface2:#334155;--text:#f1f5f9;--text2:#94a3b8;--muted:#64748b;--border:#334155;--shadow:0 1px 3px rgba(0,0,0,.3);--greenbg:#166534}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:var(--font);background:var(--bg);color:var(--text);transition:background .2s,color .2s}
        .topbar{background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:50}
        .topbar-inner{width:min(1100px,94%);margin:0 auto;display:flex;justify-content:space-between;align-items:center;height:60px}
        .topbar-brand{font-size:18px;font-weight:900;letter-spacing:2px;text-decoration:none;color:var(--text)}
        .topbar-nav{display:flex;gap:18px;align-items:center}
        .topbar-nav a{font-size:13px;font-weight:600;color:var(--text2);text-decoration:none}
        .topbar-nav a:hover{color:var(--accent)}
        .layout{width:min(1100px,94%);margin:28px auto;display:grid;grid-template-columns:1fr 360px;gap:24px;align-items:start}
        @media(max-width:768px){.layout{grid-template-columns:1fr}}
        .alert{background:var(--greenbg);color:var(--green);padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:20px;border:1px solid var(--green)}
        .alert-error{background:#fef2f2;color:#991b1b;padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:20px;border:1px solid #fecaca}
        h1{font-size:24px;font-weight:900;margin-bottom:20px}
        .cart-list{display:flex;flex-direction:column;gap:12px}
        .cart-item{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:16px;display:flex;gap:14px;box-shadow:var(--shadow)}
        .cart-item img{width:80px;height:100px;object-fit:cover;border-radius:8px;flex-shrink:0}
        .cart-info{flex:1;min-width:0}
        .cart-info .ci-brand{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:var(--muted)}
        .cart-info .ci-name{font-size:15px;font-weight:700;margin-top:2px}
        .cart-info .ci-meta{font-size:12px;color:var(--text2);margin-top:4px}
        .cart-info .ci-price{font-size:17px;font-weight:900;color:var(--accent);margin-top:6px}
        .cart-actions{display:flex;align-items:center;gap:10px;margin-top:10px}
        .cart-actions form{display:flex;align-items:center;gap:6px}
        .cart-actions input[type=number]{width:56px;padding:6px 8px;border:1px solid var(--border);border-radius:6px;font-size:13px;text-align:center;background:var(--surface2);color:var(--text)}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:4px;padding:7px 14px;border-radius:8px;font-size:12px;font-weight:700;border:0;cursor:pointer;text-decoration:none;transition:all .15s}
        .btn-outline{background:transparent;color:var(--text2);border:1px solid var(--border)}
        .btn-outline:hover{background:var(--surface2)}
        .btn-danger{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
        .btn-danger:hover{background:#fee2e2}
        .btn-primary{background:var(--accent);color:#fff}
        .btn-primary:hover{opacity:.85}
        .btn-dark{background:#0f172a;color:#fff}
        .btn-dark:hover{opacity:.85}
        .btn-lg{padding:14px 28px;font-size:15px;width:100%}
        .btn-sm{padding:5px 10px;font-size:11px}
        .summary{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow);position:sticky;top:88px}
        .summary h3{font-size:16px;font-weight:800;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid var(--border)}
        .summary-row{display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;color:var(--text2)}
        .summary-row.total{font-size:18px;font-weight:900;color:var(--text);border-top:1px solid var(--border);padding-top:12px;margin-top:12px}
        .summary .btn{margin-top:16px}
        .summary .empty-summary{text-align:center;padding:40px 0;color:var(--text2);font-size:13px}
        .empty{text-align:center;padding:80px 20px;color:var(--text2)}
        .empty h2{font-size:24px;color:var(--text);margin-bottom:8px}
        .empty a{color:var(--accent);font-weight:700;display:inline-block;margin-top:12px}
        .quick-links{display:flex;gap:8px;flex-wrap:wrap;margin-top:16px}
        .quick-links a{font-size:12px;color:var(--text2);text-decoration:none}
    </style>
    @include('partials.editorial-theme-bridge')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('catalog.index') }}" class="topbar-brand">{{ $storeName }}</a>
            <nav class="topbar-nav">
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="{{ route('member.profile') }}">Profil</a>
                <form method="POST" action="{{ route('member.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit" style="background:none;border:0;font-size:13px;font-weight:600;color:var(--text2);cursor:pointer;">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <div class="layout">
        <div>
            <h1>🛒 Keranjang</h1>

            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert-error">{{ session('error') }}</div>
            @endif

            @if($cartItems->isEmpty())
                <div class="empty">
                    <h2>Keranjang kosong</h2>
                    <p>Belum ada produk di keranjang kamu.</p>
                    <a href="{{ route('catalog.index') }}">← Lihat Katalog</a>
                </div>
            @else
                <div class="cart-list">
                    @foreach($cartItems as $item)
                    @php $p = $item->product; $price = $item->variant?->price ?? $p->price; @endphp
                    <div class="cart-item">
                        <a href="{{ route('catalog.show', $p->slug) }}">
                            <img src="{{ $p->image_url }}" alt="{{ $p->name }}">
                        </a>
                        <div class="cart-info">
                            <div class="ci-brand">{{ $p->brand }}</div>
                            <a href="{{ route('catalog.show', $p->slug) }}" class="ci-name" style="text-decoration:none;color:var(--text)">{{ $p->name }}</a>
                            <div class="ci-meta">
                                {{ $item->variant?->size ?? $p->size }} · {{ $p->condition }}
                                @if($p->partner) · 🏪 {{ $p->partner->store_name }} @endif
                            </div>
                            <div class="ci-price">Rp {{ number_format($price, 0, ',', '.') }}</div>
                            <div class="cart-actions">
                                <form method="POST" action="{{ route('cart.update', $item) }}">
                                    @csrf @method('PUT')
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99" onchange="this.form.submit()">
                                </form>
                                <form method="POST" action="{{ route('cart.destroy', $item) }}">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            @if(!$cartItems->isEmpty())
            <div class="summary">
                <h3>Ringkasan Belanja</h3>
                <div class="summary-row">
                    <span>Total Barang ({{ $cartItems->sum('quantity') }} item)</span>
                    <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
                <div class="summary-row total">
                    <span>Total</span>
                    <span>Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
                <a href="{{ route('checkout.index') }}" class="btn btn-primary btn-lg">Lanjut ke Checkout</a>
                <div class="quick-links">
                    <a href="{{ route('catalog.index') }}">← Lanjut Belanja</a>
                </div>
            </div>
            @endif
        </div>
    </div>
</body>
</html>
