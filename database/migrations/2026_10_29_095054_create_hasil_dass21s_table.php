<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hasil_dass21', function (Blueprint $table) {

            $table->id();

            // Akun pelapor
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Jawaban 21 pertanyaan (JSON)
            $table->json('jawaban');

            // Skor masing-masing subskala
            $table->unsignedTinyInteger('skor_depresi');
            $table->unsignedTinyInteger('skor_kecemasan');
            $table->unsignedTinyInteger('skor_stres');

            // Kategori hasil skrining
            $table->string('kategori_depresi', 30);
            $table->string('kategori_kecemasan', 30);
            $table->string('kategori_stres', 30);

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hasil_dass21');
    }
};
