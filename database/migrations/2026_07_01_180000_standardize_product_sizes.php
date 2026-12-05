<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Standardize product sizes to S, M, L, XL
        $sizeMap = [
            // Common variations mapping to standard sizes
            'small' => 'S',
            'medium' => 'M',
            'large' => 'L',
            'xlarge' => 'XL',
            'extra large' => 'XL',
            'xs' => 'S', // Extra small mapped to S for simplicity
            'xxl' => 'XL', // Extra extra large mapped to XL for simplicity
            's' => 'S',
            'm' => 'M',
            'l' => 'L',
            'xl' => 'XL',
            's/m' => 'M', // S/M mapped to M
            'm/l' => 'L', // M/L mapped to L
            'l/xl' => 'XL', // L/XL mapped to XL
            'all size' => 'M', // All size mapped to M as default
            'free size' => 'M', // Free size mapped to M as default
            'one size' => 'M', // One size mapped to M as default
        ];

        // Update all products to standard sizes
        foreach ($sizeMap as $from => $to) {
            Product::whereRaw('LOWER(TRIM(size)) = ?', [strtolower($from)])
                ->update(['size' => $to]);
        }

        // For any remaining non-standard sizes, try to extract standard size from the string
        $products = Product::whereNotIn('size', ['S', 'M', 'L', 'XL'])->get();
        foreach ($products as $product) {
            $size = strtoupper(trim($product->size));
            
            // Try to match standard sizes in the string
            if (str_contains($size, 'XL')) {
                $product->size = 'XL';
            } elseif (str_contains($size, 'L')) {
                $product->size = 'L';
            } elseif (str_contains($size, 'M')) {
                $product->size = 'M';
            } elseif (str_contains($size, 'S')) {
                $product->size = 'S';
            } else {
                // Default to M if no match
                $product->size = 'M';
            }
            $product->save();
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This migration is not easily reversible
        // You would need to backup original sizes before running this migration
    }
};
