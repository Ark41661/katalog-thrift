<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->decimal('commission_rate', 5, 2)->default(5.00)->after('tier');
            $table->decimal('total_earnings', 15, 2)->default(0)->after('follower_count');
            $table->decimal('pending_payout', 15, 2)->default(0)->after('total_earnings');
        });
    }

    public function down(): void
    {
        Schema::table('partners', function (Blueprint $table) {
            $table->dropColumn(['commission_rate', 'total_earnings', 'pending_payout']);
        });
    }
};
