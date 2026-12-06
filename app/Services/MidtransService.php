<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Partner;
use App\Notifications\GenericNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public static function isConfigured(): bool
    {
        return (bool) config('services.midtrans.enabled', false)
            && !empty(config('services.midtrans.server_key'))
            && !empty(config('services.midtrans.client_key'));
    }

    public static function snapApiUrl(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public static function snapJsUrl(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * Create (or return cached) Midtrans Snap transaction token & redirect URL for an order.
     */
    public static function createSnapTransaction(Order $order): ?array
    {
        if (!self::isConfigured()) {
            return null;
        }

        if ($order->payment_snap_token && $order->payment_redirect_url && $order->status === 'pending') {
            return [
                'token'        => $order->payment_snap_token,
                'redirect_url' => $order->payment_redirect_url,
            ];
        }

        $order->loadMissing('items', 'user');

        $itemDetails = [];
        foreach ($order->items as $item) {
            $itemDetails[] = [
                'id'       => (string) ($item->product_id ?? $item->id),
                'price'    => (int) $item->product_price,
                'quantity' => (int) $item->quantity,
                'name'     => mb_substr((string) $item->product_name, 0, 50),
            ];
        }

        $shipFee = (int) ($order->shipping_cost + $order->expedition_cost);
        if ($shipFee > 0) {
            $itemDetails[] = [
                'id'       => 'SHIPPING',
                'price'    => $shipFee,
                'quantity' => 1,
                'name'     => 'Ongkos Kirim',
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id'     => $order->order_number,
                'gross_amount' => (int) $order->total_amount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $order->recipient,
                'email'      => $order->user?->email ?? 'pembeli@thrifthub.id',
                'phone'      => $order->phone,
                'shipping_address' => [
                    'first_name'  => $order->recipient,
                    'phone'       => $order->phone,
                    'address'     => $order->address,
                    'city'        => $order->city,
                    'postal_code' => $order->postal_code,
                    'country_code'=> 'IDN',
                ],
            ],
            'callbacks' => [
                'finish' => route('orders.show', $order),
            ],
        ];

        try {
            $response = Http::timeout(8)
                ->withBasicAuth((string) config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->post(self::snapApiUrl(), $payload);

            if ($response->failed()) {
                Log::warning('Midtrans Snap creation failed', [
                    'order'  => $order->order_number,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return null;
            }

            $token = $response->json('token');
            $redirectUrl = $response->json('redirect_url');

            if (!$token) {
                return null;
            }

            $order->update([
                'payment_gateway'        => 'midtrans',
                'payment_snap_token'     => $token,
                'payment_redirect_url'   => $redirectUrl,
                'payment_gateway_status' => 'pending',
            ]);

            return [
                'token'        => $token,
                'redirect_url' => $redirectUrl,
            ];
        } catch (\Throwable $e) {
            Log::warning('Midtrans Snap exception', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Verify Midtrans SHA-512 webhook signature using constant-time comparison.
     */
    public static function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('services.midtrans.server_key', '');
        if ($serverKey === '') {
            return false;
        }

        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return false;
        }

        $expected = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        return hash_equals($expected, $signatureKey);
    }

    /**
     * Handle verified Midtrans webhook notification atomically.
     */
    public static function handleNotification(array $payload): array
    {
        if (!self::verifySignature($payload)) {
            return ['ok' => false, 'status' => 403, 'message' => 'Invalid signature'];
        }

        $orderNumber = (string) ($payload['order_id'] ?? '');
        $txStatus = strtolower((string) ($payload['transaction_status'] ?? ''));
        $fraudStatus = strtolower((string) ($payload['fraud_status'] ?? 'accept'));
        $txId = (string) ($payload['transaction_id'] ?? '');

        $result = DB::transaction(function () use ($orderNumber, $txStatus, $fraudStatus, $txId) {
            $order = Order::where('order_number', $orderNumber)->lockForUpdate()->first();
            if (!$order) {
                return ['ok' => false, 'status' => 404, 'message' => 'Order not found'];
            }

            $updates = [
                'payment_gateway'        => 'midtrans',
                'payment_transaction_id' => $txId ?: $order->payment_transaction_id,
                'payment_gateway_status' => $txStatus,
            ];

            $event = null;

            if ($txStatus === 'settlement' || ($txStatus === 'capture' && $fraudStatus === 'accept')) {
                if ($order->status === 'pending') {
                    $updates['status'] = 'paid';
                    $updates['paid_at'] = $order->paid_at ?? now();
                    self::creditPartnerCommissionsIdempotent($order);
                    $event = 'paid';
                }
            } elseif (in_array($txStatus, ['cancel', 'deny', 'expire'], true)) {
                if ($order->status === 'pending') {
                    $order->restoreStock();
                    $updates['status'] = 'cancelled';
                    $updates['cancelled_at'] = now();
                    $updates['cancel_reason'] = "Pembayaran Midtrans {$txStatus}.";
                    $event = 'cancelled';
                }
            }

            $order->update($updates);

            return [
                'ok'      => true,
                'status'  => 200,
                'message' => 'OK',
                'order'   => $order->fresh(['user', 'items.product.partner.user']),
                'event'   => $event,
            ];
        });

        if (!empty($result['order']) && !empty($result['event'])) {
            /** @var Order $order */
            $order = $result['order'];
            if ($result['event'] === 'paid') {
                if ($order->user) {
                    $order->user->notify(new GenericNotification(
                        "Pembayaran otomatis pesanan #{$order->order_number} berhasil dikonfirmasi!",
                        '✅',
                        route('orders.show', $order)
                    ));
                }
                TransactionalMailService::sendOrderStatus($order, 'paid');
            } elseif ($result['event'] === 'cancelled') {
                if ($order->user) {
                    $order->user->notify(new GenericNotification(
                        "Pesanan #{$order->order_number} dibatalkan ({$order->cancel_reason}).",
                        '❌',
                        route('orders.show', $order)
                    ));
                }
                TransactionalMailService::sendOrderStatus($order, 'cancelled');
            }
        }

        return $result;
    }

    private static function creditPartnerCommissionsIdempotent(Order $order): void
    {
        $order->load('items.product.partner');
        $addedByPartner = [];

        foreach ($order->items as $item) {
            $partner = $item->product?->partner;
            if (!$partner) {
                continue;
            }
            if ((float) $item->partner_earnings > 0 || (float) $item->commission_amount > 0) {
                continue;
            }
            $rate = (float) ($partner->commission_rate ?? 5);
            $commission = round($item->subtotal * ($rate / 100), 2);
            $earnings = round($item->subtotal - $commission, 2);

            $item->update([
                'commission_amount' => $commission,
                'partner_earnings'  => $earnings,
            ]);

            $addedByPartner[$partner->id] = ($addedByPartner[$partner->id] ?? 0) + $earnings;
        }

        foreach ($addedByPartner as $partnerId => $added) {
            Partner::where('id', $partnerId)->increment('total_earnings', $added);
        }
    }
}
