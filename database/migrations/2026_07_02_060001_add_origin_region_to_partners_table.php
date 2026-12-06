<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            if (!Schema::hasColumn('partners', 'origin_province')) {
                $table->string('origin_province', 100)->nullable();
            }
            if (!Schema::hasColumn('partners', 'origin_city')) {
                $table->string('origin_city', 100)->nullable();
            }
        });
    }

    public function down(): void
    {
        $cols = array_filter(['origin_province', 'origin_city'], fn($c) => Schema::hasColumn('partners', $c));
        if (!empty($cols)) {
            Schema::table('partners', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
