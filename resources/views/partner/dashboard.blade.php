<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - {{ $partner->store_name }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#111827;padding:24px 0;overflow-y:auto;}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1f2937;}
        .sidebar-brand .name{font-size:14px;font-weight:900;letter-spacing:1px;color:#fff;}
        .sidebar-brand .role{font-size:11px;color:#6b7280;margin-top:2px;}
        .sidebar-nav{padding:16px 0;}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#9ca3af;text-decoration:none;transition:background .15s,color .15s;}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1f2937;color:#fff;}
        .sidebar-nav .nav-icon{font-size:16px;width:20px;text-align:center;}
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px 20px;border-top:1px solid #1f2937;}
        .main{margin-left:220px;padding:28px 32px;}
        .page-header{margin-bottom:24px;}
        .page-header h1{font-size:24px;font-weight:900;}
        .page-header p{color:#6b7280;font-size:14px;margin-top:4px;}
        .stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:16px;margin-bottom:28px;}
        .stat-card{background:#fff;border:1px solid #e5e7eb;padding:20px;position:relative;}
        .stat-num{font-size:36px;font-weight:900;line-height:1;}
        .stat-label{font-size:12px;color:#6b7280;margin-top:6px;letter-spacing:.5px;}
        .stat-card.accent .stat-num{color:#dc2626;}
        .stat-card.green .stat-num{color:#059669;}
        .stat-card.gold .stat-num{color:#f59e0b;}
        .two-col{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;}
        @media(max-width:900px){.two-col{grid-template-columns:1fr}}
        .section{background:#fff;border:1px solid #e5e7eb;padding:20px;margin-bottom:20px;}
        .section-title{font-size:13px;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:#6b7280;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 8px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;color:#374151;background:#f9fafb;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-active{background:#dcfce7;color:#166534;}
        .badge-sold{background:#fee2e2;color:#991b1b;}
        .badge-inactive{background:#f3f4f6;color:#6b7280;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-paid{background:#dbeafe;color:#1e40af;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .btn{display:inline-block;padding:8px 14px;font-size:12px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-dark{background:#111827;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;}
        .btn-success{background:#059669;color:#fff;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0;}
        .chart-bar{display:flex;align-items:end;gap:4px;height:80px;margin-top:12px;}
        .chart-bar-item{flex:1;min-width:8px;background:#2563eb;border-radius:3px 3px 0 0;position:relative;transition:height .3s;}
        .chart-bar-item:hover{opacity:.8;}
        .quick-links{display:flex;gap:8px;flex-wrap:wrap;}
        .quick-links a{padding:10px 16px;background:#fff;border:1px solid #e5e7eb;font-size:13px;font-weight:600;color:#111827;text-decoration:none;display:flex;align-items:center;gap:6px;}
        .quick-links a:hover{background:#f9fafb;}
        .order-status{font-size:11px;font-weight:700;padding:3px 8px;border-radius:3px;}
        form.logout-form button{background:none;border:0;color:#9ca3af;font-size:13px;font-weight:600;cursor:pointer;padding:0;}
        form.logout-form button:hover{color:#fff;}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">{{ $partner->store_name }}</div>
            <div class="role">Portal Mitra · {{ $partner->tier_badge ?? '🏪' }} {{ $partner->tier_name ?? 'Bronze' }}</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('partner.dashboard') }}" class="active"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="{{ route('partner.products.index') }}"><span class="nav-icon">📦</span> Produk Saya</a>
            <a href="{{ route('partner.products.create') }}"><span class="nav-icon">➕</span> Tambah Produk</a>
            <a href="{{ route('partner.orders.index') }}"><span class="nav-icon">📋</span> Pesanan</a>
            <a href="{{ route('partner.sales.index') }}"><span class="nav-icon">💰</span> Laporan Penjualan</a>
            <a href="{{ route('partner.analytics') }}"><span class="nav-icon">📈</span> Analitik</a>
            <a href="{{ route('partner.payouts.index') }}"><span class="nav-icon">💳</span> Pencairan Dana</a>
            <a href="{{ route('partner.questions.index') }}"><span class="nav-icon">❓</span> Pertanyaan</a>
            <a href="{{ route('partner.chat.index') }}"><span class="nav-icon">💬</span> Chat Pelanggan</a>
            <a href="{{ route('partner.notifications') }}"><span class="nav-icon">🔔</span> Notifikasi</a>
            <a href="{{ route('partner.profile') }}"><span class="nav-icon">🏪</span> Profil Toko</a>
            <a href="{{ route('partners.show', $partner->store_slug) }}" target="_blank"><span class="nav-icon">👁</span> Lihat Toko</a>
        </nav>
        <div class="sidebar-footer">
            <form method="POST" action="{{ route('partner.logout') }}" class="logout-form">
                @csrf <button type="submit">⬅ Logout</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <div class="page-header">
            <h1>Selamat datang, {{ auth('partner')->user()->name }}!</h1>
            <p>{{ now()->format('l, d F Y') }} · Komisi {{ $commissionRate }}%</p>
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        <div class="stats">
            <div class="stat-card">
                <div class="stat-num">{{ $totalProducts }}</div>
                <div class="stat-label">Total Produk</div>
            </div>
            <div class="stat-card accent">
                <div class="stat-num">{{ $activeProducts }}</div>
                <div class="stat-label">Produk Aktif</div>
            </div>
            <div class="stat-card">
                <div class="stat-num">{{ $soldProducts }}</div>
                <div class="stat-label">Terjual</div>
            </div>
            <div class="stat-card">
                <div class="stat-num">{{ $lowStockCount }}</div>
                <div class="stat-label">Stok Menipis</div>
            </div>
            <div class="stat-card accent">
                <div class="stat-num">{{ $totalOrders }}</div>
                <div class="stat-label">Pesanan Masuk</div>
            </div>
            <div class="stat-card green">
                <div class="stat-num">{{ number_format($weeklySales, 0, ',', '.') }}</div>
                <div class="stat-label">Penjualan 7 Hari</div>
            </div>
            <div class="stat-card gold">
                <div class="stat-num">Rp {{ number_format($availableBalance, 0, ',', '.') }}</div>
                <div class="stat-label">Saldo Tersedia</div>
            </div>
        </div>

        <div class="two-col">
            <div class="section">
                <div class="section-title">💰 Ringkasan Keuangan</div>
                <table>
                    <tr><th style="width:160px;">Total Penjualan (Kotor)</th><td>Rp {{ number_format($grossSales, 0, ',', '.') }}</td></tr>
                    <tr><th>Pendapatan Bersih</th><td style="color:#059669;font-weight:900;">Rp {{ number_format($netEarnings, 0, ',', '.') }}</td></tr>
                    <tr><th>Total Pesanan</th><td>{{ $totalOrders }}</td></tr>
                    <tr><th>Total Dilihat</th><td>{{ number_format($totalViews) }}</td></tr>
                    <tr><th>Klik WhatsApp</th><td>{{ number_format($totalWaClicks) }}</td></tr>
                </table>
                <div class="quick-links" style="margin-top:12px;">
                    <a href="{{ route('partner.sales.index') }}">📊 Laporan Penjualan</a>
                    <a href="{{ route('partner.payouts.index') }}">💳 Ajukan Pencairan</a>
                </div>
            </div>
            <div class="section">
                <div class="section-title">📈 Tren Penjualan (30 Hari)</div>
                @if($chartData->isEmpty())
                    <p style="color:#6b7280;font-size:13px;">Belum ada data penjualan.</p>
                @else
                    @php $maxSales = $chartData->max('sales') ?: 1; @endphp
                    <div style="display:flex;justify-content:space-between;font-size:11px;color:#9ca3af;margin-bottom:4px;">
                        <span>Rp {{ number_format($chartData->first()->sales ?? 0, 0, ',', '.') }}</span>
                        <span>Rp {{ number_format($maxSales, 0, ',', '.') }}</span>
                    </div>
                    <div class="chart-bar">
                        @foreach($chartData as $d)
                        <div class="chart-bar-item" style="height:{{ max(4, ($d->sales / $maxSales) * 80) }}px;" title="{{ $d->date }}: Rp {{ number_format($d->sales, 0, ',', '.') }}"></div>
                        @endforeach
                    </div>
                    <div style="display:flex;justify-content:space-between;font-size:10px;color:#9ca3af;margin-top:4px;">
                        <span>{{ \Carbon\Carbon::parse($chartData->first()->date)->format('d/m') }}</span>
                        <span>{{ \Carbon\Carbon::parse($chartData->last()->date)->format('d/m') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="two-col">
            <div class="section">
                <div class="section-title">🕐 Pesanan Terbaru</div>
                @if($recentOrders->isEmpty())
                    <p style="color:#6b7280;font-size:13px;">Belum ada pesanan masuk.</p>
                @else
                    @foreach($recentOrders as $o)
                    <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:13px;">
                        <div>
                            <strong>#{{ $o->order_number }}</strong>
                            <div style="font-size:11px;color:#6b7280;">{{ $o->user->name ?? 'Guest' }} · {{ $o->created_at->diffForHumans() }}</div>
                        </div>
                        <div style="text-align:right;">
                            <span class="badge badge-{{ $o->status }}">{{ $o->status }}</span>
                        </div>
                    </div>
                    @endforeach
                    <div style="margin-top:10px;">
                        <a href="{{ route('partner.orders.index') }}" class="btn btn-dark">Lihat Semua Pesanan</a>
                    </div>
                @endif
            </div>
            <div class="section">
                <div class="section-title">⚡ Akses Cepat</div>
                <div class="quick-links">
                    <a href="{{ route('partner.products.create') }}">➕ Tambah Produk</a>
                    <a href="{{ route('partner.orders.index') }}">📋 Kelola Pesanan</a>
                    <a href="{{ route('partner.sales.index') }}">💰 Laporan Penjualan</a>
                    <a href="{{ route('partner.payouts.index') }}">💳 Pencairan Dana</a>
                    <a href="{{ route('partner.analytics') }}">📈 Analitik Toko</a>
                    <a href="{{ route('partner.questions.index') }}">❓ Pertanyaan Produk</a>
                    <a href="{{ route('partner.chat.index') }}">💬 Chat Pelanggan</a>
                    <a href="{{ route('partner.profile') }}">⚙️ Profil Toko</a>
                </div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">Produk Terbaru</div>
            @if($recentProducts->isEmpty())
                <p style="color:#6b7280;font-size:14px;">Belum ada produk. <a href="{{ route('partner.products.create') }}" style="color:#dc2626;font-weight:700;">Tambah produk pertama</a></p>
            @else
                <table>
                    <thead><tr><th>Nama</th><th>Harga</th><th>Size</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($recentProducts as $p)
                        <tr>
                            <td><strong>{{ $p->name }}</strong></td>
                            <td>Rp {{ number_format($p->price, 0, ',', '.') }}</td>
                            <td>{{ $p->size }}</td>
                            <td>
                                @if($p->is_sold) <span class="badge badge-sold">SOLD</span>
                                @elseif($p->is_active) <span class="badge badge-active">Aktif</span>
                                @else <span class="badge badge-inactive">Nonaktif</span>
                                @endif
                            </td>
                            <td><a href="{{ route('partner.products.edit', $p) }}" class="btn btn-outline">Edit</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </main>
</body>
</html>
