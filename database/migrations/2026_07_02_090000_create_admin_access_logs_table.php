<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('admin_access_logs')) {
            Schema::create('admin_access_logs', function (Blueprint $table) {
                $table->id();
                $table->string('actor_name', 120);
                $table->string('actor_role', 30)->index(); // admin | partner | member | guest
                $table->string('action', 120);
                $table->string('summary', 255);
                $table->string('method', 10);
                $table->string('path', 255);
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->json('details')->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_access_logs');
    }
};
