<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan - {{ auth('partner')->user()->partner->store_name }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#111827;padding:24px 0;overflow-y:auto}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1f2937}
        .sidebar-brand .name{font-size:14px;font-weight:900;letter-spacing:1px;color:#fff}
        .sidebar-brand .role{font-size:11px;color:#6b7280;margin-top:2px}
        .sidebar-nav{padding:16px 0}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#9ca3af;text-decoration:none;transition:background .15s,color .15s}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1f2937;color:#fff}
        .sidebar-nav .nav-icon{font-size:16px;width:20px;text-align:center}
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px 20px;border-top:1px solid #1f2937}
        .main{margin-left:220px;padding:28px 32px}
        .page-header{margin-bottom:24px}
        .page-header h1{font-size:24px;font-weight:900}
        .page-header p{color:#6b7280;font-size:14px;margin-top:4px}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0}
        .alert-error{background:#fee2e2;color:#991b1b;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #fecaca}
        table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #e5e7eb}
        th,td{padding:12px 10px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9}
        th{font-weight:700;color:#374151;background:#f9fafb;text-transform:uppercase;font-size:11px;letter-spacing:.5px}
        .badge{display:inline-block;padding:4px 10px;font-size:11px;font-weight:700;border-radius:4px}
        .badge-pending{background:#fef3c7;color:#92400e}
        .badge-paid{background:#dbeafe;color:#1e40af}
        .badge-processed{background:#e0e7ff;color:#3730a3}
        .badge-shipped{background:#ede9fe;color:#5b21b6}
        .badge-delivered{background:#dcfce7;color:#166534}
        .badge-cancelled{background:#fee2e2;color:#991b1b}
        .btn{display:inline-block;padding:7px 14px;font-size:12px;font-weight:700;text-decoration:none;border:0;cursor:pointer;border-radius:4px}
        .btn-dark{background:#111827;color:#fff}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;border-radius:4px}
        .btn-outline:hover{background:#f9fafb}
        .btn-sm{padding:5px 10px;font-size:11px}
        .pagination{display:flex;gap:6px;justify-content:center;margin-top:20px}
        .pagination a,.pagination span{padding:8px 14px;font-size:13px;border:1px solid #e5e7eb;text-decoration:none;color:#111827;background:#fff;border-radius:4px}
        .pagination .active{background:#111827;color:#fff;border-color:#111827}
        .text-muted{color:#6b7280}
        .empty{text-align:center;padding:60px 20px;color:#6b7280}
        .empty .icon{font-size:48px;margin-bottom:12px}
        .empty p{font-size:14px}
        form.logout-form button{background:none;border:0;color:#9ca3af;font-size:13px;font-weight:600;cursor:pointer;padding:0}
        form.logout-form button:hover{color:#fff}
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="name">{{ auth('partner')->user()->partner->store_name }}</div>
            <div class="role">Portal Mitra</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('partner.dashboard') }}"><span class="nav-icon">📊</span> Dashboard</a>
            <a href="{{ route('partner.products.index') }}"><span class="nav-icon">📦</span> Produk Saya</a>
            <a href="{{ route('partner.products.create') }}"><span class="nav-icon">➕</span> Tambah Produk</a>
            <a href="{{ route('partner.orders.index') }}" class="active"><span class="nav-icon">📋</span> Pesanan</a>
            <a href="{{ route('partner.analytics') }}"><span class="nav-icon">📈</span> Analitik</a>
            <a href="{{ route('partner.questions.index') }}"><span class="nav-icon">❓</span> Pertanyaan</a>
            <a href="{{ route('partner.chat.index') }}"><span class="nav-icon">💬</span> Chat Pelanggan</a>
            <a href="{{ route('partner.notifications') }}"><span class="nav-icon">🔔</span> Notifikasi</a>
            <a href="{{ route('partner.profile') }}"><span class="nav-icon">🏪</span> Profil Toko</a>
            <a href="{{ route('partners.show', auth('partner')->user()->partner->store_slug) }}" target="_blank"><span class="nav-icon">👁</span> Lihat Toko</a>
        </nav>
        <div class="sidebar-footer">
            <form method="POST" action="{{ route('partner.logout') }}" class="logout-form">
                @csrf
                <button type="submit">⬅ Logout</button>
            </form>
        </div>
    </aside>

    <main class="main">
        <div class="page-header">
            <h1>📋 Pesanan</h1>
            <p>Kelola pesanan dari pelanggan</p>
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert-error">{{ session('error') }}</div>
        @endif

        @if($orders->isEmpty())
            <div class="empty">
                <div class="icon">📭</div>
                <p>Belum ada pesanan masuk.</p>
            </div>
        @else
        <table>
            <thead>
                <tr>
                    <th>Pesanan</th>
                    <th>Pembeli</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($orders as $order)
                <tr>
                    <td><strong style="font-size:12px;">#{{ $order->order_number }}</strong></td>
                    <td>{{ $order->user->name ?? 'N/A' }}</td>
                    <td>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</td>
                    <td><span class="badge badge-{{ $order->status }}">{{ ucfirst($order->status) }}</span></td>
                    <td class="text-muted" style="font-size:12px;">{{ $order->created_at->format('d M H:i') }}</td>
                    <td><a href="{{ route('partner.orders.show', $order) }}" class="btn btn-outline btn-sm">Detail</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>

        @if($orders->hasPages())
            <div class="pagination">{{ $orders->links() }}</div>
        @endif
        @endif
    </main>
</body>
</html>
