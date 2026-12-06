<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Partner;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PartnerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $partnerId = auth('partner')->user()->partner->id;
        $status = (string) $request->get('status', 'all');
        $search = trim((string) $request->get('q', ''));

        $orders = Order::whereHas('items.product', fn($q) => $q->where('partner_id', $partnerId))
            ->when($status !== 'all', fn($q) => $q->where('status', $status))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($inner) use ($like) {
                    $inner->where('order_number', 'like', $like)
                        ->orWhere('recipient', 'like', $like)
                        ->orWhere('tracking_number', 'like', $like)
                        ->orWhereHas('user', fn($uq) => $uq->where('name', 'like', $like)->orWhere('email', 'like', $like));
                });
            })
            ->with(['items' => fn($q) => $q->whereHas('product', fn($pq) => $pq->where('partner_id', $partnerId)), 'items.product', 'user'])
            ->latest()
            ->paginate(20)->withQueryString();

        return view('partner.orders.index', [
            'orders'       => $orders,
            'activeStatus' => $status,
            'search'       => $search,
        ]);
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

        // Require tracking number when shipping via Ekspedisi
        $trackingNumber = null;
        if ($order->status === 'processed') {
            $rules = $order->courier_type === 'ekspedisi'
                ? ['tracking_number' => ['required', 'string', 'min:4', 'max:100']]
                : ['tracking_number' => ['nullable', 'string', 'max:100']];
            $validated = $request->validate($rules);
            $trackingNumber = trim((string) ($validated['tracking_number'] ?? '')) ?: null;
        }

        $next = DB::transaction(function () use ($order, $partnerId, $validTransitions, $trackingNumber) {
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
            } elseif ($nextStatus === 'shipped') {
                $data['shipped_at'] = now();
                if ($trackingNumber !== null) {
                    $data['tracking_number'] = $trackingNumber;
                }
            } elseif ($nextStatus === 'delivered') {
                $data['delivered_at'] = now();
            }

            $lockedOrder->update($data);

            return $nextStatus;
        });

        if (!$next) {
            return back()->with('error', 'Status pesanan tidak dapat diubah lagi.');
        }

        // Notify buyer on key status transitions
        $order->refresh();
        if ($order->user) {
            $buyerMsg = match ($next) {
                'paid'      => "Pembayaran pesanan #{$order->order_number} telah dikonfirmasi penjual.",
                'processed' => "Pesanan #{$order->order_number} sedang dikemas oleh penjual.",
                'shipped'   => "Pesanan #{$order->order_number} telah dikirim" . ($order->tracking_number ? " (Resi: {$order->tracking_number})." : '.'),
                'delivered' => "Pesanan #{$order->order_number} telah selesai diterima.",
                default     => null,
            };
            if ($buyerMsg) {
                $order->user->notify(new GenericNotification($buyerMsg, '📦', route('orders.show', $order)));
            }
        }

        if (in_array($next, ['paid', 'shipped'], true)) {
            \App\Services\TransactionalMailService::sendOrderStatus($order, $next);
        }

        $statusLabels = [
            'paid'      => 'Pembayaran dikonfirmasi',
            'processed' => 'Pesanan diproses',
            'shipped'   => 'Pesanan dikirim' . ($order->tracking_number ? " (Resi: {$order->tracking_number})" : ''),
            'delivered' => 'Pesanan selesai',
        ];

        return back()->with('success', $statusLabels[$next] ?? 'Status diperbarui');
    }

    /**
     * Partner cancels a pending order and atomically restores stock.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $partnerId = auth('partner')->user()->partner->id;

        abort_if(!$order->items()->whereHas('product', fn($q) => $q->where('partner_id', $partnerId))->exists(), 403);

        $data = $request->validate([
            'cancel_reason' => ['nullable', 'string', 'max:300'],
        ]);

        $cancelled = DB::transaction(function () use ($order, $data) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                return false;
            }

            $locked->restoreStock();
            $locked->update([
                'status'        => 'cancelled',
                'cancelled_at'  => now(),
                'cancel_reason' => trim((string) ($data['cancel_reason'] ?? '')) ?: 'Dibatalkan oleh penjual',
            ]);

            return true;
        });

        if (!$cancelled) {
            return back()->with('error', 'Hanya pesanan berstatus Pending yang dapat dibatalkan oleh mitra.');
        }

        if ($order->user) {
            $order->user->notify(new GenericNotification(
                "Pesanan #{$order->order_number} dibatalkan oleh penjual.",
                '❌',
                route('orders.show', $order)
            ));
        }

        return back()->with('success', 'Pesanan dibatalkan dan stok produk telah dikembalikan.');
    }

    /**
     * Calculate commission once per order item (idempotent — safe against double clicks).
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
