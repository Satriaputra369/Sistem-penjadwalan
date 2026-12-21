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
        Schema::table('program_petugas', function (Blueprint $table): void {
            $table->date('honor_tanggal_dibayar')->nullable()->after('status_honor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program_petugas', function (Blueprint $table): void {
            $table->dropColumn('honor_tanggal_dibayar');
        });
    }
};
