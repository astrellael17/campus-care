<?php

namespace App\Http\Controllers\DivisiRiset;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use App\Models\User;
use App\Models\TimKonseling;
use App\Models\JadwalKonsultasi;
use App\Models\PermintaanKonsultasi;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModulController extends Controller
{
    private const MINIMUM_KELOMPOK = 5;

    private const KATEGORI = [
        'kekerasan_fisik' => 'Kekerasan Fisik',
        'kekerasan_psikis' => 'Kekerasan Psikis',
        'perundungan' => 'Perundungan',
        'kekerasan_seksual' => 'Kekerasan Seksual',
        'diskriminasi_intoleransi' => 'Diskriminasi & Intoleransi',
        'kebijakan_mengandung_kekerasan' => 'Kebijakan Mengandung Kekerasan',
        'permasalahan_kesehatan_mental' => 'Kesehatan Mental',
    ];

    private const STATUS = [
        'laporan_masuk' => 'Laporan Masuk',
        'pemeriksaan_awal' => 'Pemeriksaan Awal',
        'diterima_tim_penanganan' => 'Diterima Tim Penanganan',
        'wawancara_awal_pelapor' => 'Wawancara Awal',
        'investigasi_lanjutan' => 'Investigasi',
        'evaluasi' => 'Evaluasi',
        'rekomendasi_akhir' => 'Rekomendasi Akhir',
        'selesai' => 'Selesai',
    ];

    // =========================================
    // 1. PEMERIKSAAN ROLE
    // =========================================

    private function periksaAkses(): void
    {
        abort_unless(
            auth()->user()?->role?->name === 'divisi_riset',
            403,
            'Anda tidak memiliki akses ke modul Divisi Riset.'
        );
    }

    // =========================================
    // 2. DISTRIBUSI PENGADUAN
    // =========================================

    private function distribusiPengaduan(
        string $kolom,
        array $label
    ): array {
        // Nama kolom hanya berasal dari kode
        // internal, bukan dari input pengguna.

        abort_unless(
            in_array(
                $kolom,
                ['jenis_kekerasan', 'status_laporan'],
                true
            ),
            400
        );

        return Pengaduan::query()
            ->select($kolom)
            ->selectRaw('COUNT(*) AS jumlah')
            ->groupBy($kolom)
            ->havingRaw(
                'COUNT(*) >= ?',
                [self::MINIMUM_KELOMPOK]
            )
            ->orderByDesc('jumlah')
            ->get()
            ->map(function ($item) use ($kolom, $label) {
                $kode = $item->{$kolom};

                return [
                    'label' => $label[$kode]
                        ?? Str::headline(
                            (string) ($kode ?? 'Tidak diketahui')
                        ),
                    'jumlah' => (int) $item->jumlah,
                ];
            })
            ->all();
    }

    // =========================================
    // 3. STATISTIK UTAMA PENGADUAN
    // =========================================

    private function kartuPengaduan(): array
    {
        $total = Pengaduan::count();

        $baru = Pengaduan::query()
            ->where('status_laporan', 'laporan_masuk')
            ->count();

        $selesai = Pengaduan::query()
            ->where('status_laporan', 'selesai')
            ->count();

        return [
            ['label' => 'Total Laporan', 'value' => $total],
            ['label' => 'Laporan Baru', 'value' => $baru],
            [
                'label' => 'Dalam Proses',
                'value' => max(0, $total - $baru - $selesai),
            ],
            ['label' => 'Selesai', 'value' => $selesai],
        ];
    }

    // =========================================
    // 4. RENDER HALAMAN BACA-SAJA
    // =========================================

    private function halaman(
        string $judul,
        string $deskripsi,
        array $cards,
        array $sections,
        string $catatan
    ): View {
        $this->periksaAkses();

        return view(
            'dashboard.divisi_riset.modul',
            compact(
                'judul',
                'deskripsi',
                'cards',
                'sections',
                'catatan'
            )
        );
    }

    // =========================================
    // 5. DATA PENGADUAN
    // =========================================

    public function dataPengaduan(): View
    {
        $this->periksaAkses();

        return $this->halaman(
            'Data Pengaduan',
            'Ringkasan data laporan CampusCare untuk kebutuhan pemantauan Divisi Riset.',
            $this->kartuPengaduan(),
            [
                [
                    'title' => 'Distribusi Jenis Pengaduan',
                    'items' => $this->distribusiPengaduan(
                        'jenis_kekerasan',
                        self::KATEGORI
                    ),
                ],
                [
                    'title' => 'Distribusi Status Pengaduan',
                    'items' => $this->distribusiPengaduan(
                        'status_laporan',
                        self::STATUS
                    ),
                ],
            ],
            'Halaman ini hanya menampilkan informasi agregat. Identitas pelapor, isi laporan, bukti, dan hasil investigasi tidak ditampilkan.'
        );
    }

    // =========================================
    // 6. MONITORING PENANGANAN
    // =========================================

    public function monitoring(): View
    {
        $this->periksaAkses();

        return $this->halaman(
            'Monitoring Penanganan',
            'Pantau perkembangan dan penyelesaian laporan berdasarkan data status penanganan.',
            $this->kartuPengaduan(),
            [
                [
                    'title' => 'Tahapan Penanganan Laporan',
                    'items' => $this->distribusiPengaduan(
                        'status_laporan',
                        self::STATUS
                    ),
                ],
            ],
            'Divisi Riset hanya dapat memantau perkembangan laporan. Perubahan status, wawancara, investigasi, dan rekomendasi akhir tetap menjadi kewenangan Divisi Penanganan.'
        );
    }

    // =========================================
    // 7. MANAJEMEN KONSULTASI
    // =========================================

    public function konsultasi(): View
    {
        $this->periksaAkses();

        $totalTim = TimKonseling::count();
        $totalJadwal = JadwalKonsultasi::count();
        $totalPermintaan = PermintaanKonsultasi::count();

        return $this->halaman(
            'Manajemen Konsultasi',
            'Pemantauan operasional layanan konsultasi CampusCare.',
            [
                [
                    'label' => 'Total Tim Konseling',
                    'value' => $totalTim,
                ],
                [
                    'label' => 'Total Jadwal',
                    'value' => $totalJadwal,
                ],
                [
                    'label' => 'Total Permintaan',
                    'value' => $totalPermintaan,
                ],
            ],
            [
                [
                    'title' => 'Ringkasan Layanan Konsultasi',
                    'items' => [
                        [
                            'label' => 'Anggota Tim Konseling',
                            'jumlah' => $totalTim,
                        ],
                        [
                            'label' => 'Jadwal Konsultasi Tercatat',
                            'jumlah' => $totalJadwal,
                        ],
                        [
                            'label' => 'Permintaan Konsultasi Tercatat',
                            'jumlah' => $totalPermintaan,
                        ],
                    ],
                ],
            ],
            'Statistik ini tidak menampilkan identitas pengguna, nomor telepon, isi konsultasi, maupun informasi pribadi lainnya. Pengelolaan tim dan jadwal tetap dilakukan Divisi Penanganan.'
        );
    }

    // =========================================
    // 8. STATISTIK LAPORAN
    // =========================================

    public function statistik(): View
    {
        $this->periksaAkses();

        return $this->halaman(
            'Statistik Laporan',
            'Analisis ringkas distribusi jenis laporan dan status penyelesaiannya.',
            $this->kartuPengaduan(),
            [
                [
                    'title' => 'Statistik Berdasarkan Kategori',
                    'items' => $this->distribusiPengaduan(
                        'jenis_kekerasan',
                        self::KATEGORI
                    ),
                ],
                [
                    'title' => 'Statistik Berdasarkan Status',
                    'items' => $this->distribusiPengaduan(
                        'status_laporan',
                        self::STATUS
                    ),
                ],
            ],
            'Kelompok yang berisi kurang dari lima laporan tidak ditampilkan pada rincian distribusi untuk membantu menjaga kerahasiaan data.'
        );
    }

    // =========================================
    // 9. MANAJEMEN AKUN - MONITORING
    // =========================================

    public function akun(): View
    {
        $this->periksaAkses();

        $totalPengguna = User::count();

        $totalPelapor = User::query()
            ->whereHas(
                'role',
                fn ($q) => $q->where('name', 'pelapor')
            )
            ->count();

        $totalPetugas = User::query()
            ->whereHas(
                'role',
                fn ($q) => $q->where('name', '!=', 'pelapor')
            )
            ->count();

        $distribusi = DB::table('roles')
            ->leftJoin(
                'users',
                'users.role_id',
                '=',
                'roles.id'
            )
            ->select('roles.name', 'roles.display_name')
            ->selectRaw('COUNT(users.id) AS jumlah')
            ->groupBy(
                'roles.id',
                'roles.name',
                'roles.display_name'
            )
            ->havingRaw(
                'COUNT(users.id) >= ?',
                [self::MINIMUM_KELOMPOK]
            )
            ->orderByDesc('jumlah')
            ->get()
            ->map(fn ($item) => [
                'label' => $item->display_name
                    ?: Str::headline($item->name),
                'jumlah' => (int) $item->jumlah,
            ])
            ->all();

        return $this->halaman(
            'Manajemen Akun',
            'Ringkasan jumlah akun CampusCare berdasarkan kelompok pengguna.',
            [
                [
                    'label' => 'Total Pengguna',
                    'value' => $totalPengguna,
                ],
                [
                    'label' => 'Akun Pelapor',
                    'value' => $totalPelapor,
                ],
                [
                    'label' => 'Akun Petugas',
                    'value' => $totalPetugas,
                ],
            ],
            [
                [
                    'title' => 'Distribusi Akun Berdasarkan Role',
                    'items' => $distribusi,
                ],
            ],
            'Akses Divisi Riset saat ini adalah monitoring akun. Penambahan, perubahan role, penonaktifan, dan perubahan data akun tetap dibatasi sampai hak pengelolaan akun disetujui.'
        );
    }
}
