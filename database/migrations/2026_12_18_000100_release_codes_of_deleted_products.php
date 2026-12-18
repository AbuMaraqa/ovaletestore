<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Products deleted before Product::booted() released their codes still hold their variants' SKU and
 * barcode, so the same code cannot be entered on a new product ("already taken"). Free them now.
 * Order items keep their own SKU snapshot, so order history is unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('product_variants')
            ->whereIn('product_id', DB::table('products')->whereNotNull('deleted_at')->select('id'))
            ->where(fn ($q) => $q->whereNotNull('sku')->orWhereNotNull('barcode'))
            ->update(['sku' => null, 'barcode' => null]);
    }

    public function down(): void
    {
        // Data-only: the released codes may already belong to new products.
    }
};
