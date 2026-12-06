<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'payment_gateway')) {
                $table->string('payment_gateway', 30)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payment_snap_token')) {
                $table->string('payment_snap_token', 255)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payment_redirect_url')) {
                $table->string('payment_redirect_url', 500)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payment_transaction_id')) {
                $table->string('payment_transaction_id', 120)->nullable();
            }
            if (!Schema::hasColumn('orders', 'payment_gateway_status')) {
                $table->string('payment_gateway_status', 40)->nullable();
            }
        });

        Schema::table('partners', function (Blueprint $table) {
            if (!Schema::hasColumn('partners', 'bank_name')) {
                $table->string('bank_name', 100)->nullable();
            }
            if (!Schema::hasColumn('partners', 'bank_account')) {
                $table->string('bank_account', 50)->nullable();
            }
            if (!Schema::hasColumn('partners', 'bank_holder')) {
                $table->string('bank_holder', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        $orderCols = array_filter([
            'payment_gateway',
            'payment_snap_token',
            'payment_redirect_url',
            'payment_transaction_id',
            'payment_gateway_status',
        ], fn($c) => Schema::hasColumn('orders', $c));

        if (!empty($orderCols)) {
            Schema::table('orders', function (Blueprint $table) use ($orderCols) {
                $table->dropColumn($orderCols);
            });
        }

        $partnerCols = array_filter(['bank_name', 'bank_account', 'bank_holder'], fn($c) => Schema::hasColumn('partners', $c));
        if (!empty($partnerCols)) {
            Schema::table('partners', function (Blueprint $table) use ($partnerCols) {
                $table->dropColumn($partnerCols);
            });
        }
    }
};
