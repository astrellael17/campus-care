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

    private const MINIMUM_KELOMPOK = 5;

    private const TAHUN_AWAL_AKADEMIK = 2024;
    private const BULAN_AWAL_AKADEMIK = 9;
    private const ZONA_WAKTU = 'Asia/Jakarta';
    private const PERIODE_DEFAULT = 'all';

    public function index(Request $request)
    {
        // Validasi hak akses.
        $user = $request->user();
        $role = $user?->role?->name;

        abort_unless(
            $user
            && $user->is_active
            && $role === self::ROLE_DIVISI_RISET,
            403,
            'Anda tidak memiliki akses ke dashboard Divisi Riset.'
        );

        $isDivisiRiset = true;
        $namaDashboard = 'Divisi Riset';

        // Filter tahun akademik.
        $pilihanTahunAkademik = $this->buatPilihanTahunAkademik();

        $tahunAkademik = $this->validasiTahunAkademik(
            $request->query(
                'tahun_akademik',
                self::PERIODE_DEFAULT
            ),
            $pilihanTahunAkademik
        );

        $labelTahunAkademik = $tahunAkademik === null
            ? 'Seluruh Periode'
            : $tahunAkademik . '/' . ($tahunAkademik + 1);

        // Statistik utama pengaduan.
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

        $totalLaporan = (int) $statusKeseluruhan->sum('jumlah');

        $laporanBaru = (int) $statusKeseluruhan
            ->where('status_laporan', 'laporan_masuk')
            ->sum('jumlah');

        $laporanSelesai = (int) $statusKeseluruhan
            ->where('status_laporan', 'selesai')
            ->sum('jumlah');

        $dalamProses = max(
            0,
            $totalLaporan - $laporanBaru - $laporanSelesai
        );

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

        // Grafik kategori pengaduan.
        $queryKategori = Pengaduan::query();

        $this->terapkanFilterTahunAkademik(
            $queryKategori,
            $tahunAkademik
        );

        $kategoriKeseluruhan = Pengaduan::statistikKategori(
            $queryKategori
        );

        $namaKategori = Pengaduan::labelKategoriStatistik();

        $jumlahPerKategori = $kategoriKeseluruhan->pluck(
            'jumlah',
            'jenis_kekerasan'
        );

        $kategori = collect(array_keys($namaKategori))
            ->map(fn ($kode) => (object) [
                'jenis_kekerasan' => $kode,
                'jumlah' => (int) $jumlahPerKategori->get($kode, 0),
            ])
            ->sortBy(fn ($item) => [
                $item->jenis_kekerasan === 'lainnya' ? 1 : 0,
                -$item->jumlah,
                $item->jenis_kekerasan,
            ])
            ->values();

        // Pembatasan kelompok kecil pada distribusi status terperinci.
        $status = $statusKeseluruhan
            ->filter(fn ($item) =>
                (int) $item->jumlah >= self::MINIMUM_KELOMPOK
            )
            ->values();

        $statistikStatusGrafik = $statistikPengaduan;

        // Statistik pengguna CampusCare.
        $totalPengguna = User::query()
            ->whereHas('role', fn ($query) =>
                $query->whereIn('name', self::ROLE_PENGGUNA)
            )
            ->count();

        $totalAkunPengguna = User::query()
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'pengguna')
            )
            ->count();

        $totalPetugas = User::query()
            ->whereHas('role', fn ($query) =>
                $query->whereIn('name', self::ROLE_PETUGAS)
            )
            ->count();

        $totalRiset = User::query()
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'divisi_riset')
            )
            ->count();

        $totalAdmin = User::query()
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'admin')
            )
            ->count();

        $totalPenanganan = User::query()
            ->whereHas('role', fn ($query) =>
                $query->where('name', 'divisi_penanganan')
            )
            ->count();

        $statistikPengguna = [
            'total' => $totalPengguna,
            'pengguna' => $totalAkunPengguna,
            'petugas' => $totalPetugas,
            'divisi_riset' => $totalRiset,
            'admin' => $totalAdmin,
            'divisi_penanganan' => $totalPenanganan,
        ];

        // Distribusi role tanpa identitas pribadi.
        $distribusiRole = DB::table('roles')
            ->leftJoin(
                'users',
                'users.role_id',
                '=',
                'roles.id'
            )
            ->whereIn('roles.name', self::ROLE_PENGGUNA)
            ->select(
                'roles.name',
                'roles.display_name'
            )
            ->selectRaw('COUNT(users.id) AS jumlah')
            ->groupBy(
                'roles.id',
                'roles.name',
                'roles.display_name'
            )
            ->orderByDesc('jumlah')
            ->get();

        // Statistik pendampingan psikologis.
        $statistikKonsultasi = [
            'total_tim' => TimKonseling::count(),

            'tim_aktif' => TimKonseling::query()
                ->where('is_active', true)
                ->count(),

            'jadwal_tersedia' => PolaJadwalKonsultasi::query()
                ->dapatDipesan()
                ->count(),

            'permintaan_menunggu' => PermintaanKonsultasi::query()
                ->where('status', 'menunggu_konfirmasi')
                ->count(),
        ];

        $namaStatus = [
            'laporan_masuk' => 'Laporan Masuk',
            'pemeriksaan_awal' => 'Pemeriksaan Awal',
            'diterima_tim_penanganan' => 'Diterima Tim Penanganan',
            'wawancara_awal_pelapor' => 'Wawancara Awal Pelapor',
            'investigasi_lanjutan' => 'Investigasi',
            'evaluasi' => 'Evaluasi',
            'rekomendasi_akhir' => 'Rekomendasi Akhir',
            'selesai' => 'Selesai',
        ];

        // Informasi akses Divisi Riset.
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

        return view('dashboard.divisiRiset.index', compact(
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
        ));
    }

    // Periode akademik September–Agustus, mulai 2024/2025.
    private function buatPilihanTahunAkademik(): array
    {
        $sekarang = Carbon::now(self::ZONA_WAKTU);

        $tahunAkademikSekarang =
            $sekarang->month >= self::BULAN_AWAL_AKADEMIK
                ? $sekarang->year
                : $sekarang->year - 1;

        $pilihan = [];

        for (
            $tahun = self::TAHUN_AWAL_AKADEMIK;
            $tahun <= $tahunAkademikSekarang;
            $tahun++
        ) {
            $pilihan[] = $tahun;
        }

        return $pilihan;
    }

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

    private function terapkanFilterTahunAkademik(
        Builder $query,
        ?int $tahunAwal
    ): void {
        if ($tahunAwal === null) {
            return;
        }

        $tanggalMulai = Carbon::create(
            $tahunAwal,
            self::BULAN_AWAL_AKADEMIK,
            1,
            0,
            0,
            0,
            self::ZONA_WAKTU
        );

        $tanggalAkhir = $tanggalMulai->copy()->addYear();

        $query
            ->where('created_at', '>=', $tanggalMulai)
            ->where('created_at', '<', $tanggalAkhir);
    }
}
