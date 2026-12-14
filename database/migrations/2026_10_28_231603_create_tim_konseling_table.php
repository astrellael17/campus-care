<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat tabel anggota tim konseling CampusCare.
     */
    public function up(): void
    {
        Schema::create('tim_konseling', function (Blueprint $table) {

            $table->id();

            // =====================================
            // IDENTITAS ANGGOTA TIM
            // =====================================

            $table->string('nama_lengkap', 150);

            // Psikolog atau pendamping
            $table->enum('peran', [
                'psikolog',
                'pendamping',
            ]);

            // Gelar atau keterangan pendidikan
            // sesuai data yang telah diverifikasi
            $table->string('kualifikasi', 150)
                ->nullable();

            // Bidang layanan/keahlian
            $table->string('spesialisasi', 150)
                ->nullable();

            // =====================================
            // KONTAK
            // =====================================

            $table->string('email', 150)
                ->nullable()
                ->unique();

            $table->string('nomor_telepon', 25)
                ->nullable();

            // =====================================
            // STATUS ANGGOTA TIM
            // =====================================

            // Admin menentukan apakah anggota
            // tersedia untuk layanan konsultasi.
            $table->boolean('is_active')
                ->default(true);

            // Catatan administratif untuk Admin,
            // bukan catatan konseling klien.
            $table->text('catatan')
                ->nullable();

            // =====================================
            // AUDIT DATA
            // =====================================

            $table->timestamps();

            // Menghindari penghapusan permanen
            // jika data sudah memiliki riwayat.
            $table->softDeletes();

            // =====================================
            // INDEX
            // =====================================

            $table->index('peran');
            $table->index('is_active');

        });
    }

    /**
     * Menghapus tabel jika migration dibatalkan.
     */
    public function down(): void
    {
        Schema::dropIfExists('tim_konseling');
    }
};
