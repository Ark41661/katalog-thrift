<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat dengan {{ $conversation->partner->store_name }} - {{ config('catalog.store_name') }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;display:flex;flex-direction:column;height:100vh;}
        .topbar{background:#fff;border-bottom:1px solid #e5e7eb;padding:0;flex-shrink:0;}
        .topbar-inner{width:min(720px,94%);margin:0 auto;display:flex;align-items:center;height:56px;gap:12px;}
        .back{font-size:14px;color:#6b7280;text-decoration:none;font-weight:600;}
        .back:hover{color:#111827;}
        .store-info{font-weight:700;font-size:15px;}
        .chat-wrap{width:min(720px,94%);margin:0 auto;flex:1;display:flex;flex-direction:column;padding:16px 0;overflow:hidden;}
        .messages{flex:1;overflow-y:auto;padding:12px 0;display:flex;flex-direction:column;gap:10px;}
        .msg{max-width:80%;padding:10px 14px;border-radius:12px;font-size:14px;line-height:1.5;word-wrap:break-word;}
        .msg.member{background:#2563eb;color:#fff;align-self:flex-end;border-bottom-right-radius:4px;}
        .msg.partner{background:#fff;color:#111827;border:1px solid #e5e7eb;align-self:flex-start;border-bottom-left-radius:4px;}
        .msg .time{font-size:10px;opacity:.7;margin-top:4px;text-align:right;}
        .msg.partner .time{color:#9ca3af;}
        .input-wrap{display:flex;gap:8px;padding:12px 0;flex-shrink:0;}
        .input-wrap textarea{flex:1;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;font-family:inherit;resize:none;min-height:44px;max-height:120px;}
        .input-wrap textarea:focus{outline:0;border-color:#2563eb;}
        .send-btn{padding:10px 20px;background:#111827;color:#fff;border:0;border-radius:8px;font-weight:700;font-size:14px;cursor:pointer;}
        .send-btn:hover{opacity:.85;}
        .empty-chat{text-align:center;padding:40px 20px;color:#6b7280;font-size:14px;}
        .system-msg{text-align:center;font-size:12px;color:#9ca3af;padding:8px 0;}
    </style>
    @include('partials.editorial-theme-bridge')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('member.chat.index') }}" class="back">← Kembali</a>
            <div class="store-info">💬 {{ $conversation->partner->store_name }}</div>
        </div>
    </header>
    <div class="chat-wrap">
        <div class="messages" id="msg-container">
            @if($messages->isEmpty())
                <div class="empty-chat">Mulai percakapan dengan {{ $conversation->partner->store_name }}</div>
            @else
                @foreach($messages as $msg)
                <div class="msg {{ $msg->sender_type }}">
                    <div>{{ $msg->message }}</div>
                    <div class="time">{{ $msg->created_at->format('H:i') }}</div>
                </div>
                @endforeach
            @endif
        </div>
        <form method="POST" action="{{ route('member.chat.send', $conversation) }}" class="input-wrap">
            @csrf
            <textarea name="message" placeholder="Ketik pesan..." required maxlength="2000" rows="1" oninput="this.style.height='';this.style.height=Math.min(this.scrollHeight,120)+'px'"></textarea>
            <button type="submit" class="send-btn">Kirim</button>
        </form>
    </div>
    <script>
        var c = document.getElementById('msg-container');
        c.scrollTop = c.scrollHeight;
    </script>
</body>
</html>
