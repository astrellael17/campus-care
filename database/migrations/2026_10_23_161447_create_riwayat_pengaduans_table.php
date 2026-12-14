<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_pengaduans', function (Blueprint $table) {

            $table->id();

            // Relasi ke laporan pengaduan
            $table->foreignId('pengaduan_id')
                ->constrained('pengaduans')
                ->cascadeOnDelete();

            // Urutan tahap tracking: 0 sampai 8
            $table->unsignedTinyInteger('urutan_step');

            // Kode status penanganan
            $table->string('kode_status', 60);

            // Judul status atau aktivitas
            $table->string('judul_status', 255);

            // Keterangan yang aman ditampilkan kepada pelapor
            $table->text('deskripsi')->nullable();

            // Petugas yang mencatat perkembangan
            $table->foreignId('diproses_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            // Waktu kejadian status
            $table->timestamp('waktu_status');

            $table->timestamps();

            // Untuk mencari riwayat laporan
            $table->index([
                'pengaduan_id',
                'waktu_status'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pengaduans');
    }
};
