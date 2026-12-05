<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pencairan - Admin</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;}
        .sidebar{position:fixed;top:0;left:0;width:220px;height:100vh;background:#0f172a;padding:24px 0;}
        .sidebar-brand{padding:0 20px 20px;border-bottom:1px solid #1e293b;}
        .sidebar-brand .name{font-size:15px;font-weight:900;letter-spacing:2px;color:#fff;}
        .sidebar-brand .role{font-size:11px;color:#64748b;margin-top:2px;}
        .sidebar-nav a{display:flex;align-items:center;gap:10px;padding:10px 20px;font-size:13px;font-weight:600;color:#94a3b8;text-decoration:none;}
        .sidebar-nav a:hover,.sidebar-nav a.active{background:#1e293b;color:#fff;}
        .sidebar-footer{position:absolute;bottom:0;left:0;right:0;padding:16px 20px;border-top:1px solid #1e293b;}
        .main{margin-left:220px;padding:28px 32px;}
        .page-header{margin-bottom:24px;}
        .page-header h1{font-size:24px;font-weight:900;}
        .page-header p{color:#6b7280;font-size:14px;margin-top:4px;}
        .card{background:#fff;border:1px solid #e5e7eb;padding:24px;max-width:520px;}
        .detail-row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:13px;}
        .detail-label{color:#6b7280;}
        .detail-value{font-weight:700;text-align:right;}
        .badge{display:inline-block;padding:4px 10px;font-size:12px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-approved{background:#dbeafe;color:#1e40af;}
        .badge-paid{background:#dcfce7;color:#166534;}
        .badge-completed{background:#dcfce7;color:#166534;}
        .badge-rejected{background:#fee2e2;color:#991b1b;}
        .btn{display:inline-block;padding:10px 20px;font-size:13px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-approve{background:#16a34a;color:#fff;}
        .btn-reject{background:#dc2626;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;display:inline-flex;align-items:center;gap:6px;padding:8px 14px;font-size:12px;font-weight:700;}
        .alert-success{background:#dcfce7;color:#166534;padding:12px 16px;font-size:13px;margin-bottom:20px;border:1px solid #bbf7d0;}
        form.logout-form button{background:none;border:0;color:#94a3b8;font-size:13px;font-weight:600;cursor:pointer;}
    </style>
    @include('partials.editorial-theme-bridge')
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
            <a href="{{ route('admin.payouts.index') }}" class="active">💳 Pencairan Dana</a>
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
        <div class="page-header">
            <h1>Detail Pencairan</h1>
            <p>{{ $payout->payout_number }} · {{ $payout->partner->store_name }}</p>
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif

        <div class="card">
            <div class="detail-row">
                <span class="detail-label">Kode</span>
                <span class="detail-value">{{ $payout->payout_number }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Mitra</span>
                <span class="detail-value">{{ $payout->partner->store_name }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value"><span class="badge badge-{{ $payout->status }}">{{ ucfirst($payout->status) }}</span></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Jumlah</span>
                <span class="detail-value" style="font-size:20px;">Rp {{ number_format($payout->amount, 0, ',', '.') }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Biaya Admin (5%)</span>
                <span class="detail-value" style="color:#dc2626;">-Rp {{ number_format($payout->admin_fee, 0, ',', '.') }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Diterima Bersih</span>
                <span class="detail-value" style="font-size:18px;color:#059669;font-weight:900;">Rp {{ number_format($payout->net_amount, 0, ',', '.') }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Bank</span>
                <span class="detail-value">{{ $payout->bank_name }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">No. Rekening</span>
                <span class="detail-value">{{ $payout->bank_account }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Atas Nama</span>
                <span class="detail-value">{{ $payout->bank_holder }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Tanggal Pengajuan</span>
                <span class="detail-value">{{ $payout->requested_at?->format('d/m/Y H:i') }}</span>
            </div>
            @if($payout->paid_at)
            <div class="detail-row">
                <span class="detail-label">Dibayar Pada</span>
                <span class="detail-value">{{ $payout->paid_at->format('d/m/Y H:i') }}</span>
            </div>
            @endif
            @if($payout->approved_at)
            <div class="detail-row">
                <span class="detail-label">Disetujui Pada</span>
                <span class="detail-value">{{ $payout->approved_at->format('d/m/Y H:i') }}</span>
            </div>
            @endif
            @if($payout->transfer_proof_path)
            <div class="detail-row">
                <span class="detail-label">Proof of Transfer</span>
                <span class="detail-value"><a href="{{ asset('storage/' . $payout->transfer_proof_path) }}" target="_blank">Lihat bukti</a></span>
            </div>
            @endif
            @if($payout->notes)
            <div class="detail-row">
                <span class="detail-label">Catatan Mitra</span>
                <span class="detail-value">{{ $payout->notes }}</span>
            </div>
            @endif
            @if($payout->admin_notes)
            <div class="detail-row">
                <span class="detail-label">Catatan Admin</span>
                <span class="detail-value">{{ $payout->admin_notes }}</span>
            </div>
            @endif
        </div>

        <div style="margin-top:16px;display:flex;gap:10px;">
            <a href="{{ route('admin.payouts.index') }}" class="btn-outline">⬅ Kembali</a>
            @if($payout->status === 'pending')
            <form method="POST" action="{{ route('admin.payouts.approve', $payout) }}" style="display:inline;">
                @csrf @method('PUT')
                <button type="submit" class="btn btn-approve" onclick="return confirm('Setujui pencairan ini?')">✓ Approve</button>
            </form>
            <form method="POST" action="{{ route('admin.payouts.reject', $payout) }}" style="display:inline;">
                @csrf @method('PUT')
                <input type="hidden" name="admin_notes" value="Ditolak oleh admin.">
                <button type="submit" class="btn btn-reject" onclick="return confirm('Tolak pencairan ini?')">Reject</button>
            </form>
            @endif
        </div>

        @if($payout->status === 'approved')
        <div class="card" style="margin-top:16px;">
            <h3 style="font-size:16px;margin-bottom:12px;">Upload Transfer Proof</h3>
            <form method="POST" action="{{ route('admin.payouts.mark-paid', $payout) }}" enctype="multipart/form-data">
                @csrf @method('PUT')
                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:12px;font-weight:700;margin-bottom:6px;">Proof of Transfer</label>
                    <input type="file" name="transfer_proof" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:12px;font-weight:700;margin-bottom:6px;">Admin Notes</label>
                    <textarea name="admin_notes" style="width:100%;min-height:80px;border:1px solid #d1d5db;padding:10px;">{{ $payout->admin_notes }}</textarea>
                </div>
                <button type="submit" class="btn btn-approve">Mark as Paid</button>
            </form>
        </div>
        @endif
    </main>
</body>
</html>
