<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pencairan - {{ $partner->store_name }}</title>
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
        .card{background:#fff;border:1px solid #e5e7eb;padding:24px;max-width:520px;}
        .detail-row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #f1f5f9;font-size:13px;}
        .detail-label{color:#6b7280;}
        .detail-value{font-weight:700;text-align:right;}
        .badge{display:inline-block;padding:4px 10px;font-size:12px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-approved{background:#dbeafe;color:#1e40af;}
        .badge-completed{background:#dcfce7;color:#166534;}
        .badge-rejected{background:#fee2e2;color:#991b1b;}
        .btn{display:inline-block;padding:10px 20px;font-size:13px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;display:inline-flex;align-items:center;gap:6px;padding:8px 14px;font-size:12px;font-weight:700;}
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
            <h1>Detail Pencairan</h1>
            <p>{{ $payout->payout_number }}</p>
        </div>

        <div class="card">
            <div class="detail-row">
                <span class="detail-label">Kode Pencairan</span>
                <span class="detail-value">{{ $payout->payout_number }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value"><span class="badge badge-{{ $payout->status }}">{{ ucfirst($payout->status) }}</span></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Jumlah</span>
                <span class="detail-value" style="font-size:20px;color:#059669;">Rp {{ number_format($payout->amount, 0, ',', '.') }}</span>
            </div>
            @if($payout->admin_fee > 0)
            <div class="detail-row">
                <span class="detail-label">Biaya Admin (5%)</span>
                <span class="detail-value" style="color:#dc2626;">-Rp {{ number_format($payout->admin_fee, 0, ',', '.') }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Diterima Bersih</span>
                <span class="detail-value" style="font-size:18px;color:#059669;font-weight:900;">Rp {{ number_format($payout->net_amount, 0, ',', '.') }}</span>
            </div>
            @endif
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
                <span class="detail-value">{{ $payout->requested_at->format('d/m/Y H:i') }}</span>
            </div>
            @if($payout->notes)
            <div class="detail-row">
                <span class="detail-label">Catatan</span>
                <span class="detail-value">{{ $payout->notes }}</span>
            </div>
            @endif
            @if($payout->processed_at)
            <div class="detail-row">
                <span class="detail-label">Diproses Pada</span>
                <span class="detail-value">{{ $payout->processed_at->format('d/m/Y H:i') }}</span>
            </div>
            @endif
            @if($payout->admin_notes)
            <div class="detail-row">
                <span class="detail-label">Catatan Admin</span>
                <span class="detail-value">{{ $payout->admin_notes }}</span>
            </div>
            @endif
        </div>

        <div style="margin-top:16px;">
            <a href="{{ route('partner.payouts.index') }}" class="btn-outline">⬅ Kembali</a>
        </div>
    </main>
</body>
</html>
