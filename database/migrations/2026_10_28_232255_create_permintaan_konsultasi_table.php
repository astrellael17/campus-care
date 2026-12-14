<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan_konsultasi', function (Blueprint $table) {

            $table->id();

            // =====================================
            // IDENTITAS PELAPOR
            // =====================================

            // Pengguna yang mengajukan konsultasi
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // =====================================
            // JADWAL KONSULTASI
            // =====================================

            // Jadwal yang dipilih oleh pelapor
            $table->foreignId('jadwal_konsultasi_id')
                ->constrained('jadwal_konsultasi')
                ->restrictOnDelete();

            // =====================================
            // INFORMASI PERMINTAAN
            // =====================================

            // Keterangan singkat yang diberikan
            // secara sukarela oleh pelapor.
            // Tidak perlu menyimpan kronologi
            // sensitif atau catatan konseling.
            $table->text('keperluan')
                ->nullable();

            // =====================================
            // STATUS KONSULTASI
            // =====================================

            // Status diatur oleh Admin
            $table->enum('status', [
                'menunggu_konfirmasi',
                'dijadwalkan',
                'selesai',
                'dibatalkan',
            ])->default('menunggu_konfirmasi');

            // Alasan pembatalan atau keterangan
            // penjadwalan ulang (administratif)
            $table->text('catatan_admin')
                ->nullable();

            // Admin yang terakhir memperbarui
            // status permintaan konsultasi
            $table->foreignId('diproses_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('waktu_diproses')
                ->nullable();

            // =====================================
            // WAKTU PENCATATAN
            // =====================================

            $table->timestamps();

            // =====================================
            // INDEX PENCARIAN
            // =====================================

            $table->index('status');

            $table->index([
                'user_id',
                'status',
            ]);

            $table->index([
                'jadwal_konsultasi_id',
                'status',
            ]);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan_konsultasi');
    }
};
