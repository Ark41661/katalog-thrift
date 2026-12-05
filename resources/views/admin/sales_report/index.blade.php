<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Admin</title>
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
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px 20px;border-top:1px solid #1e293b;}
        .main{margin-left:220px;padding:28px 32px;}
        .page-header{margin-bottom:24px;}
        .page-header h1{font-size:24px;font-weight:900;}
        .page-header p{color:#6b7280;font-size:14px;margin-top:4px;}
        .stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:24px;}
        .stat-card{background:#fff;border:1px solid #e5e7eb;padding:20px;}
        .stat-num{font-size:28px;font-weight:900;line-height:1;}
        .stat-label{font-size:12px;color:#6b7280;margin-top:6px;letter-spacing:.5px;}
        .stat-card.green .stat-num{color:#059669;}
        .stat-card.gold .stat-num{color:#d97706;}
        .stat-card.red .stat-num{color:#dc2626;}
        .stat-card.blue .stat-num{color:#2563eb;}
        .filter-bar{background:#fff;border:1px solid #e5e7eb;padding:20px;margin-bottom:20px;display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;}
        .filter-group label{font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:1px;display:block;margin-bottom:4px;}
        .filter-group input,.filter-group select{border:1px solid #e5e7eb;padding:8px 10px;font-size:13px;width:180px;}
        .btn{display:inline-block;padding:8px 16px;font-size:13px;font-weight:700;border:0;cursor:pointer;text-decoration:none;}
        .btn-dark{background:#111827;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;}
        .btn-green{background:#059669;color:#fff;}
        .section{background:#fff;border:1px solid #e5e7eb;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:11px 12px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;background:#f9fafb;font-size:12px;text-transform:uppercase;letter-spacing:.5px;}
        tr:hover td{background:#fafafa;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-paid,.badge-processed,.badge-shipped{background:#dbeafe;color:#1e40af;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .badge-cancelled{background:#fee2e2;color:#991b1b;}
        .status-dot{width:8px;height:8px;border-radius:50%;display:inline-block;margin-right:4px;}
        .dot-yes{background:#059669;}
        .dot-no{background:#d97706;}
        .pagination{display:flex;gap:6px;margin-top:16px;padding:12px;justify-content:center;}
        .pagination a,.pagination span{padding:6px 12px;font-size:13px;border:1px solid #e5e7eb;background:#fff;color:#111827;text-decoration:none;}
        .pagination .active-page{background:#111827;color:#fff;border-color:#111827;}
        .link-receipt{color:#2563eb;font-weight:700;text-decoration:none;font-size:12px;}
        .link-receipt:hover{text-decoration:underline;}
        form.logout-form button{background:none;border:0;color:#94a3b8;font-size:13px;font-weight:600;cursor:pointer;}
        form.logout-form button:hover{color:#fff;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0;}
        .alert-error{background:#fee2e2;color:#991b1b;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #fecaca;}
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
            <a href="{{ route('admin.payouts.index') }}">💳 Pencairan Dana</a>
            <a href="{{ route('admin.sales.report') }}" class="active">💰 Laporan Penjualan</a>
            <a href="{{ route('admin.commission.index') }}">🏦 Rekening Admin</a>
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
            <h1>💰 Laporan Penjualan</h1>
            <p>Rekap seluruh transaksi — filter berdasarkan tanggal atau status.</p>
        </div>

        @if(session('success'))<div class="alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert-error">{{ session('error') }}</div>@endif

        {{-- Summary stats --}}
        <div class="stats">
            <div class="stat-card blue">
                <div class="stat-num">{{ $totalOrders }}</div>
                <div class="stat-label">Total Pesanan</div>
            </div>
            <div class="stat-card gold">
                <div class="stat-num">Rp {{ number_format($grossRevenue, 0, ',', '.') }}</div>
                <div class="stat-label">Gross Revenue</div>
            </div>
            <div class="stat-card green">
                <div class="stat-num">Rp {{ number_format($totalCommission, 0, ',', '.') }}</div>
                <div class="stat-label">Total Komisi Admin (5%)</div>
            </div>
            <div class="stat-card red">
                <div class="stat-num">Rp {{ number_format($pendingCommission, 0, ',', '.') }}</div>
                <div class="stat-label">Komisi Belum Dicairkan</div>
            </div>
        </div>

        {{-- Filter --}}
        <form class="filter-bar" method="GET">
            <div class="filter-group">
                <label>Dari Tanggal</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}">
            </div>
            <div class="filter-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}">
            </div>
            <div class="filter-group">
                <label>Status</label>
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="pending" {{ request('status')=='pending'?'selected':'' }}>Pending</option>
                    <option value="paid" {{ request('status')=='paid'?'selected':'' }}>Paid</option>
                    <option value="processed" {{ request('status')=='processed'?'selected':'' }}>Processed</option>
                    <option value="shipped" {{ request('status')=='shipped'?'selected':'' }}>Shipped</option>
                    <option value="delivered" {{ request('status')=='delivered'?'selected':'' }}>Delivered</option>
                    <option value="cancelled" {{ request('status')=='cancelled'?'selected':'' }}>Cancelled</option>
                </select>
            </div>
            <button type="submit" class="btn btn-dark">Filter</button>
            <a href="{{ route('admin.sales.report') }}" class="btn btn-outline">↻ Reset</a>
        </form>

        {{-- Table --}}
        <div class="section">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>No. Order</th>
                        <th>Pembeli</th>
                        <th>Total</th>
                        <th>Komisi Admin</th>
                        <th>Status</th>
                        <th>Dicairkan</th>
                        <th>Tanggal</th>
                        <th>Struk</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $orders->firstItem() + $loop->index }}</td>
                        <td><strong>{{ $order->order_number }}</strong></td>
                        <td>{{ $order->user->name ?? '-' }}</td>
                        <td>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                        <td style="color:#059669;font-weight:700;">Rp {{ number_format($order->computed_admin_commission ?? 0, 0, ',', '.') }}</td>
                        <td><span class="badge badge-{{ $order->status }}">{{ $order->status }}</span></td>
                        <td>
                            <span class="status-dot {{ $order->commission_requested ? 'dot-yes' : 'dot-no' }}"></span>
                            {{ $order->commission_requested ? 'Ya' : 'Belum' }}
                        </td>
                        <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                        <td><a class="link-receipt" href="{{ route('admin.sales.receipt', $order) }}" target="_blank">🧾 Struk</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" style="text-align:center;padding:32px;color:#6b7280;">Tidak ada data pesanan.</td></tr>
                @endforelse
                </tbody>
            </table>
            @if($orders->hasPages())
            <div class="pagination">
                @if($orders->onFirstPage()) <span>«</span> @else <a href="{{ $orders->previousPageUrl() }}">«</a> @endif
                @foreach($orders->getUrlRange(1, $orders->lastPage()) as $page => $url)
                    @if($page == $orders->currentPage()) <span class="active-page">{{ $page }}</span>
                    @else <a href="{{ $url }}">{{ $page }}</a> @endif
                @endforeach
                @if($orders->hasMorePages()) <a href="{{ $orders->nextPageUrl() }}">»</a> @else <span>»</span> @endif
            </div>
            @endif
        </div>
    </main>
</body>
</html>
