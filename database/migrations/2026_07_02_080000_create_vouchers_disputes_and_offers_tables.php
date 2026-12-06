<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 120);
                $table->string('type', 20)->default('fixed'); // fixed | percent | free_shipping
                $table->unsignedInteger('value')->default(0);
                $table->unsignedInteger('max_discount')->nullable();
                $table->unsignedInteger('min_order')->default(0);
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'voucher_code')) {
                $table->string('voucher_code', 40)->nullable();
            }
            if (!Schema::hasColumn('orders', 'discount_amount')) {
                $table->unsignedBigInteger('discount_amount')->default(0);
            }
        });

        if (!Schema::hasTable('order_disputes')) {
            Schema::create('order_disputes', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('user_id');
                $table->string('reason', 120);
                $table->text('description');
                $table->string('evidence_path')->nullable();
                $table->string('status', 30)->default('open'); // open | resolved_refund | rejected
                $table->text('admin_notes')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('product_offers')) {
            Schema::create('product_offers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('conversation_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('buyer_id');
                $table->unsignedBigInteger('partner_id');
                $table->unsignedBigInteger('original_price');
                $table->unsignedBigInteger('offered_price');
                $table->string('status', 20)->default('pending'); // pending | accepted | rejected | used
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->foreign('conversation_id')->references('id')->on('conversations')->onDelete('cascade');
                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
                $table->foreign('buyer_id')->references('id')->on('users')->onDelete('cascade');
                $table->foreign('partner_id')->references('id')->on('partners')->onDelete('cascade');
                $table->index(['buyer_id', 'product_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_offers');
        Schema::dropIfExists('order_disputes');

        $orderCols = array_filter(['voucher_code', 'discount_amount'], fn($c) => Schema::hasColumn('orders', $c));
        if (!empty($orderCols)) {
            Schema::table('orders', function (Blueprint $table) use ($orderCols) {
                $table->dropColumn($orderCols);
            });
        }

        Schema::dropIfExists('vouchers');
    }
};
