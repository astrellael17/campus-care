<?php

namespace App\Http\Controllers\Penanganan;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    private const TAHUN_AWAL_AKADEMIK = 2024;
    private const BULAN_AWAL_AKADEMIK = 9;
    private const ZONA_WAKTU = 'Asia/Jakarta';
    private const PERIODE_DEFAULT = 'semua';

    private const STATUS_BARU = [
        'laporan_masuk',
        'baru',
        'pending',
        'menunggu',
        'menunggu_verifikasi',
    ];

    private const STATUS_SELESAI = [
        'selesai',
        'closed',
        'ditutup',
        'resolved',
    ];

    public function index()
    {
        // Validasi hak akses.
        $user = auth()->user();
        $role = $user?->role?->name;

        abort_unless(
            $user
            && $user->is_active
            && $role === 'divisi_penanganan',
            403,
            'Anda tidak memiliki akses ke dashboard Divisi Penanganan.'
        );

        // Filter tahun akademik.
        $pilihanPeriode = $this->buatPilihanPeriode();

        $periode = $this->validasiPeriode(
            request()->query('tahun', self::PERIODE_DEFAULT),
            $pilihanPeriode
        );

        $labelPeriode = $pilihanPeriode[$periode];

        $batasPeriode = $this->buatBatasPeriode($periode);

        $tanggalMulai = $batasPeriode['awal'];
        $tanggalAkhir = $batasPeriode['akhir'];

        $queryPeriode = Pengaduan::query();

        $this->terapkanFilterPeriode(
            $queryPeriode,
            $tanggalMulai,
            $tanggalAkhir
        );

        // Statistik status laporan.
        $status = (clone $queryPeriode)
            ->select('status_laporan')
            ->selectRaw('COUNT(*) AS jumlah')
            ->groupBy('status_laporan')
            ->orderByDesc('jumlah')
            ->get();

        $total = (int) $status->sum('jumlah');
        $baru = 0;
        $selesai = 0;

        foreach ($status as $item) {
            $statusLaporan = $this->normalisasiStatus(
                $item->status_laporan
            );

            $jumlah = (int) $item->jumlah;

            if (in_array($statusLaporan, self::STATUS_BARU, true)) {
                $baru += $jumlah;
            } elseif (in_array($statusLaporan, self::STATUS_SELESAI, true)) {
                $selesai += $jumlah;
            }
        }

        $diproses = max(0, $total - $baru - $selesai);

        $cards = [
            [
                'label' => 'Total Laporan',
                'value' => $total,
                'icon' => '▤',
            ],
            [
                'label' => 'Laporan Baru',
                'value' => $baru,
                'icon' => '✉',
            ],
            [
                'label' => 'Dalam Proses',
                'value' => $diproses,
                'icon' => '◷',
            ],
            [
                'label' => 'Selesai',
                'value' => $selesai,
                'icon' => '✓',
            ],
        ];

        // Grafik status dan kategori pengaduan.
        $statistikStatusGrafik = [
            'total' => $total,
            'baru' => $baru,
            'proses' => $diproses,
            'selesai' => $selesai,
        ];

        $kategori = Pengaduan::statistikKategori($queryPeriode);
        $namaKategori = Pengaduan::labelKategoriStatistik();

        // Lima pengaduan terbaru berdasarkan periode.
        $pengaduanTerbaru = (clone $queryPeriode)
            ->select([
                'id',
                'nomor_laporan',
                'jenis_kekerasan',
                'status_laporan',
                'created_at',
            ])
            ->latest('created_at')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('dashboard.penanganan', compact(
            'role',
            'cards',
            'kategori',
            'status',
            'namaKategori',
            'statistikStatusGrafik',
            'pengaduanTerbaru',
            'periode',
            'pilihanPeriode',
            'labelPeriode',
            'tanggalMulai',
            'tanggalAkhir'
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
            $pilihan[(string) $tahun] =
                $tahun . '/' . ($tahun + 1);
        }

        return $pilihan;
    }

    private function validasiPeriode(
        mixed $periode,
        array $pilihanPeriode
    ): string {
        if (!is_scalar($periode)) {
            return self::PERIODE_DEFAULT;
        }

        $periode = trim((string) $periode);

        if (!array_key_exists($periode, $pilihanPeriode)) {
            return self::PERIODE_DEFAULT;
        }

        return $periode;
    }

    private function buatBatasPeriode(string $periode): array
    {
        if ($periode === self::PERIODE_DEFAULT) {
            return [
                'awal' => null,
                'akhir' => null,
            ];
        }

        $tahun = (int) $periode;

        $awal = Carbon::create(
            $tahun,
            self::BULAN_AWAL_AKADEMIK,
            1,
            0,
            0,
            0,
            self::ZONA_WAKTU
        );

        return [
            'awal' => $awal,
            'akhir' => $awal->copy()->addYear(),
        ];
    }

    private function terapkanFilterPeriode(
        Builder $query,
        ?Carbon $tanggalMulai,
        ?Carbon $tanggalAkhir
    ): void {
        if (!$tanggalMulai || !$tanggalAkhir) {
            return;
        }

        $query
            ->where('created_at', '>=', $tanggalMulai)
            ->where('created_at', '<', $tanggalAkhir);
    }

    private function normalisasiStatus(?string $status): string
    {
        return strtolower(
            str_replace(' ', '_', trim($status ?? ''))
        );
    }
}
