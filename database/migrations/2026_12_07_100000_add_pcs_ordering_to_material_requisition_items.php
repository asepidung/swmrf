<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baris request material boleh diisi per PCS (keputusan Ayah, 7 Desember 2026):
 * supplier karton/plastik menawar dan menerima PO per pcs, sementara stok, GR,
 * dan hutang tetap di satuan beli (ikat/box).
 *
 * `qty` dan `price` TETAP satuan beli -- semua modul lain membacanya tanpa
 * berubah. Dua kolom ini hanya mengingat apa yang diketik user, untuk
 * ditampilkan kembali dan dicetak di PO.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('material_requisition_items', function (Blueprint $table) {
            $table->unsignedInteger('pcs_qty')->nullable()->after('subtotal');
            $table->decimal('pcs_price', 15, 2)->nullable()->after('pcs_qty');
        });
    }

    public function down(): void
    {
        Schema::table('material_requisition_items', function (Blueprint $table) {
            $table->dropColumn(['pcs_qty', 'pcs_price']);
        });
    }
};
