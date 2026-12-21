<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('termin_pembayarans', function (Blueprint $table): void {
            $table->date('tanggal_dibayar')->nullable()->after('jatuh_tempo');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('termin_pembayarans', function (Blueprint $table): void {
            $table->dropColumn('tanggal_dibayar');
        });
    }
};
