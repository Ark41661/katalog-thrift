<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        $next = DB::transaction(function () use ($order, $partnerId, $validTransitions) {
            $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();
            $current = $lockedOrder->status;
            $nextStatus = $validTransitions[$current] ?? null;

            if (!$nextStatus) {
                return null;
            }

            $data = ['status' => $nextStatus];
            if ($nextStatus === 'paid') {
                $data['paid_at'] = $lockedOrder->paid_at ?? now();
                $this->calculateCommissionIdempotent($lockedOrder, $partnerId);
            }

            $lockedOrder->update($data);

            return $nextStatus;
        });

        if (!$next) {
            return back()->with('error', 'Status pesanan tidak dapat diubah lagi.');
        }

        $statusLabels = [
            'paid'      => 'Pembayaran dikonfirmasi',
            'processed' => 'Pesanan diproses',
            'shipped'   => 'Pesanan dikirim',
            'delivered' => 'Pesanan selesai',
        ];

        return back()->with('success', $statusLabels[$next] ?? 'Status diperbarui');
    }

    /**
     * Calculate commission once per order item (idempotent — safe against double clicks).
     * Note: Stock is now atomically deducted at CheckoutController::store() to prevent overselling.
     */
    private function calculateCommissionIdempotent(Order $order, int $partnerId): void
    {
        $partner = Partner::where('id', $partnerId)->lockForUpdate()->first();
        if (!$partner) {
            return;
        }

        $rate = (float) ($partner->commission_rate ?? 5);
        $addedEarnings = 0.0;

        $order->load('items.product');

        foreach ($order->items as $item) {
            if ($item->product && $item->product->partner_id === $partnerId) {
                // Skip if already calculated
                if ((float) $item->partner_earnings > 0 || (float) $item->commission_amount > 0) {
                    continue;
                }

                $commission = round($item->subtotal * ($rate / 100), 2);
                $earnings = round($item->subtotal - $commission, 2);

                $item->update([
                    'commission_amount' => $commission,
                    'partner_earnings'  => $earnings,
                ]);

                $addedEarnings += $earnings;
            }
        }

        if ($addedEarnings > 0) {
            $partner->increment('total_earnings', $addedEarnings);
        }
    }
}
