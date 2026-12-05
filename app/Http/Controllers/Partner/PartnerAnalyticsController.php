<?php
namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\View\View;

class PartnerAnalyticsController extends Controller
{
    private function partner()
    {
        return auth('partner')->user()->partner;
    }

    public function index(): View
    {
        $partner = $this->partner();
        $partner->recalculateTier();
        $partnerId = $partner->id;

        $products = $partner->products()->latest()->get();
        $productIds = $products->pluck('id');

        $totalViews = $products->sum('total_views');
        $totalWaClicks = $products->sum('total_wa_clicks');
        $topProducts = $products->sortByDesc('total_views')->take(5);
        $wishlistCount = Wishlist::whereIn('product_id', $productIds)->count();

        // Review stats
        $reviewStats = Review::whereIn('product_id', $productIds)
            ->selectRaw('rating, count(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        // Daily views breakdown (last 30 days)
        $dailyData = Product::where('partner_id', $partnerId)
            ->selectRaw('DATE(created_at) as date, SUM(total_views) as views, SUM(total_wa_clicks) as wa_clicks')
            ->groupBy('date')
            ->orderBy('date')
            ->take(30)
            ->get();

        // ─── CONVERSION ANALYTICS ──────────────────────────────────────────
        $totalOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->where('status', '!=', 'pending')
            ->count();

        $completedOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->where('status', 'delivered')
            ->count();

        $grossSales = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->sum('subtotal');

        $netEarnings = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->sum('partner_earnings');

        $totalCommission = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->sum('commission_amount');

        // Conversion rates
        $viewToWaRate = $totalViews > 0 ? round(($totalWaClicks / $totalViews) * 100, 2) : 0;
        $waToOrderRate = $totalWaClicks > 0 ? round(($totalOrders / $totalWaClicks) * 100, 2) : 0;
        $viewToOrderRate = $totalViews > 0 ? round(($totalOrders / $totalViews) * 100, 2) : 0;

        // Monthly sales trend (last 6 months, compatible with MySQL/TiDB & SQLite)
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $monthlySales = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->whereBetween('created_at', [now()->subMonths(6)->startOfMonth(), now()->endOfMonth()])
            ->selectRaw("{$monthExpr} as month, SUM(subtotal) as sales, SUM(partner_earnings) as earnings, COUNT(DISTINCT order_id) as orders")
            ->groupByRaw($monthExpr)
            ->orderBy('month')
            ->get();

        return view('partner.analytics', [
            'partner'          => $partner,
            'totalProducts'    => $products->count(),
            'activeProducts'   => $products->where('is_active', true)->where('is_sold', false)->count(),
            'totalViews'       => $totalViews,
            'totalWaClicks'    => $totalWaClicks,
            'topProducts'      => $topProducts,
            'wishlistCount'    => $wishlistCount,
            'reviewStats'      => $reviewStats,
            'dailyData'        => $dailyData,
            'followerCount'    => $partner->follower_count,
            'avgRating'        => $partner->average_rating,
            'tierBadge'        => $partner->tier_badge,
            'tierName'         => $partner->tier_name,
            'storeName'        => config('catalog.store_name'),
            // Conversion
            'totalOrders'      => $totalOrders,
            'completedOrders'  => $completedOrders,
            'grossSales'       => $grossSales,
            'netEarnings'      => $netEarnings,
            'totalCommission'  => $totalCommission,
            'viewToWaRate'     => $viewToWaRate,
            'waToOrderRate'    => $waToOrderRate,
            'viewToOrderRate'  => $viewToOrderRate,
            'monthlySales'     => $monthlySales,
            'commissionRate'   => $partner->commission_rate,
        ]);
    }
}
