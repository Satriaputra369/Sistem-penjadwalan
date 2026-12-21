<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mitras', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('jenis', 30);
            $table->string('pic', 150)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->text('alamat')->nullable();
            $table->timestamps();
        });

        Schema::create('petugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('nama', 150);
            $table->string('peran', 30);
            $table->string('kontak', 50)->nullable();
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitra_id')->constrained('mitras')->restrictOnDelete();
            $table->string('jenis', 20);
            $table->string('nama', 150);
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('jam', 30)->nullable();
            $table->string('lokasi', 200)->nullable();
            $table->string('status', 30)->default('direncanakan')->index();
            $table->date('sertifikat_tanggal')->nullable();
            $table->timestamps();

            $table->index(['tanggal_mulai', 'tanggal_selesai']);
            $table->index('jenis');
        });

        Schema::create('program_petugas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained('programs')->restrictOnDelete();
            $table->foreignId('petugas_id')->constrained('petugas')->restrictOnDelete();
            $table->decimal('honor', 15, 2)->default(0);
            $table->string('status_honor', 20)->default('belum');
            $table->timestamps();

            $table->unique(['program_id', 'petugas_id']);
        });

        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->unique()->constrained('programs')->restrictOnDelete();
            $table->unsignedTinyInteger('skema');
            $table->decimal('nilai_kontrak', 15, 2)->default(0);
            $table->decimal('nominal_dp', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('termin_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('pembayarans')->cascadeOnDelete();
            $table->string('nama', 50);
            $table->date('jatuh_tempo')->nullable();
            $table->decimal('nominal', 15, 2)->default(0);
            $table->string('status', 20)->default('belum');
            $table->timestamps();

            $table->index(['pembayaran_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('termin_pembayarans');
        Schema::dropIfExists('pembayarans');
        Schema::dropIfExists('program_petugas');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('petugas');
        Schema::dropIfExists('mitras');
    }
};
