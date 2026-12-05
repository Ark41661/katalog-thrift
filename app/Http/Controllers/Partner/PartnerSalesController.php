<?php
namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerSalesController extends Controller
{
    private const COMMISSION_RATE = 0.05;

    private function partner()
    {
        return auth('partner')->user()->partner;
    }

    public function index(Request $request): View
    {
        $partner = $this->partner();
        $partnerId = $partner->id;

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $items = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with(['order', 'product'])
            ->latest()
            ->paginate(20)->withQueryString();
        $items->getCollection()->transform(function (OrderItem $item) {
            $item->computed_commission_amount = round(((float) $item->subtotal) * self::COMMISSION_RATE, 2);
            $item->computed_partner_earnings = round(((float) $item->subtotal) - $item->computed_commission_amount, 2);
            return $item;
        });

        $summary = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->selectRaw('COUNT(*) as total_items, SUM(subtotal) as gross_sales, SUM(subtotal) * ? as total_commission, SUM(subtotal) * ? as net_earnings', [self::COMMISSION_RATE, 1 - self::COMMISSION_RATE])
            ->first();

        $orderCount = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->where('status', '!=', 'pending')
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->count();

        return view('partner.sales.index', [
            'partner'       => $partner,
            'items'         => $items,
            'summary'       => $summary,
            'orderCount'    => $orderCount,
            'startDate'     => $startDate,
            'endDate'       => $endDate,
            'storeName'     => config('catalog.store_name'),
        ]);
    }

    public function receipt(Request $request, \App\Models\Order $order)
    {
        $partner = $this->partner();
        $order->load(['items.product', 'user']);

        return view('partner.sales.receipt', compact('order', 'partner'));
    }

    public function export(Request $request)
    {
        $partner = $this->partner();
        $partnerId = $partner->id;

        $startDate = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate = $request->get('end_date', now()->format('Y-m-d'));

        $items = OrderItem::whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->whereHas('order', fn($q) => $q->where('status', '!=', 'pending'))
            ->whereBetween('created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->with(['order', 'product'])
            ->latest()
            ->get();

        $headers = ['Content-Type' => 'text/csv; charset=utf-8', 'Content-Disposition' => 'attachment; filename="sales-report-' . $startDate . '-to-' . $endDate . '.csv"'];

        $callback = function () use ($items) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['Order', 'Tanggal', 'Produk', 'Ukuran', 'Qty', 'Subtotal', 'Komisi', 'Pendapatan', 'Status']);

            foreach ($items as $item) {
                $commission = round(((float) $item->subtotal) * self::COMMISSION_RATE, 2);
                fputcsv($file, [
                    $item->order->order_number ?? '',
                    $item->created_at->format('d/m/Y'),
                    $item->product_name,
                    $item->size ?? '',
                    $item->quantity,
                    $item->subtotal,
                    $commission,
                    round(((float) $item->subtotal) - $commission, 2),
                    $item->order->status ?? '',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
