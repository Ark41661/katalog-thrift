<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan - Admin</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#0f172a;padding:24px 0;}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1e293b;}
        .sidebar-brand .name{font-size:15px;font-weight:900;letter-spacing:2px;color:#fff;}
        .sidebar-brand .role{font-size:11px;color:#64748b;margin-top:2px;}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#94a3b8;text-decoration:none;}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1e293b;color:#fff;}
        .sidebar-nav .badge-red{background:#dc2626;color:#fff;font-size:10px;padding:2px 6px;border-radius:999px;margin-left:auto;}
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px 20px;border-top:1px solid #1e293b;}
        .main{margin-left:220px;padding:28px 32px;}
        .head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;}
        .head h1{font-size:22px;font-weight:900;}
        .tabs{display:flex;gap:0;margin-bottom:20px;border-bottom:2px solid #e5e7eb;flex-wrap:wrap;}
        .tab{padding:10px 18px;font-size:13px;font-weight:700;text-decoration:none;color:#6b7280;border-bottom:2px solid transparent;margin-bottom:-2px;}
        .tab.active{color:#dc2626;border-bottom-color:#dc2626;}
        .card{background:#fff;border:1px solid #e5e7eb;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 12px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;background:#f9fafb;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-paid{background:#dbeafe;color:#1e40af;}
        .badge-processed{background:#e0e7ff;color:#3730a3;}
        .badge-shipped{background:#ede9fe;color:#5b21b6;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;padding:6px 10px;font-size:11px;font-weight:700;display:inline-block;}
        .pagination{display:flex;gap:8px;padding:16px;justify-content:center;}
        .pagination a,.pagination span{padding:6px 12px;font-size:13px;border:1px solid #e5e7eb;background:#fff;color:#111827;text-decoration:none;}
        .pagination .active{background:#111827;color:#fff;border-color:#111827;}
        form.logout-form button{background:none;border:0;color:#94a3b8;font-size:13px;font-weight:600;cursor:pointer;}
        form.logout-form button:hover{color:#fff;}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">{{ $storeName }}</div>
            <div class="role">Super Admin</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}">📊 Dashboard</a>
            <a href="{{ route('admin.partners.index') }}">🏪 Kelola Mitra</a>
            <a href="{{ route('admin.products.index') }}">📦 Semua Produk</a>
            <a href="{{ route('admin.orders.index') }}" class="active">📋 Pesanan</a>
            <a href="{{ route('admin.outfits.index') }}">✦ Outfit Kurasi</a>
            <a href="{{ route('admin.articles.index') }}">📖 Editorial</a>
            <a href="{{ route('admin.ugc.index') }}">📸 Komunitas</a>
            <a href="{{ route('admin.reviews.index') }}">⭐ Review</a>
            <a href="{{ route('admin.reports.index') }}">🚨 Laporan Produk</a>
            <a href="{{ route('admin.web-reports.index') }}">🌐 Laporan Web</a>
            <a href="{{ route('admin.payouts.index') }}">💳 Pencairan Dana</a>
            <a href="{{ route('admin.badges') }}">🏆 Badges</a>
            <a href="{{ route('admin.analytics') }}">📈 Analitik</a>
            <a href="{{ route('admin.notifications') }}">🔔 Notifikasi</a>
            <a href="{{ route('catalog.index') }}" target="_blank">🌐 Lihat Platform</a>
        </nav>
        <div class="sidebar-footer">
            <form method="POST" action="{{ route('admin.logout') }}" class="logout-form">
                @csrf <button type="submit">⬅ Logout</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <div class="head">
            <h1>📋 Semua Pesanan</h1>
        </div>

        <div class="tabs">
            <a href="{{ route('admin.orders.index', ['status' => 'all']) }}" class="tab {{ $activeStatus === 'all' ? 'active' : '' }}">Semua</a>
            <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="tab {{ $activeStatus === 'pending' ? 'active' : '' }}">Pending</a>
            <a href="{{ route('admin.orders.index', ['status' => 'paid']) }}" class="tab {{ $activeStatus === 'paid' ? 'active' : '' }}">Paid</a>
            <a href="{{ route('admin.orders.index', ['status' => 'processed']) }}" class="tab {{ $activeStatus === 'processed' ? 'active' : '' }}">Processed</a>
            <a href="{{ route('admin.orders.index', ['status' => 'shipped']) }}" class="tab {{ $activeStatus === 'shipped' ? 'active' : '' }}">Shipped</a>
            <a href="{{ route('admin.orders.index', ['status' => 'delivered']) }}" class="tab {{ $activeStatus === 'delivered' ? 'active' : '' }}">Delivered</a>
        </div>

        <div class="card">
            <table>
                <thead><tr><th>Order</th><th>Pembeli</th><th>Total</th><th>Ongkir</th><th>Kurir</th><th>Zona</th><th>Bayar</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($orders as $o)
                    <tr>
                        <td><strong>#{{ $o->order_number }}</strong></td>
                        <td>{{ $o->user->name ?? 'Guest' }}<br><small style="color:#6b7280;">{{ $o->user->email ?? '' }}</small></td>
                        <td>Rp {{ number_format($o->total_amount, 0, ',', '.') }}</td>
                        <td>
                            @if($o->shipping_cost > 0) Rp {{ number_format($o->shipping_cost,0,',','.') }}
                            @elseif($o->expedition_cost > 0) Rp {{ number_format($o->expedition_cost,0,',','.') }}
                            @else -
                            @endif
                        </td>
                        <td>{{ $o->courier_type === 'ekspedisi' ? '🚚 Ekspedisi' : '🏍 Toko' }}</td>
                        <td>{{ ucfirst(str_replace('_', ' ', $o->delivery_zone)) }}</td>
                        <td>{{ $o->payment_method === 'cod' ? '💵 COD' : '🏦 Transfer' }}</td>
                        <td><span class="badge badge-{{ $o->status }}">{{ $o->status }}</span></td>
                        <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                        <td><a href="{{ route('orders.show', $o) }}" class="btn-outline" target="_blank">Detail</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="10" style="text-align:center;padding:40px;color:#6b7280;">Belum ada pesanan.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if($orders->hasPages())
            <div class="pagination">
                @if($orders->onFirstPage()) <span>«</span> @else <a href="{{ $orders->previousPageUrl() }}">«</a> @endif
                @foreach($orders->getUrlRange(1, $orders->lastPage()) as $page => $url)
                    @if($page == $orders->currentPage()) <span class="active">{{ $page }}</span> @else <a href="{{ $url }}">{{ $page }}</a> @endif
                @endforeach
                @if($orders->hasMorePages()) <a href="{{ $orders->nextPageUrl() }}">»</a> @else <span>»</span> @endif
            </div>
            @endif
        </div>
    </main>
</body>
</html>
