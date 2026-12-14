<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ==========================================
        // 1. HASIL PEMERIKSAAN AWAL
        // ==========================================

        Schema::table('hasil_dass21', function (Blueprint $table) {

            // Menandai asal pemeriksaan.
            // Nilai baru: pengaduan atau konsultasi.
            // Nullable untuk menjaga data lama.

            $table->string('sumber_pemeriksaan', 30)
                ->nullable();

            // Hubungkan pemeriksaan dengan
            // laporan pengaduan jika diperlukan.

            $table->foreignId('pengaduan_id')
                ->nullable()
                ->constrained('pengaduans')
                ->nullOnDelete();

            // Mempermudah pencarian pemeriksaan
            // berdasarkan sumber dan pengguna.

            $table->index([
                'user_id',
                'sumber_pemeriksaan',
            ]);
        });

        // ==========================================
        // 2. PERMINTAAN KONSULTASI
        // ==========================================

        Schema::table('permintaan_konsultasi', function (Blueprint $table) {

            // Hasil Pemeriksaan Awal yang digunakan
            // ketika mengajukan konsultasi.
            // Nullable agar data lama tetap valid.

            $table->foreignId('hasil_dass21_id')
                ->nullable()
                ->constrained('hasil_dass21')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // ==========================================
        // 1. HAPUS RELASI KONSULTASI
        // ==========================================

        Schema::table('permintaan_konsultasi', function (Blueprint $table) {

            $table->dropConstrainedForeignId(
                'hasil_dass21_id'
            );
        });

        // ==========================================
        // 2. HAPUS RELASI PEMERIKSAAN
        // ==========================================

        Schema::table('hasil_dass21', function (Blueprint $table) {

            $table->dropIndex([
                'user_id',
                'sumber_pemeriksaan',
            ]);

            $table->dropConstrainedForeignId(
                'pengaduan_id'
            );

            $table->dropColumn(
                'sumber_pemeriksaan'
            );
        });
    }
};
