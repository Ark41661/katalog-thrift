<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'meta_title')) {
                $table->string('meta_title')->nullable()->after('story');
            }
            if (!Schema::hasColumn('products', 'meta_description')) {
                $table->text('meta_description')->nullable()->after('meta_title');
            }
            if (!Schema::hasColumn('products', 'meta_keywords')) {
                $table->string('meta_keywords')->nullable()->after('meta_description');
            }
            if (!Schema::hasColumn('products', 'total_views')) {
                $table->integer('total_views')->default(0)->after('is_new_arrival');
            }
            if (!Schema::hasColumn('products', 'total_wa_clicks')) {
                $table->integer('total_wa_clicks')->default(0)->after('total_views');
            }
        });

        // Optional FULLTEXT index for vanilla MySQL only (unsupported on SQLite & TiDB Cloud Serverless)
        if (DB::connection()->getDriverName() === 'mysql' && config('catalog.use_fulltext_search', false)) {
            try {
                DB::statement('ALTER TABLE products ADD FULLTEXT search_fulltext (name, brand, description)');
            } catch (\Throwable) {
                // Skip gracefully on MySQL-compatible engines without FULLTEXT support (e.g., TiDB)
            }
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            try {
                DB::statement('ALTER TABLE products DROP INDEX search_fulltext');
            } catch (\Throwable) {
                // Ignore if index does not exist
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['meta_title', 'meta_description', 'meta_keywords', 'total_views', 'total_wa_clicks'],
                fn (string $column) => Schema::hasColumn('products', $column)
            ));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
