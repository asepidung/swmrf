<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pemakaian material manual (MA#) bisa DIBATALKAN (Ayah, 9 Desember 2026).
 *
 * Dokumennya tetap ada dan bertanda Dibatalkan: baris pemakaian di-soft-delete
 * (stok kembali lewat hook `deleted` MaterialUsage, laporan Eloquent otomatis
 * tidak menghitungnya), dan siapa/kapan/alasannya disimpan di dokumen MA.
 *
 * View `material_usage_headers` dibuang dulu lalu dipasang lagi: SQLite menolak
 * mengubah tabel yang disebut sebuah view.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('DROP VIEW IF EXISTS material_usage_headers');

        Schema::table('material_usages', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('material_adjustments', function (Blueprint $table) {
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('cancel_reason')->nullable();
        });

        $this->pasangView(true);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS material_usage_headers');

        Schema::table('material_adjustments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by');
            $table->dropColumn(['cancelled_at', 'cancel_reason']);
        });

        Schema::table('material_usages', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        $this->pasangView(false);
    }

    private function pasangView(bool $denganBatal): void
    {
        $batal = $denganBatal
            ? ",
                CASE WHEN COUNT(deleted_at) = COUNT(*) THEN 1 ELSE 0 END as is_cancelled"
            : '';

        DB::statement("
            CREATE VIEW material_usage_headers AS
            SELECT
                CONCAT(usageable_type, '_', usageable_id) as id,
                usageable_type,
                usageable_id,
                MIN(created_at) as created_at,
                MAX(updated_at) as updated_at,
                COUNT(material_id) as material_count,
                SUM(qty) as total_qty{$batal}
            FROM material_usages
            GROUP BY usageable_type, usageable_id
        ");
    }
};
