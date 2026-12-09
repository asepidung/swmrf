<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Tandai ulang OFFAL dan KULIT sebagai tidak ikut overhead (Ayah, 9 Desember 2026).
 *
 * Migrasi 2026_10_14 sudah menandainya, tetapi produk master dibuat ulang
 * sesudahnya, sehingga tandanya hilang dan costing BN26092 membebani offal dan
 * kulit dengan overhead. Hanya dua produk ini, sesuai keputusan.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->whereRaw("UPPER(TRIM(name)) IN ('OFFAL', 'KULIT')")
            ->update(['excluded_from_overhead' => true]);
    }

    public function down(): void
    {
        // Sengaja tidak dibalik: tanda ini kini bisa diatur dari form Produk.
    }
};
