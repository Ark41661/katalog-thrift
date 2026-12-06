<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pencairan Dana {{ $payout->payout_number }}</title>
</head>
<body style="margin:0;padding:24px;background:#FAF8F5;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Arial,sans-serif;color:#1A1A1A;">
    <div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1px solid #E7E2DA;border-radius:12px;overflow:hidden;">
        <div style="background:#1C1917;color:#FFFFFF;padding:20px 24px;">
            <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#D6D3D1;">{{ $storeName }} · Portal Mitra</div>
            <h1 style="margin:6px 0 0;font-size:18px;font-weight:800;">
                @switch($event)
                    @case('approved') Pencairan Dana Disetujui @break
                    @case('rejected') Pencairan Dana Ditolak @break
                    @case('paid') Dana Pencairan Telah Ditransfer @break
                    @default Pembaruan Pencairan Dana
                @endswitch
            </h1>
        </div>
        <div style="padding:24px;font-size:14px;line-height:1.6;">
            <p style="margin:0 0 12px;">Halo <strong>{{ $payout->partner->store_name ?? 'Mitra' }}</strong>,</p>
            <p style="margin:0 0 12px;">
                Nomor Pencairan: <strong>{{ $payout->payout_number }}</strong><br>
                Nominal Diajukan: Rp {{ number_format((float) $payout->amount, 0, ',', '.') }}<br>
                Dana Bersih Ditransfer: <strong style="color:#3F6212;">Rp {{ number_format((float) $payout->net_amount, 0, ',', '.') }}</strong><br>
                Tujuan: {{ $payout->bank_name }} · {{ $payout->bank_account }} (a.n. {{ $payout->bank_holder }})
            </p>
            @if($payout->admin_notes)
                <p style="background:#FAF8F5;border:1px solid #E7E2DA;border-radius:8px;padding:10px 12px;font-size:13px;">
                    Catatan Admin: {{ $payout->admin_notes }}
                </p>
            @endif
            <p style="margin:20px 0 0;">
                <a href="{{ $detailUrl }}" style="display:inline-block;background:#1C1917;color:#FFFFFF;text-decoration:none;padding:11px 20px;border-radius:8px;font-size:13px;font-weight:700;">
                    Lihat Detail Pencairan →
                </a>
            </p>
        </div>
    </div>
</body>
</html>
