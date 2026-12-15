<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class StatistikLaporanController extends Controller
{
    // =====================================================
    // 1. KONFIGURASI
    // =====================================================

    private const ROLE_PENGELOLA = [
        'divisi_penanganan',
        'divisi_riset',
    ];


    // Referensi pilihan resmi pada formulir Pengaduan.
    private const UNIT_PRODI = [

            'Fakultas Teknik' => [
                'S1 Teknik Sipil',
                'S1 Arsitektur',
                'S1 Teknik Mesin',
                'S1 Teknik Elektro',
                'S1 Teknik Industri',
                'S2 Teknik Sipil',
                'S2 Arsitektur',
                'S2 Teknik Mesin',
                'S2 Teknik Elektro',
                'S2 Teknik Industri',
                'S3 Teknik Elektro',
                'Profesi Insinyur',
                'Profesi Arsitektur',
            ],

            'Fakultas Ekonomi dan Bisnis' => [
                'D3 Manajemen',
                'D3 Akuntansi',
                'S1 Manajemen',
                'S1 Akuntansi',
                'S2 Manajemen',
                'S2 Akuntansi',
                'S3 Manajemen',
            ],

            'Fakultas Ilmu Komunikasi' => [
                'S1 Ilmu Komunikasi',
                'S2 Ilmu Komunikasi',
                'S3 Ilmu Komunikasi',
            ],

            'Fakultas Ilmu Komputer' => [
                'S1 Teknik Informatika',
                'S1 Sistem Informasi',
                'S2 Sains Data',
            ],

            'Fakultas Psikologi' => [
                'S1 Psikologi',
            ],

            'Fakultas Desain dan Seni Kreatif' => [
                'S1 Desain Produk',
                'S1 Desain Interior',
                'S1 Desain Komunikasi Visual',
            ],

        ];

    private const UNIT_KERJA = [

            'Biro Penerimaan Mahasiswa',
            'Biro Pembelajaran',
            'Biro Administrasi Keuangan',
            'Biro Kemahasiswaan',
            'Biro Operasional Perkuliahan',
            'Biro Sarana dan Prasarana',
            'Biro Kewirausahaan',
            'Biro Teknologi Informasi',
            'Biro Karir, Hubungan dan Penelusuran Alumni',
            'Biro Kepuasan Pengguna',
            'Biro Kerja Sama',
            'Biro Humas',
            'Biro Administrasi dan Pengembangan Sumber Daya Manusia',
            'Perpustakaan',
            'Lembaga Penelitian dan Pengabdian kepada Masyarakat',
            'Lembaga Sertifikasi Profesi',
            'Pusat Pengembangan Institusi',
            'Sekretariat Universitas',
            'Biro Kampus Cabang',

        ];
    private const TAHUN_AWAL_AKADEMIK = 2024;
    private const BULAN_AWAL = 9;

    private const JUMLAH_BULAN_AKADEMIK = 12;

    private const URUTAN_TINGKAT = [
        'ringan' => 1,
        'sedang' => 2,
        'berat' => 3,
    ];

    private const KELOMPOK_CIVITAS = [
        'mahasiswa' => 'Mahasiswa',
        'dosen_tendik' => 'Dosen dan Tendik',
    ];


    // =====================================================
    // 2. PEMERIKSAAN HAK AKSES
    // =====================================================

    private function periksaAkses(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->is_active
            && in_array(
                $user->role?->name,
                self::ROLE_PENGELOLA,
                true
            ),
            403,
            'Anda tidak memiliki akses ke Statistik Laporan.'
        );
    }


    // =====================================================
    // 3. HALAMAN STATISTIK LAPORAN
    // =====================================================

    public function index(Request $request)
    {
        $this->periksaAkses($request);

        $isDivisiRiset =
            $request->user()?->role?->name === 'divisi_riset';

        // Kedua divisi memiliki akses statistik agregat.

        $bolehLihatDemografi = true;

        $model = new Pengaduan();
        $tabel = $model->getTable();


        // =================================================
        // 4. FILTER TAHUN AKADEMIK
        // =================================================

        $sekarang = Carbon::now('Asia/Jakarta');

        $tahunAkademikSekarang =
            $sekarang->month >= self::BULAN_AWAL
                ? $sekarang->year
                : $sekarang->year - 1;

        // Urutan filter mengikuti Dashboard Divisi Penanganan.
        $pilihanTahun = range(
            self::TAHUN_AWAL_AKADEMIK,
            $tahunAkademikSekarang
        );

        $inputTahun = $request->query('tahun', 'semua');

        $opsiValid = array_map('strval', $pilihanTahun);

        $tahun = 'semua';

        if (is_scalar($inputTahun)) {
            $inputTahun = trim((string) $inputTahun);

            if (in_array($inputTahun, $opsiValid, true)) {
                $tahun = (int) $inputTahun;
            }
        }

        $seluruhPeriode = $tahun === 'semua';

        $labelPeriode = $seluruhPeriode
            ? 'Seluruh Periode'
            : $tahun . '/' . ($tahun + 1);


        // =====================================================
        // 5. BATAS PERIODE AKADEMIK
        // =====================================================

        // Khusus Seluruh Periode, rentang grafik mencakup
        // seluruh tahun akademik sejak 2024/2025 dan data historis.
        $tahunAwalGrafik = $seluruhPeriode
            ? $pilihanTahun[0]
            : $tahun;

        $tahunAkhirGrafik = $seluruhPeriode
            ? $tahunAkademikSekarang
            : $tahun;

        if ($seluruhPeriode) {
            $rentangData = Pengaduan::query()
                ->selectRaw('MIN(created_at) AS tanggal_awal, MAX(created_at) AS tanggal_akhir')
                ->first();

            if ($rentangData?->tanggal_awal) {
                $tanggalAwalData = Carbon::parse(
                    $rentangData->tanggal_awal,
                    'Asia/Jakarta'
                );

                $tahunAwalData = $tanggalAwalData->month >= self::BULAN_AWAL
                    ? $tanggalAwalData->year
                    : $tanggalAwalData->year - 1;

                $tahunAwalGrafik = min($tahunAwalGrafik, $tahunAwalData);
            }

            if ($rentangData?->tanggal_akhir) {
                $tanggalAkhirData = Carbon::parse(
                    $rentangData->tanggal_akhir,
                    'Asia/Jakarta'
                );

                $tahunAkhirData = $tanggalAkhirData->month >= self::BULAN_AWAL
                    ? $tanggalAkhirData->year
                    : $tanggalAkhirData->year - 1;

                $tahunAkhirGrafik = max($tahunAkhirGrafik, $tahunAkhirData);
            }
        }

        $awal = Carbon::create(
            $tahunAwalGrafik, self::BULAN_AWAL, 1, 0, 0, 0, 'Asia/Jakarta'
        );

        $akhir = Carbon::create(
            $tahunAkhirGrafik + 1, self::BULAN_AWAL, 1, 0, 0, 0, 'Asia/Jakarta'
        );

        $jumlahBulan = ($tahunAkhirGrafik - $tahunAwalGrafik + 1)
            * self::JUMLAH_BULAN_AKADEMIK;

        $labelRentangBulanan = $awal->copy()->locale('id')->translatedFormat('F Y')
            . ' – '
            . $akhir->copy()->subMonth()->locale('id')->translatedFormat('F Y');

        // Seluruh Periode tidak membatasi tanggal laporan,
        // sama seperti filter Dashboard.
        $queryPeriode = function () use ($seluruhPeriode, $awal, $akhir): Builder {
            $query = Pengaduan::query();

            if (!$seluruhPeriode) {
                $query->where('created_at', '>=', $awal)
                    ->where('created_at', '<', $akhir);
            }

            return $query;
        };


        // =================================================
        // 6. TOTAL LAPORAN
        // =================================================

        $totalLaporan = $queryPeriode()->count();


        // =================================================
        // 7. IDENTIFIKASI KOLOM DATABASE
        // =================================================

        $kolomStatus = $this->cariKolom(
            $tabel,
            [
                'status_laporan',
                'status_pengaduan',
                'status',
            ]
        );

        $kolomKategori = $this->cariKolom(
            $tabel,
            [
                'kategori_pengaduan',
                'jenis_pengaduan',
                'jenis_kekerasan',
                'kategori',
                'jenis_kasus',
            ]
        );


        // =================================================
        // 8. KOLOM STATISTIK PELAPOR
        // =================================================

        $kolomGenderPelapor = $this->cariKolom(
            $tabel,
            ['jenis_kelamin_pelapor']
        );

        $kolomStatusPelapor = $this->cariKolom(
            $tabel,
            ['status_pelapor']
        );


        // =================================================
        // 9. KOLOM STATISTIK TERLAPOR
        // =================================================

        $kolomGenderTerlapor = $this->cariKolom(
            $tabel,
            [
                'jenis_kelamin_terlapor',
                'gender_terlapor',
                'jenis_kelamin_pelaku',
            ]
        );

        $kolomStatusTerlapor = $this->cariKolom(
            $tabel,
            [
                'status_terlapor',
                'status_civitas_terlapor',
                'status_pelaku',
            ]
        );


        // =================================================
        // 10. STATISTIK STATUS LAPORAN
        // =================================================

        $statusLaporan = $this->kelompokkan(
            $queryPeriode(),
            $kolomStatus
        );

        $laporanSelesai = 0;
        $laporanBaru = 0;

        foreach ($statusLaporan as $status => $jumlah) {

            $nilai = strtolower(
                str_replace(
                    ' ',
                    '_',
                    trim($status)
                )
            );

            if (in_array(
                $nilai,
                [
                    'selesai',
                    'closed',
                    'ditutup',
                    'resolved',
                ],
                true
            )) {
                $laporanSelesai += $jumlah;
            }

            if (in_array(
                $nilai,
                [
                    'laporan_masuk',
                    'baru',
                    'pending',
                    'menunggu',
                    'menunggu_verifikasi',
                ],
                true
            )) {
                $laporanBaru += $jumlah;
            }
        }

        $laporanDalamProses = max(
            0,
            $totalLaporan
                - $laporanBaru
                - $laporanSelesai
        );


        // =================================================
        // 11. PERSENTASE LAPORAN SELESAI
        // =================================================

        $persenSelesai =
            $kolomStatus && $totalLaporan > 0
                ? round(
                    ($laporanSelesai / $totalLaporan) * 100
                )
                : null;


        // =================================================
        // 12. LAPORAN PER TAHUN AKADEMIK
        // =================================================

        $laporanTahunan = [];

        $tahunPerbandingan = $seluruhPeriode
            ? range($tahunAwalGrafik, $tahunAkhirGrafik)
            : $pilihanTahun;

        foreach ($tahunPerbandingan as $tahunItem) {

            $mulai = Carbon::create(
                $tahunItem,
                self::BULAN_AWAL,
                1,
                0,
                0,
                0,
                'Asia/Jakarta'
            );

            $selesai = $mulai->copy()->addYear();

            $laporanTahunan[] = [
                'label' =>
                    $tahunItem . '/' . ($tahunItem + 1),

                'jumlah' => Pengaduan::query()
                    ->where('created_at', '>=', $mulai)
                    ->where('created_at', '<', $selesai)
                    ->count(),
            ];
        }

        $maksimumTahunan = max([
            1,
            ...array_column($laporanTahunan, 'jumlah'),
        ]);


        // =================================================
        // 13. STATISTIK JENIS PENGADUAN
        // =================================================

        $labelKategori = Pengaduan::labelKategoriStatistik();
        $jenisPengaduan = [];
        foreach (Pengaduan::statistikKategori($queryPeriode()) as $item) {
            $label = $labelKategori[$item->jenis_kekerasan] ?? 'Lainnya';
            $jenisPengaduan[$label] = ($jenisPengaduan[$label] ?? 0) + (int) $item->jumlah;
        }
        arsort($jenisPengaduan);

        // Kategori Lainnya selalu berada di urutan terakhir.
        if (array_key_exists('Lainnya', $jenisPengaduan)) {
            $jumlahLainnya = $jenisPengaduan['Lainnya'];
            unset($jenisPengaduan['Lainnya']);
            $jenisPengaduan['Lainnya'] = $jumlahLainnya;
        }

        $statistikKategoriDisembunyikan = false;

        $maksimumKategori = max([
            1,
            ...array_values($jenisPengaduan),
        ]);


        // =================================================
        // 14. STATISTIK LAPORAN PER BULAN
        // =================================================

        $laporanBulanan = [];

        for ($i = 0; $i < $jumlahBulan; $i++) {

            $bulan = $awal
                ->copy()
                ->addMonths($i);

            $bulanBerikutnya = $bulan
                ->copy()
                ->addMonth();

            $laporanBulanan[] = [
                'label' => $bulan
                    ->locale('id')
                    ->translatedFormat($seluruhPeriode ? 'M Y' : 'M'),

                'nomor_bulan' => $bulan->month,

                'jumlah' => $queryPeriode()
                    ->where('created_at', '>=', $bulan)
                    ->where('created_at', '<', $bulanBerikutnya)
                    ->count(),
            ];
        }

        $maksimumBulanan = max([
            1,
            ...array_column($laporanBulanan, 'jumlah'),
        ]);


        // =================================================
        // 15. STATISTIK PELAPOR
        // =================================================

        $genderPelapor = $this->kelompokkan(
            $queryPeriode(),
            $kolomGenderPelapor
        );

        $statusPelapor = $this->kelompokkan(
            $queryPeriode(),
            $kolomStatusPelapor
        );

        $totalGenderPelapor = array_sum(
            array_values($genderPelapor)
        );

        $totalStatusPelapor = array_sum(
            array_values($statusPelapor)
        );

        $maksimumStatusPelapor = max([
            1,
            ...array_values($statusPelapor),
        ]);


        // =================================================
        // 16. STATISTIK TERLAPOR
        // =================================================

        $genderTerlapor = $this->kelompokkan(
            $queryPeriode(),
            $kolomGenderTerlapor
        );

        $statusTerlapor = $this->kelompokkan(
            $queryPeriode(),
            $kolomStatusTerlapor
        );

        $totalGenderTerlapor = array_sum(
            array_values($genderTerlapor)
        );

        $totalStatusTerlapor = array_sum(
            array_values($statusTerlapor)
        );

        $maksimumStatusTerlapor = max([
            1,
            ...array_values($statusTerlapor),
        ]);


        // =================================================
        // 17. TOTAL DATA PELAPOR
        // =================================================

        $totalDataPelapor = $this->hitungDataTerisi(
            $queryPeriode(),
            [
                $kolomGenderPelapor,
                $kolomStatusPelapor,
            ]
        );


        // =================================================
        // 18. TOTAL DATA TERLAPOR
        // =================================================

        $totalDataTerlapor = $this->hitungDataTerisi(
            $queryPeriode(),
            [
                $kolomGenderTerlapor,
                $kolomStatusTerlapor,
            ]
        );


        // =================================================
        // DISTRIBUSI PENGADUAN BERDASARKAN UNIT AKADEMIK
        // =================================================

        $distribusiUnitAkademik = $this->hitungDistribusiUnitAkademik(
            $queryPeriode(),
            $tabel
        );

        // =================================================
        // 19. STATISTIK REKOMENDASI SANKSI
        // =================================================

        // Satu proses agregasi digunakan untuk:
        // - Total rekomendasi sanksi
        // - Tingkat sanksi
        // - Bentuk sanksi
        // - Pengelompokan civitas
        // - Tren rekomendasi sanksi per bulan

        $statistikSanksi = $this->hitungStatistikSanksi(
            $queryPeriode(),
            $tabel,
            $totalLaporan,
            $awal,
            $jumlahBulan,
            $seluruhPeriode
        );

        $kolomSanksiTersedia =
            $statistikSanksi['tersedia'];

        $statistikSanksiDisembunyikan = false;

        $statistikTingkatSanksi =
            $statistikSanksi['tingkat'];

        $statistikBentukSanksi =
            $statistikSanksi['bentuk'];

        $totalRekomendasiSanksi =
            $statistikSanksi['total_sanksi'];

        $totalTanpaSanksi =
            $statistikSanksi['tanpa_sanksi'];

        $totalTidakDapatDitindaklanjuti =
            $statistikSanksi['tidak_dapat_ditindaklanjuti'];

        $totalRekomendasiTercatat =
            $statistikSanksi['total_rekomendasi'];

        $totalBelumAdaRekomendasi =
            $statistikSanksi['belum_ada_rekomendasi'];

        $totalRekomendasiBelumLengkap =
            $statistikSanksi['belum_lengkap'];

        $maksimumTingkatSanksi = max([
            1,
            ...array_column(
                $statistikTingkatSanksi,
                'jumlah'
            ),
        ]);

        $maksimumBentukSanksi = max([
            1,
            ...array_column(
                $statistikBentukSanksi,
                'jumlah'
            ),
        ]);


        // =================================================
        // 20. STATISTIK BERDASARKAN CIVITAS
        // =================================================

        $statistikSanksiCivitas =
            $statistikSanksi['civitas'];

        $statistikSanksiMahasiswa =
            $statistikSanksiCivitas['mahasiswa'] ?? [];

        $statistikSanksiDosenTendik =
            $statistikSanksiCivitas['dosen_tendik'] ?? [];

        $totalSanksiMahasiswa =
            $statistikSanksiMahasiswa['total_sanksi'] ?? 0;

        $totalSanksiDosenTendik =
            $statistikSanksiDosenTendik['total_sanksi'] ?? 0;


        // =================================================
        // 21. TREN REKOMENDASI SANKSI PER BULAN
        // =================================================

        $trenRekomendasiSanksi =
            $statistikSanksi['tren_bulanan'];

        // Periode aktif dan seluruh periode menggunakan bulan berjalan.
        // Tahun akademik lampau menggunakan bulan Agustus terakhir.
        $indeksBulanKpi = $seluruhPeriode || $tahun === $tahunAkademikSekarang
            ? min(
                $jumlahBulan - 1,
                max(
                    0,
                    ($sekarang->year - $awal->year) * 12
                        + $sekarang->month - $awal->month
                )
            )
            : $jumlahBulan - 1;

        $kpiRekomendasiSanksi = [];

        foreach (self::KELOMPOK_CIVITAS as $kode => $label) {

            $dataBulanan =
                $trenRekomendasiSanksi[$kode] ?? [];

            $kpiRekomendasiSanksi[$kode] =
                $this->buatKpiTrenSanksi(
                    $dataBulanan,
                    (int) (
                        $statistikSanksiCivitas[$kode]['total_sanksi']
                        ?? 0
                    ),
                    $indeksBulanKpi
                );

            if (isset($statistikSanksiCivitas[$kode])) {

                $statistikSanksiCivitas[$kode]['tren_bulanan'] =
                    $dataBulanan;

                $statistikSanksiCivitas[$kode]['kpi_tren'] =
                    $kpiRekomendasiSanksi[$kode];
            }
        }


        // =================================================
        // 22. KONFIGURASI KOMPATIBILITAS BLADE
        // =================================================

        $minimumKelompok = 0;


        // =================================================
        // 23. KIRIM DATA KE BLADE
        // =================================================

        return view(
            'dashboard.statistik-laporan',
            compact(
                // Tahun akademik.

                'tahun',
                'pilihanTahun',
                'labelPeriode',
                'seluruhPeriode',
                'labelRentangBulanan',

                // Statistik utama.

                'totalLaporan',
                'laporanSelesai',
                'laporanBaru',
                'laporanDalamProses',
                'persenSelesai',

                // Statistik tahunan.

                'laporanTahunan',
                'maksimumTahunan',

                // Statistik kategori.

                'jenisPengaduan',
                'maksimumKategori',

                // Statistik bulanan umum.

                'laporanBulanan',
                'maksimumBulanan',

                // Statistik pelapor.

                'genderPelapor',
                'statusPelapor',
                'totalGenderPelapor',
                'totalStatusPelapor',
                'maksimumStatusPelapor',

                // Statistik terlapor.

                'genderTerlapor',
                'statusTerlapor',
                'totalGenderTerlapor',
                'totalStatusTerlapor',
                'maksimumStatusTerlapor',

                // Total data terisi.

                'totalDataPelapor',
                'totalDataTerlapor',

                'distribusiUnitAkademik',

                // Informasi kolom database.

                'kolomStatus',
                'kolomKategori',
                'kolomGenderPelapor',
                'kolomStatusPelapor',
                'kolomGenderTerlapor',
                'kolomStatusTerlapor',

                // Statistik sanksi keseluruhan.

                'kolomSanksiTersedia',
                'statistikSanksiDisembunyikan',
                'statistikTingkatSanksi',
                'statistikBentukSanksi',
                'totalRekomendasiSanksi',
                'totalTanpaSanksi',
                'totalTidakDapatDitindaklanjuti',
                'totalRekomendasiTercatat',
                'totalBelumAdaRekomendasi',
                'totalRekomendasiBelumLengkap',
                'maksimumTingkatSanksi',
                'maksimumBentukSanksi',

                // Statistik civitas.

                'statistikSanksiCivitas',
                'statistikSanksiMahasiswa',
                'statistikSanksiDosenTendik',
                'totalSanksiMahasiswa',
                'totalSanksiDosenTendik',

                // Data grafik dan KPI.

                'trenRekomendasiSanksi',
                'kpiRekomendasiSanksi',

                // Hak akses.

                'isDivisiRiset',
                'bolehLihatDemografi',
                'minimumKelompok',
                'statistikKategoriDisembunyikan'
            )
        );
    }


    // =====================================================
    // 24. MENGHITUNG STATISTIK SANKSI
    // =====================================================

    private function hitungStatistikSanksi(
        Builder $query,
        string $tabel,
        int $totalLaporan,
        Carbon $awal,
        int $jumlahBulan,
        bool $seluruhPeriode
    ): array {

        // =================================================
        // A. STRUKTUR DEFAULT
        // =================================================

        $trenBulanan = $this->buatTrenBulananKosong($awal, $jumlahBulan, $seluruhPeriode);

        $statistik = [
            'tersedia' => false,
            'disembunyikan' => false,

            'tingkat' => [],
            'bentuk' => [],
            'civitas' => [],

            'total_sanksi' => 0,
            'tanpa_sanksi' => 0,
            'tidak_dapat_ditindaklanjuti' => 0,

            'total_rekomendasi' => 0,
            'belum_ada_rekomendasi' => 0,
            'belum_lengkap' => 0,

            'tren_bulanan' => $trenBulanan,
        ];


        // =================================================
        // B. VALIDASI KOLOM DATABASE
        // =================================================

        $kolomDibutuhkan = [
            'hasil_penanganan',
            'tingkat_sanksi',
            'bentuk_sanksi',
            'status_terlapor',
            'rekomendasi_akhir',
        ];

        if (!Schema::hasColumns(
            $tabel,
            $kolomDibutuhkan
        )) {
            return $statistik;
        }

        $statistik['tersedia'] = true;


        // =================================================
        // C. DAFTAR TINGKAT SANKSI
        // =================================================

        $daftarTingkat = Pengaduan::TINGKAT_SANKSI;

        $statistikTingkat = $this->buatStatistikTingkat(
            $daftarTingkat
        );


        // =================================================
        // D. DAFTAR SANKSI PER CIVITAS
        // =================================================

        $daftarSanksiModel = [

            'mahasiswa' => [
                'label' => 'Mahasiswa',
                'daftar' => Pengaduan::SANKSI_MAHASISWA,
            ],

            'dosen_tendik' => [
                'label' => 'Dosen dan Tenaga Kependidikan',
                'daftar' => Pengaduan::SANKSI_DOSEN_TENDIK,
            ],

        ];

        $statistikBentuk = [];
        $statistikCivitas = [];


        // =================================================
        // E. INISIALISASI KELOMPOK CIVITAS
        // =================================================

        foreach (
            $daftarSanksiModel as $kodeCivitas => $konfigurasi
        ) {

            $statistikCivitas[$kodeCivitas] = [
                'kode' => $kodeCivitas,
                'label' => $konfigurasi['label'],

                'total_sanksi' => 0,
                'tanpa_sanksi' => 0,
                'tidak_dapat_ditindaklanjuti' => 0,

                'total_rekomendasi' => 0,
                'belum_lengkap' => 0,

                'tingkat' => $this->buatStatistikTingkat(
                    $daftarTingkat
                ),

                'bentuk' => [],
            ];

            foreach (
                $konfigurasi['daftar'] as $tingkat => $daftarBentuk
            ) {

                foreach (
                    $daftarBentuk as $kodeBentuk => $labelBentuk
                ) {

                    $kunci = $tingkat . ':' . $kodeBentuk;

                    $dataBentuk = [
                        'kode' => $kodeBentuk,
                        'label' => $labelBentuk,
                        'tingkat' => $tingkat,

                        'label_tingkat' =>
                            $daftarTingkat[$tingkat] ?? $tingkat,

                        'jumlah' => 0,
                    ];

                    if (!isset($statistikBentuk[$kunci])) {
                        $statistikBentuk[$kunci] = $dataBentuk;
                    }

                    $statistikCivitas[
                        $kodeCivitas
                    ]['bentuk'][$kunci] = $dataBentuk;
                }
            }
        }


        // =================================================
        // F. QUERY AGREGAT REKOMENDASI
        // =================================================

        $dataRekomendasi = (clone $query)

            ->whereNotNull('rekomendasi_akhir')

            ->whereRaw("TRIM(rekomendasi_akhir) <> ''")

            ->select([
                'hasil_penanganan',
                'tingkat_sanksi',
                'bentuk_sanksi',
                'status_terlapor',
            ])

            ->selectRaw(
                'DATE(created_at) AS tanggal_statistik'
            )

            ->selectRaw(
                'COUNT(*) AS jumlah'
            )

            ->groupBy([
                'hasil_penanganan',
                'tingkat_sanksi',
                'bentuk_sanksi',
                'status_terlapor',
            ])

            ->groupByRaw(
                'DATE(created_at)'
            )

            ->get();


        // =================================================
        // G. INISIALISASI TOTAL
        // =================================================

        $totalSanksi = 0;
        $totalTanpaSanksi = 0;
        $totalTidakDapatDitindaklanjuti = 0;
        $totalRekomendasi = 0;
        $totalBelumLengkap = 0;


        // =================================================
        // H. PROSES HASIL AGREGASI
        // =================================================

        foreach ($dataRekomendasi as $item) {

            $jumlah = (int) $item->jumlah;

            $hasil = strtolower(
                trim((string) $item->hasil_penanganan)
            );

            $tingkat = strtolower(
                trim((string) $item->tingkat_sanksi)
            );

            $bentuk = strtolower(
                trim((string) $item->bentuk_sanksi)
            );

            $kodeCivitas = $this->normalisasiCivitas(
                $item->status_terlapor
            );

            $totalRekomendasi += $jumlah;

            $civitasDikenali = $kodeCivitas !== null
                && isset($statistikCivitas[$kodeCivitas]);


            // =============================================
            // H.1. REKOMENDASI SANKSI
            // =============================================

            if ($hasil === 'sanksi') {

                $daftarBentukValid =
                    Pengaduan::daftarBentukSanksi(
                        $item->status_terlapor,
                        $tingkat
                    );

                $kunciBentuk = $tingkat . ':' . $bentuk;

                $sanksiValid =
                    $civitasDikenali

                    && isset(
                        $statistikTingkat[$tingkat]
                    )

                    && array_key_exists(
                        $bentuk,
                        $daftarBentukValid
                    )

                    && isset(
                        $statistikBentuk[$kunciBentuk]
                    )

                    && isset(
                        $statistikCivitas[
                            $kodeCivitas
                        ]['bentuk'][$kunciBentuk]
                    );

                // Data yang tidak lengkap tidak
                // dipaksakan masuk kategori sanksi.

                if (!$sanksiValid) {

                    $totalBelumLengkap += $jumlah;

                    if ($civitasDikenali) {

                        $statistikCivitas[
                            $kodeCivitas
                        ]['belum_lengkap'] += $jumlah;
                    }

                    continue;
                }


                // Total keseluruhan.

                $totalSanksi += $jumlah;

                $statistikTingkat[
                    $tingkat
                ]['jumlah'] += $jumlah;

                $statistikBentuk[
                    $kunciBentuk
                ]['jumlah'] += $jumlah;


                // Total berdasarkan civitas.

                $statistikCivitas[
                    $kodeCivitas
                ]['total_sanksi'] += $jumlah;

                $statistikCivitas[
                    $kodeCivitas
                ]['tingkat'][$tingkat]['jumlah'] += $jumlah;

                $statistikCivitas[
                    $kodeCivitas
                ]['bentuk'][$kunciBentuk]['jumlah'] += $jumlah;


                // =========================================
                // H.1.a. TREN BULANAN
                // =========================================

                // Hanya rekomendasi sanksi valid
                // yang masuk grafik.
                //
                // Dasar bulan menggunakan created_at.

                if (!blank($item->tanggal_statistik)) {

                    $tanggalStatistik = Carbon::parse(
                        $item->tanggal_statistik,
                        'Asia/Jakarta'
                    );

                    $indeksBulan =
                        ($tanggalStatistik->year - $awal->year) * 12
                        + $tanggalStatistik->month
                        - $awal->month;

                    if (
                        $indeksBulan >= 0
                        && $indeksBulan < $jumlahBulan
                    ) {

                        $trenBulanan[
                            $kodeCivitas
                        ][$indeksBulan]['jumlah'] += $jumlah;
                    }
                }

                continue;
            }


            // =============================================
            // H.2. TANPA SANKSI
            // =============================================

            if ($hasil === 'tanpa_sanksi') {

                $totalTanpaSanksi += $jumlah;

                if ($civitasDikenali) {

                    $statistikCivitas[
                        $kodeCivitas
                    ]['tanpa_sanksi'] += $jumlah;
                }

                continue;
            }


            // =============================================
            // H.3. TIDAK DAPAT DITINDAKLANJUTI
            // =============================================

            if ($hasil === 'tidak_dapat_ditindaklanjuti') {

                $totalTidakDapatDitindaklanjuti += $jumlah;

                if ($civitasDikenali) {

                    $statistikCivitas[
                        $kodeCivitas
                    ]['tidak_dapat_ditindaklanjuti'] += $jumlah;
                }

                continue;
            }


            // =============================================
            // H.4. REKOMENDASI BELUM LENGKAP
            // =============================================

            $totalBelumLengkap += $jumlah;

            if ($civitasDikenali) {

                $statistikCivitas[
                    $kodeCivitas
                ]['belum_lengkap'] += $jumlah;
            }
        }


        // =================================================
        // I. LAPORAN BELUM MEMILIKI REKOMENDASI
        // =================================================

        $totalBelumAdaRekomendasi = max(
            0,
            $totalLaporan - $totalRekomendasi
        );


        // =================================================
        // J. PERSENTASE STATISTIK KESELURUHAN
        // =================================================

        $statistikTingkat = $this->tambahkanPersentase(
            $statistikTingkat,
            $totalSanksi
        );

        $statistikBentuk = $this->tambahkanPersentase(
            $statistikBentuk,
            $totalSanksi
        );

        $statistikBentuk = $this->urutkanBentukSanksi(
            $statistikBentuk
        );


        // =================================================
        // K. PERSENTASE PER CIVITAS
        // =================================================

        foreach (
            $statistikCivitas as $kodeCivitas => &$dataCivitas
        ) {

            $totalPerCivitas =
                $dataCivitas['total_sanksi'];

            $dataCivitas['tingkat'] =
                $this->tambahkanPersentase(
                    $dataCivitas['tingkat'],
                    $totalPerCivitas
                );

            $dataCivitas['bentuk'] =
                $this->tambahkanPersentase(
                    $dataCivitas['bentuk'],
                    $totalPerCivitas
                );

            $dataCivitas['bentuk'] =
                $this->urutkanBentukSanksi(
                    $dataCivitas['bentuk']
                );

            $dataCivitas['tingkat'] = array_values(
                $dataCivitas['tingkat']
            );

            $dataCivitas['maksimum_tingkat'] = max([
                1,
                ...array_column(
                    $dataCivitas['tingkat'],
                    'jumlah'
                ),
            ]);

            $dataCivitas['maksimum_bentuk'] = max([
                1,
                ...array_column(
                    $dataCivitas['bentuk'],
                    'jumlah'
                ),
            ]);
        }

        unset($dataCivitas);


        // =================================================
        // L. HASIL AKHIR
        // =================================================

        $statistik['tingkat'] = array_values(
            $statistikTingkat
        );

        $statistik['bentuk'] =
            $statistikBentuk;

        $statistik['civitas'] =
            $statistikCivitas;

        $statistik['total_sanksi'] =
            $totalSanksi;

        $statistik['tanpa_sanksi'] =
            $totalTanpaSanksi;

        $statistik['tidak_dapat_ditindaklanjuti'] =
            $totalTidakDapatDitindaklanjuti;

        $statistik['total_rekomendasi'] =
            $totalRekomendasi;

        $statistik['belum_ada_rekomendasi'] =
            $totalBelumAdaRekomendasi;

        $statistik['belum_lengkap'] =
            $totalBelumLengkap;

        $statistik['tren_bulanan'] =
            $trenBulanan;

        return $statistik;
    }


    // =====================================================
    // 25. MEMBUAT DATA TREN BULANAN KOSONG
    // =====================================================

    private function buatTrenBulananKosong(
        Carbon $awal,
        int $jumlahBulan,
        bool $seluruhPeriode
    ): array {

        $tren = [];

        foreach (self::KELOMPOK_CIVITAS as $kode => $label) {

            $tren[$kode] = [];

            for (
                $i = 0;
                $i < $jumlahBulan;
                $i++
            ) {

                $bulan = $awal
                    ->copy()
                    ->addMonths($i);

                $tren[$kode][] = [
                    'bulan' => $bulan->format('Y-m'),

                    'label' => $bulan
                        ->locale('id')
                        ->translatedFormat($seluruhPeriode ? 'M Y' : 'M'),

                    'label_lengkap' => $bulan
                        ->locale('id')
                        ->translatedFormat('F Y'),

                    'jumlah' => 0,
                ];
            }
        }

        return $tren;
    }


    // =====================================================
    // 26. MEMBUAT KPI TREN REKOMENDASI SANKSI
    // =====================================================

    private function buatKpiTrenSanksi(
        array $dataBulanan,
        int $totalSanksi,
        int $indeksBulan
    ): array {

        $bulanSekarang =
            $dataBulanan[$indeksBulan] ?? null;

        $bulanSebelumnya = $indeksBulan > 0
            ? ($dataBulanan[$indeksBulan - 1] ?? null)
            : null;

        $jumlahSekarang = (int) (
            $bulanSekarang['jumlah'] ?? 0
        );

        $jumlahSebelumnya = $bulanSebelumnya === null
            ? null
            : (int) ($bulanSebelumnya['jumlah'] ?? 0);

        $labelBulanSekarang =
            $bulanSekarang['label_lengkap'] ?? '-';

        $labelBulanSebelumnya =
            $bulanSebelumnya['label_lengkap'] ?? null;


        // Tidak tersedia pembanding untuk
        // September karena Agustus berada
        // di luar periode akademik terpilih.

        if ($jumlahSebelumnya === null) {

            return [
                'total' => $totalSanksi,
                'bulan_aktif' => $labelBulanSekarang,
                'bulan_pembanding' => null,
                'jumlah_bulan_aktif' => $jumlahSekarang,
                'jumlah_bulan_sebelumnya' => null,
                'selisih' => null,
                'persentase_perubahan' => null,
                'status' => 'tanpa_pembanding',
                'label_perubahan' => 'Belum ada pembanding',

                'keterangan_perubahan' =>
                    'Bulan sebelumnya berada di luar periode akademik.',
            ];
        }

        $selisih = $jumlahSekarang - $jumlahSebelumnya;


        // Pembagi nol tidak menghasilkan
        // persentase perubahan yang valid.

        if ($jumlahSebelumnya === 0) {

            return [
                'total' => $totalSanksi,
                'bulan_aktif' => $labelBulanSekarang,
                'bulan_pembanding' => $labelBulanSebelumnya,
                'jumlah_bulan_aktif' => $jumlahSekarang,
                'jumlah_bulan_sebelumnya' => 0,
                'selisih' => $selisih,
                'persentase_perubahan' => null,
                'status' => 'basis_nol',

                'label_perubahan' => $selisih > 0
                    ? '+' . $selisih . ' laporan'
                    : '0 laporan',

                'keterangan_perubahan' =>
                    'Persentase tidak dihitung karena bulan sebelumnya 0 laporan.',
            ];
        }

        $persentasePerubahan = round(
            ($selisih / $jumlahSebelumnya) * 100,
            1
        );

        $status = $selisih > 0
            ? 'naik'
            : ($selisih < 0 ? 'turun' : 'tetap');

        $labelPersentase = number_format(
            abs($persentasePerubahan),
            1,
            ',',
            '.'
        );

        $labelPersentase = rtrim(
            rtrim($labelPersentase, '0'),
            ','
        );

        return [
            'total' => $totalSanksi,
            'bulan_aktif' => $labelBulanSekarang,
            'bulan_pembanding' => $labelBulanSebelumnya,
            'jumlah_bulan_aktif' => $jumlahSekarang,
            'jumlah_bulan_sebelumnya' => $jumlahSebelumnya,
            'selisih' => $selisih,
            'persentase_perubahan' => $persentasePerubahan,
            'status' => $status,

            'label_perubahan' =>
                ($persentasePerubahan > 0 ? '+' : '')
                . $labelPersentase . '%',

            'keterangan_perubahan' =>
                'Dibandingkan dengan '
                . $labelBulanSebelumnya
                . '.',
        ];
    }


    // =====================================================
    // 27. MEMBUAT STRUKTUR TINGKAT SANKSI
    // =====================================================

    private function buatStatistikTingkat(
        array $daftarTingkat
    ): array {

        $data = [];

        foreach ($daftarTingkat as $kode => $label) {

            $data[$kode] = [
                'kode' => $kode,
                'label' => $label,
                'jumlah' => 0,
                'persentase' => 0,
            ];
        }

        return $data;
    }


    // =====================================================
    // 28. NORMALISASI STATUS CIVITAS
    // =====================================================

    private function normalisasiCivitas(
        ?string $status
    ): ?string {

        $nilai = mb_strtolower(
            trim((string) $status)
        );

        $nilai = str_replace(
            ['_', '-'],
            ' ',
            $nilai
        );

        $nilai = preg_replace(
            '/\s+/',
            ' ',
            $nilai
        );

        return match ($nilai) {

            'mahasiswa' => 'mahasiswa',

            'dosen',
            'tenaga kependidikan',
            'tendik' => 'dosen_tendik',

            default => null,
        };
    }


    // =====================================================
    // 29. MENGHITUNG PERSENTASE STATISTIK
    // =====================================================

    private function tambahkanPersentase(
        array $data,
        int $total
    ): array {

        foreach ($data as &$item) {

            $item['persentase'] = $total > 0
                ? round(
                    ($item['jumlah'] / $total) * 100,
                    1
                )
                : 0;
        }

        unset($item);

        return $data;
    }


    // =====================================================
    // 30. MENGURUTKAN BENTUK SANKSI
    // =====================================================

    private function urutkanBentukSanksi(
        array $data
    ): array {

        $data = array_values($data);

        usort(
            $data,
            function ($a, $b) {

                $urutanA = self::URUTAN_TINGKAT[
                    $a['tingkat']
                ] ?? 99;

                $urutanB = self::URUTAN_TINGKAT[
                    $b['tingkat']
                ] ?? 99;

                if ($urutanA !== $urutanB) {
                    return $urutanA <=> $urutanB;
                }

                return strcmp(
                    $a['label'],
                    $b['label']
                );
            }
        );

        return $data;
    }


    // =====================================================
    // 31. MENGHITUNG DATA DEMOGRAFI TERISI
    // =====================================================

    private function hitungDataTerisi(
        Builder $query,
        array $kolom
    ): int {

        $kolom = array_values(
            array_filter($kolom)
        );

        if (empty($kolom)) {
            return 0;
        }

        return $query
            ->where(function ($subQuery) use ($kolom) {

                foreach ($kolom as $namaKolom) {

                    $subQuery->orWhere(
                        function ($kondisi) use ($namaKolom) {

                            $kondisi
                                ->whereNotNull($namaKolom)
                                ->whereRaw(
                                    "TRIM({$namaKolom}) <> ''"
                                );
                        }
                    );
                }
            })
            ->count();
    }


    // =====================================================
    // 32. PEMERIKSAAN KOLOM DATABASE
    // =====================================================

    private function cariKolom(
        string $tabel,
        array $pilihan
    ): ?string {

        foreach ($pilihan as $kolom) {

            if (Schema::hasColumn($tabel, $kolom)) {
                return $kolom;
            }
        }

        return null;
    }


    // =====================================================
    // 33. MENGELOMPOKKAN DATA STATISTIK
    // =====================================================

    private function kelompokkan(
        Builder $query,
        ?string $kolom
    ): array {

        if (!$kolom) {
            return [];
        }

        $hasil = $query
            ->whereNotNull($kolom)
            ->select($kolom)
            ->selectRaw('COUNT(*) as jumlah')
            ->groupBy($kolom)
            ->orderByDesc('jumlah')
            ->get();

        $data = [];

        foreach ($hasil as $item) {

            $nilai = trim(
                (string) $item->{$kolom}
            );

            if ($nilai === '') {
                continue;
            }

            $label = ucwords(
                str_replace('_', ' ', $nilai)
            );

            $data[$label] =
                ($data[$label] ?? 0)
                + (int) $item->jumlah;
        }

        return $data;
    }

    // =====================================================
    // DISTRIBUSI UNIT AKADEMIK
    // =====================================================

    private function hitungDistribusiUnitAkademik(
        Builder $query,
        string $tabel
    ): array {
        $hasil = [];
        $fakultas = array_keys(self::UNIT_PRODI);
        $programStudi = array_values(array_unique(array_merge(
            ...array_values(self::UNIT_PRODI)
        )));

        // Pelapor dan terlapor dihitung terpisah.
        // Nama, nomor identitas dan isian bebas tidak dikirim ke grafik.
        foreach (['pelapor', 'terlapor'] as $pihak) {
            $status = 'status_' . $pihak;
            $asal = 'fakultas_' . $pihak;
            $prodi = 'prodi_' . $pihak;

            $konfigurasi = [
                'fakultas' => [
                    'kolom' => $asal,
                    'status' => ['mahasiswa'],
                    'pilihan' => $fakultas,
                ],
                'prodi' => [
                    'kolom' => $prodi,
                    'status' => ['mahasiswa'],
                    'pilihan' => $programStudi,
                ],
                'biro' => [
                    'kolom' => $asal,
                    'status' => ['tenaga_kependidikan', 'tenaga kependidikan', 'tendik'],
                    'pilihan' => self::UNIT_KERJA,
                ],
                'dosen' => [
                    'kolom' => $asal,
                    'status' => ['dosen'],
                    'pilihan' => $fakultas,
                ],
            ];

            foreach ($konfigurasi as $kode => $item) {
                $kolom = $item['kolom'];
                $tersedia = Schema::hasColumns($tabel, [$status, $kolom]);

                $hasil[$pihak][$kode] = [
                    'tersedia' => $tersedia,
                    'disembunyikan' => false,
                    'data' => [],
                ];

                if (!$tersedia) {
                    continue;
                }

                $baris = (clone $query)
                    ->whereIn($status, $item['status'])
                    ->whereIn($kolom, $item['pilihan'])
                    ->select($kolom)
                    ->selectRaw('COUNT(*) AS jumlah')
                    ->groupBy($kolom)
                    ->orderByDesc('jumlah')
                    ->orderBy($kolom)
                    ->get();

                foreach ($baris as $row) {
                    $label = (string) $row->{$kolom};
                    $jumlah = (int) $row->jumlah;

                    // Jangan ekspor label yang tidak dikenal meskipun
                    // kolasi database menganggapnya setara.
                    if (!in_array($label, $item['pilihan'], true)) {
                        continue;
                    }
                    // Semua kelompok valid ditampilkan tanpa threshold.

$hasil[$pihak][$kode]['data'][] = [
                        'label' => $label,
                        'jumlah' => $jumlah,
                    ];
                }
            }
        }

        return $hasil;
    }
}
