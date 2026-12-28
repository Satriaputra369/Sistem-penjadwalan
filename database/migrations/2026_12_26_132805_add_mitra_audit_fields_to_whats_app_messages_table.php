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
        Schema::table('whats_app_messages', function (Blueprint $table) {
            $table->foreignId('recipient_mitra_id')->nullable()->after('recipient_petugas_id')->constrained('mitras')->nullOnDelete();
            $table->foreignId('requested_by_user_id')->nullable()->after('recipient_mitra_id')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whats_app_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('requested_by_user_id');
            $table->dropConstrainedForeignId('recipient_mitra_id');
        });
    }
};
