<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengaduan extends Model
{
    // =====================================================
    // 1. NAMA TABEL
    // =====================================================

    protected $table = 'pengaduans';


    // =====================================================
    // 2. ATRIBUT PENGADUAN
    // =====================================================

    protected $fillable = [

        // Identitas laporan

        'nomor_laporan',
        'user_id',


        // =============================================
        // INFORMASI PELAPORAN
        // =============================================

        'email_pelapor',
        'tempat_pelaporan',


        // =============================================
        // IDENTITAS PELAPOR
        // =============================================

        'nama_pelapor',
        'identitas_pelapor',
        'jenis_kelamin_pelapor',
        'tempat_lahir_pelapor',
        'tanggal_lahir_pelapor',

        'status_pelapor',
        'status_pelapor_lainnya',

        // Informasi akademik pelapor

        'fakultas_pelapor',
        'prodi_pelapor',
        'asal_pelapor_lainnya',

        // Informasi kontak dan hubungan pelapor

        'telepon_pelapor',
        'hubungan_dengan_korban',
        'uraian_hubungan_lainnya',
        'bersedia_dihubungi',

        // Kebutuhan pendampingan psikologis
        'membutuhkan_pendampingan',
        'kebutuhan_pendampingan_diisi_pada',


        // =============================================
        // IDENTITAS TERLAPOR
        // =============================================

        'nama_terlapor',

        'status_terlapor',
        'status_terlapor_lainnya',

        'jenis_kelamin_terlapor',
        'telepon_terlapor',

        // Informasi akademik terlapor

        'fakultas_terlapor',
        'prodi_terlapor',
        'asal_terlapor_lainnya',


        // =============================================
        // DETAIL KEJADIAN
        // =============================================

        'jenis_kekerasan',
        'tanggal_kejadian',
        'uraian_kejadian',


        // =============================================
        // PERNYATAAN DAN STATUS LAPORAN
        // =============================================

        'pernyataan',
        'status_laporan',

    ];


    // =====================================================
    // 3. KONFIGURASI HASIL PENANGANAN
    // =====================================================

    public const HASIL_PENANGANAN = [

        'sanksi' =>
            'Rekomendasi Sanksi',

        'tanpa_sanksi' =>
            'Tanpa Sanksi',

        'tidak_dapat_ditindaklanjuti' =>
            'Tidak Dapat Ditindaklanjuti',

    ];


    // =====================================================
    // 4. TINGKAT SANKSI
    // =====================================================

    public const TINGKAT_SANKSI = [

        'ringan' => 'Ringan',

        'sedang' => 'Sedang',

        'berat' => 'Berat',

    ];


    // =====================================================
    // 5. BENTUK SANKSI MAHASISWA
    // =====================================================

    public const SANKSI_MAHASISWA = [

        'ringan' => [

            'pembinaan' =>
                'Pembinaan',

            'permohonan_maaf' =>
                'Permohonan Maaf',

            'skorsing_percobaan' =>
                'Skorsing Percobaan',

        ],

        'sedang' => [

            'skorsing_penuh' =>
                'Skorsing Penuh',

        ],

        'berat' => [

            'pemberhentian_tetap' =>
                'Pemberhentian Tetap',

        ],

    ];


    // =====================================================
    // 6. BENTUK SANKSI DOSEN DAN TENAGA KEPENDIDIKAN
    // =====================================================

    public const SANKSI_DOSEN_TENDIK = [

        'ringan' => [

            'pembinaan' =>
                'Pembinaan',

            'sp_1' =>
                'SP 1',

        ],

        'sedang' => [

            'sp_2' =>
                'SP 2',

            'penurunan_jabatan_akademik' =>
                'Penurunan Jabatan Akademik',

            'penurunan_jabatan_fungsional' =>
                'Penurunan Jabatan Fungsional',

        ],

        'berat' => [

            'sp_3' =>
                'SP 3',

        ],

    ];


    // =====================================================
    // 7. KONVERSI TIPE DATA
    // =====================================================

    protected function casts(): array
    {
        return [

            // Informasi pelapor

            'tanggal_lahir_pelapor' => 'date',


            // Informasi kejadian

            'tanggal_kejadian' => 'date',


            // Pernyataan pelaporan

            'pernyataan' => 'boolean',

            // Kebutuhan pendampingan psikologis
            'membutuhkan_pendampingan' => 'boolean',
            'kebutuhan_pendampingan_diisi_pada' => 'datetime',


            // Metadata wawancara

            'wawancara_dicatat_pada' => 'datetime',

            'wawancara_diperbarui_pada' => 'datetime',


            // Metadata investigasi

            'investigasi_dicatat_pada' => 'datetime',

            'investigasi_diperbarui_pada' => 'datetime',


            // Metadata rekomendasi

            'rekomendasi_dicatat_pada' => 'datetime',

            'rekomendasi_diperbarui_pada' => 'datetime',


            // Dokumen pendukung

            'dokumen_rekomendasi_ukuran' => 'integer',

        ];
    }


    // =====================================================
    // 8. NORMALISASI STATUS TERLAPOR
    // =====================================================

    private static function normalisasiStatusTerlapor(
        ?string $statusTerlapor
    ): string {

        $status = mb_strtolower(
            trim($statusTerlapor ?? '')
        );

        return preg_replace(
            '/\s+/',
            ' ',
            $status
        ) ?? '';
    }


    // =====================================================
    // 9. DAFTAR SANKSI BERDASARKAN STATUS TERLAPOR
    // =====================================================

    public static function daftarSanksi(
        ?string $statusTerlapor
    ): array {

        $status = self::normalisasiStatusTerlapor(
            $statusTerlapor
        );

        return match ($status) {

            'mahasiswa' =>
                self::SANKSI_MAHASISWA,

            'dosen',
            'tenaga_kependidikan',
            'tenaga kependidikan',
            'tendik' =>
                self::SANKSI_DOSEN_TENDIK,

            default => [],

        };
    }


    // =====================================================
    // 10. DAFTAR BENTUK SANKSI BERDASARKAN TINGKAT
    // =====================================================

    public static function daftarBentukSanksi(
        ?string $statusTerlapor,
        ?string $tingkatSanksi
    ): array {

        $daftarSanksi = self::daftarSanksi(
            $statusTerlapor
        );

        $tingkat = mb_strtolower(
            trim($tingkatSanksi ?? '')
        );

        return $daftarSanksi[$tingkat] ?? [];
    }


    // =====================================================
    // 11. LABEL HASIL PENANGANAN
    // =====================================================

    public function labelHasilPenanganan(): string
    {
        return self::HASIL_PENANGANAN[
            $this->hasil_penanganan ?? ''
        ] ?? 'Belum Ditentukan';
    }


    // =====================================================
    // 12. LABEL TINGKAT SANKSI
    // =====================================================

    public function labelTingkatSanksi(): string
    {
        return self::TINGKAT_SANKSI[
            $this->tingkat_sanksi ?? ''
        ] ?? '-';
    }


    // =====================================================
    // 13. LABEL BENTUK SANKSI
    // =====================================================

    public function labelBentukSanksi(): string
    {
        $daftarBentuk = self::daftarBentukSanksi(

            $this->status_terlapor,

            $this->tingkat_sanksi

        );

        return $daftarBentuk[
            $this->bentuk_sanksi ?? ''
        ] ?? '-';
    }


    // =====================================================
    // 14. RELASI AKUN PENGGUNA
    // =====================================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class
        );
    }


    // =====================================================
    // 15. RELASI BUKTI PENGADUAN
    // =====================================================

    public function bukti(): HasMany
    {
        return $this->hasMany(
            BuktiPengaduan::class
        );
    }


    // =====================================================
    // 16. RELASI RIWAYAT PENGADUAN
    // =====================================================

    public function riwayat(): HasMany
    {
        return $this->hasMany(
            RiwayatPengaduan::class
        )

            ->orderBy('waktu_status')

            ->orderBy('id');
    }


    // =====================================================
    // 17. RELASI KATEGORI AWAL PENGADUAN
    // =====================================================

    public function kategoriAwal(): BelongsToMany
    {
        return $this->belongsToMany(

            KategoriPengaduan::class,

            'pengaduan_kategori_awal',

            'pengaduan_id',

            'kategori_id'

        )

            ->withPivot([

                'id',

                'keterangan_lainnya',

            ])

            ->withTimestamps()

            ->orderBy('kategori_pengaduan.urutan')

            ->orderBy('kategori_pengaduan.id');
    }


    // =====================================================
    // 18. RELASI KATEGORI RESMI PENGADUAN
    // =====================================================

    public function kategoriResmi(): BelongsToMany
    {
        return $this->belongsToMany(

            KategoriPengaduan::class,

            'pengaduan_kategori_resmi',

            'pengaduan_id',

            'kategori_id'

        )

            ->withPivot([

                'id',

                'keterangan_lainnya',

                'ditetapkan_oleh',

                'ditetapkan_pada',

            ])

            ->withTimestamps()

            ->orderBy('kategori_pengaduan.urutan')

            ->orderBy('kategori_pengaduan.id');
    }


    // =====================================================
    // 19. RELASI RIWAYAT PERUBAHAN KATEGORI
    // =====================================================

    public function riwayatKategori(): HasMany
    {
        return $this->hasMany(

            RiwayatKategoriPengaduan::class,

            'pengaduan_id'

        )

            ->orderBy('diubah_pada')

            ->orderBy('id');
    }

    // =====================================================
    // 20. RELASI DOKUMEN PENDUKUNG REKOMENDASI
    // =====================================================

    public function dokumenRekomendasi(): HasMany
    {
        return $this->hasMany(
            DokumenRekomendasi::class,
            'pengaduan_id'
        )
            ->orderBy('id');
    }

    // =====================================================
    // 21. RELASI HASIL PEMERIKSAAN AWAL DASS-21
    // =====================================================

    public function hasilDass21(): HasMany
    {
        return $this->hasMany(
            HasilDass21::class,
            'pengaduan_id'
        );
    }

    // =====================================================
    // 22. RELASI PERMINTAAN PENDAMPINGAN PSIKOLOGIS
    // =====================================================

    public function permintaanKonsultasi(): HasMany
    {
        return $this->hasMany(
            PermintaanKonsultasi::class,
            'pengaduan_id'
        );
    }

    // =====================================================
    // 23. SUMBER DATA TERPUSAT STATISTIK KATEGORI
    // =====================================================

    public static function labelKategoriStatistik(): array
    {
        return DB::table('kategori_pengaduan')
            ->where('is_active', true)
            ->orderByRaw("CASE WHEN kode_kategori = 'lainnya' THEN 1 ELSE 0 END")
            ->orderBy('urutan')->orderBy('id')
            ->pluck('nama_kategori', 'kode_kategori')->all();
    }

    public static function statistikKategori(Builder $query): Collection
    {
        // Prioritas per laporan: resmi, awal, lalu kolom historis.
        // Filter periode tetap berasal dari query pengaduan pemanggil.
        $laporan = (clone $query)->select('pengaduans.id', 'pengaduans.jenis_kekerasan')->toBase();

        $resmi = DB::query()->fromSub(clone $laporan, 'p')
            ->join('pengaduan_kategori_resmi as r', 'r.pengaduan_id', '=', 'p.id')
            ->join('kategori_pengaduan as k', 'k.id', '=', 'r.kategori_id')
            ->where('k.is_active', true)
            ->select('p.id as pengaduan_id', 'k.kode_kategori as jenis_kekerasan');

        $awal = DB::query()->fromSub(clone $laporan, 'p')
            ->join('pengaduan_kategori_awal as a', 'a.pengaduan_id', '=', 'p.id')
            ->join('kategori_pengaduan as k', 'k.id', '=', 'a.kategori_id')
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('pengaduan_kategori_resmi as r')
                    ->whereColumn('r.pengaduan_id', 'p.id');
            })
            ->where('k.is_active', true)
            ->select('p.id as pengaduan_id', 'k.kode_kategori as jenis_kekerasan');

        $historis = DB::query()->fromSub(clone $laporan, 'p')
            ->leftJoin('kategori_pengaduan as k', 'k.kode_kategori', '=', 'p.jenis_kekerasan')
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('pengaduan_kategori_resmi as r')
                    ->whereColumn('r.pengaduan_id', 'p.id');
            })
            ->whereNotExists(function ($q) {
                $q->selectRaw('1')->from('pengaduan_kategori_awal as a')
                    ->whereColumn('a.pengaduan_id', 'p.id');
            })
            ->whereNotNull('p.jenis_kekerasan')
            ->whereRaw("TRIM(p.jenis_kekerasan) <> ''")
            ->select('p.id as pengaduan_id')
            ->where('k.is_active', true)
            ->selectRaw('k.kode_kategori as jenis_kekerasan');

        return DB::query()->fromSub($resmi->unionAll($awal)->unionAll($historis), 'kategori_efektif')
            ->select('jenis_kekerasan')
            ->selectRaw('COUNT(DISTINCT pengaduan_id) AS jumlah')
            ->groupBy('jenis_kekerasan')
            ->orderByRaw("CASE WHEN jenis_kekerasan = 'lainnya' THEN 1 ELSE 0 END")
            ->orderByDesc('jumlah')->orderBy('jenis_kekerasan')->get();
    }
}
