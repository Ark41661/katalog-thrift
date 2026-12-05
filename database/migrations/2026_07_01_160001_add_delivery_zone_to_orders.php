<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('delivery_zone', 20)->default('pusat')->after('shipping_cost');
            $table->boolean('cod_enabled')->default(false)->after('delivery_zone');
            $table->string('courier_type', 20)->default('toko')->after('cod_enabled');
            $table->string('expedition_courier', 50)->nullable()->after('courier_type');
            $table->bigInteger('expedition_cost')->default(0)->after('expedition_courier');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['delivery_zone', 'cod_enabled', 'courier_type', 'expedition_courier', 'expedition_cost']);
        });
    }
};
