<?php

namespace App\Services;

use App\Mail\OrderStatusMail;
use App\Mail\PayoutStatusMail;
use App\Models\Order;
use App\Models\Payout;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class TransactionalMailService
{
    public static function sendOrderStatus(Order $order, string $event): void
    {
        try {
            $order->loadMissing('user', 'items.product.partner.user');

            // Buyer email on created, paid, shipped, cancelled
            if (in_array($event, ['created', 'paid', 'shipped', 'cancelled'], true) && $order->user?->email) {
                Mail::to($order->user->email)->send(new OrderStatusMail($order, $event, 'buyer'));
            }

            // Partner email on created & proof_uploaded
            if (in_array($event, ['created', 'proof_uploaded'], true)) {
                $sentEmails = [];
                foreach ($order->items as $item) {
                    $email = $item->product?->partner?->user?->email;
                    if ($email && !in_array($email, $sentEmails, true)) {
                        $sentEmails[] = $email;
                        Mail::to($email)->send(new OrderStatusMail($order, $event, 'partner'));
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Transactional order email failed', [
                'order' => $order->order_number,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public static function sendPayoutStatus(Payout $payout, string $event): void
    {
        try {
            $payout->loadMissing('partner.user');
            $email = $payout->partner?->user?->email;
            if ($email) {
                Mail::to($email)->send(new PayoutStatusMail($payout, $event));
            }
        } catch (\Throwable $e) {
            Log::warning('Transactional payout email failed', [
                'payout' => $payout->payout_number,
                'event'  => $event,
                'error'  => $e->getMessage(),
            ]);
        }
    }
}
