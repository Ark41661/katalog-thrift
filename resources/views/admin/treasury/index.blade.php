@extends('admin.layout')

@section('title', 'Treasury')

@section('content')
@php
    $money = fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
@endphp

<style>
    .treasury-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:14px;margin-bottom:22px;}
    .treasury-card{background:#0f172a;border:1px solid #334155;border-radius:8px;padding:16px;}
    .treasury-label{font-size:12px;color:#94a3b8;margin-bottom:8px;}
    .treasury-value{font-size:24px;font-weight:900;color:#fff;}
    .treasury-section{margin-top:22px;}
    .badge{display:inline-block;padding:3px 8px;border-radius:3px;font-size:11px;font-weight:700;}
    .badge-pending{background:#fef3c7;color:#92400e;}
    .badge-approved{background:#dbeafe;color:#1e40af;}
    .badge-paid,.badge-completed{background:#dcfce7;color:#166534;}
    .badge-rejected{background:#fee2e2;color:#991b1b;}
</style>

<div class="treasury-grid">
    <div class="treasury-card"><div class="treasury-label">Total Platform Balance</div><div class="treasury-value">{{ $money($metrics['platformBalance']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Pending Withdrawal</div><div class="treasury-value">{{ $money($metrics['pendingWithdrawals']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Completed Withdrawal</div><div class="treasury-value">{{ $money($metrics['paidWithdrawals']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Platform Commission</div><div class="treasury-value">{{ $money($metrics['platformCommission']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Today's Income</div><div class="treasury-value">{{ $money($metrics['todayIncome']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">This Month Income</div><div class="treasury-value">{{ $money($metrics['monthIncome']) }}</div></div>
</div>

<div class="treasury-grid">
    <div class="treasury-card"><div class="treasury-label">Total Sales</div><div class="treasury-value">{{ $money($metrics['totalSales']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Pending Balance</div><div class="treasury-value">{{ $money($metrics['pendingBalance']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Available Balance</div><div class="treasury-value">{{ $money($metrics['availableBalance']) }}</div></div>
    <div class="treasury-card"><div class="treasury-label">Refunds</div><div class="treasury-value">{{ $money($metrics['refunds']) }}</div></div>
</div>

<div class="treasury-section">
    <h3>Partner Revenue Monitoring</h3>
    <table>
        <thead>
            <tr>
                <th>Partner</th>
                <th>Total Sales</th>
                <th>Platform Commission 5%</th>
                <th>Partner Net Revenue 95%</th>
                <th>Pending Withdrawal</th>
                <th>Paid Withdrawal</th>
                <th>Balance Held by Admin</th>
            </tr>
        </thead>
        <tbody>
            @forelse($partnerSummaries as $summary)
            <tr>
                <td>
                    <strong>{{ $summary['partner']->store_name }}</strong><br>
                    <small>{{ $summary['partner']->user->name ?? '-' }}</small>
                </td>
                <td>{{ $money($summary['grossSales']) }}</td>
                <td>{{ $money($summary['commission']) }}</td>
                <td style="font-weight:700;color:#16a34a;">{{ $money($summary['netRevenue']) }}</td>
                <td>{{ $money($summary['pendingWithdrawal']) }}</td>
                <td>{{ $money($summary['paidWithdrawal']) }}</td>
                <td style="font-weight:900;">{{ $money($summary['adminHeldBalance']) }}</td>
            </tr>
            @empty
            <tr><td colspan="7">No partners found.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="treasury-section">
    <h3>Recent Transactions</h3>
    <table>
        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Commission 5%</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
            @forelse($recentTransactions as $order)
            <tr>
                <td>{{ $order->order_number }}</td>
                <td>{{ $order->user->name ?? '-' }}</td>
                <td>{{ $money($order->total_amount) }}</td>
                <td>{{ $money($order->total_amount * 0.05) }}</td>
                <td>{{ ucfirst($order->status) }}</td>
                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
            </tr>
            @empty
            <tr><td colspan="6">No completed transactions yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="treasury-section">
    <h3>Latest Withdrawals</h3>
    <table>
        <thead><tr><th>Code</th><th>Partner</th><th>Requested</th><th>Commission</th><th>Net</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
            @forelse($payouts as $payout)
            <tr>
                <td>{{ $payout->payout_number }}</td>
                <td>{{ $payout->partner->store_name ?? '-' }}</td>
                <td>{{ $money($payout->amount) }}</td>
                <td>{{ $money($payout->admin_fee) }}</td>
                <td>{{ $money($payout->net_amount) }}</td>
                <td><span class="badge badge-{{ $payout->status }}">{{ ucfirst($payout->status) }}</span></td>
                <td><a href="{{ route('admin.payouts.show', $payout) }}">Detail</a></td>
            </tr>
            @empty
            <tr><td colspan="7">No withdrawal requests yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
