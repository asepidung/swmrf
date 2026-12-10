<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Potongan rupiah di invoice, dengan alasannya (Ayah, 10 Desember 2026). Bukan uang masuk, jadi bukan DP. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('deduction', 15, 2)->default(0)->after('charge');
            $table->string('deduction_reason')->nullable()->after('deduction');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['deduction', 'deduction_reason']);
        });
    }
};
