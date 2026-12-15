<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Penanganan\DashboardController as PenangananDashboardController;
use App\Http\Controllers\DivisiRiset\DashboardController as DivisiRisetDashboardController;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    private const ROLE_INTERNAL = [
        'admin',
        'divisi_penanganan',
        'divisi_riset',
    ];

    private const ROLE_ADMINISTRATOR = [
        'pengguna',
        'admin',
        'divisi_penanganan',
        'divisi_riset',
    ];

    private const ROLE_PETUGAS = [
        'admin',
        'divisi_penanganan',
        'divisi_riset',
    ];

    private const TAHUN_AWAL_AKADEMIK = 2024;
    private const BULAN_AWAL_AKADEMIK = 9;
    private const ZONA_WAKTU = 'Asia/Jakarta';
    private const PERIODE_DEFAULT = 'all';

    public function index()
    {
        // Validasi hak akses.
        $user = auth()->user();
        $role = $user?->role?->name;

        abort_unless(
            $user
            && $user->is_active
            && in_array($role, self::ROLE_INTERNAL, true),
            403,
            'Anda tidak memiliki akses ke dashboard.'
        );

        if ($role === 'divisi_penanganan') {
            return app(PenangananDashboardController::class)->index();
        }

        if ($role === 'divisi_riset') {
            return app(DivisiRisetDashboardController::class)->index(request());
        }

        abort_unless(
            $role === 'admin',
            403,
            'Anda tidak memiliki akses ke dashboard Administrator.'
        );

        // Query dasar pengguna.
        $queryPengguna = User::query()
            ->whereHas('role', fn ($query) =>
                $query->whereIn('name', self::ROLE_ADMINISTRATOR)
            );

        // Filter tahun akademik.
        $pilihanPeriode = $this->buatPilihanPeriode();

        $periode = request()->query(
            'periode',
            self::PERIODE_DEFAULT
        );

        if (
            !is_string($periode)
            || !array_key_exists($periode, $pilihanPeriode)
        ) {
            $periode = self::PERIODE_DEFAULT;
        }

        if ($periode !== self::PERIODE_DEFAULT) {
            $tahun = (int) substr($periode, 0, 4);

            $mulai = Carbon::create(
                $tahun,
                self::BULAN_AWAL_AKADEMIK,
                1,
                0,
                0,
                0,
                self::ZONA_WAKTU
            );

            $akhir = $mulai->copy()->addYear();

            $queryPengguna
                ->where('created_at', '>=', $mulai)
                ->where('created_at', '<', $akhir);
        }

        // Distribusi role pengguna.
        $namaRole = [
            'pengguna' => 'Pengguna',
            'divisi_penanganan' => 'Divisi Penanganan',
            'divisi_riset' => 'Divisi Riset',
            'admin' => 'Administrator',
        ];

        $roleChart = collect($namaRole)
            ->map(function ($label, $nama) use ($queryPengguna) {
                return (object) [
                    'name' => $nama,
                    'display_name' => $label,
                    'jumlah' => (clone $queryPengguna)
                        ->whereHas('role', fn ($query) =>
                            $query->where('name', $nama)
                        )
                        ->count(),
                ];
            })
            ->values();

        $jumlahRole = $roleChart->pluck('jumlah', 'name');

        // Statistik utama.
        $totalPengguna = (int) $roleChart->sum('jumlah');
        $totalAkunPengguna = (int) $jumlahRole->get('pengguna', 0);
        $totalPenanganan = (int) $jumlahRole->get('divisi_penanganan', 0);
        $totalRiset = (int) $jumlahRole->get('divisi_riset', 0);

        $totalPetugas = (int) $jumlahRole
            ->only(self::ROLE_PETUGAS)
            ->sum();

        $cards = [
            [
                'label' => 'Total Pengguna',
                'value' => $totalPengguna,
                'icon' => '♙',
            ],
            [
                'label' => 'Akun Pengguna',
                'value' => $totalAkunPengguna,
                'icon' => '♧',
            ],
            [
                'label' => 'Akun Divisi Penanganan',
                'value' => $totalPenanganan,
                'icon' => '♡',
            ],
            [
                'label' => 'Akun Petugas',
                'value' => $totalPetugas,
                'icon' => '♜',
            ],
        ];

        // Grafik komposisi pengguna.
        $distribusiRole = $roleChart;
        $totalPenggunaKomposisi = $totalPengguna;
        $totalAkunPenggunaKomposisi = $totalAkunPengguna;
        $totalPetugasKomposisi = $totalPetugas;

        $persenPengguna = $totalPengguna > 0
            ? round($totalAkunPengguna / $totalPengguna * 100, 1)
            : 0;

        $persenPetugas = $totalPengguna > 0
            ? round(100 - $persenPengguna, 1)
            : 0;

        // Pengguna terbaru.
        $penggunaTerbaru = (clone $queryPengguna)
            ->with('role')
            ->latest('created_at')
            ->latest('id')
            ->limit(6)
            ->get();

        $totalPelapor = $totalAkunPengguna;
        $totalPsikolog = 0;

        return view('dashboard.admin', compact(
            'role',
            'cards',
            'totalPengguna',
            'totalAkunPengguna',
            'totalPenanganan',
            'totalRiset',
            'totalPetugas',
            'distribusiRole',
            'penggunaTerbaru',
            'totalPelapor',
            'totalPsikolog',
            'namaRole',
            'roleChart',
            'periode',
            'pilihanPeriode',
            'totalPenggunaKomposisi',
            'totalAkunPenggunaKomposisi',
            'totalPetugasKomposisi',
            'persenPengguna',
            'persenPetugas'
        ));
    }

    // Periode akademik September–Agustus, mulai 2024/2025.
    private function buatPilihanPeriode(): array
    {
        $sekarang = Carbon::now(self::ZONA_WAKTU);

        $tahunAkademikSekarang =
            $sekarang->month >= self::BULAN_AWAL_AKADEMIK
                ? $sekarang->year
                : $sekarang->year - 1;

        $pilihan = [
            self::PERIODE_DEFAULT => 'Seluruh Periode',
        ];

        for (
            $tahun = self::TAHUN_AWAL_AKADEMIK;
            $tahun <= $tahunAkademikSekarang;
            $tahun++
        ) {
            $label = $tahun . '/' . ($tahun + 1);
            $pilihan[$label] = $label;
        }

        return $pilihan;
    }
}
