<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Partner;
use App\Models\Payout;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\Review;
use App\Models\UgcPhoto;
use App\Models\User;
use App\Models\WebReport;
use App\Http\Controllers\Admin\AdminTreasuryController;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $treasury = AdminTreasuryController::metrics();

        return view('admin.dashboard', [
            'storeName'          => config('catalog.store_name'),
            'totalPartners'      => Partner::where('status', 'approved')->count(),
            'pendingPartners'    => Partner::where('status', 'pending')->count(),
            'totalProducts'      => Product::count(),
            'totalMembers'       => User::where('role', 'member')->count(),
            'totalReviews'       => Review::count(),
            'pendingReports'     => ProductReport::where('status', 'pending')->count(),
            'pendingUgc'         => UgcPhoto::where('status', 'pending')->count(),
            'pendingWebReports'  => WebReport::where('status', 'pending')->count(),
            'recentPartners'     => Partner::with('user')->where('status', 'pending')->latest()->take(5)->get(),
            // Order & Payout stats
            'totalOrders'        => Order::count(),
            'pendingPayouts'     => Payout::whereIn('status', ['pending', 'approved'])->count(),
            'recentOrders'       => Order::with('user')->latest()->take(5)->get(),
            'todaySales'         => $treasury['todaySales'],
            'platformBalance'    => $treasury['platformBalance'],
            'commissionEarned'   => $treasury['platformCommission'],
            'paidWithdrawals'    => $treasury['paidWithdrawals'],
            'recentTransactions' => AdminTreasuryController::completedOrdersQuery()->with('user')->latest()->take(5)->get(),
            'partnerRevenueSummaries' => AdminTreasuryController::partnerSummaries()
                ->sortByDesc('netRevenue')
                ->take(5),
        ]);
    }

    public function orders(Request $request): View
    {
        $status = $request->get('status', 'all');
        $orders = Order::with(['user', 'items.product.partner'])
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->latest()
            ->paginate(30)->withQueryString();

        return view('admin.orders.index', [
            'orders'      => $orders,
            'activeStatus'=> $status,
            'storeName'   => config('catalog.store_name'),
        ]);
    }

    public function analytics(): View
    {
        $topPartners = Partner::where('status', 'approved')
            ->orderBy('total_views', 'desc')
            ->take(10)
            ->get(['store_name', 'store_slug', 'total_views', 'tier', 'follower_count']);

        $topProducts = Product::with('partner')
            ->where('is_active', true)
            ->orderBy('total_views', 'desc')
            ->take(10)
            ->get();

        $tierDistribution = Partner::where('status', 'approved')
            ->selectRaw('tier, count(*) as total')
            ->groupBy('tier')
            ->pluck('total', 'tier');

        $memberTierDistribution = User::where('role', 'member')
            ->selectRaw('tier, count(*) as total')
            ->groupBy('tier')
            ->pluck('total', 'tier');

        // Brand distribution (using brand instead of category)
        $categoryStats = Product::where('is_active', true)
            ->selectRaw('brand, count(*) as count')
            ->groupBy('brand')
            ->orderBy('count', 'desc')
            ->get()
            ->map(function ($item) {
                $total = Product::where('is_active', true)->count();
                $percentage = $total > 0 ? round(($item->count / $total) * 100, 1) : 0;
                return [
                    'label' => $item->brand ?? 'Unknown',
                    'count' => $item->count,
                    'pct' => $percentage,
                ];
            });

        return view('admin.analytics', [
            'storeName'              => config('catalog.store_name'),
            'topPartners'            => $topPartners,
            'topProducts'            => $topProducts,
            'tierDistribution'       => $tierDistribution,
            'memberTierDistribution' => $memberTierDistribution,
            'categoryStats'          => $categoryStats,
            'totalMembers'           => User::where('role', 'member')->count(),
            'totalPartners'          => Partner::where('status', 'approved')->count(),
            'totalProducts'          => Product::where('is_active', true)->count(),
            'totalActiveProducts'    => Product::where('is_active', true)->count(),
            'totalViews'             => Product::sum('total_views'),
            'totalWaClicks'          => Product::sum('total_wa_clicks'),
            'totalWishlist'          => \App\Models\Wishlist::count(),
            'totalSoldProducts'      => Product::where('is_sold', true)->count(),
        ]);
    }
}
