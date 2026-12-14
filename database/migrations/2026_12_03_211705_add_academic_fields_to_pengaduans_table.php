<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // =====================================================
    // 1. PENAMBAHAN INFORMASI AKADEMIK PENGADUAN
    // =====================================================

    public function up(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {

            // =============================================
            // INFORMASI TAMBAHAN PELAPOR
            // =============================================

            $table->string('status_pelapor_lainnya')
                ->nullable()
                ->after('status_pelapor');

            $table->string('fakultas_pelapor')
                ->nullable()
                ->after('status_pelapor_lainnya');

            $table->string('prodi_pelapor')
                ->nullable()
                ->after('fakultas_pelapor');

            $table->string('asal_pelapor_lainnya')
                ->nullable()
                ->after('prodi_pelapor');

            $table->text('uraian_hubungan_lainnya')
                ->nullable()
                ->after('hubungan_dengan_korban');


            // =============================================
            // INFORMASI TAMBAHAN TERLAPOR
            // =============================================

            $table->string('status_terlapor_lainnya')
                ->nullable()
                ->after('status_terlapor');

            $table->string('fakultas_terlapor')
                ->nullable()
                ->after('status_terlapor_lainnya');

            $table->string('prodi_terlapor')
                ->nullable()
                ->after('fakultas_terlapor');

            $table->string('asal_terlapor_lainnya')
                ->nullable()
                ->after('prodi_terlapor');


            // =============================================
            // INFORMASI TAMBAHAN KEJADIAN
            // =============================================

            $table->date('tanggal_kejadian')
                ->nullable()
                ->after('jenis_kekerasan');

        });
    }


    // =====================================================
    // 2. ROLLBACK MIGRATION
    // =====================================================

    public function down(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {

            $table->dropColumn([
                'status_pelapor_lainnya',
                'fakultas_pelapor',
                'prodi_pelapor',
                'asal_pelapor_lainnya',
                'uraian_hubungan_lainnya',
                'status_terlapor_lainnya',
                'fakultas_terlapor',
                'prodi_terlapor',
                'asal_terlapor_lainnya',
                'tanggal_kejadian',
            ]);

        });
    }
};
