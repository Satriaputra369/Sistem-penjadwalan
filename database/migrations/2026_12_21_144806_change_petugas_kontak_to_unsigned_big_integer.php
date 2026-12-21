<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('petugas')->select(['id', 'kontak'])->orderBy('id')->get()->each(function (object $petugas): void {
            if ($petugas->kontak === null || trim((string) $petugas->kontak) === '') {
                return;
            }

            $digits = preg_replace('/\D+/', '', (string) $petugas->kontak) ?? '';
            if (str_starts_with($digits, '00')) {
                $digits = substr($digits, 2);
            }
            if (str_starts_with($digits, '0')) {
                $digits = '62'.substr($digits, 1);
            } elseif (str_starts_with($digits, '8')) {
                $digits = '62'.$digits;
            }

            if (! preg_match('/^62\d{8,13}$/', $digits)) {
                throw new RuntimeException("Nomor kontak petugas ID {$petugas->id} tidak valid; perbaiki sebelum migrasi.");
            }

            DB::table('petugas')->where('id', $petugas->id)->update(['kontak' => $digits]);
        });

        Schema::table('petugas', function (Blueprint $table): void {
            $table->unsignedBigInteger('kontak')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('petugas')->select(['id', 'kontak'])->orderBy('id')->get()->each(function (object $petugas): void {
            if ($petugas->kontak === null) {
                return;
            }

            $digits = (string) $petugas->kontak;
            $nationalNumber = str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
            DB::table('petugas')->where('id', $petugas->id)->update(['kontak' => $nationalNumber]);
        });

        Schema::table('petugas', function (Blueprint $table): void {
            $table->string('kontak', 50)->nullable()->change();
        });
    }
};
