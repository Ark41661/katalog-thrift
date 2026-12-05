<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat dengan {{ $conversation->user->name }} - {{ $conversation->partner->store_name }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;display:flex;}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#111827;padding:24px 0;}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1f2937;}
        .sidebar-brand .name{font-size:14px;font-weight:900;letter-spacing:1px;color:#fff;}
        .sidebar-brand .role{font-size:11px;color:#6b7280;margin-top:2px;}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#9ca3af;text-decoration:none;}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1f2937;color:#fff;}
        .main{margin-left:220px;flex:1;display:flex;flex-direction:column;height:100vh;}
        .chat-header{background:#fff;border-bottom:1px solid #e5e7eb;padding:16px 32px;display:flex;align-items:center;gap:12px;flex-shrink:0;}
        .chat-header .back{font-size:13px;color:#6b7280;text-decoration:none;font-weight:600;}
        .chat-header .back:hover{color:#111827;}
        .chat-header .uname{font-weight:700;font-size:15px;}
        .chat-body{flex:1;overflow-y:auto;padding:20px 32px;display:flex;flex-direction:column;gap:10px;}
        .msg{max-width:70%;padding:10px 14px;border-radius:12px;font-size:14px;line-height:1.5;word-wrap:break-word;}
        .msg.partner{background:#2563eb;color:#fff;align-self:flex-end;border-bottom-right-radius:4px;}
        .msg.member{background:#fff;color:#111827;border:1px solid #e5e7eb;align-self:flex-start;border-bottom-left-radius:4px;}
        .msg .time{font-size:10px;opacity:.7;margin-top:4px;text-align:right;}
        .msg.member .time{color:#9ca3af;}
        .input-wrap{display:flex;gap:8px;padding:16px 32px;background:#fff;border-top:1px solid #e5e7eb;flex-shrink:0;}
        .input-wrap textarea{flex:1;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;font-family:inherit;resize:none;min-height:44px;max-height:120px;}
        .input-wrap textarea:focus{outline:0;border-color:#2563eb;}
        .send-btn{padding:10px 20px;background:#111827;color:#fff;border:0;border-radius:8px;font-weight:700;font-size:14px;cursor:pointer;}
        .send-btn:hover{opacity:.85;}
        .empty-chat{text-align:center;padding:40px;color:#6b7280;font-size:14px;}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">{{ $conversation->partner->store_name }}</div>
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
        <div class="chat-header">
            <a href="{{ route('partner.chat.index') }}" class="back">← Kembali</a>
            <div class="uname">💬 {{ $conversation->user->name }}</div>
        </div>
        <div class="chat-body" id="msg-container">
            @if($messages->isEmpty())
                <div class="empty-chat">Belum ada pesan dari {{ $conversation->user->name }}</div>
            @else
                @foreach($messages as $msg)
                <div class="msg {{ $msg->sender_type }}">
                    <div>{{ $msg->message }}</div>
                    <div class="time">{{ $msg->created_at->format('H:i') }}</div>
                </div>
                @endforeach
            @endif
        </div>
        <form method="POST" action="{{ route('partner.chat.send', $conversation) }}" class="input-wrap">
            @csrf
            <textarea name="message" placeholder="Ketik balasan..." required maxlength="2000" rows="1" oninput="this.style.height='';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
            <button type="submit" class="send-btn">Balas</button>
        </form>
    </div>
    <script>
        document.getElementById('msg-container').scrollTop = document.getElementById('msg-container').scrollHeight;
    </script>
</body>
</html>
