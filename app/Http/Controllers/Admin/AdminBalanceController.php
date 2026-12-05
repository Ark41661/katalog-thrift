<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AdminBalanceController extends Controller
{
    private const COMMISSION_RATE = 0.05;

    public function index(Request $request)
    {
        // Total komisi yang masuk ke rekening admin dari semua transaksi selesai
        $totalCommissionEarned = $this->commissionForQuery($this->completedOrdersQuery());

        // Komisi dari transaksi yang sudah dicairkan ke mitra (partner payout approved/paid)
        $totalPayoutApproved = Payout::whereIn('status', ['approved', 'paid'])->sum('amount');

        // Komisi yang sudah dikonfirmasi dibayar ke mitra
        $totalPayoutPaid = Payout::where('status', 'paid')->sum('amount');

        // Dana saldo bersih di rekening admin = komisi masuk - yang sudah dibayar ke mitra
        $netBalance = $totalCommissionEarned - $totalPayoutPaid;

        // Komisi yang belum diajukan pencairan (admin belum flag)
        $pendingCommission = $this->commissionForQuery(
            $this->completedOrdersQuery()->where('commission_requested', false)
        );

        // Pencairan mitra yang sedang pending persetujuan admin
        $pendingPayouts = Payout::where('status', 'pending')->sum('amount');
        $pendingPayoutsCount = Payout::where('status', 'pending')->count();

        // Riwayat payout ke mitra (terbaru)
        $payouts = Payout::with('partner')
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        // Transaksi terbaru yang menghasilkan komisi
        $recentCommissions = Order::whereNotIn('status', ['pending', 'cancelled'])
            ->with('user')
            ->orderByDesc('created_at')
            ->take(10)
            ->get()
            ->map(function (Order $order) {
                $order->computed_admin_commission = round(((float) $order->total_amount) * self::COMMISSION_RATE, 2);
                return $order;
            });

        // Monthly commission chart (last 6 months, compatible with MySQL/TiDB & SQLite)
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $monthlyData = $this->completedOrdersQuery()
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            ->selectRaw("{$monthExpr} as month, SUM(total_amount) * ? as commission, SUM(total_amount) as revenue, COUNT(*) as orders", [self::COMMISSION_RATE])
            ->groupByRaw($monthExpr)
            ->orderBy('month')
            ->get();

        return view('admin.balance.index', compact(
            'totalCommissionEarned',
            'totalPayoutApproved',
            'totalPayoutPaid',
            'netBalance',
            'pendingCommission',
            'pendingPayouts',
            'pendingPayoutsCount',
            'payouts',
            'recentCommissions',
            'monthlyData'
        ));
    }

    private function completedOrdersQuery(): Builder
    {
        return Order::query()->where(function (Builder $query) {
            $query->whereNotNull('paid_at')
                ->orWhereIn('status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
        });
    }

    private function commissionForQuery(Builder $query): float
    {
        return round(((float) $query->sum('total_amount')) * self::COMMISSION_RATE, 2);
    }
}
