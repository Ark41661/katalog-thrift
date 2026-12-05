<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajukan Pencairan - {{ $partner->store_name }}</title>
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
        .form-group{margin-bottom:16px;}
        .form-group label{display:block;font-size:12px;font-weight:700;color:#374151;margin-bottom:4px;}
        .form-group input,.form-group textarea{width:100%;border:1px solid #e5e7eb;padding:10px 12px;font-size:13px;}
        .form-group small{font-size:11px;color:#6b7280;margin-top:4px;display:block;}
        .form-group .error{font-size:11px;color:#dc2626;margin-top:4px;}
        .btn{display:inline-block;padding:10px 24px;font-size:13px;font-weight:700;border:0;cursor:pointer;}
        .btn-dark{background:#111827;color:#fff;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;text-decoration:none;padding:8px 14px;font-size:12px;font-weight:700;}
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
            <h1>💳 Ajukan Pencairan Dana</h1>
            <p>Saldo tersedia: <strong style="font-size:18px;">Rp {{ number_format($availableBalance, 0, ',', '.') }}</strong></p>
        </div>

        <div class="card">
            <form method="POST" action="{{ route('partner.payouts.store') }}">
                @csrf

                <div class="form-group">
                    <label>Jumlah Pencairan</label>
                    <input type="number" name="amount" id="payout_amount" min="50000" max="{{ $availableBalance }}" step="1000" required value="{{ old('amount') }}" placeholder="Min. Rp 50.000" oninput="calcFee(this.value)">
                    <small>Maksimal: Rp {{ number_format($availableBalance, 0, ',', '.') }} · Kelipatan Rp 1.000</small>
                    <div id="fee-info" style="margin-top:8px;font-size:12px;color:#6b7280;"></div>
                    @error('amount') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label>Nama Bank</label>
                    <input type="text" name="bank_name" required value="{{ old('bank_name') }}" placeholder="BCA / Mandiri / BRI / BNI / dll">
                    @error('bank_name') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label>Nomor Rekening</label>
                    <input type="text" name="bank_account" required value="{{ old('bank_account') }}" placeholder="1234567890">
                    @error('bank_account') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label>Nama Pemilik Rekening</label>
                    <input type="text" name="bank_holder" required value="{{ old('bank_holder') }}" placeholder="Nama sesuai rekening">
                    @error('bank_holder') <div class="error">{{ $message }}</div> @enderror
                </div>

                <div class="form-group">
                    <label>Catatan (opsional)</label>
                    <textarea name="notes" rows="3" placeholder="Catatan tambahan...">{{ old('notes') }}</textarea>
                    @error('notes') <div class="error">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-dark">Ajukan Pencairan</button>
                <a href="{{ route('partner.payouts.index') }}" class="btn-outline">Batal</a>
            </form>
        </div>
    </main>
<script>
function calcFee(val) {
    const amount = parseFloat(val) || 0;
    const fee = Math.round(amount * 0.05);
    const net = amount - fee;
    const el = document.getElementById('fee-info');
    if (amount > 0) {
        el.innerHTML = 'Biaya admin 5%: <strong>Rp ' + fee.toLocaleString('id-ID') + '</strong><br>Diterima: <strong style="color:#059669;">Rp ' + net.toLocaleString('id-ID') + '</strong>';
    } else {
        el.innerHTML = '';
    }
}
</script>
</body>
</html>
