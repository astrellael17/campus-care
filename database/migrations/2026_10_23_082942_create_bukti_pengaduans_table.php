<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bukti_pengaduans', function (Blueprint $table) {
            $table->id();

            // Hubungan dengan laporan
            $table->foreignId('pengaduan_id')
                ->constrained('pengaduans')
                ->cascadeOnDelete();

            // Informasi file bukti
            $table->string('nama_asli');
            $table->string('path_file');
            $table->string('tipe_file', 100);
            $table->unsignedBigInteger('ukuran_file');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bukti_pengaduans');
    }
};
