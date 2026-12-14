<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduans', function (Blueprint $table) {

            // Identitas laporan
            $table->id();

            $table->string('nomor_laporan', 40)->unique();

            // Pengguna yang mengirim laporan
            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            // LANGKAH 1: INFORMASI PELAPORAN
            $table->string('email_pelapor');
            $table->string('tempat_pelaporan')->nullable();

            // LANGKAH 2: IDENTITAS PELAPOR
            $table->string('nama_pelapor')->nullable();
            $table->string('identitas_pelapor', 50)->nullable();
            $table->string('jenis_kelamin_pelapor', 20)->nullable();
            $table->string('tempat_lahir_pelapor')->nullable();
            $table->date('tanggal_lahir_pelapor')->nullable();
            $table->string('status_pelapor', 50)->nullable();
            $table->string('telepon_pelapor', 30)->nullable();
            $table->string('hubungan_dengan_korban', 30)->nullable();
            $table->string('bersedia_dihubungi', 10)->nullable();

            // LANGKAH 3: IDENTITAS TERLAPOR
            $table->string('nama_terlapor');
            $table->string('status_terlapor', 50);
            $table->string('jenis_kelamin_terlapor', 20)->nullable();
            $table->string('telepon_terlapor', 30)->nullable();

            // LANGKAH 4: DETAIL KEJADIAN
            $table->string('jenis_kekerasan', 100)->nullable();
            $table->text('uraian_kejadian')->nullable();

            // LANGKAH 5: PERNYATAAN
            $table->boolean('pernyataan')->default(false);

            // STATUS PENANGANAN
            $table->string('status_laporan', 40)
                ->default('diterima');

            // TANGGAL OTOMATIS
            $table->timestamps();

            // INDEX UNTUK TRACKING DAN DASHBOARD
            $table->index('status_laporan');
            $table->index('jenis_kekerasan');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduans');
    }
};
