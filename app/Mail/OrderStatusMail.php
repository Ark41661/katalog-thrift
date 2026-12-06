<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OrderStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $event,
        public string $recipientRole = 'buyer',
    ) {}

    public function envelope(): Envelope
    {
        $store = config('catalog.store_name', 'Katalog Thrift');
        $inv = $this->order->order_number;

        $subject = match ($this->event) {
            'created'        => $this->recipientRole === 'partner'
                ? "[{$store}] Pesanan Baru Masuk #{$inv}"
                : "[{$store}] Pesanan Dibuat #{$inv}",
            'proof_uploaded' => "[{$store}] Bukti Transfer Diunggah #{$inv}",
            'paid'           => "[{$store}] Pembayaran Dikonfirmasi #{$inv}",
            'shipped'        => "[{$store}] Pesanan Dikirim #{$inv}" . ($this->order->tracking_number ? " (Resi: {$this->order->tracking_number})" : ''),
            'cancelled'      => "[{$store}] Pesanan Dibatalkan #{$inv}",
            default          => "[{$store}] Pembaruan Pesanan #{$inv}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.order-status',
            with: [
                'order'         => $this->order->loadMissing('items'),
                'event'         => $this->event,
                'recipientRole' => $this->recipientRole,
                'storeName'     => config('catalog.store_name', 'Katalog Thrift'),
                'detailUrl'     => $this->recipientRole === 'partner'
                    ? route('partner.orders.show', $this->order)
                    : route('orders.show', $this->order),
            ],
        );
    }
}
