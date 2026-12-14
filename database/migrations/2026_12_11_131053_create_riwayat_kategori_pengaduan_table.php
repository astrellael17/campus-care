<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_kategori_pengaduan', function (Blueprint $table) {

            $table->id();

            // Relasi dengan laporan pengaduan
            $table->foreignId('pengaduan_id')
                ->constrained('pengaduans')
                ->cascadeOnDelete();

            // Jenis aktivitas perubahan kategori
            $table->string('jenis_perubahan', 50);

            // Snapshot kategori sebelum perubahan
            $table->json('kategori_sebelum')->nullable();

            // Snapshot kategori setelah perubahan
            $table->json('kategori_sesudah');

            // Alasan penetapan atau perubahan kategori
            $table->text('alasan_perubahan');

            // Petugas yang melakukan perubahan
            $table->foreignId('diubah_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Identitas petugas sebagai data historis
            $table->string('nama_petugas', 255);

            // Waktu perubahan kategori
            $table->timestamp('diubah_pada');

            $table->timestamps();

            // Index untuk pencarian riwayat pengaduan
            $table->index(
                ['pengaduan_id', 'diubah_pada'],
                'rkp_pengaduan_waktu_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_kategori_pengaduan');
    }
};
