<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            if (!Schema::hasColumn('payouts', 'admin_fee')) {
                $table->decimal('admin_fee', 15, 2)->default(0)->after('amount');
            }
            if (!Schema::hasColumn('payouts', 'net_amount')) {
                $table->decimal('net_amount', 15, 2)->default(0)->after('admin_fee');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payouts', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['admin_fee', 'net_amount'],
                fn (string $column) => Schema::hasColumn('payouts', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
