<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payout;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class PartnerDashboardController extends Controller
{
    private const PAID_STATUSES = ['paid', 'processed', 'shipped', 'delivered', 'completed'];

    public function index(): View
    {
        $partner  = auth('partner')->user()->partner;
        $products = $partner->products()->latest()->get();
        $partnerId = $partner->id;

        $pendingOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereIn('status', ['pending', 'paid', 'processed', 'shipped'])
            ->count();

        $paidOrderFilter = function (Builder $q): void {
            $q->whereNotIn('status', ['cancelled', 'refunded'])
                ->where(function (Builder $inner) {
                    $inner->whereNotNull('paid_at')
                        ->orWhereIn('status', self::PAID_STATUSES);
                });
        };

        $totalOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->where($paidOrderFilter)
            ->count();

        $grossSales = (float) OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidOrderFilter)
            ->sum('subtotal');

        $netEarnings = (float) OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidOrderFilter)
            ->sum('partner_earnings');

        $totalViews = $products->sum('total_views');
        $totalWaClicks = $products->sum('total_wa_clicks');

        $weeklySales = (float) OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidOrderFilter)
            ->whereBetween('created_at', [now()->subDays(7)->startOfDay(), now()->endOfDay()])
            ->sum('subtotal');

        $chartData = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidOrderFilter)
            ->whereBetween('created_at', [now()->subDays(30)->startOfDay(), now()->endOfDay()])
            ->selectRaw('DATE(created_at) as date, SUM(subtotal) as sales, SUM(partner_earnings) as earnings')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $recentOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->with(['items' => fn($q) => $q->whereHas('product', fn($pq) => $pq->where('partner_id', $partnerId)), 'user'])
            ->latest()
            ->take(5)
            ->get();

        // Consistent with PartnerPayoutController::availableBalance()
        $reservedPayouts = (float) Payout::where('partner_id', $partnerId)
            ->whereIn('status', ['pending', 'approved', 'paid', 'completed'])
            ->sum('amount');
        $availableBalance = max(0, round($grossSales - $reservedPayouts, 2));

        $lowStockCount = $products->where('is_sold', false)->where('stock', '>', 0)->where('stock', '<=', 3)->count();

        return view('partner.dashboard', [
            'partner'          => $partner,
            'totalProducts'    => $products->count(),
            'activeProducts'   => $products->where('is_active', true)->where('is_sold', false)->count(),
            'soldProducts'     => $products->where('is_sold', true)->count(),
            'lowStockCount'    => $lowStockCount,
            'avgRating'        => $partner->average_rating,
            'reviewCount'      => $partner->review_count,
            'recentProducts'   => $products->take(5),
            'pendingOrders'    => $pendingOrders,
            'totalOrders'      => $totalOrders,
            'grossSales'       => $grossSales,
            'netEarnings'      => $netEarnings,
            'totalViews'       => $totalViews,
            'totalWaClicks'    => $totalWaClicks,
            'weeklySales'      => $weeklySales,
            'chartData'        => $chartData,
            'recentOrders'     => $recentOrders,
            'availableBalance' => max(0, $availableBalance),
            'commissionRate'   => $partner->commission_rate,
        ]);
    }
}
