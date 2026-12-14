<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan data sanksi, dokumen pendukung,
     * dan metadata penanganan pengaduan.
     */
    public function up(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {

            // ==========================================
            // 1. METADATA HASIL WAWANCARA AWAL
            // ==========================================

            $table->timestamp('wawancara_diperbarui_pada')
                ->nullable()
                ->after('wawancara_dicatat_oleh');

            $table->string('wawancara_diperbarui_oleh', 255)
                ->nullable()
                ->after('wawancara_diperbarui_pada');


            // ==========================================
            // 2. METADATA HASIL INVESTIGASI
            // ==========================================

            $table->timestamp('investigasi_diperbarui_pada')
                ->nullable()
                ->after('investigasi_dicatat_oleh');

            $table->string('investigasi_diperbarui_oleh', 255)
                ->nullable()
                ->after('investigasi_diperbarui_pada');


            // ==========================================
            // 3. METADATA REKOMENDASI AKHIR
            // ==========================================

            $table->timestamp('rekomendasi_dicatat_pada')
                ->nullable()
                ->after('rekomendasi_akhir');

            $table->string('rekomendasi_dicatat_oleh', 255)
                ->nullable()
                ->after('rekomendasi_dicatat_pada');

            $table->timestamp('rekomendasi_diperbarui_pada')
                ->nullable()
                ->after('rekomendasi_dicatat_oleh');

            $table->string('rekomendasi_diperbarui_oleh', 255)
                ->nullable()
                ->after('rekomendasi_diperbarui_pada');


            // ==========================================
            // 4. HASIL PENANGANAN DAN DATA SANKSI
            // ==========================================

            $table->string('hasil_penanganan', 50)
                ->nullable()
                ->after('rekomendasi_diperbarui_oleh');

            $table->string('tingkat_sanksi', 20)
                ->nullable()
                ->after('hasil_penanganan');

            $table->string('bentuk_sanksi', 100)
                ->nullable()
                ->after('tingkat_sanksi');


            // ==========================================
            // 5. DOKUMEN PENDUKUNG REKOMENDASI
            // ==========================================

            $table->string('dokumen_rekomendasi_path', 255)
                ->nullable()
                ->after('bentuk_sanksi');

            $table->string('dokumen_rekomendasi_nama', 255)
                ->nullable()
                ->after('dokumen_rekomendasi_path');

            $table->unsignedBigInteger('dokumen_rekomendasi_ukuran')
                ->nullable()
                ->after('dokumen_rekomendasi_nama');

        });
    }


    /**
     * Mengembalikan struktur tabel sebelum migration.
     */
    public function down(): void
    {
        Schema::table('pengaduans', function (Blueprint $table) {

            $table->dropColumn([

                // Metadata wawancara
                'wawancara_diperbarui_pada',
                'wawancara_diperbarui_oleh',

                // Metadata investigasi
                'investigasi_diperbarui_pada',
                'investigasi_diperbarui_oleh',

                // Metadata rekomendasi
                'rekomendasi_dicatat_pada',
                'rekomendasi_dicatat_oleh',
                'rekomendasi_diperbarui_pada',
                'rekomendasi_diperbarui_oleh',

                // Data sanksi
                'hasil_penanganan',
                'tingkat_sanksi',
                'bentuk_sanksi',

                // Dokumen pendukung
                'dokumen_rekomendasi_path',
                'dokumen_rekomendasi_nama',
                'dokumen_rekomendasi_ukuran',

            ]);

        });
    }
};
