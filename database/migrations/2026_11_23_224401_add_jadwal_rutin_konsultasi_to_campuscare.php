
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        // ==================================================
        // 1. MEMBUAT TABEL POLA JADWAL KONSULTASI
        // ==================================================

        Schema::create(
            'pola_jadwal_konsultasi',
            function (Blueprint $table) {

                $table->id();

                // ==========================================
                // ANGGOTA TIM KONSELING
                // ==========================================

                $table->foreignId('tim_konseling_id')
                    ->constrained('tim_konseling')
                    ->restrictOnDelete();


                $table->date('mulai_berlaku');

                // ==========================================
                // WAKTU KONSULTASI RUTIN
                // ==========================================

                $table->time('jam_mulai');

                $table->time('jam_selesai');

                // ==========================================
                // METODE KONSULTASI
                // ==========================================

                $table->enum('metode', [
                    'tatap_muka',
                ])->default('tatap_muka');

                // ==========================================
                // LOKASI KONSULTASI
                // ==========================================

                $table->string('lokasi', 200);

                // ==========================================
                // KUOTA PESERTA
                // ==========================================

                $table->unsignedInteger('kuota')
                    ->default(1);

                // ==========================================
                // STATUS POLA JADWAL
                // ==========================================

                $table->enum('status', [
                    'tersedia',
                    'dibatalkan',
                ])->default('tersedia');

                // ==========================================
                // CATATAN ADMINISTRATIF
                // ==========================================

                $table->text('catatan')
                    ->nullable();

                // ==========================================
                // WAKTU PENCATATAN
                // ==========================================

                $table->timestamps();

                $table->softDeletes();

                // ==========================================
                // INDEX PENCARIAN
                // ==========================================

                $table->index(
                    [
                        'tim_konseling_id',
                        'status',
                    ],
                    'pola_jadwal_tim_status_idx'
                );

                $table->index(
                    'mulai_berlaku',
                    'pola_jadwal_mulai_idx'
                );
            }
        );


        // ==================================================
        // 2. PENYESUAIAN TABEL PERMINTAAN KONSULTASI
        // ==================================================

        // ==========================================
        // LEPAS FOREIGN KEY JADWAL LAMA
        // ==========================================

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                $table->dropForeign([
                    'jadwal_konsultasi_id',
                ]);
            }
        );

        // ==========================================
        // JADWAL LAMA MENJADI NULLABLE
        // ==========================================

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                $table->unsignedBigInteger(
                    'jadwal_konsultasi_id'
                )
                    ->nullable()
                    ->change();
            }
        );

        // ==========================================
        // KEMBALIKAN FOREIGN KEY LAMA
        // DAN TAMBAHKAN KOLOM BARU
        // ==========================================

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                // Foreign key jadwal lama.

                $table->foreign(
                    'jadwal_konsultasi_id'
                )
                    ->references('id')
                    ->on('jadwal_konsultasi')
                    ->restrictOnDelete();

                // ======================================
                // RELASI POLA JADWAL RUTIN
                // ======================================

                $table->unsignedBigInteger(
                    'pola_jadwal_konsultasi_id'
                )
                    ->nullable()
                    ->after('jadwal_konsultasi_id');

                $table->foreign(
                    'pola_jadwal_konsultasi_id',
                    'permintaan_pola_jadwal_fk'
                )
                    ->references('id')
                    ->on('pola_jadwal_konsultasi')
                    ->restrictOnDelete();

                // ======================================
                // TANGGAL AKTUAL KONSULTASI
                // ======================================

                $table->date(
                    'tanggal_konsultasi'
                )
                    ->nullable()
                    ->after('pola_jadwal_konsultasi_id');

                // ======================================
                // ANGGOTA PELAKSANA KONSULTASI
                // ======================================

                $table->unsignedBigInteger(
                    'tim_konseling_pelaksana_id'
                )
                    ->nullable()
                    ->after('tanggal_konsultasi');

                $table->foreign(
                    'tim_konseling_pelaksana_id',
                    'permintaan_pelaksana_fk'
                )
                    ->references('id')
                    ->on('tim_konseling')
                    ->restrictOnDelete();

                // ======================================
                // SNAPSHOT WAKTU KONSULTASI
                // ======================================

                $table->time(
                    'jam_mulai_konsultasi'
                )
                    ->nullable()
                    ->after('tim_konseling_pelaksana_id');

                $table->time(
                    'jam_selesai_konsultasi'
                )
                    ->nullable()
                    ->after('jam_mulai_konsultasi');

                // ======================================
                // SNAPSHOT LOKASI KONSULTASI
                // ======================================

                $table->string(
                    'lokasi_konsultasi',
                    200
                )
                    ->nullable()
                    ->after('jam_selesai_konsultasi');

                // ======================================
                // INDEX PERHITUNGAN KUOTA
                // ======================================

                $table->index(
                    [
                        'pola_jadwal_konsultasi_id',
                        'tanggal_konsultasi',
                        'status',
                    ],
                    'permintaan_pola_tanggal_status_idx'
                );
            }
        );
    }


    public function down(): void
    {
        // ==================================================
        // 1. PERLINDUNGAN DATA SAAT ROLLBACK
        // ==================================================

        $adaPolaRutin = DB::table(
            'pola_jadwal_konsultasi'
        )->exists();

        $adaPemesananRutin = DB::table(
            'permintaan_konsultasi'
        )
            ->whereNotNull(
                'pola_jadwal_konsultasi_id'
            )
            ->exists();

        $adaJadwalLamaKosong = DB::table(
            'permintaan_konsultasi'
        )
            ->whereNull(
                'jadwal_konsultasi_id'
            )
            ->exists();

        if (
            $adaPolaRutin
            || $adaPemesananRutin
            || $adaJadwalLamaKosong
        ) {
            throw new \RuntimeException(
                'Rollback dibatalkan karena struktur ' .
                'jadwal rutin sudah memiliki data ' .
                'atau terdapat pemesanan tanpa ' .
                'referensi jadwal lama. ' .
                'Lakukan pencadangan dan penanganan ' .
                'data terlebih dahulu.'
            );
        }

        // ==================================================
        // 2. HAPUS RELASI DAN KOLOM BARU
        // ==================================================

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                $table->dropIndex(
                    'permintaan_pola_tanggal_status_idx'
                );

                $table->dropForeign(
                    'permintaan_pelaksana_fk'
                );

                $table->dropForeign(
                    'permintaan_pola_jadwal_fk'
                );

                $table->dropColumn([
                    'pola_jadwal_konsultasi_id',
                    'tanggal_konsultasi',
                    'tim_konseling_pelaksana_id',
                    'jam_mulai_konsultasi',
                    'jam_selesai_konsultasi',
                    'lokasi_konsultasi',
                ]);
            }
        );

        // ==================================================
        // 3. PULIHKAN FOREIGN KEY JADWAL LAMA
        // ==================================================

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                $table->dropForeign([
                    'jadwal_konsultasi_id',
                ]);
            }
        );

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                $table->unsignedBigInteger(
                    'jadwal_konsultasi_id'
                )
                    ->nullable(false)
                    ->change();
            }
        );

        Schema::table(
            'permintaan_konsultasi',
            function (Blueprint $table) {

                $table->foreign(
                    'jadwal_konsultasi_id'
                )
                    ->references('id')
                    ->on('jadwal_konsultasi')
                    ->restrictOnDelete();
            }
        );

        // ==================================================
        // 4. HAPUS TABEL POLA JADWAL
        // ==================================================

        Schema::dropIfExists(
            'pola_jadwal_konsultasi'
        );
    }
};
