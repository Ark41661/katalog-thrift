<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - {{ $partner->store_name }}</title>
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
        .stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:28px;}
        .stat-card{background:#fff;border:1px solid #e5e7eb;padding:20px;}
        .stat-num{font-size:32px;font-weight:900;line-height:1;}
        .stat-label{font-size:12px;color:#6b7280;margin-top:6px;letter-spacing:.5px;}
        .stat-card.green .stat-num{color:#059669;}
        .stat-card.gold .stat-num{color:#f59e0b;}
        .stat-card.accent .stat-num{color:#dc2626;}
        .filter-bar{background:#fff;border:1px solid #e5e7eb;padding:20px;margin-bottom:20px;display:flex;gap:12px;align-items:end;flex-wrap:wrap;}
        .filter-group label{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:4px;}
        .filter-group input{border:1px solid #e5e7eb;padding:8px 10px;font-size:13px;width:160px;}
        .filter-bar .btn{font-size:13px;padding:8px 16px;border:0;cursor:pointer;}
        .btn-dark{background:#111827;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;display:inline-flex;align-items:center;gap:6px;padding:8px 14px;font-size:12px;font-weight:700;}
        .btn-success{background:#059669;color:#fff;padding:8px 14px;font-size:12px;font-weight:700;border:0;text-decoration:none;display:inline-flex;align-items:center;gap:6px;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 8px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;background:#f9fafb;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-paid{background:#dbeafe;color:#1e40af;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .pagination{display:flex;gap:8px;margin-top:20px;justify-content:center;}
        .pagination a,.pagination span{padding:6px 12px;font-size:13px;border:1px solid #e5e7eb;background:#fff;color:#111827;text-decoration:none;}
        .pagination .active{background:#111827;color:#fff;border-color:#111827;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0;}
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
            <a href="{{ route('partner.sales.index') }}" class="active"><span class="nav-icon">💰</span> Laporan Penjualan</a>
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
            <h1>💰 Laporan Penjualan</h1>
            <p>Data penjualan dan pendapatan berdasarkan periode.</p>
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        {{-- SUMMARY --}}
        <div class="stats">
            <div class="stat-card">
                <div class="stat-num">{{ $orderCount }}</div>
                <div class="stat-label">Pesanan</div>
            </div>
            <div class="stat-card">
                <div class="stat-num">{{ $summary->total_items ?? 0 }}</div>
                <div class="stat-label">Item Terjual</div>
            </div>
            <div class="stat-card gold">
                <div class="stat-num">Rp {{ number_format($summary->gross_sales ?? 0, 0, ',', '.') }}</div>
                <div class="stat-label">Penjualan Kotor</div>
            </div>
            <div class="stat-card accent">
                <div class="stat-num">Rp {{ number_format($summary->total_commission ?? 0, 0, ',', '.') }}</div>
                <div class="stat-label">Komisi Platform</div>
            </div>
            <div class="stat-card green">
                <div class="stat-num">Rp {{ number_format($summary->net_earnings ?? 0, 0, ',', '.') }}</div>
                <div class="stat-label">Pendapatan Bersih</div>
            </div>
        </div>

        {{-- FILTER --}}
        <form class="filter-bar" method="GET">
            <div class="filter-group">
                <label>Dari</label>
                <input type="date" name="start_date" value="{{ $startDate }}">
            </div>
            <div class="filter-group">
                <label>Sampai</label>
                <input type="date" name="end_date" value="{{ $endDate }}">
            </div>
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('partner.sales.export') }}?start_date={{ $startDate }}&end_date={{ $endDate }}" class="btn-success" onclick="return confirm('Download CSV?')">⬇ CSV</a>
            <a href="{{ route('partner.sales.index') }}" class="btn-outline">↻ Reset</a>
        </form>

        {{-- TABLE --}}
        <div style="background:#fff;border:1px solid #e5e7eb;padding:20px;">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Tanggal</th>
                        <th>Produk</th>
                        <th>Ukuran</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th>Komisi</th>
                        <th>Pendapatan</th>
                        <th>Status</th>
                        <th>Struk</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                    <tr>
                        <td><strong>#{{ $item->order->order_number ?? '-' }}</strong></td>
                        <td>{{ $item->created_at->format('d/m/Y') }}</td>
                        <td>{{ $item->product_name }}</td>
                        <td>{{ $item->size ?? '-' }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item->computed_commission_amount ?? 0, 0, ',', '.') }}</td>
                        <td style="color:#059669;font-weight:700;">Rp {{ number_format($item->computed_partner_earnings ?? 0, 0, ',', '.') }}</td>
                        <td><span class="badge badge-{{ $item->order->status ?? 'pending' }}">{{ $item->order->status ?? '-' }}</span></td>
                        <td>
                            @if($item->order)
                            <a href="{{ route('partner.sales.receipt', $item->order) }}" target="_blank" style="color:#111827;font-weight:700;font-size:12px;text-decoration:none;">🧾 Struk</a>
                            @else — @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="10" style="text-align:center;padding:32px;color:#6b7280;">Belum ada data penjualan untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if($items->hasPages())
            <div class="pagination">
                @if($items->onFirstPage()) <span>«</span> @else <a href="{{ $items->previousPageUrl() }}&start_date={{ $startDate }}&end_date={{ $endDate }}">«</a> @endif
                @foreach($items->getUrlRange(1, $items->lastPage()) as $page => $url)
                    @if($page == $items->currentPage()) <span class="active">{{ $page }}</span> @else <a href="{{ $url }}&start_date={{ $startDate }}&end_date={{ $endDate }}">{{ $page }}</a> @endif
                @endforeach
                @if($items->hasMorePages()) <a href="{{ $items->nextPageUrl() }}&start_date={{ $startDate }}&end_date={{ $endDate }}">»</a> @else <span>»</span> @endif
            </div>
            @endif
        </div>
    </main>
</body>
</html>
