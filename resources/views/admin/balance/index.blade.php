<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekening Admin - KatalogThrift</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#0f172a;padding:24px 0;overflow-y:auto;}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1e293b;}
        .sidebar-brand .name{font-size:15px;font-weight:900;letter-spacing:2px;color:#fff;}
        .sidebar-brand .role{font-size:11px;color:#64748b;margin-top:2px;}
        .sidebar-nav{padding:16px 0;}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#94a3b8;text-decoration:none;}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1e293b;color:#fff;}
        .sidebar-nav .badge-red{background:#dc2626;color:#fff;font-size:10px;padding:2px 6px;border-radius:999px;margin-left:auto;}
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px 20px;border-top:1px solid #1e293b;}
        .main{margin-left:220px;padding:28px 32px;}
        .page-header{margin-bottom:24px;}
        .page-header h1{font-size:24px;font-weight:900;}
        .page-header p{color:#6b7280;font-size:14px;margin-top:4px;}

        /* Hero balance card */
        .balance-hero{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 100%);border-radius:12px;padding:32px;color:#fff;margin-bottom:28px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:20px;}
        .balance-hero .label{font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;opacity:.7;}
        .balance-hero .amount{font-size:48px;font-weight:900;margin-top:6px;letter-spacing:-1px;}
        .balance-hero .sub{font-size:13px;opacity:.7;margin-top:6px;}
        .balance-hero .live{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.1);padding:6px 14px;border-radius:999px;font-size:12px;font-weight:700;}
        .live-dot{width:8px;height:8px;border-radius:50%;background:#4ade80;animation:pulse 1.5s infinite;}
        @keyframes pulse{0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)}}

        /* Stats grid */
        .stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px;margin-bottom:28px;}
        .stat-card{background:#fff;border:1px solid #e5e7eb;padding:20px;border-left:4px solid #e5e7eb;}
        .stat-card.green{border-left-color:#059669;}
        .stat-card.gold{border-left-color:#d97706;}
        .stat-card.red{border-left-color:#dc2626;}
        .stat-card.blue{border-left-color:#2563eb;}
        .stat-card.orange{border-left-color:#ea580c;}
        .stat-num{font-size:24px;font-weight:900;line-height:1;}
        .stat-card.green .stat-num{color:#059669;}
        .stat-card.gold .stat-num{color:#d97706;}
        .stat-card.red .stat-num{color:#dc2626;}
        .stat-card.blue .stat-num{color:#2563eb;}
        .stat-card.orange .stat-num{color:#ea580c;}
        .stat-label{font-size:12px;color:#6b7280;margin-top:6px;font-weight:600;}
        .stat-desc{font-size:11px;color:#9ca3af;margin-top:3px;}

        /* Grid layout for content */
        .content-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;}
        @media(max-width:900px){.content-grid{grid-template-columns:1fr;}}
        .section{background:#fff;border:1px solid #e5e7eb;}
        .section-header{padding:16px 20px;border-bottom:1px solid #f1f5f9;display:flex;justify-content:space-between;align-items:center;}
        .section-title{font-size:12px;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:#6b7280;}
        .section-body{padding:20px;}

        /* Chart bars */
        .chart{display:flex;align-items:flex-end;gap:6px;height:120px;margin-bottom:8px;}
        .bar-wrap{flex:1;display:flex;flex-direction:column;align-items:center;gap:4px;}
        .bar{width:100%;border-radius:3px 3px 0 0;min-height:4px;transition:height .3s;}
        .bar-commission{background:#059669;}
        .bar-label{font-size:10px;color:#9ca3af;white-space:nowrap;}
        .bar-val{font-size:10px;color:#374151;font-weight:700;}

        /* Table */
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 12px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;background:#f9fafb;font-size:11px;text-transform:uppercase;letter-spacing:.5px;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-approved{background:#dbeafe;color:#1e40af;}
        .badge-paid{background:#dcfce7;color:#166534;}
        .badge-rejected{background:#fee2e2;color:#991b1b;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .pagination{display:flex;gap:6px;margin-top:12px;padding:12px;justify-content:center;}
        .pagination a,.pagination span{padding:6px 12px;font-size:13px;border:1px solid #e5e7eb;background:#fff;color:#111827;text-decoration:none;}
        .pagination .active-page{background:#111827;color:#fff;border-color:#111827;}
        .btn{display:inline-block;padding:7px 14px;font-size:12px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;}
        .btn-primary{background:#111827;color:#fff;}
        form.logout-form button{background:none;border:0;color:#94a3b8;font-size:13px;font-weight:600;cursor:pointer;}
        form.logout-form button:hover{color:#fff;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0;}
        .alert-error{background:#fee2e2;color:#991b1b;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #fecaca;}
        .empty{text-align:center;padding:32px;color:#6b7280;font-size:13px;}
        .refresh-info{font-size:11px;color:#9ca3af;margin-top:4px;}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">ADMIN</div>
            <div class="role">Super Admin</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}">📊 Dashboard</a>
            <a href="{{ route('admin.partners.index') }}">🏪 Kelola Mitra</a>
            <a href="{{ route('admin.products.index') }}">📦 Semua Produk</a>
            <a href="{{ route('admin.orders.index') }}">📋 Pesanan</a>
            <a href="{{ route('admin.payouts.index') }}">💳 Pencairan Dana
                @if($pendingPayoutsCount > 0)<span class="badge-red">{{ $pendingPayoutsCount }}</span>@endif
            </a>
            <a href="{{ route('admin.sales.report') }}">💰 Laporan Penjualan</a>
            <a href="{{ route('admin.commission.index') }}" class="active">🏦 Rekening Admin</a>
            <a href="{{ route('admin.outfits.index') }}">✦ Outfit Kurasi</a>
            <a href="{{ route('admin.articles.index') }}">📖 Editorial</a>
            <a href="{{ route('admin.ugc.index') }}">📸 Komunitas</a>
            <a href="{{ route('admin.reviews.index') }}">⭐ Review</a>
            <a href="{{ route('admin.reports.index') }}">🚨 Laporan Produk</a>
            <a href="{{ route('admin.analytics') }}">📈 Analitik</a>
            <a href="{{ route('admin.notifications') }}">🔔 Notifikasi</a>
        </nav>
        <div class="sidebar-footer">
            <form method="POST" action="{{ route('admin.logout') }}" class="logout-form">
                @csrf <button type="submit">⬅ Logout</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <div class="page-header">
            <h1>🏦 Laporan Rekening Admin</h1>
            <p>Monitor saldo komisi real-time — berapa dana yang masuk, keluar, dan tersisa.</p>
        </div>

        @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert-error">{{ session('error') }}</div>@endif

        {{-- Hero Balance --}}
        <div class="balance-hero">
            <div>
                <div class="label">💰 Saldo Bersih Rekening Admin</div>
                <div class="amount">Rp {{ number_format($netBalance, 0, ',', '.') }}</div>
                <div class="sub">Total komisi masuk dikurangi pencairan mitra yang sudah dibayar</div>
            </div>
            <div>
                <span class="live">
                    <span class="live-dot"></span> Live Data
                </span>
                <div class="refresh-info" style="margin-top:8px;color:rgba(255,255,255,.5);">Update otomatis setiap kunjungan</div>
            </div>
        </div>

        {{-- Stats --}}
        <div class="stats">
            <div class="stat-card green">
                <div class="stat-num">Rp {{ number_format($totalCommissionEarned, 0, ',', '.') }}</div>
                <div class="stat-label">Total Komisi Masuk</div>
                <div class="stat-desc">Komisi 5% dari semua transaksi selesai</div>
            </div>
            <div class="stat-card blue">
                <div class="stat-num">Rp {{ number_format($totalPayoutPaid, 0, ',', '.') }}</div>
                <div class="stat-label">Total Dibayar ke Mitra</div>
                <div class="stat-desc">Pencairan yang sudah berstatus "paid"</div>
            </div>
            <div class="stat-card gold">
                <div class="stat-num">Rp {{ number_format($totalPayoutApproved, 0, ',', '.') }}</div>
                <div class="stat-label">Sudah Disetujui</div>
                <div class="stat-desc">Approved + Paid (total pencairan disetujui)</div>
            </div>
            <div class="stat-card orange">
                <div class="stat-num">Rp {{ number_format($pendingPayouts, 0, ',', '.') }}</div>
                <div class="stat-label">Pengajuan Pending</div>
                <div class="stat-desc">{{ $pendingPayoutsCount }} pengajuan menunggu persetujuan</div>
            </div>
            <div class="stat-card red">
                <div class="stat-num">Rp {{ number_format($pendingCommission, 0, ',', '.') }}</div>
                <div class="stat-label">Komisi Belum Dicatat</div>
                <div class="stat-desc">Order selesai, komisi belum diajukan</div>
            </div>
        </div>

        {{-- Chart & Recent Commissions --}}
        <div class="content-grid">
            {{-- Monthly chart --}}
            <div class="section">
                <div class="section-header">
                    <span class="section-title">📈 Komisi per Bulan (6 Bulan Terakhir)</span>
                </div>
                <div class="section-body">
                    @php
                        $maxCommission = $monthlyData->max('commission') ?: 1;
                    @endphp
                    <div class="chart">
                        @forelse($monthlyData as $month)
                        <div class="bar-wrap">
                            <div class="bar-val">Rp {{ number_format($month->commission/1000, 0) }}k</div>
                            <div class="bar bar-commission" style="height:{{ max(4, ($month->commission / $maxCommission) * 100) }}px"></div>
                            <div class="bar-label">{{ \Carbon\Carbon::parse($month->month.'-01')->format('M') }}</div>
                        </div>
                        @empty
                        <div style="width:100%;text-align:center;color:#9ca3af;font-size:13px;align-self:center;">Belum ada data</div>
                        @endforelse
                    </div>
                    <table style="margin-top:16px;">
                        <thead>
                            <tr><th>Bulan</th><th>Pesanan</th><th>Revenue</th><th>Komisi</th></tr>
                        </thead>
                        <tbody>
                            @forelse($monthlyData as $m)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($m->month.'-01')->format('M Y') }}</td>
                                <td>{{ $m->orders }}</td>
                                <td>Rp {{ number_format($m->revenue, 0, ',', '.') }}</td>
                                <td style="color:#059669;font-weight:700;">Rp {{ number_format($m->commission, 0, ',', '.') }}</td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="empty">Belum ada data transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Recent commissions --}}
            <div class="section">
                <div class="section-header">
                    <span class="section-title">🕒 Komisi Terbaru</span>
                    <a href="{{ route('admin.sales.report') }}" class="btn btn-outline">Lihat Semua</a>
                </div>
                <div class="section-body" style="padding:0;">
                    <table>
                        <thead><tr><th>Order</th><th>Pembeli</th><th>Komisi</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($recentCommissions as $o)
                            <tr>
                                <td><strong>#{{ $o->order_number }}</strong><br><small style="color:#9ca3af;">{{ $o->created_at->format('d/m/Y') }}</small></td>
                                <td>{{ $o->user->name ?? '-' }}</td>
                                <td style="color:#059669;font-weight:700;">Rp {{ number_format($o->computed_admin_commission ?? 0, 0, ',', '.') }}</td>
                                <td><span class="badge badge-{{ $o->status }}">{{ $o->status }}</span></td>
                            </tr>
                            @empty
                            <tr><td colspan="4" class="empty">Belum ada transaksi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Payout history --}}
        <div class="section">
            <div class="section-header">
                <span class="section-title">📋 Riwayat Pencairan Dana ke Mitra</span>
                <a href="{{ route('admin.payouts.index') }}" class="btn btn-outline">Kelola Pencairan</a>
            </div>
            <div style="padding:0;">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Mitra</th>
                            <th>Jumlah</th>
                            <th>Rekening</th>
                            <th>Status</th>
                            <th>Tanggal Pengajuan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payouts as $p)
                        <tr>
                            <td>{{ $payouts->firstItem() + $loop->index }}</td>
                            <td><strong>{{ $p->partner->store_name ?? '-' }}</strong></td>
                            <td style="font-weight:700;">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                            <td style="font-size:12px;">{{ $p->bank_name ?? '-' }} — {{ $p->account_number ?? '-' }}</td>
                            <td><span class="badge badge-{{ $p->status }}">{{ $p->status }}</span></td>
                            <td>{{ $p->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="empty">Belum ada riwayat pencairan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @if($payouts->hasPages())
                <div class="pagination">
                    @if($payouts->onFirstPage()) <span>«</span> @else <a href="{{ $payouts->previousPageUrl() }}">«</a> @endif
                    @foreach($payouts->getUrlRange(1, $payouts->lastPage()) as $page => $url)
                        @if($page == $payouts->currentPage()) <span class="active-page">{{ $page }}</span>
                        @else <a href="{{ $url }}">{{ $page }}</a> @endif
                    @endforeach
                    @if($payouts->hasMorePages()) <a href="{{ $payouts->nextPageUrl() }}">»</a> @else <span>»</span> @endif
                </div>
                @endif
            </div>
        </div>
    </main>
</body>
</html>
