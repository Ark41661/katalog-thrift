<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'payment_proof_path')) {
                $table->string('payment_proof_path')->nullable();
            }
            if (!Schema::hasColumn('orders', 'payment_proof_uploaded_at')) {
                $table->timestamp('payment_proof_uploaded_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'tracking_number')) {
                $table->string('tracking_number', 100)->nullable();
            }
            if (!Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'delivered_at')) {
                $table->timestamp('delivered_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'cancel_reason')) {
                $table->string('cancel_reason', 300)->nullable();
            }
        });
    }

    public function down(): void
    {
        $cols = array_filter([
            'payment_proof_path',
            'payment_proof_uploaded_at',
            'tracking_number',
            'shipped_at',
            'delivered_at',
            'cancelled_at',
            'cancel_reason',
        ], fn($c) => Schema::hasColumn('orders', $c));

        if (!empty($cols)) {
            Schema::table('orders', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
