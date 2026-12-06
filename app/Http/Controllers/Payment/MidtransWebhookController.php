<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MidtransWebhookController extends Controller
{
    /**
     * Initiate Midtrans Snap payment for a pending Transfer order.
     */
    public function pay(Request $request, Order $order): JsonResponse|RedirectResponse
    {
        abort_if($order->user_id !== auth()->id(), 403);

        if (!MidtransService::isConfigured()) {
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => 'Midtrans belum diaktifkan.'], 503)
                : back()->with('error', 'Pembayaran otomatis belum diaktifkan. Silakan gunakan Transfer Bank manual.');
        }

        if ($order->status !== 'pending' || $order->payment_method === 'cod') {
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => 'Pesanan tidak memerlukan pembayaran online.'], 422)
                : back()->with('error', 'Pesanan ini tidak memerlukan pembayaran online.');
        }

        $snap = MidtransService::createSnapTransaction($order);
        if (!$snap) {
            return $request->wantsJson()
                ? response()->json(['success' => false, 'message' => 'Gagal menghubungi gateway pembayaran.'], 502)
                : back()->with('error', 'Gagal membuat sesi pembayaran Midtrans. Silakan coba lagi atau gunakan Transfer Bank.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success'      => true,
                'snap_token'   => $snap['token'],
                'redirect_url' => $snap['redirect_url'],
            ]);
        }

        return redirect()->away($snap['redirect_url']);
    }

    /**
     * Midtrans server-to-server notification webhook (CSRF-exempt, SHA-512 verified).
     */
    public function handle(Request $request): JsonResponse
    {
        $result = MidtransService::handleNotification($request->all());

        return response()->json([
            'status'  => $result['ok'] ? 'ok' : 'error',
            'message' => $result['message'],
        ], $result['status']);
    }
}
