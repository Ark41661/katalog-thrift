<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_method')->default('motor')->after('notes');
            $table->integer('distance_km')->default(0)->after('shipping_method');
            $table->bigInteger('shipping_cost')->default(0)->after('distance_km');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_method', 'distance_km', 'shipping_cost']);
        });
    }
};
