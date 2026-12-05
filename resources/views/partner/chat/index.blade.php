<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan - {{ $partner->store_name }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#111827;padding:24px 0;}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1f2937;}
        .sidebar-brand .name{font-size:14px;font-weight:900;letter-spacing:1px;color:#fff;}
        .sidebar-brand .role{font-size:11px;color:#6b7280;margin-top:2px;}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#9ca3af;text-decoration:none;}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1f2937;color:#fff;}
        .main{margin-left:220px;padding:28px 32px;}
        h1{font-size:22px;font-weight:900;margin-bottom:20px;}
        .list{display:flex;flex-direction:column;gap:1px;background:#e5e7eb;border:1px solid #e5e7eb;max-width:600px;}
        .item{background:#fff;padding:16px;display:flex;align-items:center;gap:12px;text-decoration:none;color:#111827;transition:background .1s;}
        .item:hover{background:#f9fafb;}
        .avatar{width:44px;height:44px;border-radius:50%;background:#111827;color:#fff;display:flex;align-items:center;justify-content:center;font-size:16px;font-weight:900;flex-shrink:0;}
        .info{flex:1;min-width:0;}
        .uname{font-size:14px;font-weight:700;display:flex;align-items:center;gap:6px;}
        .last-msg{font-size:13px;color:#6b7280;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .time{font-size:11px;color:#9ca3af;flex-shrink:0;}
        .badge{background:#2563eb;color:#fff;font-size:11px;padding:2px 7px;border-radius:10px;font-weight:700;}
        .empty{text-align:center;padding:80px 20px;color:#6b7280;}
        .empty h2{font-size:20px;color:#111827;margin-bottom:8px;}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">{{ $partner->store_name }}</div>
            <div class="role">Portal Mitra</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('partner.dashboard') }}">📊 Dashboard</a>
            <a href="{{ route('partner.products.index') }}">📦 Produk</a>
            <a href="{{ route('partner.orders.index') }}">📋 Pesanan</a>
            <a href="{{ route('partner.questions.index') }}">❓ Pertanyaan</a>
            <a href="{{ route('partner.chat.index') }}" class="active">💬 Chat</a>
            <a href="{{ route('partner.outfits.index') }}">👔 Outfit</a>
            <a href="{{ route('partner.analytics') }}">📈 Analitik</a>
            <a href="{{ route('partner.notifications') }}">🔔 Notifikasi</a>
            <a href="{{ route('partner.profile') }}">⚙️ Profil Toko</a>
        </nav>
    </aside>
    <div class="main">
        <h1>💬 Chat Pelanggan</h1>
        @if($conversations->isEmpty())
            <div class="empty">
                <h2>Belum ada chat</h2>
                <p>Pelanggan akan muncul di sini saat mereka mengirim pesan.</p>
            </div>
        @else
            <div class="list">
                @foreach($conversations as $conv)
                <a href="{{ route('partner.chat.show', $conv) }}" class="item">
                    @php $unread = $conv->unreadCount('member'); @endphp
                    <div class="avatar">{{ substr($conv->user->name, 0, 1) }}</div>
                    <div class="info">
                        <div class="uname">
                            {{ $conv->user->name }}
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
