<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Partner\PartnerAnalyticsController;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    private const COMMISSION_RATE = 0.05;

    public function index(Request $request)
    {
        $query = Order::with(['items', 'user']);

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $orders = $query->orderByDesc('created_at')->paginate(20)->withQueryString();
        $orders->getCollection()->transform(function (Order $order) {
            $order->computed_admin_commission = $this->commissionForOrder($order);
            return $order;
        });

        // Summary stats (unfiltered by pagination, but filtered by date/status)
        $summaryQuery = Order::query();
        if ($request->filled('date_from')) {
            $summaryQuery->whereDate('created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $summaryQuery->whereDate('created_at', '<=', $request->input('date_to'));
        }
        if ($request->filled('status')) {
            $summaryQuery->where('status', $request->input('status'));
        }

        $totalOrders = (clone $summaryQuery)->count();
        $grossRevenue = (clone $summaryQuery)->whereNotIn('status', ['cancelled', 'refunded'])->sum('total_amount');
        $totalCommission = $this->commissionForQuery(clone $summaryQuery);
        $pendingCommission = $this->commissionForQuery(
            Order::query()->where('commission_requested', false)
        );

        $insights = PartnerAnalyticsController::buildSalesInsights(
            null,
            $request->input('date_from'),
            $request->input('date_to')
        );

        return view('admin.sales_report.index', [
            'orders'             => $orders,
            'totalOrders'        => $totalOrders,
            'grossRevenue'       => $grossRevenue,
            'totalCommission'    => $totalCommission,
            'pendingCommission'  => $pendingCommission,
            'salesByCategory'    => $insights['salesByCategory'],
            'topProductsByQty'   => $insights['topProductsByQty'],
            'topProductsByValue' => $insights['topProductsByValue'],
            'dailyTrend'         => $insights['dailyTrend'],
            'topCustomers'       => $insights['topCustomers'],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $typeLabels = config('catalog.product_types', []);

        $itemsQuery = OrderItem::with(['order.user', 'product.partner'])
            ->whereHas('order', function (Builder $q) use ($request) {
                if ($request->filled('date_from')) {
                    $q->whereDate('created_at', '>=', $request->input('date_from'));
                }
                if ($request->filled('date_to')) {
                    $q->whereDate('created_at', '<=', $request->input('date_to'));
                }
                if ($request->filled('status')) {
                    $q->where('status', $request->input('status'));
                } else {
                    PartnerAnalyticsController::applyPaidOrderFilter($q);
                }
            })
            ->latest();

        $items = $itemsQuery->get();
        $filename = 'laporan-penjualan-thrifthub-' . now()->format('Ymd') . '.csv';

        return response()->streamDownload(function () use ($items, $typeLabels) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Tanggal', 'No. Pesanan', 'Toko Mitra', 'Nama Pelanggan', 'Produk',
                'Kategori', 'Jumlah', 'Harga Satuan', 'Total', 'Status',
            ]);

            foreach ($items as $item) {
                $catKey = (string) ($item->product?->product_type ?? 'lainnya');
                $catLabel = $typeLabels[$catKey]['label'] ?? ucfirst($catKey);
                fputcsv($out, [
                    optional($item->order?->created_at)->format('Y-m-d H:i') ?? '',
                    $item->order?->order_number ?? '',
                    $item->product?->partner?->store_name ?? 'ThriftHub',
                    $item->order?->user?->name ?? $item->order?->recipient ?? 'Pembeli',
                    $item->product_name,
                    $catLabel,
                    (int) $item->quantity,
                    (int) $item->product_price,
                    (int) $item->subtotal,
                    $item->order?->status ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function pdf(Order $order)
    {
        $order->load(['items', 'user']);
        $order->computed_admin_commission = $this->commissionForOrder($order);

        // If barryvdh/laravel-dompdf is installed, return PDF
        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.sales_report.receipt', compact('order'));
            return $pdf->download('struk-' . $order->order_number . '.pdf');
        }

        // Fallback: printable HTML view (use browser Print → Save as PDF)
        return view('admin.sales_report.receipt', compact('order'));
    }

    private function commissionForQuery(Builder $query): float
    {
        $sales = $query->whereNotIn('status', ['cancelled', 'refunded'])
            ->where(function (Builder $inner) {
                $inner->whereNotNull('paid_at')
                    ->orWhereIn('status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
            })->sum('total_amount');

        return round($sales * self::COMMISSION_RATE, 2);
    }

    private function commissionForOrder(Order $order): float
    {
        if (in_array($order->status, ['cancelled', 'refunded'], true)) {
            return 0;
        }

        $isCompletedSale = $order->paid_at || in_array($order->status, ['paid', 'processed', 'shipped', 'delivered', 'completed'], true);

        if (! $isCompletedSale) {
            return 0;
        }

        return round(((float) $order->total_amount) * self::COMMISSION_RATE, 2);
    }
}
