<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencairan Dana - {{ $partner->store_name }}</title>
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
        .page-header{margin-bottom:24px;display:flex;justify-content:space-between;align-items:start;}
        .page-header h1{font-size:24px;font-weight:900;}
        .page-header p{color:#6b7280;font-size:14px;margin-top:4px;}
        .stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:28px;}
        .stat-card{background:#fff;border:1px solid #e5e7eb;padding:20px;}
        .stat-num{font-size:32px;font-weight:900;line-height:1;}
        .stat-label{font-size:12px;color:#6b7280;margin-top:6px;letter-spacing:.5px;}
        .stat-card.green .stat-num{color:#059669;}
        .stat-card.gold .stat-num{color:#f59e0b;}
        .section{background:#fff;border:1px solid #e5e7eb;padding:20px;margin-bottom:20px;}
        .section-title{font-size:13px;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:#6b7280;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 8px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;background:#f9fafb;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-approved{background:#dbeafe;color:#1e40af;}
        .badge-completed{background:#dcfce7;color:#166534;}
        .badge-rejected{background:#fee2e2;color:#991b1b;}
        .btn{display:inline-block;padding:10px 20px;font-size:13px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-dark{background:#111827;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;display:inline-flex;align-items:center;gap:6px;padding:8px 14px;font-size:12px;font-weight:700;}
        .btn-success{background:#059669;color:#fff;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0;}
        .pagination{display:flex;gap:8px;margin-top:20px;justify-content:center;}
        .pagination a,.pagination span{padding:6px 12px;font-size:13px;border:1px solid #e5e7eb;background:#fff;color:#111827;text-decoration:none;}
        .pagination .active{background:#111827;color:#fff;border-color:#111827;}
        form.logout-form button{background:none;border:0;color:#9ca3af;font-size:13px;font-weight:600;cursor:pointer;}
        form.logout-form button:hover{color:#fff;}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">{{ $partner->store_name }}</div>
            <div class="role">Portal Mitra</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('partner.dashboard') }}"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="{{ route('partner.products.index') }}"><span class="nav-icon">📦</span> Produk Saya</a>
            <a href="{{ route('partner.orders.index') }}"><span class="nav-icon">📋</span> Pesanan</a>
            <a href="{{ route('partner.sales.index') }}"><span class="nav-icon">💰</span> Laporan Penjualan</a>
            <a href="{{ route('partner.analytics') }}"><span class="nav-icon">📈</span> Analitik</a>
            <a href="{{ route('partner.payouts.index') }}" class="active"><span class="nav-icon">💳</span> Pencairan Dana</a>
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
            <div>
                <h1>💳 Pencairan Dana</h1>
                <p>Saldo anda: <strong style="font-size:18px;">Rp {{ number_format($availableBalance, 0, ',', '.') }}</strong></p>
            </div>
            @if($availableBalance >= 50000)
                <a href="{{ route('partner.payouts.create') }}" class="btn btn-success">➕ Ajukan Pencairan</a>
            @endif
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        <div class="stats">
            <div class="stat-card">
                <div class="stat-num">Rp {{ number_format($partner->total_earnings, 0, ',', '.') }}</div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
            <div class="stat-card gold">
                <div class="stat-num">Rp {{ number_format($partner->pending_payout, 0, ',', '.') }}</div>
                <div class="stat-label">Dalam Proses Cair</div>
            </div>
            <div class="stat-card green">
                <div class="stat-num">Rp {{ number_format($availableBalance, 0, ',', '.') }}</div>
                <div class="stat-label">Saldo Tersedia</div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">Riwayat Pencairan</div>
            @if($payouts->isEmpty())
                <p style="color:#6b7280;padding:20px;text-align:center;">Belum ada permintaan pencairan.</p>
            @else
                <table>
                    <thead><tr><th>Kode</th><th>Tanggal</th><th>Jumlah</th><th>Biaya Admin</th><th>Diterima</th><th>Bank</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @foreach($payouts as $p)
                        <tr>
                            <td><strong>{{ $p->payout_number }}</strong></td>
                            <td>{{ $p->requested_at->format('d/m/Y') }}</td>
                            <td>Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                            <td style="color:#dc2626;">-Rp {{ number_format($p->admin_fee, 0, ',', '.') }}</td>
                            <td style="color:#059669;font-weight:700;">Rp {{ number_format($p->net_amount, 0, ',', '.') }}</td>
                            <td>{{ $p->bank_name }} · {{ $p->bank_account }}</td>
                            <td><span class="badge badge-{{ $p->status }}">{{ ucfirst($p->status) }}</span></td>
                            <td><a href="{{ route('partner.payouts.show', $p) }}" class="btn-outline">Detail</a></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                @if($payouts->hasPages())
                <div class="pagination">
                    @if($payouts->onFirstPage()) <span>«</span> @else <a href="{{ $payouts->previousPageUrl() }}">«</a> @endif
                    @foreach($payouts->getUrlRange(1, $payouts->lastPage()) as $page => $url)
                        @if($page == $payouts->currentPage()) <span class="active">{{ $page }}</span> @else <a href="{{ $url }}">{{ $page }}</a> @endif
                    @endforeach
                    @if($payouts->hasMorePages()) <a href="{{ $payouts->nextPageUrl() }}">»</a> @else <span>»</span> @endif
                </div>
                @endif
            @endif
        </div>
    </main>
</body>
</html>
