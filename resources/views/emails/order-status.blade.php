<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembaruan Pesanan #{{ $order->order_number }}</title>
</head>
<body style="margin:0;padding:24px;background:#FAF8F5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;color:#1A1A1A;">
    <div style="max-width:580px;margin:0 auto;background:#FFFFFF;border:1px solid #E7E2DA;border-radius:12px;overflow:hidden;">
        <div style="background:#1C1917;color:#FFFFFF;padding:20px 24px;">
            <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#D6D3D1;">{{ $storeName }}</div>
            <h1 style="margin:6px 0 0;font-size:18px;font-weight:800;">
                @switch($event)
                    @case('created')
                        {{ $recipientRole === 'partner' ? 'Pesanan Baru Masuk!' : 'Pesanan Kamu Berhasil Dibuat' }}
                        @break
                    @case('proof_uploaded') Bukti Transfer Pembeli Diunggah @break
                    @case('paid') Pembayaran Berhasil Dikonfirmasi @break
                    @case('shipped') Pesanan Kamu Sedang Dikirim @break
                    @case('cancelled') Pesanan Dibatalkan @break
                    @default Pembaruan Status Pesanan
                @endswitch
            </h1>
        </div>

        <div style="padding:24px;font-size:14px;line-height:1.6;">
            <p style="margin:0 0 12px;">
                Nomor Invoice: <strong>#{{ $order->order_number }}</strong><br>
                Status: <strong style="text-transform:uppercase;">{{ $order->status }}</strong><br>
                Total: <strong style="color:#B91C1C;">Rp {{ number_format((float) $order->total_amount, 0, ',', '.') }}</strong>
            </p>

            @if($event === 'shipped' && $order->tracking_number)
                <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:8px;padding:12px 14px;margin:14px 0;">
                    <div style="font-size:12px;color:#1E40AF;font-weight:700;">Nomor Resi Pengiriman</div>
                    <div style="font-size:16px;font-family:monospace;font-weight:800;color:#1E3A8A;margin-top:2px;">{{ $order->tracking_number }}</div>
                </div>
            @endif

            @if($event === 'cancelled' && $order->cancel_reason)
                <p style="background:#FEF2F2;border:1px solid #FECACA;border-radius:8px;padding:12px 14px;color:#991B1B;font-size:13px;">
                    Alasan pembatalan: {{ $order->cancel_reason }}
                </p>
            @endif

            <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:13px;">
                <thead>
                    <tr style="border-bottom:1px solid #E7E2DA;text-align:left;color:#57534E;">
                        <th style="padding:6px 0;">Item</th>
                        <th style="padding:6px 0;text-align:right;">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr style="border-bottom:1px solid #F3F0EB;">
                            <td style="padding:8px 0;">{{ $item->product_name }} ({{ $item->size ?? '-' }} × {{ $item->quantity }})</td>
                            <td style="padding:8px 0;text-align:right;font-weight:700;">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <p style="margin:20px 0 0;">
                <a href="{{ $detailUrl }}" style="display:inline-block;background:#1C1917;color:#FFFFFF;text-decoration:none;padding:11px 20px;border-radius:8px;font-size:13px;font-weight:700;">
                    Lihat Detail Pesanan →
                </a>
            </p>
        </div>
    </div>
</body>
</html>
