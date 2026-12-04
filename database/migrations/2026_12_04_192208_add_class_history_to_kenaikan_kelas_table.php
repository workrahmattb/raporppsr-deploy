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
        Schema::table('kenaikan_kelas', function (Blueprint $table) {
            $table->enum('keputusan', ['Naik', 'Tinggal', 'Lulus'])->change();
            $table->foreignId('kelas_asal_id')->nullable()->constrained('kelas_rapor')->nullOnDelete();
            $table->foreignId('kelas_tujuan_id')->nullable()->constrained('kelas_rapor')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('kenaikan_kelas')->where('keputusan', 'Lulus')->exists()) {
            throw new RuntimeException('Keputusan Lulus sudah ada. Gunakan perbaikan maju agar riwayat tidak hilang.');
        }

        Schema::table('kenaikan_kelas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kelas_asal_id');
            $table->dropConstrainedForeignId('kelas_tujuan_id');
            $table->enum('keputusan', ['Naik', 'Tinggal'])->change();
        });
    }
};
