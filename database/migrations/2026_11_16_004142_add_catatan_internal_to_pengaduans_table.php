<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan kolom catatan internal
     * Divisi Penanganan pada tabel pengaduans.
     */
    public function up(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {

            // ==================================
            // HASIL WAWANCARA AWAL
            // ==================================

            if (!Schema::hasColumn(
                'pengaduans',
                'hasil_wawancara_awal'
            )) {
                $table->text('hasil_wawancara_awal')
                    ->nullable();
            }

            if (!Schema::hasColumn(
                'pengaduans',
                'wawancara_dicatat_pada'
            )) {
                $table->timestamp('wawancara_dicatat_pada')
                    ->nullable();
            }

            if (!Schema::hasColumn(
                'pengaduans',
                'wawancara_dicatat_oleh'
            )) {
                $table->string('wawancara_dicatat_oleh', 255)
                    ->nullable();
            }


            // ==================================
            // HASIL INVESTIGASI
            // ==================================

            if (!Schema::hasColumn(
                'pengaduans',
                'hasil_investigasi'
            )) {
                $table->text('hasil_investigasi')
                    ->nullable();
            }

            if (!Schema::hasColumn(
                'pengaduans',
                'investigasi_dicatat_pada'
            )) {
                $table->timestamp('investigasi_dicatat_pada')
                    ->nullable();
            }

            if (!Schema::hasColumn(
                'pengaduans',
                'investigasi_dicatat_oleh'
            )) {
                $table->string('investigasi_dicatat_oleh', 255)
                    ->nullable();
            }


            // ==================================
            // REKOMENDASI AKHIR
            // ==================================

            if (!Schema::hasColumn(
                'pengaduans',
                'rekomendasi_akhir'
            )) {
                $table->text('rekomendasi_akhir')
                    ->nullable();
            }
        });
    }


    /**
     * Mengembalikan perubahan migration.
     *
     * Perhatian: rollback dapat menghapus
     * catatan yang tersimpan pada kolom baru.
     */
    public function down(): void
    {
        $kolom = [
            'hasil_wawancara_awal',
            'wawancara_dicatat_pada',
            'wawancara_dicatat_oleh',
            'hasil_investigasi',
            'investigasi_dicatat_pada',
            'investigasi_dicatat_oleh',
            'rekomendasi_akhir',
        ];

        foreach ($kolom as $namaKolom) {

            if (Schema::hasColumn(
                'pengaduans',
                $namaKolom
            )) {
                Schema::table(
                    'pengaduans',
                    function (Blueprint $table) use ($namaKolom) {
                        $table->dropColumn($namaKolom);
                    }
                );
            }
        }
    }
};
