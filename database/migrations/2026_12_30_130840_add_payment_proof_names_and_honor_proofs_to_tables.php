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
            $table->string('bukti_transfer_name')->nullable()->after('bukti_transfer_path');
        });

        Schema::table('program_petugas', function (Blueprint $table): void {
            $table->string('honor_bukti_transfer_path')->nullable()->after('honor_tanggal_dibayar');
            $table->string('honor_bukti_transfer_name')->nullable()->after('honor_bukti_transfer_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('termin_pembayarans', function (Blueprint $table): void {
            $table->dropColumn('bukti_transfer_name');
        });

        Schema::table('program_petugas', function (Blueprint $table): void {
            $table->dropColumn(['honor_bukti_transfer_path', 'honor_bukti_transfer_name']);
        });
    }
};
