<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan - {{ config('catalog.store_name') }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .topbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:0;}
        .topbar-inner{width:min(1280px,94%);margin:0 auto;display:flex;justify-content:space-between;align-items:center;height:56px;}
        .topbar-brand{font-size:17px;font-weight:900;letter-spacing:2px;text-decoration:none;color:#111827;}
        .topbar-nav{display:flex;gap:16px;align-items:center;}
        .topbar-nav a{font-size:13px;font-weight:600;color:#6b7280;text-decoration:none;}
        .topbar-nav a:hover{color:#111827;}
        .container{width:min(720px,94%);margin:32px auto;}
        h1{font-size:28px;font-weight:900;margin-bottom:20px;}
        .list{display:flex;flex-direction:column;gap:1px;background:#e5e7eb;border:1px solid #e5e7eb;}
        .item{background:#fff;padding:16px;display:flex;align-items:center;gap:12px;text-decoration:none;color:#111827;transition:background .1s;}
        .item:hover{background:#f9fafb;}
        .item.unread{background:#eff6ff;}
        .avatar{width:44px;height:44px;border-radius:50%;background:#111827;color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:900;flex-shrink:0;}
        .info{flex:1;min-width:0;}
        .store-name{font-size:14px;font-weight:700;display:flex;align-items:center;gap:6px;}
        .last-msg{font-size:13px;color:#6b7280;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .time{font-size:11px;color:#9ca3af;flex-shrink:0;}
        .badge{background:#2563eb;color:#fff;font-size:11px;padding:2px 7px;border-radius:10px;font-weight:700;}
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
                <a href="{{ route('member.profile') }}">Profil</a>
            </nav>
        </div>
    </header>
    <div class="container">
        <a href="{{ route('member.profile') }}" class="back-link">← Kembali ke Profil</a>
        <h1>💬 Pesan</h1>
        @if($conversations->isEmpty())
            <div class="empty">
                <h2>Belum ada pesan</h2>
                <p>Mulai chat dengan penjual melalui halaman produk.</p>
                <a href="{{ route('catalog.index') }}" class="btn" style="display:inline-block;margin-top:16px;padding:10px 24px;background:#111827;color:#fff;font-weight:700;text-decoration:none;border-radius:6px;">Jelajahi Katalog</a>
            </div>
        @else
            <div class="list">
                @foreach($conversations as $conv)
                <a href="{{ route('member.chat.show', $conv) }}" class="item">
                    @php $unread = $conv->unreadCount('partner'); @endphp
                    <div class="avatar">{{ substr($conv->partner->store_name, 0, 1) }}</div>
                    <div class="info">
                        <div class="store-name">
                            {{ $conv->partner->store_name }}
                            @if($unread > 0)<span class="badge">{{ $unread }}</span>@endif
                        </div>
                        <div class="last-msg">{{ $conv->lastMessage?->message ?? 'Belum ada pesan' }}</div>
                    </div>
                    <div class="time">{{ $conv->last_message_at?->diffForHumans() ?? '' }}</div>
                </a>
                @endforeach
            </div>
        @endif
    </div>
</body>
</html>
