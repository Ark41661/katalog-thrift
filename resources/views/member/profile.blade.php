<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Profil - {{ $storeName }}</title>
    <style>
        :root{--bg:#f1f5f9;--surface:#fff;--surface2:#f8fafc;--text:#0f172a;--text2:#475569;--muted:#94a3b8;--border:#e2e8f0;--accent:#dc2626;--accent2:#ef4444;--dark:#0f172a;--green:#16a34a;--greenbg:#dcfce7;--yellow:#f59e0b;--shadow:0 1px 3px rgba(0,0,0,.06);--radius:12px;--font:system-ui,-apple-system,'Segoe UI',sans-serif}
        [data-theme=dark]{--bg:#0f172a;--surface:#1e293b;--surface2:#334155;--text:#f1f5f9;--text2:#94a3b8;--muted:#64748b;--border:#334155;--shadow:0 1px 3px rgba(0,0,0,.3);--greenbg:#166534}
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:var(--font);background:var(--bg);color:var(--text);transition:background .2s,color .2s}
        .topbar{background:var(--surface);border-bottom:1px solid var(--border);position:sticky;top:0;z-index:50}
        .topbar-inner{width:min(1100px,94%);margin:0 auto;display:flex;justify-content:space-between;align-items:center;height:60px}
        .topbar-brand{font-size:18px;font-weight:900;letter-spacing:2px;text-decoration:none;color:var(--text)}
        .topbar-nav{display:flex;gap:18px;align-items:center}
        .topbar-nav a{font-size:13px;font-weight:600;color:var(--text2);text-decoration:none;transition:color .15s}
        .topbar-nav a:hover{color:var(--accent)}
        .topbar-nav button{background:none;border:0;font-size:13px;font-weight:600;color:var(--text2);cursor:pointer;transition:color .15s}
        .topbar-nav button:hover{color:var(--accent)}
        .layout{width:min(1100px,94%);margin:28px auto;display:grid;grid-template-columns:280px 1fr;gap:24px}
        @media(max-width:768px){.layout{grid-template-columns:1fr}}
        .sidebar{position:sticky;top:88px;align-self:start}
        .sidebar-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:24px;box-shadow:var(--shadow)}
        .sidebar .avatar{width:72px;height:72px;border-radius:50%;background:var(--dark);color:#fff;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:900;margin:0 auto 12px}
        .sidebar .s-name{text-align:center;font-size:17px;font-weight:800}
        .sidebar .s-email{text-align:center;font-size:12px;color:var(--text2);margin-top:2px}
        .sidebar .s-tier{text-align:center;margin-top:10px;font-size:13px;font-weight:700;color:var(--yellow)}
        .sidebar .s-points{text-align:center;font-size:11px;color:var(--text2);margin-top:2px}
        .sidebar .s-progress{background:var(--border);height:6px;border-radius:3px;margin-top:12px;overflow:hidden}
        .sidebar .s-progress-bar{height:100%;background:var(--yellow);border-radius:3px;transition:width .4s}
        .sidebar .s-quest-count{text-align:center;font-size:12px;color:var(--text2);margin-top:8px}
        .sidebar .s-nav{display:flex;flex-direction:column;gap:4px;margin-top:20px}
        .sidebar .s-nav a{padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600;color:var(--text2);text-decoration:none;transition:all .15s;display:flex;align-items:center;gap:10px}
        .sidebar .s-nav a:hover,.sidebar .s-nav a.active{background:var(--surface2);color:var(--text)}
        .sidebar .s-nav a .count{margin-left:auto;background:var(--border);padding:2px 8px;border-radius:10px;font-size:11px}
        .main-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:28px;box-shadow:var(--shadow)}
        .main-card .section{display:none}
        .main-card .section.active{display:block}
        .section-title{font-size:20px;font-weight:800;margin-bottom:4px}
        .section-desc{font-size:13px;color:var(--text2);margin-bottom:20px}
        .alert{background:var(--greenbg);color:var(--green);padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:20px;border:1px solid var(--green)}
        label{display:block;font-size:12px;font-weight:700;margin-bottom:5px;margin-top:16px;color:var(--text2)}
        label:first-of-type{margin-top:0}
        input[type=text],input[type=email],textarea{width:100%;padding:11px 14px;border:1px solid var(--border);border-radius:8px;font-size:14px;font-family:inherit;background:var(--surface2);color:var(--text);transition:border .15s}
        input:focus,textarea:focus{outline:0;border-color:var(--accent)}
        textarea{resize:vertical;min-height:80px}
        input:disabled{opacity:.6}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;padding:11px 24px;border-radius:8px;font-size:14px;font-weight:700;border:0;cursor:pointer;transition:all .15s;text-decoration:none}
        .btn-primary{background:var(--dark);color:#fff}
        .btn-primary:hover{opacity:.85}
        .btn-accent{background:var(--accent);color:#fff}
        .btn-accent:hover{opacity:.85}
        .btn-outline{background:transparent;color:var(--text2);border:1px solid var(--border)}
        .btn-outline:hover{background:var(--surface2);color:var(--text)}
        .btn-sm{padding:7px 14px;font-size:12px}
        .badges-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px}
        .badge-item{background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:18px 12px;text-align:center;transition:transform .15s}
        .badge-item:hover{transform:translateY(-2px)}
        .badge-item .bi{font-size:32px;margin-bottom:6px}
        .badge-item .bn{font-size:12px;font-weight:700}
        .badge-item .bt{font-size:10px;color:var(--text2);margin-top:2px}
        .badge-empty{text-align:center;padding:40px 20px;color:var(--text2);font-size:13px;background:var(--surface2);border-radius:10px;border:1px dashed var(--border)}
        .quest-item{background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:16px;margin-bottom:10px;display:flex;align-items:center;gap:14px}
        .quest-item:last-child{margin-bottom:0}
        .quest-icon{width:44px;height:44px;border-radius:10px;background:var(--surface);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
        .quest-info{flex:1;min-width:0}
        .quest-info .qn{font-size:14px;font-weight:700}
        .quest-info .qd{font-size:12px;color:var(--text2);margin-top:1px}
        .quest-bar{background:var(--border);height:5px;border-radius:3px;margin-top:8px;overflow:hidden;max-width:200px}
        .quest-bar-fill{height:100%;border-radius:3px;transition:width .4s}
        .quest-bar-fill.done{background:var(--green)}
        .quest-bar-fill.pending{background:var(--accent2)}
        .quest-right{text-align:right;flex-shrink:0}
        .quest-right .qp{font-size:12px;font-weight:700;color:var(--yellow)}
        .quest-right .qprog{font-size:11px;color:var(--text2);margin-top:2px}
        .quest-done{display:inline-flex;align-items:center;gap:4px;background:var(--greenbg);color:var(--green);padding:4px 10px;border-radius:6px;font-size:11px;font-weight:700}
        .log-item{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid var(--border);font-size:13px}
        .log-item:last-child{border-bottom:0}
        .log-item .ld{color:var(--text)}
        .log-item .lm{font-size:11px;color:var(--text2);margin-top:1px}
        .log-item .lp{font-weight:700;color:var(--green);flex-shrink:0}
        .empty{text-align:center;padding:40px 20px;color:var(--text2);font-size:13px}
        .theme-row{display:flex;align-items:center;justify-content:space-between;padding:14px 16px;background:var(--surface2);border-radius:10px;margin-bottom:10px}
        .theme-row .tr-label{font-size:14px;font-weight:600}
        .theme-row .tr-desc{font-size:12px;color:var(--text2)}
        .toggle{position:relative;width:48px;height:26px;background:var(--border);border-radius:13px;cursor:pointer;transition:background .2s;border:0;flex-shrink:0}
        .toggle.active{background:var(--accent)}
        .toggle::after{content:'';position:absolute;top:3px;left:3px;width:20px;height:20px;border-radius:50%;background:#fff;transition:transform .2s}
        .toggle.active::after{transform:translateX(22px)}
        .theme-options{display:flex;gap:8px}
        .theme-opt{flex:1;padding:12px;border-radius:10px;border:2px solid var(--border);cursor:pointer;text-align:center;transition:all .15s;background:var(--surface2)}
        .theme-opt.active{border-color:var(--accent);background:var(--surface)}
        .theme-opt .to-icon{font-size:24px;margin-bottom:4px}
        .theme-opt .to-label{font-size:12px;font-weight:600}
        .quick-links{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
        .quick-links a{padding:10px 16px;border-radius:8px;background:var(--surface2);border:1px solid var(--border);text-decoration:none;font-size:12px;font-weight:600;color:var(--text2);transition:all .15s}
        .quick-links a:hover{background:var(--dark);color:#fff;border-color:var(--dark)}
    </style>
    @include('partials.editorial-theme-bridge')
</head>
<body>
    <header class="topbar">
        <div class="topbar-inner">
            <a href="{{ route('catalog.index') }}" class="topbar-brand">{{ $storeName }}</a>
            <nav class="topbar-nav">
                <a href="{{ route('catalog.index') }}">Katalog</a>
                <a href="{{ route('wishlist.index') }}">♥ Wishlist</a>
                <a href="{{ route('member.notifications') }}">🔔 Notifikasi</a>
                <form method="POST" action="{{ route('member.logout') }}" style="display:inline;">
                    @csrf
                    <button type="submit">Logout</button>
                </form>
            </nav>
        </div>
    </header>

    <div class="layout">
        <aside class="sidebar">
            <div class="sidebar-card">
                <div class="avatar">{{ substr($user->name, 0, 1) }}</div>
                <div class="s-name">{{ $user->name }}</div>
                <div class="s-email">{{ $user->email }}</div>
                <div class="s-tier">{{ $user->tier_badge }} {{ $user->tier_name }}</div>
                <div class="s-points">{{ number_format($user->points) }} poin</div>
                @php
                    $tiers = ['regular'=>0, 'silver'=>100, 'gold'=>500, 'platinum'=>1000];
                    $currentTier = 'regular'; $currentMin = 0; $nextMax = 100;
                    foreach ($tiers as $t => $min) { if ($user->points >= $min) { $currentTier = $t; $currentMin = $min; } }
                    $keys = array_keys($tiers);
                    $nextIdx = array_search($currentTier, $keys) + 1;
                    $nextMax = $tiers[$keys[$nextIdx]] ?? $user->points;
                    $progress = $nextMax > $currentMin ? (($user->points - $currentMin) / ($nextMax - $currentMin)) * 100 : 100;
                @endphp
                <div class="s-progress"><div class="s-progress-bar" style="width:{{ min(100, $progress) }}%"></div></div>
                <div class="s-quest-count">🏆 {{ $doneQuests }}/{{ $totalQuests }} quest selesai</div>
                <nav class="s-nav">
                    <a href="#" data-section="profile" class="active">👤 Profil</a>
                    <a href="#" data-section="badges">🏆 Badges <span class="count">{{ $badges->count() }}</span></a>
                    <a href="#" data-section="quests">🎯 Quests <span class="count">{{ $totalQuests - $doneQuests }}</span></a>
                    <a href="#" data-section="activity">📊 Aktivitas</a>
                    <a href="#" data-section="orders">📋 Pesanan <span class="count">{{ $recentOrders->count() }}</span></a>
                    <a href="#" data-section="theme">🌙 Tampilan</a>
                    <a href="{{ route('cart.index') }}" style="border-top:1px solid var(--border);margin-top:4px;padding-top:14px;">🛒 Keranjang</a>
                    <a href="{{ route('member.chat.index') }}">💬 Pesan</a>
                    <a href="{{ route('member.restock-alerts') }}">📦 Restock Alert</a>
                </nav>
            </div>
        </aside>

        <main class="main-card">
            @if(session('success'))
                <div class="alert">{{ session('success') }}</div>
            @endif

            {{-- PROFILE --}}
            <div class="section active" id="section-profile">
                <div class="section-title">👤 Profil Saya</div>
                <div class="section-desc">Kelola informasi akun kamu</div>
                <form method="POST" action="{{ route('member.profile.update') }}">
                    @csrf @method('PUT')
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" value="{{ $user->name }}" required>
                    <label>Email</label>
                    <input type="email" value="{{ $user->email }}" disabled>
                    <label>No. HP</label>
                    <input type="text" name="phone" value="{{ $user->phone }}" placeholder="08xxxxxxxxxx">
                    <label>Bio</label>
                    <textarea name="bio" placeholder="Ceritakan tentang dirimu...">{{ $user->bio }}</textarea>
                    <button type="submit" class="btn btn-primary" style="margin-top:20px;">Simpan Perubahan</button>
                </form>
                <div class="quick-links">
                    <a href="{{ route('wishlist.index') }}">♥ Wishlist</a>
                    <a href="{{ route('outfit.saved') }}">✦ Outfit Tersimpan</a>
                    <a href="{{ route('member.following') }}">👥 Toko Diikuti</a>
                    <a href="{{ route('member.notifications') }}">🔔 Notifikasi</a>
                </div>
            </div>

            {{-- BADGES --}}
            <div class="section" id="section-badges">
                <div class="section-title">🏆 Badges Saya</div>
                <div class="section-desc">Lencana yang sudah kamu dapatkan</div>
                @if($badges->isEmpty())
                    <div class="badge-empty">Kamu belum memiliki badge. Selesaikan quest untuk mendapatkannya!</div>
                @else
                    <div class="badges-grid">
                        @foreach($badges as $b)
                        <div class="badge-item">
                            <div class="bi">{{ $b->badge_icon ?? '🏆' }}</div>
                            <div class="bn">{{ $b->badge_name }}</div>
                            <div class="bt">{{ $b->badge_type }}</div>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- QUESTS --}}
            <div class="section" id="section-quests">
                <div class="section-title">🎯 Quests</div>
                <div class="section-desc">Selesaikan tantangan untuk mendapat badge & poin</div>
                @foreach($quests as $q)
                <div class="quest-item">
                    <div class="quest-icon">{{ $q['icon'] }}</div>
                    <div class="quest-info">
                        <div class="qn">{{ $q['name'] }}</div>
                        <div class="qd">{{ $q['desc'] }}</div>
                        <div class="quest-bar">
                            <div class="quest-bar-fill {{ $q['done'] ? 'done' : 'pending' }}" style="width:{{ $q['done'] ? 100 : ($q['progress']/$q['target']*100) }}%"></div>
                        </div>
                    </div>
                    <div class="quest-right">
                        @if($q['done'])
                            <div class="quest-done">✓ Selesai</div>
                        @else
                            <div class="qp">+{{ $q['points'] }} pts</div>
                            <div class="qprog">{{ $q['progress'] }}/{{ $q['target'] }}</div>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>

            {{-- ACTIVITY --}}
            <div class="section" id="section-activity">
                <div class="section-title">📊 Aktivitas Terbaru</div>
                <div class="section-desc">Riwayat poin dan aktivitas kamu</div>
                @if($logs->isEmpty())
                    <div class="empty">Belum ada aktivitas.</div>
                @else
                    @foreach($logs as $log)
                    <div class="log-item">
                        <div>
                            <div class="ld">{{ $log->description ?? ucfirst($log->activity_type) }}</div>
                            <div class="lm">{{ $log->created_at->diffForHumans() }}</div>
                        </div>
                        <div class="lp">+{{ $log->points_earned }}</div>
                    </div>
                    @endforeach
                @endif
            </div>

            {{-- ORDERS --}}
            <div class="section" id="section-orders">
                <div class="section-title">📋 Pesanan Saya</div>
                <div class="section-desc">Riwayat pesanan kamu</div>
                @if($recentOrders->isEmpty())
                    <div class="empty">Belum ada pesanan. <a href="{{ route('catalog.index') }}" style="color:var(--accent);font-weight:700;">Mulai belanja</a></div>
                @else
                    @foreach($recentOrders as $o)
                    <div style="background:var(--surface2);border:1px solid var(--border);border-radius:10px;padding:14px;margin-bottom:10px;">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <strong style="font-size:13px;">#{{ $o->order_number }}</strong>
                            <span style="font-size:11px;font-weight:700;padding:3px 8px;border-radius:4px;background:{{ match($o->status) {'pending'=>'#fef3c7','paid'=>'#dbeafe','processed'=>'#e0e7ff','shipped'=>'#ede9fe','delivered'=>'var(--greenbg)',default=>'#f3f4f6'} }};color:{{ match($o->status) {'pending'=>'#92400e','paid'=>'#1e40af','processed'=>'#3730a3','shipped'=>'#5b21b6','delivered'=>'var(--green)',default=>'#6b7280'} }};">
                                @switch($o->status)
                                    @case('pending') ⏳ Menunggu @break
                                    @case('paid') ✅ Dibayar @break
                                    @case('processed') 🔄 Diproses @break
                                    @case('shipped') 📦 Dikirim @break
                                    @case('delivered') 🎉 Diterima @break
                                    @default {{ $o->status }}
                                @endswitch
                            </span>
                        </div>
                        <div style="font-size:12px;color:var(--text2);">
                            @foreach($o->items as $item)
                            <div>{{ $item->product_name }} × {{ $item->quantity }}</div>
                            @endforeach
                        </div>
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;padding-top:8px;border-top:1px solid var(--border);">
                            <span style="font-size:15px;font-weight:900;color:var(--accent);">Rp {{ number_format($o->total_amount, 0, ',', '.') }}</span>
                            <a href="{{ route('orders.show', $o) }}" style="font-size:12px;font-weight:700;color:var(--text2);text-decoration:none;">Detail →</a>
                        </div>
                    </div>
                    @endforeach
                    <a href="{{ route('orders.index') }}" class="btn btn-outline" style="width:100%;text-align:center;">Lihat Semua Pesanan</a>
                @endif
            </div>

            {{-- THEME / DARK MODE --}}
            <div class="section" id="section-theme">
                <div class="section-title">🌙 Tampilan</div>
                <div class="section-desc">Atur tema tampilan aplikasi</div>
                <div class="theme-options">
                    <div class="theme-opt active" data-theme-value="light" onclick="setTheme('light')">
                        <div class="to-icon">☀️</div>
                        <div class="to-label">Terang</div>
                    </div>
                    <div class="theme-opt" data-theme-value="dark" onclick="setTheme('dark')">
                        <div class="to-icon">🌙</div>
                        <div class="to-label">Gelap</div>
                    </div>
                    <div class="theme-opt" data-theme-value="auto" onclick="setTheme('auto')">
                        <div class="to-icon">💻</div>
                        <div class="to-label">Sistem</div>
                    </div>
                </div>
                <p style="font-size:12px;color:var(--text2);margin-top:12px;">Pilihan akan disimpan secara otomatis.</p>
            </div>
        </main>
    </div>

    <script>
        // ─── TAB NAVIGATION ──────────────────────────────────────────────────
        document.querySelectorAll('.s-nav a').forEach(link => {
            link.addEventListener('click', e => {
                e.preventDefault();
                document.querySelectorAll('.s-nav a').forEach(a => a.classList.remove('active'));
                document.querySelectorAll('.section').forEach(s => s.classList.remove('active'));
                link.classList.add('active');
                document.getElementById('section-' + link.dataset.section).classList.add('active');
            });
        });

        // ─── THEME ──────────────────────────────────────────────────────────
        function getSystemTheme() { return window.matchMedia('(prefers-color-scheme:dark)').matches ? 'dark' : 'light'; }
        function applyTheme(theme) {
            const el = document.documentElement;
            if (theme === 'auto') { el.dataset.theme = getSystemTheme(); }
            else { el.dataset.theme = theme; }
            document.querySelectorAll('.theme-opt').forEach(o => {
                o.classList.toggle('active', o.dataset.themeValue === theme);
            });
            localStorage.setItem('katalog-theme', theme);
        }
        const saved = localStorage.getItem('katalog-theme') || 'auto';
        applyTheme(saved);
        function setTheme(t) { applyTheme(t); }
        window.matchMedia('(prefers-color-scheme:dark)').addEventListener('change', () => {
            if (localStorage.getItem('katalog-theme') === 'auto') applyTheme('auto');
        });
    </script>
</body>
</html>
