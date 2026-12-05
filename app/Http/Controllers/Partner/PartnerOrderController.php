<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PartnerOrderController extends Controller
{
    public function index(): View
    {
        $partnerId = auth('partner')->user()->partner->id;

        $orders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->with(['items' => fn($q) => $q->whereHas('product', fn($pq) => $pq->where('partner_id', $partnerId)), 'items.product', 'user'])
            ->latest()
            ->paginate(20)->withQueryString();

        return view('partner.orders.index', ['orders' => $orders]);
    }

    public function show(Order $order): View
    {
        $partnerId = auth('partner')->user()->partner->id;

        abort_if(!$order->items()->whereHas('product', fn($q) => $q->where('partner_id', $partnerId))->exists(), 403);

        $order->load(['items' => fn($q) => $q->whereHas('product', fn($pq) => $pq->where('partner_id', $partnerId)), 'items.product', 'user']);

        return view('partner.orders.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $partnerId = auth('partner')->user()->partner->id;

        abort_if(!$order->items()->whereHas('product', fn($q) => $q->where('partner_id', $partnerId))->exists(), 403);

        $validTransitions = [
            'pending'   => 'paid',
            'paid'      => 'processed',
            'processed' => 'shipped',
            'shipped'   => 'delivered',
        ];

        $current = $order->status;
        $next = $validTransitions[$current] ?? null;

        if (!$next) {
            return back()->with('error', 'Status pesanan tidak dapat diubah lagi.');
        }

        $data = ['status' => $next];
        if ($next === 'paid') {
            $data['paid_at'] = now();
            $this->calculateCommission($order, $partnerId);
            $this->deductStock($order, $partnerId);
        }

        $order->update($data);

        $statusLabels = [
            'paid'      => 'Pembayaran dikonfirmasi',
            'processed' => 'Pesanan diproses',
            'shipped'   => 'Pesanan dikirim',
            'delivered' => 'Pesanan selesai',
        ];

        return back()->with('success', $statusLabels[$next] ?? 'Status diperbarui');
    }

    private function calculateCommission(Order $order, int $partnerId): void
    {
        $partner = \App\Models\Partner::find($partnerId);
        $rate = $partner->commission_rate ?? 5;

        foreach ($order->items as $item) {
            if ($item->product && $item->product->partner_id === $partnerId) {
                $commission = $item->subtotal * ($rate / 100);
                $earnings = $item->subtotal - $commission;
                $item->update([
                    'commission_amount' => round($commission, 2),
                    'partner_earnings'  => round($earnings, 2),
                ]);
            }
        }

        $totalEarnings = $order->items()
            ->whereHas('product', fn($q) => $q->where('partner_id', $partnerId))
            ->sum('partner_earnings');

        $partner->increment('total_earnings', $totalEarnings);
    }

    private function deductStock(Order $order, int $partnerId): void
    {
        foreach ($order->items as $item) {
            if ($item->product && $item->product->partner_id === $partnerId) {
                $product = $item->product;
                if ($product->stock > 0) {
                    $newStock = max(0, $product->stock - $item->quantity);
                    $product->update(['stock' => $newStock]);
                }
            }
        }
    }
}
