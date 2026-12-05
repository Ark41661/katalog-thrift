<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restock Alert - {{ config('catalog.store_name') }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .topbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:0;}
        .topbar-inner{width:min(1280px,94%);margin:0 auto;display:flex;justify-content:space-between;align-items:center;height:56px;}
        .topbar-brand{font-size:17px;font-weight:900;letter-spacing:2px;text-decoration:none;color:#111827;}
        .topbar-nav{display:flex;gap:16px;align-items:center;}
        .topbar-nav a{font-size:13px;font-weight:600;color:#6b7280;text-decoration:none;}
        .topbar-nav a:hover{color:#111827;}
        .container{width:min(1280px,94%);margin:32px auto;}
        h1{font-size:28px;font-weight:900;margin-bottom:6px;}
        .desc{color:#6b7280;font-size:14px;margin-bottom:20px;}
        .list{display:grid;gap:12px;}
        .item{background:#fff;border:1px solid #e5e7eb;padding:16px;display:flex;align-items:center;gap:14px;}
        .item img{width:56px;height:70px;object-fit:cover;flex-shrink:0;}
        .info{flex:1;}
        .brand{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#6b7280;}
        .name{font-size:14px;font-weight:700;margin:2px 0;}
        .status{font-size:12px;font-weight:600;}
        .status.sent{color:#16a34a;}
        .status.waiting{color:#f59e0b;}
        .actions{display:flex;gap:8px;}
        .btn{display:inline-block;padding:8px 16px;font-size:12px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-dark{background:#111827;color:#fff;}
        .btn-outline{background:#fff;color:#6b7280;border:1px solid #e5e7eb;}
        .empty{text-align:center;padding:80px 20px;color:#6b7280;}
        .empty h2{font-size:24px;color:#111827;margin-bottom:8px;}
        .back-link{display:inline-block;margin-bottom:16px;font-size:13px;color:#6b7280;text-decoration:none;}
        .back-link:hover{color:#111827;}
    </style>
    @include('partials.editorial-theme-bridge')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('catalog.index') }}" class="topbar-brand">{{ config('catalog.store_name') }}</a>
            <nav class="topbar-nav">
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="{{ route('wishlist.index') }}">Wishlist</a>
                <a href="{{ route('member.profile') }}">Profil</a>
            </nav>
        </div>
    </header>
    <div class="container">
        <a href="{{ route('member.profile') }}" class="back-link">← Kembali ke Profil</a>
        <h1>📦 Restock Alert</h1>
        <p class="desc">Produk yang kamu minta notifikasi restock</p>
        @if($alerts->isEmpty())
            <div class="empty">
                <h2>Belum ada alert</h2>
                <p>Kamu akan mendapat notifikasi jika produk yang kamu incar tersedia lagi.</p>
                <a href="{{ route('catalog.index') }}" class="btn btn-dark" style="margin-top:16px;">Jelajahi Katalog</a>
            </div>
        @else
            <div class="list">
                @foreach($alerts as $alert)
                <div class="item">
                    <img src="{{ $alert->product->image_url }}" alt="{{ $alert->product->name }}">
                    <div class="info">
                        <div class="brand">{{ $alert->product->brand }}</div>
                        <div class="name">{{ $alert->product->name }}</div>
                        <div class="status {{ $alert->is_sent ? 'sent' : 'waiting' }}">
                            {{ $alert->is_sent ? '✅ Notifikasi sudah dikirim' : '⏳ Menunggu restock' }}
                        </div>
                    </div>
                    <div class="actions">
                        <a href="{{ route('catalog.show', $alert->product->slug) }}" class="btn btn-dark">Lihat</a>
                        <form action="{{ route('member.restock-alert.toggle', $alert->product->slug) }}" method="POST" style="display:inline;">
                            @csrf
                            <button class="btn btn-outline" onclick="return confirm('Hapus alert ini?')">Hapus</button>
                        </form>
                    </div>
                </div>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>
