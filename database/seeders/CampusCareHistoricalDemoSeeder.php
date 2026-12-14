<?php

namespace Database\Seeders;

use App\Models\Pengaduan;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class CampusCareHistoricalDemoSeeder extends Seeder
{
    // ==========================================
    // 1. KONFIGURASI DATA SIMULASI
    // ==========================================

    private const EMAIL_DEMO =
        'historical-demo@campuscare.invalid';

    private const IDENTITAS_DEMO =
        'SIM-CAMPUSCARE-HISTORICAL';

    private const NAMA_DEMO =
        '[SIMULASI] Akun Historis CampusCare';

    private const PERIODE = [
        2024 => [
            'total' => 20,
            'baru' => 3,
            'proses' => 5,
            'bulanan' => [
                2, 2, 1, 2, 1, 2,
                2, 1, 2, 2, 1, 2,
            ],
        ],

        2025 => [
            'total' => 25,
            'baru' => 5,
            'proses' => 8,
            'bulanan' => [
                2, 3, 2, 2, 1, 2,
                2, 3, 2, 2, 2, 2,
            ],
        ],
    ];


    // ==========================================
    // 2. KATEGORI DAN SKENARIO PENGADUAN
    // ==========================================

    private const KATEGORI = [

        'perundungan',

        'permasalahan_kesehatan_mental',

        'kekerasan_psikis',

        'kekerasan_fisik',

        'perundungan',

        'kekerasan_seksual',

        'diskriminasi_intoleransi',

        'kebijakan_mengandung_kekerasan',

        'permasalahan_kesehatan_mental',

        'kekerasan_psikis',

        'kekerasan_fisik',

    ];

    private const SKENARIO = [

        'perundungan' =>
            'Skenario pengucilan dan perlakuan merendahkan '
            . 'dalam kegiatan kelompok akademik.',

        'permasalahan_kesehatan_mental' =>
            'Skenario tekanan akademik dan kesulitan '
            . 'mengelola kondisi emosional.',

        'kekerasan_psikis' =>
            'Skenario komunikasi intimidatif dan '
            . 'ucapan yang menimbulkan tekanan emosional.',

        'kekerasan_fisik' =>
            'Skenario perselisihan dalam kegiatan kampus '
            . 'yang melibatkan kontak fisik.',

        'kekerasan_seksual' =>
            'Skenario perilaku dan komunikasi bernuansa '
            . 'seksual yang tidak dikehendaki.',

        'diskriminasi_intoleransi' =>
            'Skenario perlakuan yang tidak setara '
            . 'dalam kegiatan akademik.',

        'kebijakan_mengandung_kekerasan' =>
            'Skenario penerapan aturan kegiatan '
            . 'yang berpotensi merugikan peserta.',

    ];


    // ==========================================
    // 3. TAHAPAN TRACKING
    // ==========================================

    private const TAHAPAN = [

        'laporan_masuk' =>
            'Laporan Dikirim',

        'pemeriksaan_awal' =>
            'Pemeriksaan Awal & Screening',

        'diterima_tim_penanganan' =>
            'Diterima Tim Penanganan',

        'wawancara_awal_pelapor' =>
            'Wawancara Awal Pelapor',

        'investigasi_lanjutan' =>
            'Investigasi & Pemeriksaan',

        'evaluasi' =>
            'Evaluasi Penanganan',

        'rekomendasi_akhir' =>
            'Rekomendasi Akhir',

        'selesai' =>
            'Penanganan Selesai',

    ];

    private const CATATAN_TRACKING = [

        'Data laporan simulasi diterima oleh sistem.',

        'Pemeriksaan awal pada skenario simulasi dilakukan.',

        'Laporan simulasi diterima untuk penanganan.',

        'Wawancara fiktif dan pencatatan informasi dilakukan.',

        'Pemeriksaan dan evaluasi bukti simulasi dilakukan.',

        'Hasil penanganan simulasi dievaluasi.',

        'Rekomendasi penanganan simulasi dicatat.',

        'Seluruh tahapan penanganan simulasi telah selesai.',

    ];


    // ==========================================
    // 4. IDENTITAS FIKTIF
    // ==========================================

    private const NAMA_FIKTIF = [

        'Arunika Senandika',
        'Nara Aksaloka',
        'Kirana Adinata',
        'Ranu Pradipta',
        'Nayara Arunika',
        'Revan Aksara',
        'Laras Anindita',
        'Bima Mahardika',
        'Svara Nirmala',
        'Damar Wicaksana',
        'Amara Prameswari',
        'Raka Adiwangsa',
        'Tara Anindira',
        'Arya Nawasena',
        'Alesha Candrakirana',
        'Naufal Adyatama',

    ];


    // ==========================================
    // 5. REFERENSI FAKULTAS DAN PROGRAM STUDI
    //
    // Menggunakan pilihan resmi yang tersedia
    // pada PengaduanController CampusCare.
    // ==========================================

    private const FAKULTAS_PRODI = [

        [
            'Fakultas Teknik',
            'S1 Teknik Sipil',
        ],

        [
            'Fakultas Teknik',
            'S1 Teknik Elektro',
        ],

        [
            'Fakultas Teknik',
            'S1 Teknik Industri',
        ],

        [
            'Fakultas Ekonomi dan Bisnis',
            'S1 Manajemen',
        ],

        [
            'Fakultas Ekonomi dan Bisnis',
            'S1 Akuntansi',
        ],

        [
            'Fakultas Ilmu Komunikasi',
            'S1 Ilmu Komunikasi',
        ],

        [
            'Fakultas Ilmu Komputer',
            'S1 Teknik Informatika',
        ],

        [
            'Fakultas Ilmu Komputer',
            'S1 Sistem Informasi',
        ],

        [
            'Fakultas Psikologi',
            'S1 Psikologi',
        ],

        [
            'Fakultas Desain dan Seni Kreatif',
            'S1 Desain Komunikasi Visual',
        ],

        [
            'Fakultas Desain dan Seni Kreatif',
            'S1 Desain Interior',
        ],

    ];

    private const BIRO_UNIT = [

        'Biro Administrasi Keuangan',

        'Biro Kemahasiswaan',

        'Biro Operasional Perkuliahan',

        'Biro Sarana dan Prasarana',

        'Biro Teknologi Informasi',

        'Biro Pembelajaran',

        'Perpustakaan',

        'Biro Administrasi dan Pengembangan Sumber Daya Manusia',

    ];

    private const STATUS_PELAPOR = [
        'mahasiswa',
        'mahasiswa',
        'dosen',
        'mahasiswa',
        'tenaga_kependidikan',
        'mahasiswa',
        'mahasiswa',
    ];

    private const STATUS_TERLAPOR = [
        'mahasiswa',
        'dosen',
        'mahasiswa',
        'tenaga_kependidikan',
        'mahasiswa',
    ];


    // ==========================================
    // 6. MENJALANKAN SEEDER
    // ==========================================

    public function run(): void
    {
        // --------------------------------------
        // A. KEAMANAN LINGKUNGAN
        // --------------------------------------

        if (!app()->environment([
            'local',
            'testing',
            'development',
            'demo',
        ])) {

            throw new RuntimeException(
                'Seeder historis hanya boleh dijalankan '
                . 'pada lingkungan development, testing, atau demo.'
            );

        }

        $model = new Pengaduan();

        $db = $model->getConnection();

        $database = $db->getDatabaseName();

        // Memastikan database merupakan database
        // khusus demonstrasi atau pengujian.

        // ==========================================
        // VALIDASI DATABASE PENGEMBANGAN
        // ==========================================

        $databaseDiizinkan = [
            'campuscare',
            'campuscare_demo',
            'campuscare_test',
            'campuscare_testing',
        ];

        if (!in_array(
            $database,
            $databaseDiizinkan,
            true
        )) {

            throw new RuntimeException(
                'Database tidak diizinkan untuk menjalankan '
                . 'Seeder CampusCareHistoricalDemoSeeder.'
            );

        }


        // --------------------------------------
        // B. IDENTIFIKASI TABEL ASLI
        // --------------------------------------

        $tabelPengaduan = $model->getTable();

        $tabelUser = (new User())->getTable();

        $tabelRole = (new Role())->getTable();

        $tabelRiwayat = 'riwayat_pengaduans';

        $schema = $db->getSchemaBuilder();

        if (
            (new User())->getConnection()->getName()
                !== $db->getName()

            || (new Role())->getConnection()->getName()
                !== $db->getName()
        ) {

            throw new RuntimeException(
                'Model menggunakan koneksi database berbeda.'
            );

        }


        // --------------------------------------
        // C. VALIDASI STRUKTUR DATABASE
        // --------------------------------------

        $this->validasiKolom(
            $schema,
            $tabelPengaduan,
            [
                'id',
                'user_id',
                'nomor_laporan',
                'email_pelapor',
                'tempat_pelaporan',
                'jenis_kekerasan',
                'nama_pelapor',
                'identitas_pelapor',
                'tempat_lahir_pelapor',
                'tanggal_lahir_pelapor',
                'jenis_kelamin_pelapor',
                'status_pelapor',
                'fakultas_pelapor',
                'prodi_pelapor',
                'telepon_pelapor',
                'hubungan_dengan_korban',
                'bersedia_dihubungi',
                'nama_terlapor',
                'telepon_terlapor',
                'status_terlapor',
                'fakultas_terlapor',
                'prodi_terlapor',
                'jenis_kelamin_terlapor',
                'tanggal_kejadian',
                'uraian_kejadian',
                'pernyataan',
                'status_laporan',
                'hasil_penanganan',
                'tingkat_sanksi',
                'bentuk_sanksi',
                'rekomendasi_akhir',
                'created_at',
                'updated_at',
            ]
        );

        $this->validasiKolom(
            $schema,
            $tabelUser,
            [
                'id',
                'name',
                'email',
                'password',
                'role_id',
                'status_civitas',
                'identity_number',
                'is_active',
                'created_at',
                'updated_at',
            ]
        );

        $this->validasiKolom(
            $schema,
            $tabelRole,
            [
                'id',
                'name',
            ]
        );

        $this->validasiKolom(
            $schema,
            $tabelRiwayat,
            [
                'pengaduan_id',
                'urutan_step',
                'kode_status',
                'judul_status',
                'deskripsi',
                'diproses_oleh',
                'waktu_status',
            ]
        );

        if (!is_callable([
            Pengaduan::class,
            'daftarBentukSanksi',
        ])) {

            throw new RuntimeException(
                'Method daftarBentukSanksi tidak ditemukan '
                . 'pada model Pengaduan.'
            );

        }

        if (!defined(
            Pengaduan::class . '::TINGKAT_SANKSI'
        )) {

            throw new RuntimeException(
                'Konstanta TINGKAT_SANKSI tidak ditemukan.'
            );

        }


        // --------------------------------------
        // D. TRANSAKSI DATABASE
        //
        // Query Builder digunakan agar tidak
        // menjalankan event Eloquent, observer,
        // controller, maupun notifikasi Laravel.
        // --------------------------------------

        $hasil = $db->transaction(function () use (
            $db,
            $schema,
            $tabelPengaduan,
            $tabelUser,
            $tabelRole,
            $tabelRiwayat
        ) {

            // ----------------------------------
            // E. AMBIL ROLE PENGGUNA EXISTING
            // ----------------------------------

            $role = $db->table($tabelRole)

                ->where('name', 'pengguna')

                ->lockForUpdate()

                ->first();

            if (!$role) {

                throw new RuntimeException(
                    'Role pengguna belum tersedia.'
                );

            }


            // ----------------------------------
            // F. AKUN KHUSUS DATA SIMULASI
            // ----------------------------------

            $akunDemo = $db->table($tabelUser)

                ->where('email', self::EMAIL_DEMO)

                ->first();

            if ($akunDemo) {

                // Jangan menggunakan akun existing
                // yang tidak benar-benar merupakan
                // akun pemilik laporan simulasi.

                if (
                    $akunDemo->identity_number
                        !== self::IDENTITAS_DEMO

                    || $akunDemo->name
                        !== self::NAMA_DEMO

                    || (int) $akunDemo->role_id
                        !== (int) $role->id

                    || (bool) $akunDemo->is_active
                ) {

                    throw new RuntimeException(
                        'Akun demo tidak memenuhi '
                        . 'ketentuan keamanan.'
                    );

                }

                $userId = $akunDemo->id;

            } else {

                // Akun tidak aktif dengan kata sandi
                // acak dan email yang tidak dapat
                // menerima pengiriman email nyata.

                $userId = $db->table($tabelUser)

                    ->insertGetId([

                        'name' =>
                            self::NAMA_DEMO,

                        'email' =>
                            self::EMAIL_DEMO,

                        'password' =>
                            Hash::make(Str::random(64)),

                        'role_id' =>
                            $role->id,

                        'status_civitas' =>
                            'mahasiswa',

                        'identity_number' =>
                            self::IDENTITAS_DEMO,

                        'is_active' =>
                            false,

                        'created_at' =>
                            '2024-09-01 08:00:00',

                        'updated_at' =>
                            '2024-09-01 08:00:00',

                    ]);

            }


            // ----------------------------------
            // G. PENAMBAHAN DATA PER TAHUN
            // ----------------------------------

            $ringkasan = [];

            foreach (
                self::PERIODE as $tahun => $konfigurasi
            ) {

                $dibuat = 0;

                $dilewati = 0;

                $index = 0;

                $awalPeriode = Carbon::create(
                    $tahun,
                    9,
                    1,
                    0,
                    0,
                    0,
                    'Asia/Jakarta'
                );

                if (
                    array_sum($konfigurasi['bulanan'])
                        !== $konfigurasi['total']
                ) {

                    throw new RuntimeException(
                        'Distribusi jumlah bulanan tidak sesuai.'
                    );

                }

                foreach (
                    $konfigurasi['bulanan']
                        as $bulan => $jumlah
                ) {

                    for (
                        $j = 0;
                        $j < $jumlah;
                        $j++
                    ) {

                        // Tanggal laporan dibuat
                        // menyebar sepanjang tahun.

                        $tanggal = $awalPeriode
                            ->copy()
                            ->addMonths($bulan)
                            ->addDays(2 + ($j * 9))
                            ->setTime(
                                9 + ($index % 7),
                                ($index * 7) % 60,
                                0
                            );

                        $nomorLaporan =
                            'CC-'
                            . $tanggal->format('Ymd')
                            . '-DEMO'
                            . $tahun
                            . str_pad(
                                (string) ($index + 1),
                                2,
                                '0',
                                STR_PAD_LEFT
                            );

                        $identitas =
                            'SIM-HIST-'
                            . $tahun
                            . '-'
                            . str_pad(
                                (string) ($index + 1),
                                2,
                                '0',
                                STR_PAD_LEFT
                            );


                        // ----------------------
                        // H. CEGAH DUPLIKASI
                        // ----------------------

                        $existing = $db
                            ->table($tabelPengaduan)

                            ->where(
                                'nomor_laporan',
                                $nomorLaporan
                            )

                            ->first();

                        if ($existing) {

                            if (
                                (int) $existing->user_id
                                    !== (int) $userId

                                || $existing->identitas_pelapor
                                    !== $identitas

                                || !str_starts_with(
                                    (string) $existing->uraian_kejadian,
                                    '[SIMULASI]'
                                )

                                || !empty($existing->deleted_at)
                            ) {

                                throw new RuntimeException(
                                    'Konflik nomor laporan: '
                                    . $nomorLaporan
                                );

                            }

                            $dilewati++;

                            $index++;

                            continue;

                        }


                        // ----------------------
                        // I. STATUS PENANGANAN
                        // ----------------------

                        $peringkat =
                            ($index * 7)
                            % $konfigurasi['total'];

                        if (
                            $peringkat
                                < $konfigurasi['baru']
                        ) {

                            $step = 0;

                        } elseif (
                            $peringkat
                                < (
                                    $konfigurasi['baru']
                                    + $konfigurasi['proses']
                                )
                        ) {

                            $step = 1 + (
                                $peringkat
                                - $konfigurasi['baru']
                            ) % 6;

                        } else {

                            $step = 7;

                        }


                        // ----------------------
                        // J. BUAT DATA PENGADUAN
                        // ----------------------

                        $data = $this->buatDataLaporan(
                            $tahun,
                            $index,
                            $tanggal,
                            $step,
                            $userId,
                            $nomorLaporan,
                            $identitas
                        );

                        // Metadata rekomendasi
                        // diisi jika kolom tersedia.

                        if ($step >= 6) {

                            if ($schema->hasColumn(
                                $tabelPengaduan,
                                'rekomendasi_dicatat_pada'
                            )) {

                                $data[
                                    'rekomendasi_dicatat_pada'
                                ] = $tanggal
                                    ->copy()
                                    ->addDays(6)
                                    ->toDateTimeString();

                            }

                            if ($schema->hasColumn(
                                $tabelPengaduan,
                                'rekomendasi_dicatat_oleh'
                            )) {

                                $data[
                                    'rekomendasi_dicatat_oleh'
                                ] = '[SIMULASI] Divisi Penanganan';

                            }

                        }

                        $pengaduanId = $db
                            ->table($tabelPengaduan)

                            ->insertGetId($data);


                        // ----------------------
                        // K. RIWAYAT TRACKING
                        // ----------------------

                        $kodeTahapan = array_keys(
                            self::TAHAPAN
                        );

                        for (
                            $urutan = 0;
                            $urutan <= $step;
                            $urutan++
                        ) {

                            $kode =
                                $kodeTahapan[$urutan];

                            $waktu = $tanggal
                                ->copy()
                                ->addDays($urutan)
                                ->toDateTimeString();

                            $riwayat = [

                                'pengaduan_id' =>
                                    $pengaduanId,

                                'urutan_step' =>
                                    $urutan,

                                'kode_status' =>
                                    $kode,

                                'judul_status' =>
                                    self::TAHAPAN[$kode],

                                'deskripsi' =>
                                    '[SIMULASI] '
                                    . self::CATATAN_TRACKING[
                                        $urutan
                                    ],

                                // Tidak menggunakan ID
                                // petugas atau akun nyata.

                                'diproses_oleh' =>
                                    null,

                                'waktu_status' =>
                                    $waktu,

                            ];

                            if ($schema->hasColumn(
                                $tabelRiwayat,
                                'created_at'
                            )) {

                                $riwayat[
                                    'created_at'
                                ] = $waktu;

                            }

                            if ($schema->hasColumn(
                                $tabelRiwayat,
                                'updated_at'
                            )) {

                                $riwayat[
                                    'updated_at'
                                ] = $waktu;

                            }

                            $db->table(
                                $tabelRiwayat
                            )->insert($riwayat);

                        }

                        $dibuat++;

                        $index++;

                    }

                }

                $ringkasan[$tahun] = [

                    'dibuat' =>
                        $dibuat,

                    'dilewati' =>
                        $dilewati,

                    'total' =>
                        $dibuat + $dilewati,

                ];

            }

            return $ringkasan;

        });


        // --------------------------------------
        // L. INFORMASI HASIL SEEDER
        // --------------------------------------

        foreach ($hasil as $tahun => $data) {

            $periode =
                $tahun . '/' . ($tahun + 1);

            $this->command?->info(
                "Tahun akademik {$periode}"
                . " | Baru: {$data['dibuat']}"
                . " | Dilewati: {$data['dilewati']}"
                . " | Total demo: {$data['total']}"
            );

        }

        $this->command?->info(
            'Seeder CampusCare selesai. '
            . 'Data existing tidak diperbarui atau dihapus.'
        );

    }


    // ==========================================
    // 7. MEMBUAT DATA LAPORAN SIMULASI
    // ==========================================

    private function buatDataLaporan(
        int $tahun,
        int $index,
        Carbon $tanggal,
        int $step,
        int $userId,
        string $nomorLaporan,
        string $identitas
    ): array {

        $offset = $tahun - 2024;

        $kategori = self::KATEGORI[
            ($index + ($offset * 3))
                % count(self::KATEGORI)
        ];

        $kesehatanMental =
            $kategori
                === 'permasalahan_kesehatan_mental';

        $statusPelapor = self::STATUS_PELAPOR[
            ($index + $offset)
                % count(self::STATUS_PELAPOR)
        ];

        $statusTerlapor = $kesehatanMental
            ? null
            : self::STATUS_TERLAPOR[
                ($index + $offset)
                    % count(self::STATUS_TERLAPOR)
            ];

        [$asalPelapor, $prodiPelapor] =
            $this->buatUnitAkademik(
                $statusPelapor,
                $index + $offset
            );

        [$asalTerlapor, $prodiTerlapor] =
            $this->buatUnitAkademik(
                $statusTerlapor,
                ($index * 3) + $offset + 2
            );

        $kodeTahapan = array_keys(
            self::TAHAPAN
        );

        $namaPelapor =
            '[SIMULASI] '
            . self::NAMA_FIKTIF[
                ($index + ($offset * 5))
                    % count(self::NAMA_FIKTIF)
            ]
            . ' '
            . $tahun
            . '-'
            . ($index + 1);

        $namaTerlapor = $kesehatanMental
            ? null
            : '[SIMULASI] '
                . self::NAMA_FIKTIF[
                    ($index + 7 + $offset)
                        % count(self::NAMA_FIKTIF)
                ]
                . '-T'
                . ($index + 1);

        $usiaPelapor = match ($statusPelapor) {

            'mahasiswa' =>
                19 + ($index % 5),

            'dosen' =>
                32 + ($index % 18),

            'tenaga_kependidikan' =>
                26 + ($index % 20),

            default =>
                25,

        };

        $lokasiSimulasi = [

            'Ruang perkuliahan',

            'Area kegiatan mahasiswa',

            'Lingkungan akademik',

            'Area pelayanan administrasi',

            'Perpustakaan',

            'Media komunikasi akademik',

            'Ruang kegiatan kelompok',

        ];

        $data = [

            // ----------------------------------
            // INFORMASI PENGADUAN
            // ----------------------------------

            'user_id' =>
                $userId,

            'nomor_laporan' =>
                $nomorLaporan,

            'email_pelapor' =>
                'pelapor-'
                    . $tahun
                    . '-'
                    . ($index + 1)
                    . '@campuscare.invalid',

            'tempat_pelaporan' =>
                '[SIMULASI] '
                . $lokasiSimulasi[
                    $index % count($lokasiSimulasi)
                ],

            'jenis_kekerasan' =>
                $kategori,


            // ----------------------------------
            // IDENTITAS PELAPOR
            // ----------------------------------

            'nama_pelapor' =>
                $namaPelapor,

            'identitas_pelapor' =>
                $identitas,

            'tempat_lahir_pelapor' =>
                'Kota Simulasi',

            'tanggal_lahir_pelapor' =>
                $tanggal
                    ->copy()
                    ->subYears($usiaPelapor)
                    ->toDateString(),

            'jenis_kelamin_pelapor' =>
                $index % 3 === 0
                    ? 'laki-laki'
                    : 'perempuan',

            'status_pelapor' =>
                $statusPelapor,

            'fakultas_pelapor' =>
                $asalPelapor,

            'prodi_pelapor' =>
                $prodiPelapor,

            // Nomor placeholder yang bukan
            // nomor telepon pengguna nyata.

            'telepon_pelapor' =>
                '000000000000',

            'hubungan_dengan_korban' =>
                $kesehatanMental
                    ? 'korban'
                    : (
                        $index % 4 === 0
                            ? 'saksi'
                            : 'korban'
                    ),

            'bersedia_dihubungi' =>
                'tidak',


            // ----------------------------------
            // IDENTITAS TERLAPOR
            // ----------------------------------

            'nama_terlapor' =>
                $namaTerlapor,

            'telepon_terlapor' =>
                $kesehatanMental
                    ? null
                    : '000000000000',

            'status_terlapor' =>
                $statusTerlapor,

            'fakultas_terlapor' =>
                $asalTerlapor,

            'prodi_terlapor' =>
                $prodiTerlapor,

            'jenis_kelamin_terlapor' =>
                $kesehatanMental
                    ? null
                    : (
                        $index % 3 === 1
                            ? 'perempuan'
                            : 'laki-laki'
                    ),


            // ----------------------------------
            // DETAIL KEJADIAN
            // ----------------------------------

            'tanggal_kejadian' =>
                $tanggal
                    ->copy()
                    ->subDays($index % 3)
                    ->toDateString(),

            'uraian_kejadian' =>
                '[SIMULASI] '
                . self::SKENARIO[$kategori]
                . ' Seluruh identitas dan kejadian '
                . 'merupakan data fiktif untuk pengujian '
                . 'dan demonstrasi CampusCare. '
                . 'Bukan laporan pengaduan nyata.',

            'pernyataan' =>
                true,


            // ----------------------------------
            // STATUS DAN REKOMENDASI
            // ----------------------------------

            'status_laporan' =>
                $kodeTahapan[$step],

            'hasil_penanganan' =>
                null,

            'tingkat_sanksi' =>
                null,

            'bentuk_sanksi' =>
                null,

            'rekomendasi_akhir' =>
                null,


            // ----------------------------------
            // TANGGAL HISTORIS
            // ----------------------------------

            'created_at' =>
                $tanggal->toDateTimeString(),

            'updated_at' =>
                $tanggal
                    ->copy()
                    ->addDays($step)
                    ->toDateTimeString(),

        ];


        // --------------------------------------
        // REKOMENDASI HANYA UNTUK LAPORAN
        // YANG TELAH MENCAPAI TAHAP REKOMENDASI
        // --------------------------------------

        if ($step >= 6) {

            $rekomendasi =
                $this->buatRekomendasi(
                    $kategori,
                    $statusTerlapor,
                    $index
                );

            $data = array_merge(
                $data,
                $rekomendasi
            );

        }

        return $data;

    }


    // ==========================================
    // 8. MEMBUAT ASAL UNIT AKADEMIK
    // ==========================================

    private function buatUnitAkademik(
        ?string $status,
        int $index
    ): array {

        if ($status === null) {

            return [null, null];

        }

        if ($status === 'tenaga_kependidikan') {

            return [

                self::BIRO_UNIT[
                    $index % count(self::BIRO_UNIT)
                ],

                null,

            ];

        }

        return self::FAKULTAS_PRODI[
            $index % count(self::FAKULTAS_PRODI)
        ];

    }


    // ==========================================
    // 9. MEMBUAT REKOMENDASI PENANGANAN
    //
    // Kode tingkat dan bentuk sanksi diambil
    // langsung dari model Pengaduan.
    // ==========================================

    private function buatRekomendasi(
        string $kategori,
        ?string $statusTerlapor,
        int $index
    ): array {

        $tanpaSanksi = [

            'hasil_penanganan' =>
                'tanpa_sanksi',

            'tingkat_sanksi' =>
                null,

            'bentuk_sanksi' =>
                null,

            'rekomendasi_akhir' =>
                '[SIMULASI] Rekomendasi pendampingan, '
                . 'edukasi, dan pemantauan lanjutan. '
                . 'Tidak ada sanksi nyata yang dijatuhkan.',

        ];

        // Kesehatan mental tidak membutuhkan
        // rekomendasi sanksi kepada terlapor.

        if (
            $kategori
                === 'permasalahan_kesehatan_mental'

            || $statusTerlapor === null
        ) {

            return $tanpaSanksi;

        }

        if ($index % 4 === 0) {

            if ($index % 8 === 0) {

                return [

                    'hasil_penanganan' =>
                        'tidak_dapat_ditindaklanjuti',

                    'tingkat_sanksi' =>
                        null,

                    'bentuk_sanksi' =>
                        null,

                    'rekomendasi_akhir' =>
                        '[SIMULASI] Skenario laporan '
                        . 'tidak dapat ditindaklanjuti '
                        . 'karena informasi tidak mencukupi.',

                ];

            }

            return $tanpaSanksi;

        }


        // Mengambil seluruh bentuk sanksi yang
        // benar-benar didukung model CampusCare.

        $pilihanSanksi = [];

        foreach (
            Pengaduan::TINGKAT_SANKSI
                as $tingkat => $labelTingkat
        ) {

            $daftarBentuk =
                Pengaduan::daftarBentukSanksi(
                    $statusTerlapor,
                    $tingkat
                );

            foreach (
                $daftarBentuk as $kode => $label
            ) {

                $pilihanSanksi[] = [

                    'tingkat' =>
                        $tingkat,

                    'bentuk' =>
                        $kode,

                    'label' =>
                        $label,

                ];

            }

        }

        if (empty($pilihanSanksi)) {

            throw new RuntimeException(
                'Tidak ditemukan bentuk sanksi valid '
                . 'untuk civitas: '
                . $statusTerlapor
            );

        }

        $sanksi = $pilihanSanksi[
            ($index * 3) % count($pilihanSanksi)
        ];

        return [

            'hasil_penanganan' =>
                'sanksi',

            'tingkat_sanksi' =>
                $sanksi['tingkat'],

            'bentuk_sanksi' =>
                $sanksi['bentuk'],

            'rekomendasi_akhir' =>
                '[SIMULASI] Rekomendasi fiktif: '
                . $sanksi['label']
                . '. Data hanya digunakan untuk '
                . 'mendemonstrasikan statistik CampusCare '
                . 'dan tidak merupakan keputusan nyata.',

        ];

    }


    // ==========================================
    // 10. VALIDASI KOLOM DATABASE
    // ==========================================

    private function validasiKolom(
        $schema,
        string $tabel,
        array $kolom
    ): void {

        if (!$schema->hasTable($tabel)) {

            throw new RuntimeException(
                'Tabel tidak ditemukan: ' . $tabel
            );

        }

        $kolomTersedia =
            $schema->getColumnListing($tabel);

        $kolomTidakTersedia = array_diff(
            $kolom,
            $kolomTersedia
        );

        if (!empty($kolomTidakTersedia)) {

            throw new RuntimeException(
                'Kolom belum tersedia pada tabel '
                . $tabel
                . ': '
                . implode(', ', $kolomTidakTersedia)
            );

        }

    }

}
