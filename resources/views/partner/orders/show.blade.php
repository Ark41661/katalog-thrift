<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan #{{ $order->order_number }} - {{ auth('partner')->user()->partner->store_name }}</title>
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
        .card{background:#fff;border:1px solid #e5e7eb;padding:24px;margin-bottom:20px}
        .card-title{font-size:13px;font-weight:900;letter-spacing:1.5px;text-transform:uppercase;color:#6b7280;margin-bottom:16px;padding-bottom:10px;border-bottom:1px solid #f1f5f9}
        .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .info-item .label{font-size:11px;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;margin-bottom:2px}
        .info-item .value{font-size:14px;font-weight:700}
        .badge{display:inline-block;padding:6px 14px;font-size:12px;font-weight:700;border-radius:6px}
        .badge-pending{background:#fef3c7;color:#92400e}
        .badge-paid{background:#dbeafe;color:#1e40af}
        .badge-processed{background:#e0e7ff;color:#3730a3}
        .badge-shipped{background:#ede9fe;color:#5b21b6}
        .badge-delivered{background:#dcfce7;color:#166534}
        .badge-cancelled{background:#fee2e2;color:#991b1b}
        .btn{display:inline-block;padding:10px 20px;font-size:13px;font-weight:700;text-decoration:none;border:0;cursor:pointer;border-radius:6px;transition:all .15s}
        .btn-primary{background:#111827;color:#fff}
        .btn-primary:hover{background:#1f2937}
        .btn-success{background:#16a34a;color:#fff}
        .btn-success:hover{background:#15803d}
        .btn-warning{background:#f59e0b;color:#fff}
        .btn-warning:hover{background:#d97706}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb}
        .btn-outline:hover{background:#f9fafb}
        .order-item{display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #f1f5f9;font-size:13px}
        .order-item:last-child{border-bottom:0}
        .order-item img{width:60px;height:75px;object-fit:cover;border-radius:6px;flex-shrink:0}
        .order-item .oi-info{flex:1}
        .order-item .oi-name{font-weight:700}
        .order-item .oi-meta{color:#6b7280;font-size:12px;margin-top:2px}
        .order-item .oi-price{font-weight:700;color:#dc2626}
        .total-row{display:flex;justify-content:space-between;font-size:20px;font-weight:900;padding-top:16px;border-top:2px solid #111827;margin-top:12px}
        .action-bar{display:flex;gap:10px;margin-top:20px;flex-wrap:wrap}
        .timeline{display:flex;gap:0;margin-bottom:24px}
        .tl-step{display:flex;flex-direction:column;align-items:center;flex:1;position:relative;min-width:70px}
        .tl-step:not(:last-child)::after{content:'';position:absolute;top:16px;left:50%;width:100%;height:3px;background:#e5e7eb;z-index:0}
        .tl-step.done:not(:last-child)::after{background:#16a34a}
        .tl-step.active:not(:last-child)::after{background:#f59e0b}
        .tl-dot{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;border:3px solid #e5e7eb;background:#fff;z-index:1}
        .tl-step.done .tl-dot{border-color:#16a34a;background:#16a34a;color:#fff}
        .tl-step.active .tl-dot{border-color:#f59e0b;background:#f59e0b;color:#fff}
        .tl-label{font-size:10px;font-weight:600;color:#6b7280;margin-top:6px;text-align:center;white-space:nowrap}
        .tl-step.done .tl-label{color:#16a34a}
        .tl-step.active .tl-label{color:#d97706}
        .back-link{display:inline-flex;align-items:center;gap:4px;font-size:13px;font-weight:600;color:#6b7280;text-decoration:none;margin-bottom:16px}
        .back-link:hover{color:#111827}
        form.logout-form button{background:none;border:0;color:#9ca3af;font-size:13px;font-weight:600;cursor:pointer;padding:0}
        form.logout-form button:hover{color:#fff}
        .customer-info{background:#f9fafb;border-radius:6px;padding:12px 16px;margin-top:12px;font-size:13px}
        .customer-info div{margin-bottom:4px}
        .customer-info .ci-label{color:#6b7280;font-size:11px;text-transform:uppercase;letter-spacing:.3px}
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
            <a href="{{ route('partner.sales.index') }}"><span class="nav-icon">💰</span> Laporan Penjualan</a>
            <a href="{{ route('partner.analytics') }}"><span class="nav-icon">📈</span> Analitik</a>
            <a href="{{ route('partner.payouts.index') }}"><span class="nav-icon">💳</span> Pencairan Dana</a>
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
        <a href="{{ route('partner.orders.index') }}" class="back-link">← Kembali ke Pesanan</a>

        <div class="page-header">
            <h1>Pesanan #{{ $order->order_number }}</h1>
            <p>Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p>
        </div>

        @if(session('success'))
            <div class="alert-success">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert-error">{{ session('error') }}</div>
        @endif

        {{-- Timeline --}}
        @php
            $steps = ['pending' => '📝', 'paid' => '💰', 'processed' => '🔄', 'shipped' => '📦', 'delivered' => '🎉'];
            $labels = ['pending' => 'Pesanan Baru', 'paid' => 'Dibayar', 'processed' => 'Diproses', 'shipped' => 'Dikirim', 'delivered' => 'Selesai'];
            $found = false;
        @endphp
        <div class="card">
            <div class="card-title">Status Pesanan</div>
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:16px;">
                <span class="badge badge-{{ $order->status }}">{{ $labels[$order->status] ?? $order->status }}</span>
                @if($order->paid_at)
                    <span style="font-size:12px;color:#6b7280;">Dibayar {{ $order->paid_at->format('d M H:i') }}</span>
                @endif
            </div>
            <div class="timeline">
                @foreach($steps as $key => $icon)
                    @php
                        $orderStatus = $order->status;
                        $statusOrder = array_keys($steps);
                        $idx = array_search($key, $statusOrder);
                        $cur = array_search($orderStatus, $statusOrder);
                        $isDone = $idx < $cur;
                        $isActive = $idx === $cur;
                        if ($idx === 0) $isDone = true;
                    @endphp
                    <div class="tl-step {{ $isDone ? 'done' : '' }} {{ $isActive ? 'active' : '' }}">
                        <div class="tl-dot">{{ $icon }}</div>
                        <div class="tl-label">{{ $labels[$key] }}</div>
                    </div>
                @endforeach
            </div>

            @php
                $nextStatus = match($order->status) {
                    'pending' => ['status' => 'paid', 'label' => 'Konfirmasi Pembayaran', 'icon' => '💰', 'class' => 'btn-success'],
                    'paid' => ['status' => 'processed', 'label' => 'Proses Pesanan', 'icon' => '🔄', 'class' => 'btn-warning'],
                    'processed' => ['status' => 'shipped', 'label' => 'Kirim Pesanan', 'icon' => '📦', 'class' => 'btn-primary'],
                    'shipped' => ['status' => 'delivered', 'label' => 'Tandai Selesai', 'icon' => '🎉', 'class' => 'btn-success'],
                    default => null,
                };
            @endphp
            @if($nextStatus)
            <div class="action-bar">
                <form method="POST" action="{{ route('partner.orders.update-status', $order) }}">
                    @csrf
                    @method('PUT')
                    <button type="submit" class="btn {{ $nextStatus['class'] }}">{{ $nextStatus['icon'] }} {{ $nextStatus['label'] }}</button>
                </form>
            </div>
            @else
                <p style="color:#6b7280;font-size:13px;margin-top:8px;">✅ Pesanan sudah selesai.</p>
            @endif
        </div>

        {{-- Items --}}
        <div class="card">
            <div class="card-title">Item Pesanan</div>
            @foreach($order->items as $item)
            <div class="order-item">
                <img src="{{ $item->product_image ? (\Str::startsWith($item->product_image, 'http') ? $item->product_image : \Illuminate\Support\Facades\Storage::url($item->product_image)) : 'https://placehold.co/60x75?text=N/A' }}" alt="{{ $item->product_name }}">
                <div class="oi-info">
                    <div class="oi-name">{{ $item->product_name }}</div>
                    <div class="oi-meta">{{ $item->size }} × {{ $item->quantity }}</div>
                </div>
                <div class="oi-price">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
            </div>
            @endforeach
            @if($order->shipping_cost > 0)
            <div style="display:flex;justify-content:space-between;font-size:13px;color:#6b7280;padding:8px 0;border-top:1px solid #f1f5f9;">
                <span>Ongkos Kirim 🏍 Kurir Toko ({{ $order->distance_km }} km)</span>
                <span>Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
            </div>
            @endif
            @if($order->expedition_cost > 0)
            <div style="display:flex;justify-content:space-between;font-size:13px;color:#6b7280;padding:8px 0;">
                <span>Ongkos Ekspedisi 🚚 {{ $order->expedition_courier ? strtoupper(str_replace('_', ' ', $order->expedition_courier)) : '' }}</span>
                <span>Rp {{ number_format($order->expedition_cost, 0, ',', '.') }}</span>
            </div>
            @endif
            <div class="total-row">
                <span>Total</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        {{-- Commission / Invoice --}}
        @php
            $commissionItems = $order->items->filter(function($item) {
                return $item->product && $item->product->partner_id === auth('partner')->user()->partner->id;
            });
            $subtotal = $commissionItems->sum('subtotal');
            $commission = $commissionItems->sum('commission_amount');
            $earnings = $commissionItems->sum('partner_earnings');
        @endphp
        <div class="card">
            <div class="card-title">💰 Ringkasan Komisi & Invoice</div>
            <table style="width:100%;border-collapse:collapse;">
                <thead><tr><th style="text-align:left;padding:8px;font-size:12px;border-bottom:1px solid #f1f5f9;">Item</th><th style="text-align:right;padding:8px;font-size:12px;border-bottom:1px solid #f1f5f9;">Subtotal</th><th style="text-align:right;padding:8px;font-size:12px;border-bottom:1px solid #f1f5f9;">Komisi ({{ auth('partner')->user()->partner->commission_rate }}%)</th><th style="text-align:right;padding:8px;font-size:12px;border-bottom:1px solid #f1f5f9;">Pendapatan</th></tr></thead>
                <tbody>
                    @foreach($commissionItems as $item)
                    <tr>
                        <td style="padding:8px;font-size:13px;">{{ $item->product_name }} × {{ $item->quantity }}</td>
                        <td style="padding:8px;font-size:13px;text-align:right;">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                        <td style="padding:8px;font-size:13px;text-align:right;color:#dc2626;">-Rp {{ number_format($item->commission_amount, 0, ',', '.') }}</td>
                        <td style="padding:8px;font-size:13px;text-align:right;color:#059669;font-weight:700;">Rp {{ number_format($item->partner_earnings, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr style="border-top:2px solid #111827;">
                        <td style="padding:10px 8px;font-weight:900;">Total</td>
                        <td style="padding:10px 8px;text-align:right;font-weight:900;">Rp {{ number_format($subtotal, 0, ',', '.') }}</td>
                        <td style="padding:10px 8px;text-align:right;color:#dc2626;font-weight:900;">-Rp {{ number_format($commission, 0, ',', '.') }}</td>
                        <td style="padding:10px 8px;text-align:right;color:#059669;font-weight:900;font-size:16px;">Rp {{ number_format($earnings, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
            <div style="margin-top:12px;font-size:12px;color:#6b7280;">
                Komisi platform {{ auth('partner')->user()->partner->commission_rate }}% otomatis dipotong dari setiap transaksi.
            </div>
        </div>

        {{-- Customer Info --}}
        <div class="card">
            <div class="card-title">Informasi Pelanggan</div>
            <div class="customer-info">
                <div><span class="ci-label">Nama</span><br><strong>{{ $order->recipient }}</strong></div>
                <div><span class="ci-label">No. HP</span><br><strong>{{ $order->phone }}</strong></div>
                <div><span class="ci-label">Alamat</span><br><strong>{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</strong></div>
                <div style="margin-top:8px;padding-top:8px;border-top:1px solid #e5e7eb;">
                    <span class="ci-label">Zona Kirim</span><br><strong>{{ ucfirst(str_replace('_', ' ', $order->delivery_zone)) }}</strong>
                </div>
                <div style="margin-top:4px;">
                    <span class="ci-label">Pembayaran</span><br><strong style="{{ $order->payment_method === 'cod' ? 'color:#16a34a;' : '' }}">{{ $order->payment_method === 'cod' ? '💵 COD' : '🏦 Transfer' }}</strong>
                </div>
                <div style="margin-top:4px;">
                    <span class="ci-label">Kurir</span><br><strong>{{ $order->courier_type === 'ekspedisi' ? '🚚 Ekspedisi' . ($order->expedition_courier ? ' (' . strtoupper(str_replace('_', ' ', $order->expedition_courier)) . ')' : '') : '🏍 Kurir Toko' }}</strong>
                </div>
                @if($order->notes)
                <div style="margin-top:4px;"><span class="ci-label">Catatan</span><br><strong>{{ $order->notes }}</strong></div>
                @endif
            </div>
        </div>

        <div style="margin-top:8px;">
            <a href="{{ route('partner.orders.index') }}" class="btn btn-outline">← Kembali</a>
        </div>
    </main>
</body>
</html>
