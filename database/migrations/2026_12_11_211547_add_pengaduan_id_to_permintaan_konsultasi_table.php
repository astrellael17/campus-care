<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('permintaan_konsultasi', function (Blueprint $table) {
            $table->foreignId('pengaduan_id')
                ->nullable()
                ->after('user_id')
                ->constrained('pengaduans')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('permintaan_konsultasi', function (Blueprint $table) {
            $table->dropForeign(['pengaduan_id']);
            $table->dropColumn('pengaduan_id');
        });
    }
};
