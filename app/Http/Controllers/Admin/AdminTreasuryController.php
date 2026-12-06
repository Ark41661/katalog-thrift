<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Partner;
use App\Models\Payout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class AdminTreasuryController extends Controller
{
    public const COMMISSION_RATE = 0.05;

    public function index(): View
    {
        $metrics = self::metrics();

        return view('admin.treasury.index', [
            'storeName' => config('catalog.store_name'),
            'metrics' => $metrics,
            'recentTransactions' => self::completedOrdersQuery()
                ->with('user')
                ->latest()
                ->take(10)
                ->get(),
            'payouts' => Payout::with('partner')->latest()->take(10)->get(),
            'partnerSummaries' => self::partnerSummaries(),
        ]);
    }

    public static function metrics(): array
    {
        $completedSales = self::completedOrdersQuery()->sum('total_amount');
        $refunds = Order::where('status', 'refunded')->sum('total_amount');
        $paidWithdrawals = Payout::whereIn('status', ['paid', 'completed'])->sum('net_amount');
        $pendingWithdrawals = Payout::whereIn('status', ['pending', 'approved'])->sum('amount');
        $commission = round($completedSales * self::COMMISSION_RATE, 2);
        $todaySales = self::completedOrdersQuery()->whereDate('created_at', today())->sum('total_amount');
        $monthSales = self::completedOrdersQuery()
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->sum('total_amount');

        return [
            'totalSales' => $completedSales,
            'refunds' => $refunds,
            'paidWithdrawals' => $paidWithdrawals,
            'pendingWithdrawals' => $pendingWithdrawals,
            'platformBalance' => $completedSales - $paidWithdrawals - $refunds,
            'pendingBalance' => $pendingWithdrawals,
            'availableBalance' => max(0, ($completedSales - $paidWithdrawals - $refunds) - $pendingWithdrawals),
            'platformCommission' => $commission,
            'todayIncome' => round($todaySales * self::COMMISSION_RATE, 2),
            'monthIncome' => round($monthSales * self::COMMISSION_RATE, 2),
            'todaySales' => $todaySales,
            'paidWithdrawalsCount' => Payout::whereIn('status', ['paid', 'completed'])->count(),
            'pendingWithdrawalsCount' => Payout::whereIn('status', ['pending', 'approved'])->count(),
        ];
    }

    public static function completedOrdersQuery(): Builder
    {
        return Order::query()
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->where(function (Builder $query) {
                $query->whereNotNull('paid_at')
                    ->orWhereIn('status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
            });
    }

    public static function partnerSummaries(): Collection
    {
        $grossSales = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereNotIn('orders.status', ['cancelled', 'refunded'])
            ->where(function ($query) {
                $query->whereNotNull('orders.paid_at')
                    ->orWhereIn('orders.status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
            })
            ->groupBy('products.partner_id')
            ->selectRaw('products.partner_id, SUM(order_items.subtotal) as gross_sales')
            ->pluck('gross_sales', 'partner_id');

        $pendingWithdrawals = Payout::whereIn('status', ['pending', 'approved'])
            ->groupBy('partner_id')
            ->selectRaw('partner_id, SUM(net_amount) as total')
            ->pluck('total', 'partner_id');

        $paidWithdrawals = Payout::whereIn('status', ['paid', 'completed'])
            ->groupBy('partner_id')
            ->selectRaw('partner_id, SUM(net_amount) as total')
            ->pluck('total', 'partner_id');

        return Partner::with('user')
            ->orderBy('store_name')
            ->get()
            ->map(function (Partner $partner) use ($grossSales, $pendingWithdrawals, $paidWithdrawals) {
                $gross = (float) ($grossSales[$partner->id] ?? 0);
                $commission = round($gross * self::COMMISSION_RATE, 2);
                $netRevenue = round($gross - $commission, 2);
                $pending = (float) ($pendingWithdrawals[$partner->id] ?? 0);
                $paid = (float) ($paidWithdrawals[$partner->id] ?? 0);

                return [
                    'partner' => $partner,
                    'grossSales' => $gross,
                    'commission' => $commission,
                    'netRevenue' => $netRevenue,
                    'pendingWithdrawal' => $pending,
                    'paidWithdrawal' => $paid,
                    'adminHeldBalance' => max(0, round($netRevenue - $pending - $paid, 2)),
                ];
            });
    }
}
