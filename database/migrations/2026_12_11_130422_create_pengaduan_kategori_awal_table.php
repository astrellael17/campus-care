<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduan_kategori_awal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')
                ->constrained('pengaduans')
                ->cascadeOnDelete();
            $table->foreignId('kategori_id')
                ->constrained('kategori_pengaduan')
                ->restrictOnDelete();
            $table->text('keterangan_lainnya')->nullable();
            $table->timestamps();

            $table->unique(['pengaduan_id', 'kategori_id'], 'pka_pengaduan_kategori_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan_kategori_awal');
    }
};
