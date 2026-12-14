<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_konsultasi', function (Blueprint $table) {

            $table->id();

            // =====================================
            // ANGGOTA TIM KONSELING
            // =====================================

            // Terhubung ke tabel tim_konseling
            $table->foreignId('tim_konseling_id')
                ->constrained('tim_konseling')
                ->restrictOnDelete();

            // =====================================
            // TANGGAL DAN WAKTU
            // =====================================

            $table->date('tanggal');

            $table->time('jam_mulai');

            $table->time('jam_selesai');

            // =====================================
            // METODE KONSULTASI
            // =====================================

            $table->enum('metode', [
                'online',
                'tatap_muka',
            ]);

            // Ruangan atau alamat lokasi konsultasi
            $table->string('lokasi', 200)
                ->nullable();

            // Link konsultasi online
            $table->text('link_meeting')
                ->nullable();

            // =====================================
            // KETERSEDIAAN JADWAL
            // =====================================

            // Default satu pelapor per sesi
            $table->unsignedInteger('kuota')
                ->default(1);

            $table->enum('status', [
                'tersedia',
                'penuh',
                'dibatalkan',
            ])->default('tersedia');

            // Catatan administratif dari Admin
            $table->text('catatan')
                ->nullable();

            // =====================================
            // WAKTU PENCATATAN
            // =====================================

            $table->timestamps();
            $table->softDeletes();

            // =====================================
            // INDEX PENCARIAN
            // =====================================

            $table->index('tanggal');
            $table->index('status');

            // Mencegah duplikasi slot identik
            // untuk anggota tim yang sama
            $table->unique(
                [
                    'tim_konseling_id',
                    'tanggal',
                    'jam_mulai',
                ],
                'jadwal_tim_tanggal_mulai_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_konsultasi');
    }
};
