<?php
namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartnerAnalyticsController extends Controller
{
    public const PAID_STATUSES = ['paid', 'processed', 'shipped', 'delivered', 'completed'];

    private function partner()
    {
        return auth('partner')->user()->partner;
    }

    public static function applyPaidOrderFilter(Builder $query): void
    {
        $query->whereNotIn('status', ['cancelled', 'refunded'])
            ->where(function (Builder $inner) {
                $inner->whereNotNull('paid_at')
                    ->orWhereIn('status', self::PAID_STATUSES);
            });
    }

    /**
     * Build the 5 core management transaction insights (Minggu 3 Digital Kreatif):
     * 1) Total Penjualan per Kategori
     * 2) Top 5 Produk Terlaris (Jumlah Unit)
     * 3) Top 5 Produk Nilai Penjualan Tertinggi
     * 4) Tren Penjualan Harian
     * 5) Top 5 Pelanggan Paling Aktif
     */
    public static function buildSalesInsights(?int $partnerId = null, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $typeLabels = config('catalog.product_types', []);

        $baseItems = function () use ($partnerId, $dateFrom, $dateTo) {
            $q = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                ->whereNotIn('orders.status', ['cancelled', 'refunded'])
                ->where(function ($inner) {
                    $inner->whereNotNull('orders.paid_at')
                        ->orWhereIn('orders.status', self::PAID_STATUSES);
                });

            if ($partnerId !== null) {
                $q->where('products.partner_id', $partnerId);
            }
            if ($dateFrom) {
                $q->whereDate('orders.created_at', '>=', $dateFrom);
            }
            if ($dateTo) {
                $q->whereDate('orders.created_at', '<=', $dateTo);
            }

            return $q;
        };

        // 1. Total Penjualan per Kategori
        $salesByCategory = $baseItems()
            ->selectRaw("COALESCE(products.product_type, 'lainnya') as category_key, SUM(order_items.quantity) as total_qty, SUM(order_items.subtotal) as total_sales")
            ->groupByRaw("COALESCE(products.product_type, 'lainnya')")
            ->orderByDesc('total_sales')
            ->get()
            ->map(fn($row) => [
                'key'         => (string) $row->category_key,
                'label'       => $typeLabels[$row->category_key]['label'] ?? ucfirst((string) $row->category_key),
                'total_qty'   => (int) $row->total_qty,
                'total_sales' => (float) $row->total_sales,
            ])
            ->values();

        // 2. Top 5 Produk Terlaris Berdasarkan Jumlah Unit
        $topProductsByQty = $baseItems()
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as total_qty, SUM(order_items.subtotal) as total_sales')
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'name'        => (string) $row->product_name,
                'total_qty'   => (int) $row->total_qty,
                'total_sales' => (float) $row->total_sales,
            ])
            ->values();

        // 3. Top 5 Produk dengan Nilai Penjualan Tertinggi
        $topProductsByValue = $baseItems()
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as total_qty, SUM(order_items.subtotal) as total_sales')
            ->groupBy('order_items.product_name')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'name'        => (string) $row->product_name,
                'total_qty'   => (int) $row->total_qty,
                'total_sales' => (float) $row->total_sales,
            ])
            ->values();

        // 4. Tren Penjualan Harian
        $dailyTrend = $baseItems()
            ->selectRaw('DATE(orders.created_at) as sale_date, COUNT(DISTINCT orders.id) as total_orders, SUM(order_items.subtotal) as total_sales')
            ->groupByRaw('DATE(orders.created_at)')
            ->orderBy('sale_date')
            ->limit(30)
            ->get()
            ->map(fn($row) => [
                'date'         => (string) $row->sale_date,
                'total_orders' => (int) $row->total_orders,
                'total_sales'  => (float) $row->total_sales,
            ])
            ->values();

        // 5. Pelanggan Paling Aktif
        $topCustomers = $baseItems()
            ->leftJoin('users', 'users.id', '=', 'orders.user_id')
            ->selectRaw("orders.user_id, COALESCE(users.name, orders.recipient, 'Pembeli') as customer_name, COALESCE(users.email, '-') as customer_email, COUNT(DISTINCT orders.id) as total_transactions, SUM(order_items.subtotal) as total_spent")
            ->groupByRaw("orders.user_id, COALESCE(users.name, orders.recipient, 'Pembeli'), COALESCE(users.email, '-')")
            ->orderByDesc('total_transactions')
            ->orderByDesc('total_spent')
            ->limit(5)
            ->get()
            ->map(fn($row) => [
                'name'         => (string) $row->customer_name,
                'email'        => (string) $row->customer_email,
                'transactions' => (int) $row->total_transactions,
                'total_spent'  => (float) $row->total_spent,
            ])
            ->values();

        return [
            'salesByCategory'    => $salesByCategory,
            'topProductsByQty'   => $topProductsByQty,
            'topProductsByValue' => $topProductsByValue,
            'dailyTrend'         => $dailyTrend,
            'topCustomers'       => $topCustomers,
        ];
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

        // ─── CONVERSION ANALYTICS (Consistent paid order filter — excludes cancelled & refunded) ───
        $paidFilter = fn(Builder $q) => self::applyPaidOrderFilter($q);

        $totalOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->where($paidFilter)
            ->count();

        $completedOrders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereIn('status', ['delivered', 'completed'])
            ->count();

        $grossSales = (float) OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidFilter)
            ->sum('subtotal');

        $netEarnings = (float) OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidFilter)
            ->sum('partner_earnings');

        $totalCommission = (float) OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidFilter)
            ->sum('commission_amount');

        // Conversion rates
        $viewToWaRate = $totalViews > 0 ? round(($totalWaClicks / $totalViews) * 100, 2) : 0;
        $waToOrderRate = $totalWaClicks > 0 ? round(($totalOrders / $totalWaClicks) * 100, 2) : 0;
        $viewToOrderRate = $totalViews > 0 ? round(($totalOrders / $totalViews) * 100, 2) : 0;

        // Monthly sales trend (last 6 months, compatible with MySQL/TiDB & SQLite)
        $driver = DB::connection()->getDriverName();
        $monthExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $monthlySales = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', $paidFilter)
            ->whereBetween('created_at', [now()->subMonths(6)->startOfMonth(), now()->endOfMonth()])
            ->selectRaw("{$monthExpr} as month, SUM(subtotal) as sales, SUM(partner_earnings) as earnings, COUNT(DISTINCT order_id) as orders")
            ->groupByRaw($monthExpr)
            ->orderBy('month')
            ->get();

        // 5 Core Management Insights (Minggu 3 Digital Kreatif)
        $insights = self::buildSalesInsights($partnerId);

        return view('partner.analytics', [
            'partner'            => $partner,
            'totalProducts'      => $products->count(),
            'activeProducts'     => $products->where('is_active', true)->where('is_sold', false)->count(),
            'totalViews'         => $totalViews,
            'totalWaClicks'      => $totalWaClicks,
            'topProducts'        => $topProducts,
            'wishlistCount'      => $wishlistCount,
            'reviewStats'        => $reviewStats,
            'dailyData'          => $dailyData,
            'followerCount'      => $partner->follower_count,
            'avgRating'          => $partner->average_rating,
            'tierBadge'          => $partner->tier_badge,
            'tierName'           => $partner->tier_name,
            'storeName'          => config('catalog.store_name'),
            // Conversion
            'totalOrders'        => $totalOrders,
            'completedOrders'    => $completedOrders,
            'grossSales'         => $grossSales,
            'netEarnings'        => $netEarnings,
            'totalCommission'    => $totalCommission,
            'viewToWaRate'       => $viewToWaRate,
            'waToOrderRate'      => $waToOrderRate,
            'viewToOrderRate'    => $viewToOrderRate,
            'monthlySales'       => $monthlySales,
            'commissionRate'     => $partner->commission_rate,
            // 5 Insights
            'salesByCategory'    => $insights['salesByCategory'],
            'topProductsByQty'   => $insights['topProductsByQty'],
            'topProductsByValue' => $insights['topProductsByValue'],
            'dailyTrend'         => $insights['dailyTrend'],
            'topCustomers'       => $insights['topCustomers'],
        ]);
    }

    /**
     * Export partner's paid transaction items as UTF-8 BOM CSV (Excel/Sheets/Looker Studio ready).
     */
    public function exportCsv(): StreamedResponse
    {
        $partner = $this->partner();
        $typeLabels = config('catalog.product_types', []);

        $items = OrderItem::with(['order.user', 'product'])
            ->whereHas('product', fn($q) => $q->where('partner_id', $partner->id))
            ->whereHas('order', fn(Builder $q) => self::applyPaidOrderFilter($q))
            ->latest()
            ->get();

        $filename = 'laporan-transaksi-' . ($partner->store_slug ?: 'toko') . '-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($items, $typeLabels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for clean Excel import
            fputcsv($out, [
                'Tanggal', 'No. Pesanan', 'Nama Pelanggan', 'Produk', 'Kategori',
                'Jumlah', 'Harga Satuan', 'Total', 'Komisi Platform', 'Pendapatan Bersih', 'Status',
            ]);

            foreach ($items as $item) {
                $catKey = (string) ($item->product?->product_type ?? 'lainnya');
                $catLabel = $typeLabels[$catKey]['label'] ?? ucfirst($catKey);
                fputcsv($out, [
                    optional($item->order?->created_at)->format('Y-m-d H:i') ?? '',
                    $item->order?->order_number ?? '',
                    $item->order?->user?->name ?? $item->order?->recipient ?? 'Pembeli',
                    $item->product_name,
                    $catLabel,
                    (int) $item->quantity,
                    (int) $item->product_price,
                    (int) $item->subtotal,
                    (float) $item->commission_amount,
                    (float) $item->partner_earnings,
                    $item->order?->status ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
