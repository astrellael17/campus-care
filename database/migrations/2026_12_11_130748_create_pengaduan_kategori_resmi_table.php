<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengaduan_kategori_resmi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengaduan_id')->constrained('pengaduans')->cascadeOnDelete();
            $table->foreignId('kategori_id')->constrained('kategori_pengaduan')->restrictOnDelete();
            $table->text('keterangan_lainnya')->nullable();
            $table->foreignId('ditetapkan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('ditetapkan_pada');
            $table->timestamps();
            $table->unique(['pengaduan_id', 'kategori_id'], 'pk_resmi_pengaduan_kategori_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengaduan_kategori_resmi');
    }
};
