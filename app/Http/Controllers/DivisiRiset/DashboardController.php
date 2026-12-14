<?php

namespace App\Http\Controllers\DivisiRiset;

use App\Http\Controllers\Controller;

use App\Models\Pengaduan;
use App\Models\User;
use App\Models\TimKonseling;
use App\Models\PolaJadwalKonsultasi;
use App\Models\PermintaanKonsultasi;

use Carbon\Carbon;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    // =========================================
    // 1. KONFIGURASI HAK AKSES DASHBOARD
    // =========================================

    private const ROLE_DIVISI_RISET = 'divisi_riset';

    private const ROLE_PENGGUNA = [
        'pengguna',
        'divisi_penanganan',
        'admin',
        'divisi_riset',
    ];

    private const ROLE_PETUGAS = [
        'divisi_penanganan',
        'admin',
        'divisi_riset',
    ];

    // Batas minimum kelompok statistik untuk
    // membantu menjaga kerahasiaan data.

    private const MINIMUM_KELOMPOK = 5;


    // =========================================
    // 2. LABEL KATEGORI PENGADUAN
    // =========================================




    // =========================================
    // 3. DASHBOARD UTAMA DIVISI RISET
    // =========================================

    public function index(Request $request)
    {
        // =====================================
        // A. PERIKSA HAK AKSES
        // =====================================

        $user = $request->user();

        $role = $user?->role?->name;

        abort_unless(
            $user &&
            $user->is_active &&
            $role === self::ROLE_DIVISI_RISET,
            403,
            'Anda tidak memiliki akses ke dashboard Divisi Riset.'
        );

        $isDivisiRiset = true;

        $namaDashboard = 'Divisi Riset';


        // =====================================
        // B. FILTER TAHUN AKADEMIK GLOBAL
        // =====================================

        // Nilai filter adalah tahun awal akademik:
        // 2024 = September 2024 s.d. Agustus 2025.
        // 2025 = September 2025 s.d. Agustus 2026.
        // 2026 = September 2026 s.d. Agustus 2027.

        $pilihanTahunAkademik = [2024, 2025, 2026];

        $tahunAkademikDefault = 'all';

        $tahunAkademik = $this->validasiTahunAkademik(
            $request->query(
                'tahun_akademik',
                (string) $tahunAkademikDefault
            ),
            $pilihanTahunAkademik
        );

        $labelTahunAkademik = $tahunAkademik === null
            ? 'Seluruh Periode'
            : $tahunAkademik . '/' . ($tahunAkademik + 1);


        // =====================================
        // C. STATISTIK UTAMA PENGADUAN
        // =====================================

        $queryStatus = Pengaduan::query();

        $this->terapkanFilterTahunAkademik(
            $queryStatus,
            $tahunAkademik
        );

        $statusKeseluruhan = $queryStatus

            ->select('status_laporan')

            ->selectRaw('COUNT(*) AS jumlah')

            ->groupBy('status_laporan')

            ->orderByDesc('jumlah')

            ->get();


        // KPI dan grafik status menggunakan agregasi periode yang sama.
        $totalLaporan = (int) $statusKeseluruhan->sum('jumlah');
        $laporanBaru = (int) $statusKeseluruhan
            ->where('status_laporan', 'laporan_masuk')->sum('jumlah');
        $laporanSelesai = (int) $statusKeseluruhan
            ->where('status_laporan', 'selesai')->sum('jumlah');
        $dalamProses = max(0, $totalLaporan - $laporanBaru - $laporanSelesai);

        $cards = [

            [
                'label' => 'Total Laporan',
                'value' => $totalLaporan,
                'icon' => '▤',
            ],

            [
                'label' => 'Laporan Baru',
                'value' => $laporanBaru,
                'icon' => '✉',
            ],

            [
                'label' => 'Dalam Proses',
                'value' => $dalamProses,
                'icon' => '◷',
            ],

            [
                'label' => 'Selesai',
                'value' => $laporanSelesai,
                'icon' => '✓',
            ],

        ];

        $statistikPengaduan = [
            'total' => $totalLaporan,
            'baru' => $laporanBaru,
            'proses' => $dalamProses,
            'selesai' => $laporanSelesai,
        ];


        // =====================================
        // D. GRAFIK KATEGORI PENGADUAN
        // =====================================

        $queryKategori = Pengaduan::query();

        $this->terapkanFilterTahunAkademik(
            $queryKategori,
            $tahunAkademik
        );

        $kategoriKeseluruhan = Pengaduan::statistikKategori($queryKategori);
        $namaKategori = Pengaduan::labelKategoriStatistik();
        $jumlahPerKategori = $kategoriKeseluruhan->pluck('jumlah', 'jenis_kekerasan');

        $kategori = collect(array_keys($namaKategori))
            ->map(fn ($kode) => (object) [
                'jenis_kekerasan' => $kode,
                'jumlah' => (int) $jumlahPerKategori->get($kode, 0),
            ])
            ->sortBy(fn ($item) => [
                $item->jenis_kekerasan === 'lainnya' ? 1 : 0,
                -$item->jumlah,
                $item->jenis_kekerasan,
            ])->values();


        // =====================================
        // E. GRAFIK STATUS PENGADUAN
        // =====================================

        // Kelompok kecil tidak ditampilkan
        // pada distribusi status terperinci.

        $status = $statusKeseluruhan

            ->filter(
                fn ($item) =>
                    (int) $item->jumlah
                    >= self::MINIMUM_KELOMPOK
            )

            ->values();


        // =====================================
        // F. STATISTIK STATUS UNTUK GRAFIK
        // =====================================

        $statistikStatusGrafik = $statistikPengaduan;


        // =====================================
        // G. STATISTIK PENGGUNA CAMPUSCARE
        // =====================================

        // Total akun dari empat role utama.

        $totalPengguna = User::query()
            ->whereHas(
                'role',
                fn ($query) =>
                    $query->whereIn(
                        'name',
                        self::ROLE_PENGGUNA
                    )
            )
            ->count();


        // Akun pengguna layanan CampusCare.

        $totalAkunPengguna = User::query()
            ->whereHas(
                'role',
                fn ($query) =>
                    $query->where(
                        'name',
                        'pengguna'
                    )
            )
            ->count();


        // Total akun petugas internal.

        $totalPetugas = User::query()
            ->whereHas(
                'role',
                fn ($query) =>
                    $query->whereIn(
                        'name',
                        self::ROLE_PETUGAS
                    )
            )
            ->count();


        // Jumlah akun Divisi Riset.

        $totalRiset = User::query()
            ->whereHas(
                'role',
                fn ($query) =>
                    $query->where(
                        'name',
                        'divisi_riset'
                    )
            )
            ->count();


        // Jumlah akun Administrator.

        $totalAdmin = User::query()
            ->whereHas(
                'role',
                fn ($query) =>
                    $query->where(
                        'name',
                        'admin'
                    )
            )
            ->count();


        // Jumlah akun Divisi Penanganan.

        $totalPenanganan = User::query()
            ->whereHas(
                'role',
                fn ($query) =>
                    $query->where(
                        'name',
                        'divisi_penanganan'
                    )
            )
            ->count();


        // =====================================
        // RINGKASAN STATISTIK PENGGUNA
        // =====================================

        $statistikPengguna = [
            'total' => $totalPengguna,

            'pengguna' => $totalAkunPengguna,

            'petugas' => $totalPetugas,

            'divisi_riset' => $totalRiset,

            'admin' => $totalAdmin,

            'divisi_penanganan' => $totalPenanganan,
        ];


        // =====================================
        // H. DISTRIBUSI ROLE PENGGUNA
        // =====================================

        $distribusiRole = DB::table('roles')

            ->leftJoin(
                'users',
                'users.role_id',
                '=',
                'roles.id'
            )

            ->whereIn(
                'roles.name',
                self::ROLE_PENGGUNA
            )

            ->select(
                'roles.name',
                'roles.display_name'
            )

            ->selectRaw(
                'COUNT(users.id) AS jumlah'
            )

            ->groupBy(
                'roles.id',
                'roles.name',
                'roles.display_name'
            )

            ->orderByDesc('jumlah')

            ->get();


        // Dashboard hanya menampilkan ringkasan
        // distribusi akun tanpa identitas pribadi.



        // =========================================
        // I. STATISTIK KONSULTASI
        // =========================================
        $statistikKonsultasi = [

            'total_tim' =>
                TimKonseling::count(),

            'tim_aktif' =>
                TimKonseling::query()
                    ->where('is_active', true)
                    ->count(),

            'jadwal_tersedia' =>
                PolaJadwalKonsultasi::query()
                    ->dapatDipesan()
                    ->count(),

            'permintaan_menunggu' =>
                PermintaanKonsultasi::query()
                    ->where(
                        'status',
                        'menunggu_konfirmasi'
                    )
                    ->count(),

        ];



        // =====================================
        // J. LABEL STATUS PENGADUAN
        // =====================================

        $namaStatus = [

            'laporan_masuk' =>
                'Laporan Masuk',

            'pemeriksaan_awal' =>
                'Pemeriksaan Awal',

            'diterima_tim_penanganan' =>
                'Diterima Tim Penanganan',

            'wawancara_awal_pelapor' =>
                'Wawancara Awal Pelapor',

            'investigasi_lanjutan' =>
                'Investigasi',

            'evaluasi' =>
                'Evaluasi',

            'rekomendasi_akhir' =>
                'Rekomendasi Akhir',

            'selesai' =>
                'Selesai',

        ];

        // Label kategori sudah diambil dari master pada bagian D.


        // =====================================
        // K. INFORMASI HAK AKSES DIVISI RISET
        // =====================================

        // Divisi Riset hanya memiliki akses
        // Dashboard dan Statistik Laporan.
        //
        // Tidak memiliki kewenangan pengelolaan
        // kasus, konsultasi, maupun akun pengguna.

        $informasiAkses = [

            [
                'nama' => 'Dashboard',

                'keterangan' =>
                    'Melihat ringkasan statistik layanan CampusCare untuk kebutuhan riset dan evaluasi.',

                'mode' => 'Analisis',

                'route' => 'dashboard.index',
            ],

            [
                'nama' => 'Statistik Laporan',

                'keterangan' =>
                    'Melihat rekapitulasi dan statistik agregat pengaduan berdasarkan periode akademik untuk kebutuhan riset.',

                'mode' => 'Analisis',

                'route' => 'penanganan.statistik-laporan',
            ],

        ];


        // =====================================
        // L. TAMPILKAN DASHBOARD DIVISI RISET
        // =====================================

        return view(
            'dashboard.divisiRiset.index',
            compact(
                'role',
                'isDivisiRiset',
                'namaDashboard',
                'cards',
                'statistikPengaduan',
                'kategori',
                'status',
                'namaKategori',
                'namaStatus',
                'tahunAkademik',
                'labelTahunAkademik',
                'pilihanTahunAkademik',
                'statistikStatusGrafik',
                'statistikPengguna',
                'distribusiRole',
                'statistikKonsultasi',
                'informasiAkses'
            )
        );
    }


    // =========================================
    // 4. VALIDASI TAHUN AKADEMIK
    // =========================================

    private function validasiTahunAkademik(
        mixed $tahun,
        array $pilihanValid
    ): ?int {
        if (!is_string($tahun) && !is_int($tahun)) {
            return null;
        }

        foreach ($pilihanValid as $pilihan) {
            if ((string) $tahun === (string) $pilihan) {
                return $pilihan;
            }
        }

        return null;
    }


    // =========================================
    // 5. FILTER RENTANG TAHUN AKADEMIK
    // =========================================

    private function terapkanFilterTahunAkademik(
        Builder $query,
        ?int $tahunAwal
    ): void {
        if ($tahunAwal === null) {
            return;
        }

        // Tahun akademik CampusCare berjalan dari
        // 1 September sampai sebelum 1 September tahun berikutnya.
        $tanggalMulai = Carbon::create($tahunAwal, 9, 1)->startOfDay();
        $tanggalAkhir = Carbon::create($tahunAwal + 1, 9, 1)->startOfDay();

        $query
            ->where('created_at', '>=', $tanggalMulai)
            ->where('created_at', '<', $tanggalAkhir);
    }

}
