
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // ==========================================
    // MEMBUAT TABEL HASIL KONSULTASI
    // ==========================================

    public function up(): void
    {
        Schema::create('hasil_konsultasi', function (Blueprint $table) {

            $table->id();

            // ======================================
            // REFERENSI SESI KONSULTASI
            // ======================================

            $table->foreignId('permintaan_konsultasi_id')
                ->unique()
                ->constrained('permintaan_konsultasi')
                ->restrictOnDelete();

            // ======================================
            // HASIL DAN TINDAK LANJUT
            // ======================================

            // Diisi apabila konsultasi selesai.

            $table->longText('hasil_konsultasi')
                ->nullable();

            $table->longText('tindak_lanjut')
                ->nullable();

            // Informasi tambahan yang relevan.

            $table->text('catatan_tambahan')
                ->nullable();

            // ======================================
            // ALASAN PEMBATALAN
            // ======================================

            // Diisi apabila sesi dibatalkan.

            $table->text('alasan_pembatalan')
                ->nullable();

            // ======================================
            // PETUGAS PENCATAT
            // ======================================

            // Menyimpan petugas yang mencatat hasil.

            $table->foreignId('dicatat_oleh')
                ->constrained('users')
                ->restrictOnDelete();

            // ======================================
            // WAKTU PENYIMPANAN
            // ======================================

            $table->timestamps();

            // ======================================
            // INDEX
            // ======================================

            $table->index('dicatat_oleh');
            $table->index('created_at');

        });
    }

    // ==========================================
    // ROLLBACK TABEL
    // ==========================================

    public function down(): void
    {
        Schema::dropIfExists('hasil_konsultasi');
    }
};
