<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pencairan Dana - Admin</title>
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
        .tabs{display:flex;gap:0;margin-bottom:20px;border-bottom:2px solid #e5e7eb;}
        .tab{padding:10px 18px;font-size:13px;font-weight:700;text-decoration:none;color:#6b7280;border-bottom:2px solid transparent;margin-bottom:-2px;}
        .tab.active{color:#dc2626;border-bottom-color:#dc2626;}
        .card{background:#fff;border:1px solid #e5e7eb;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:10px 12px;font-size:13px;text-align:left;border-bottom:1px solid #f1f5f9;}
        th{font-weight:700;background:#f9fafb;}
        .badge{display:inline-block;padding:3px 8px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-approved{background:#dbeafe;color:#1e40af;}
        .badge-paid{background:#dcfce7;color:#166534;}
        .badge-completed{background:#dcfce7;color:#166534;}
        .badge-rejected{background:#fee2e2;color:#991b1b;}
        .btn{display:inline-block;padding:6px 10px;font-size:11px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-approve{background:#16a34a;color:#fff;}
        .btn-reject{background:#dc2626;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;padding:6px 10px;font-size:11px;font-weight:700;display:inline-block;}
        .pagination{display:flex;gap:8px;padding:16px;justify-content:center;}
        .pagination a,.pagination span{padding:6px 12px;font-size:13px;border:1px solid #e5e7eb;background:#fff;color:#111827;text-decoration:none;}
        .pagination .active{background:#111827;color:#fff;border-color:#111827;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:16px;border:1px solid #bbf7d0;}
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:100;align-items:center;justify-content:center;}
        .modal-overlay.open{display:flex;}
        .modal{background:#fff;padding:28px;width:min(440px,94%);}
        .modal h3{font-size:18px;font-weight:900;margin-bottom:12px;}
        .modal textarea{width:100%;padding:10px;border:1px solid #d1d5db;font-size:14px;min-height:80px;font-family:inherit;}
        .modal-actions{display:flex;gap:8px;margin-top:16px;}
        form.logout-form button{background:none;border:0;color:#94a3b8;font-size:13px;font-weight:600;cursor:pointer;}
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
            <a href="{{ route('admin.orders.index') }}">📋 Pesanan</a>
            <a href="{{ route('admin.outfits.index') }}">✦ Outfit Kurasi</a>
            <a href="{{ route('admin.articles.index') }}">📖 Editorial</a>
            <a href="{{ route('admin.ugc.index') }}">📸 Komunitas</a>
            <a href="{{ route('admin.reviews.index') }}">⭐ Review</a>
            <a href="{{ route('admin.reports.index') }}">🚨 Laporan Produk</a>
            <a href="{{ route('admin.web-reports.index') }}">🌐 Laporan Web</a>
            <a href="{{ route('admin.treasury.index') }}">Treasury</a>
            <a href="{{ route('admin.payouts.index') }}" class="active">💳 Pencairan Dana
                @if($pendingCount > 0)<span class="badge-red">{{ $pendingCount }}</span>@endif
            </a>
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
            <h1>💳 Pencairan Dana Mitra</h1>
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        <div class="tabs">
            <a href="{{ route('admin.payouts.index', ['status' => 'pending']) }}" class="tab {{ $activeStatus === 'pending' ? 'active' : '' }}">Pending @if($pendingCount > 0)({{ $pendingCount }})@endif</a>
            <a href="{{ route('admin.payouts.index', ['status' => 'approved']) }}" class="tab {{ $activeStatus === 'approved' ? 'active' : '' }}">Approved</a>
            <a href="{{ route('admin.payouts.index', ['status' => 'paid']) }}" class="tab {{ $activeStatus === 'paid' ? 'active' : '' }}">Paid</a>
            <a href="{{ route('admin.payouts.index', ['status' => 'rejected']) }}" class="tab {{ $activeStatus === 'rejected' ? 'active' : '' }}">Ditolak</a>
            <a href="{{ route('admin.payouts.index', ['status' => 'all']) }}" class="tab {{ $activeStatus === 'all' ? 'active' : '' }}">Semua</a>
        </div>

        <div class="card">
            <table>
                <thead><tr><th>Kode</th><th>Mitra</th><th>Jumlah</th><th>Biaya Admin (5%)</th><th>Diterima</th><th>Bank</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                    @forelse($payouts as $p)
                    <tr>
                        <td><strong>{{ $p->payout_number }}</strong></td>
                        <td>{{ $p->partner->store_name ?? '-' }}</td>
                        <td>Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                        <td style="color:#dc2626;">-Rp {{ number_format($p->admin_fee, 0, ',', '.') }}</td>
                        <td style="color:#059669;font-weight:700;">Rp {{ number_format($p->net_amount, 0, ',', '.') }}</td>
                        <td>{{ $p->bank_name }}<br><small style="color:#6b7280;">{{ $p->bank_account }} · {{ $p->bank_holder }}</small></td>
                        <td><span class="badge badge-{{ $p->status }}">{{ ucfirst($p->status) }}</span></td>
                        <td>{{ $p->requested_at?->format('d/m/Y') }}</td>
                        <td>
                            <a href="{{ route('admin.payouts.show', $p) }}" class="btn-outline">Detail</a>
                            @if($p->status === 'pending')
                            <form method="POST" action="{{ route('admin.payouts.approve', $p) }}" style="display:inline;">
                                @csrf @method('PUT')
                                <button type="submit" class="btn btn-approve" onclick="return confirm('Setujui pencairan ini?')">✓ Setujui</button>
                            </form>
                            <button type="button" class="btn btn-reject" onclick="openReject({{ $p->id }})">✕ Tolak</button>
                            @elseif($p->status === 'approved')
                            <a href="{{ route('admin.payouts.show', $p) }}" class="btn btn-approve">Mark as Paid</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="9" style="text-align:center;padding:40px;color:#6b7280;">Belum ada permintaan pencairan.</td></tr>
                    @endforelse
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
        </div>
    </main>

    <div class="modal-overlay" id="reject-modal">
        <div class="modal">
            <h3>Tolak Pencairan</h3>
            <form method="POST" action="" id="reject-form">
                @csrf @method('PUT')
                <label style="display:block;font-size:12px;font-weight:700;margin-bottom:6px;">Alasan Penolakan</label>
                <textarea name="admin_notes" placeholder="Alasan kenapa ditolak..."></textarea>
                <div class="modal-actions">
                    <button type="submit" class="btn btn-reject">Tolak</button>
                    <button type="button" class="btn-outline" onclick="document.getElementById('reject-modal').classList.remove('open')">Batal</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openReject(id) {
            document.getElementById('reject-form').action = '{{ route("admin.payouts.reject", "") }}/' + id;
            document.getElementById('reject-modal').classList.add('open');
        }
    </script>
</body>
</html>
