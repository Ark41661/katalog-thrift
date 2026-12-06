<?php

namespace App\Mail;

use App\Models\Payout;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayoutStatusMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payout $payout,
        public string $event,
    ) {}

    public function envelope(): Envelope
    {
        $store = config('catalog.store_name', 'Katalog Thrift');
        $num = $this->payout->payout_number;

        $subject = match ($this->event) {
            'approved' => "[{$store}] Pencairan Dana {$num} Disetujui",
            'rejected' => "[{$store}] Pencairan Dana {$num} Ditolak",
            'paid'     => "[{$store}] Pencairan Dana {$num} Telah Ditransfer",
            default    => "[{$store}] Pembaruan Pencairan Dana {$num}",
        };

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payout-status',
            with: [
                'payout'    => $this->payout->loadMissing('partner'),
                'event'     => $this->event,
                'storeName' => config('catalog.store_name', 'Katalog Thrift'),
                'detailUrl' => route('partner.payouts.show', $this->payout),
            ],
        );
    }
}
