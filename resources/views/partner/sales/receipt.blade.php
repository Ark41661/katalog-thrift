<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Penjualan #{{ $order->order_number }} - {{ $partner->store_name }}</title>
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:-apple-system,"Helvetica Neue",Arial,sans-serif;background:#f3f4f6;color:#111827;padding:32px;}
        .receipt{max-width:680px;margin:0 auto;background:#fff;border:1px solid #e5e7eb;padding:40px;}
        .header{text-align:center;margin-bottom:32px;padding-bottom:20px;border-bottom:2px solid #111827;}
        .header h1{font-size:22px;font-weight:900;letter-spacing:2px;}
        .header .store{font-size:16px;font-weight:700;margin-top:4px;}
        .header p{font-size:12px;color:#6b7280;margin-top:4px;}
        .order-num{font-size:18px;font-weight:900;color:#111827;margin-top:8px;background:#f3f4f6;display:inline-block;padding:6px 16px;}
        .info-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:28px;}
        .info-box label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:#6b7280;display:block;margin-bottom:3px;}
        .info-box span{font-size:13px;font-weight:600;}
        table{width:100%;border-collapse:collapse;margin-bottom:20px;}
        th{background:#111827;color:#fff;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:10px 12px;text-align:left;}
        td{padding:10px 12px;font-size:13px;border-bottom:1px solid #f1f5f9;vertical-align:top;}
        .totals{border-top:2px solid #111827;padding-top:16px;}
        .total-row{display:flex;justify-content:space-between;padding:5px 0;font-size:14px;}
        .total-row.grand{font-size:18px;font-weight:900;border-top:2px solid #e5e7eb;margin-top:8px;padding-top:12px;}
        .total-row.earnings{color:#059669;font-weight:700;font-size:16px;border-top:2px solid #059669;margin-top:8px;padding-top:12px;}
        .total-row.commission{color:#dc2626;}
        .badge{display:inline-block;padding:4px 10px;font-size:11px;font-weight:700;border-radius:3px;}
        .badge-pending{background:#fef3c7;color:#92400e;}
        .badge-paid,.badge-processed,.badge-shipped{background:#dbeafe;color:#1e40af;}
        .badge-delivered{background:#dcfce7;color:#166534;}
        .badge-cancelled{background:#fee2e2;color:#991b1b;}
        .footer{text-align:center;margin-top:32px;padding-top:20px;border-top:1px dashed #e5e7eb;color:#6b7280;font-size:12px;}
        .actions{display:flex;gap:12px;margin-bottom:24px;max-width:680px;margin:0 auto 24px;}
        .btn{display:inline-block;padding:9px 18px;font-size:13px;font-weight:700;text-decoration:none;border:0;cursor:pointer;}
        .btn-outline{background:#fff;color:#111827;border:1px solid #e5e7eb;}
        .btn-print{background:#111827;color:#fff;}
        @media print{.actions{display:none;} body{padding:0;} .receipt{border:none;}}
    </style>
</head>
<body>
    <div class="actions">
        <a href="{{ route('partner.sales.index') }}" class="btn btn-outline">← Kembali ke Laporan</a>
        <button onclick="window.print()" class="btn btn-print">🖨 Print / Simpan PDF</button>
    </div>

    <div class="receipt">
        <div class="header">
            <h1>STRUK PENJUALAN</h1>
            <div class="store">{{ $partner->store_name }}</div>
            <p>KatalogThrift Platform</p>
            <div class="order-num">#{{ $order->order_number }}</div>
        </div>

        <div class="info-grid">
            <div class="info-box">
                <label>Tanggal Order</label>
                <span>{{ $order->created_at->format('d F Y, H:i') }}</span>
            </div>
            <div class="info-box">
                <label>Status</label>
                <span><span class="badge badge-{{ $order->status }}">{{ strtoupper($order->status) }}</span></span>
            </div>
            <div class="info-box">
                <label>Nama Pembeli</label>
                <span>{{ $order->recipient }}</span>
            </div>
            <div class="info-box">
                <label>No. HP</label>
                <span>{{ $order->phone }}</span>
            </div>
            <div class="info-box" style="grid-column:span 2">
                <label>Alamat Pengiriman</label>
                <span>{{ $order->address }}, {{ $order->city }}, {{ $order->province }} {{ $order->postal_code }}</span>
            </div>
        </div>

        {{-- Hanya item milik mitra ini --}}
        @php
            $myItems = $order->items->filter(fn($i) => $i->product?->partner_id == $partner->id);
            $mySubtotal = $myItems->sum('subtotal');
            $myCommission = $myItems->sum('commission_amount');
            $myEarnings = $myItems->sum('partner_earnings');
        @endphp

        <table>
            <thead>
                <tr>
                    <th>Produk</th>
                    <th>Ukuran</th>
                    <th style="text-align:center">Qty</th>
                    <th style="text-align:right">Harga</th>
                    <th style="text-align:right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($myItems as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->size ?? '-' }}</td>
                    <td style="text-align:center">{{ $item->quantity }}</td>
                    <td style="text-align:right">Rp {{ number_format($item->product_price, 0, ',', '.') }}</td>
                    <td style="text-align:right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="total-row">
                <span>Subtotal Produk</span>
                <span>Rp {{ number_format($mySubtotal, 0, ',', '.') }}</span>
            </div>
            <div class="total-row grand">
                <span>TOTAL ORDER</span>
                <span>Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>
            <div class="total-row commission" style="margin-top:12px;">
                <span>Komisi Platform (5%)</span>
                <span>− Rp {{ number_format($myCommission, 0, ',', '.') }}</span>
            </div>
            <div class="total-row earnings">
                <span>💚 Pendapatan Bersih Mitra</span>
                <span>Rp {{ number_format($myEarnings, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="footer">
            <p>Dicetak oleh {{ $partner->store_name }} — {{ now()->format('d F Y H:i') }}</p>
            <p style="margin-top:6px;">KatalogThrift • Bukti Transaksi Resmi</p>
        </div>
    </div>
</body>
</html>
