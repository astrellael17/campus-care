<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokumen_rekomendasis', function (Blueprint $table) {
            $table->id();

            // Relasi dengan pengaduan
            $table->foreignId('pengaduan_id')
                ->constrained('pengaduans')
                ->restrictOnDelete();

            // Informasi dokumen
            $table->string('nama_file', 255);
            $table->string('path_file', 255);
            $table->string('disk', 50)->default('local');
            $table->string('mime_type', 150);
            $table->unsignedBigInteger('ukuran_file');

            // Identifikasi file duplikat
            $table->string('file_hash', 64)->nullable();

            // Petugas yang mengunggah dokumen
            $table->foreignId('diunggah_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Petugas yang menghapus dokumen
            $table->foreignId('dihapus_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Waktu pembuatan dan perubahan
            $table->timestamps();

            // Penghapusan dokumen secara soft delete
            $table->softDeletes();

            // Index untuk optimalisasi pencarian
            $table->index(
                ['pengaduan_id', 'deleted_at'],
                'idx_dokumen_rekomendasi_aktif'
            );

            $table->index(
                ['pengaduan_id', 'file_hash'],
                'idx_dokumen_rekomendasi_hash'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dokumen_rekomendasis');
    }
};
