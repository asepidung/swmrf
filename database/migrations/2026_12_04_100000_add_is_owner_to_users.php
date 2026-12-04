<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda pemilik perusahaan. Pemilik boleh mengubah hak akses akunnya sendiri
 * (keputusan Ayah, 4 Desember 2026); akun lain tetap tidak boleh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_owner')->default(false)->after('is_active');
        });

        DB::table('users')->whereIn('username', ['saepullrock', 'rafi'])->update(['is_owner' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_owner');
        });
    }
};
