<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->boolean('membutuhkan_pendampingan')->nullable();
            $table->timestamp('kebutuhan_pendampingan_diisi_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {
            $table->dropColumn([
                'membutuhkan_pendampingan',
                'kebutuhan_pendampingan_diisi_pada',
            ]);
        });
    }
};
