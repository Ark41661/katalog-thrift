<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Notifications\GenericNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire-pending {--hours=24 : Batas waktu pending tanpa bukti transfer (jam)}';

    protected $description = 'Membatalkan otomatis pesanan Transfer Bank yang belum mengunggah bukti pembayaran melewati batas waktu dan mengembalikan stok produk.';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $cutoff = now()->subHours($hours);

        $candidateIds = Order::where('status', 'pending')
            ->where('payment_method', '!=', 'cod')
            ->whereNull('payment_proof_path')
            ->where('created_at', '<=', $cutoff)
            ->pluck('id');

        $cancelledCount = 0;

        foreach ($candidateIds as $orderId) {
            $cancelledOrder = DB::transaction(function () use ($orderId, $hours) {
                $locked = Order::where('id', $orderId)->lockForUpdate()->first();
                if (
                    !$locked
                    || $locked->status !== 'pending'
                    || $locked->payment_method === 'cod'
                    || !empty($locked->payment_proof_path)
                ) {
                    return null;
                }

                $locked->restoreStock();
                $locked->update([
                    'status'        => 'cancelled',
                    'cancelled_at'  => now(),
                    'cancel_reason' => "Otomatis dibatalkan karena melewati batas waktu pembayaran ({$hours} jam).",
                ]);

                return $locked->load('user');
            });

            if ($cancelledOrder) {
                $cancelledCount++;
                if ($cancelledOrder->user) {
                    $cancelledOrder->user->notify(new GenericNotification(
                        "Pesanan #{$cancelledOrder->order_number} otomatis dibatalkan karena melewati batas waktu pembayaran ({$hours} jam).",
                        '⏰',
                        route('orders.show', $cancelledOrder)
                    ));
                }
            }
        }

        $this->info("Selesai: {$cancelledCount} pesanan kedaluwarsa dibatalkan dan stok dikembalikan.");

        return self::SUCCESS;
    }
}
