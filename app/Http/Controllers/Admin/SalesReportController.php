<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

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
        $grossRevenue = (clone $summaryQuery)->sum('total_amount');
        $totalCommission = $this->commissionForQuery(clone $summaryQuery);
        $pendingCommission = $this->commissionForQuery(
            Order::query()->where('commission_requested', false)
        );

        return view('admin.sales_report.index', compact(
            'orders', 'totalOrders', 'grossRevenue', 'totalCommission', 'pendingCommission'
        ));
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
        $sales = $query->where(function (Builder $inner) {
            $inner->whereNotNull('paid_at')
                ->orWhereIn('status', ['paid', 'processed', 'shipped', 'delivered', 'completed']);
        })->sum('total_amount');

        return round($sales * self::COMMISSION_RATE, 2);
    }

    private function commissionForOrder(Order $order): float
    {
        $isCompletedSale = $order->paid_at || in_array($order->status, ['paid', 'processed', 'shipped', 'delivered', 'completed'], true);

        if (! $isCompletedSale) {
            return 0;
        }

        return round(((float) $order->total_amount) * self::COMMISSION_RATE, 2);
    }
}
