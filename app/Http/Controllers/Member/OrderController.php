<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderDispute;
use App\Notifications\GenericNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(): View
    {
        $orders = Order::with('items')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(10)->withQueryString();

        return view('member.orders', [
            'orders'    => $orders,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function show(Order $order): View
    {
        abort_if($order->user_id !== auth()->id(), 403);

        $order->load(['items.product.partner', 'dispute']);

        return view('member.order-detail', [
            'order'     => $order,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    /**
     * Buyer uploads bank transfer payment proof (jpg/png/webp/pdf, max 4 MB — no SVG).
     */
    public function uploadPaymentProof(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if ($order->status !== 'pending' || $order->payment_method === 'cod') {
            return back()->with('error', 'Bukti transfer hanya dapat diunggah untuk pesanan Transfer Bank yang menunggu pembayaran.');
        }

        $data = $request->validate([
            'payment_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $newPath = $data['payment_proof']->store('payment-proofs', 'public');

        if ($order->payment_proof_path && Storage::disk('public')->exists($order->payment_proof_path)) {
            Storage::disk('public')->delete($order->payment_proof_path);
        }

        $order->update([
            'payment_proof_path'        => $newPath,
            'payment_proof_uploaded_at' => now(),
        ]);

        // Notify involved partner(s)
        $order->load('items.product.partner.user');
        $notifiedUserIds = [];
        foreach ($order->items as $item) {
            $partnerUser = $item->product?->partner?->user;
            if ($partnerUser && !in_array($partnerUser->id, $notifiedUserIds, true)) {
                $notifiedUserIds[] = $partnerUser->id;
                $partnerUser->notify(new GenericNotification(
                    "Pembeli mengunggah bukti transfer untuk pesanan #{$order->order_number}.",
                    '💳',
                    route('partner.orders.show', $order)
                ));
            }
        }

        \App\Services\TransactionalMailService::sendOrderStatus($order, 'proof_uploaded');

        return back()->with('success', 'Bukti transfer berhasil diunggah! Penjual akan segera memverifikasi pembayaranmu.');
    }

    /**
     * Buyer cancels a pending order and atomically restores product/variant stock.
     */
    public function cancel(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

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
                'cancel_reason' => trim((string) ($data['cancel_reason'] ?? '')) ?: 'Dibatalkan oleh pembeli',
            ]);

            return true;
        });

        if (!$cancelled) {
            return back()->with('error', 'Pesanan yang sudah dibayar atau diproses tidak dapat dibatalkan.');
        }

        return back()->with('success', 'Pesanan berhasil dibatalkan dan stok produk telah dikembalikan.');
    }

    /**
     * Buyer confirms receipt of a shipped order (shipped -> delivered).
     */
    public function confirmReceived(Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        $confirmed = DB::transaction(function () use ($order) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'shipped') {
                return false;
            }

            $locked->update([
                'status'       => 'delivered',
                'delivered_at' => now(),
            ]);

            return true;
        });

        if (!$confirmed) {
            return back()->with('error', 'Konfirmasi penerimaan hanya tersedia saat pesanan berstatus Dikirim.');
        }

        return back()->with('success', 'Terima kasih! Pesanan telah ditandai selesai diterima.');
    }

    /**
     * Buyer submits a dispute / return request on a shipped or delivered order.
     */
    public function storeDispute(Request $request, Order $order): RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if (!in_array($order->status, ['shipped', 'delivered'], true)) {
            return back()->with('error', 'Komplain hanya dapat diajukan untuk pesanan yang sudah dikirim atau diterima.');
        }

        if ($order->dispute()->exists()) {
            return back()->with('error', 'Komplain untuk pesanan ini sudah pernah diajukan.');
        }

        $data = $request->validate([
            'reason'      => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:1500'],
            'evidence'    => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);

        $evidencePath = $request->hasFile('evidence')
            ? $request->file('evidence')->store('disputes', 'public')
            : null;

        OrderDispute::create([
            'order_id'      => $order->id,
            'user_id'       => auth()->id(),
            'reason'        => $data['reason'],
            'description'   => $data['description'],
            'evidence_path' => $evidencePath,
            'status'        => 'open',
        ]);

        // Notify involved partner(s)
        $order->load('items.product.partner.user');
        foreach ($order->items as $item) {
            $item->product?->partner?->user?->notify(new GenericNotification(
                "Pembeli mengajukan komplain untuk pesanan #{$order->order_number} ({$data['reason']}).",
                '⚠️',
                route('partner.orders.show', $order)
            ));
        }

        return back()->with('success', 'Komplain/retur berhasil dikirim dan sedang ditinjau oleh Admin.');
    }
}
