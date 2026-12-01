<?php

use App\Support\Barcode;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Every variant gets a barcode. Existing rows: the old SKU when it already is a barcode (8–14 digits — most
 * WooCommerce SKUs are the maker's EAN-13), else a generated store EAN-13 (Barcode::generate). A code shared by
 * several products stays on the oldest one; the others get their own store code so a scan finds one item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->string('barcode', 32)->nullable()->unique()->after('sku');
        });

        $used = [];
        DB::table('product_variants')->select(['id', 'sku'])->orderBy('id')->chunk(500, function ($rows) use (&$used) {
            foreach ($rows as $row) {
                $code = Barcode::fromSku($row->sku);
                if ($code === null || isset($used[$code])) {
                    for ($attempt = 0; isset($used[$code = Barcode::generate((int) $row->id, $attempt)]); $attempt++);
                }
                $used[$code] = true;
                DB::table('product_variants')->where('id', $row->id)->update(['barcode' => $code]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropUnique(['barcode']);
            $table->dropColumn('barcode');
        });
    }
};
