<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('product_images')) {
            Schema::create('product_images', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('product_id');
                $table->string('image_path');
                $table->string('caption', 120)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
                $table->index(['product_id', 'sort_order']);
            });
        }

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'is_washed')) {
                $table->boolean('is_washed')->default(true);
            }
            if (!Schema::hasColumn('products', 'defect_notes')) {
                $table->text('defect_notes')->nullable();
            }
            if (!Schema::hasColumn('products', 'chest_cm')) {
                $table->unsignedSmallInteger('chest_cm')->nullable();
            }
            if (!Schema::hasColumn('products', 'length_cm')) {
                $table->unsignedSmallInteger('length_cm')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_images');

        $cols = array_filter(['is_washed', 'defect_notes', 'chest_cm', 'length_cm'], fn($c) => Schema::hasColumn('products', $c));
        if (!empty($cols)) {
            Schema::table('products', function (Blueprint $table) use ($cols) {
                $table->dropColumn($cols);
            });
        }
    }
};
