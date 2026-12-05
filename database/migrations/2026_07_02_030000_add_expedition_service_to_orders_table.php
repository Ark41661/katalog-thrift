<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('orders', 'expedition_service')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('expedition_service', 50)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('orders', 'expedition_service')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('expedition_service');
            });
        }
    }
};
