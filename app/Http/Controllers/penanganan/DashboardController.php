<?php

namespace App\Http\Controllers\Penanganan;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class DashboardController extends Controller
{
    // =========================================
    // 1. KONFIGURASI DASHBOARD
    // =========================================

    private const BULAN_AWAL_AKADEMIK = 9;

    private const ZONA_WAKTU = 'Asia/Jakarta';

    private const PERIODE_DEFAULT = 'semua';


    // =========================================
    // 2. KONFIGURASI STATUS LAPORAN
    // =========================================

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


    // =========================================
    // 3. NAMA KATEGORI PENGADUAN
    // =========================================




    // =========================================
    // 4. DASHBOARD DIVISI PENANGANAN
    // =========================================

    public function index()
    {
        // =====================================
        // A. PERIKSA HAK AKSES
        // =====================================

        $user = auth()->user();

        $role = $user?->role?->name;

        abort_unless(
            $user
            && $user->is_active
            && $role === 'divisi_penanganan',
            403,
            'Anda tidak memiliki akses ke dashboard Divisi Penanganan.'
        );


        // =====================================
        // B. PILIHAN TAHUN AKADEMIK
        // =====================================

        $pilihanPeriode =
            $this->buatPilihanPeriode();


        // =====================================
        // C. VALIDASI FILTER GLOBAL
        // =====================================

        $periode = $this->validasiPeriode(

            request()->query(
                'tahun',
                self::PERIODE_DEFAULT
            ),

            $pilihanPeriode

        );

        $labelPeriode =
            $pilihanPeriode[$periode];


        // =====================================
        // D. BATAS TANGGAL PERIODE
        // =====================================

        $batasPeriode =
            $this->buatBatasPeriode(
                $periode
            );

        $tanggalMulai =
            $batasPeriode['awal'];

        $tanggalAkhir =
            $batasPeriode['akhir'];


        // =====================================
        // E. QUERY DASAR GLOBAL
        // =====================================
        //
        // Seluruh komponen dashboard menggunakan
        // query dengan periode yang sama.
        //
        // Query di-clone agar setiap proses
        // agregasi tidak saling memengaruhi.
        //
        // =====================================

        $queryPeriode = Pengaduan::query();

        $this->terapkanFilterPeriode(
            $queryPeriode,
            $tanggalMulai,
            $tanggalAkhir
        );


        // =====================================
        // F. GRAFIK DAN STATISTIK STATUS
        // =====================================

        $status = (clone $queryPeriode)

            ->select('status_laporan')

            ->selectRaw(
                'COUNT(*) AS jumlah'
            )

            ->groupBy('status_laporan')

            ->orderByDesc('jumlah')

            ->get();


        // =====================================
        // G. HITUNG STATISTIK UTAMA
        // =====================================

        $total = (int) $status->sum(
            'jumlah'
        );

        $baru = 0;

        $selesai = 0;

        foreach ($status as $item) {

            $statusLaporan =
                $this->normalisasiStatus(
                    $item->status_laporan
                );

            $jumlah = (int) $item->jumlah;

            if (
                in_array(
                    $statusLaporan,
                    self::STATUS_BARU,
                    true
                )
            ) {

                $baru += $jumlah;

            } elseif (
                in_array(
                    $statusLaporan,
                    self::STATUS_SELESAI,
                    true
                )
            ) {

                $selesai += $jumlah;

            }
        }


        // Seluruh status selain laporan baru
        // dan selesai masuk kelompok dalam proses.

        $diproses = max(
            0,
            $total - $baru - $selesai
        );


        // =====================================
        // H. EMPAT KARTU STATISTIK
        // =====================================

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


        // =====================================
        // I. GRAFIK KOMPOSISI STATUS LAPORAN
        // =====================================
        //
        // Menggunakan hasil perhitungan yang sama
        // dengan empat kartu statistik.
        //
        // Tidak diperlukan query tambahan.
        //
        // =====================================

        $statistikStatusGrafik = [

            'total' => $total,

            'baru' => $baru,

            'proses' => $diproses,

            'selesai' => $selesai,

        ];


        // =====================================
        // J. GRAFIK JENIS PENGADUAN
        // =====================================

        $kategori = Pengaduan::statistikKategori($queryPeriode);


        // =====================================
        // K. LABEL KATEGORI PENGADUAN
        // =====================================

        $namaKategori = Pengaduan::labelKategoriStatistik();


        // =====================================
        // L. LIMA PENGADUAN TERBARU
        // =====================================
        //
        // Pengaduan terbaru mengikuti filter
        // tahun akademik yang sedang dipilih.
        //
        // =====================================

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


        // =====================================
        // M. KIRIM DATA KE BLADE
        // =====================================

        return view(

            'dashboard.penanganan',

            compact(

                // Informasi role.

                'role',

                // Statistik utama.

                'cards',

                // Data grafik.

                'kategori',
                'status',
                'namaKategori',
                'statistikStatusGrafik',

                // Pengaduan terbaru.

                'pengaduanTerbaru',

                // Filter global.

                'periode',
                'pilihanPeriode',
                'labelPeriode',

                // Informasi batas tanggal.

                'tanggalMulai',
                'tanggalAkhir'

            )

        );
    }


    // =========================================
    // 5. MEMBUAT PILIHAN TAHUN AKADEMIK
    // =========================================
    //
    // Tahun akademik berjalan dihitung dari
    // September sampai Agustus.
    //
    // Contoh pilihan pada Desember 2026:
    //
    // Seluruh Periode
    // 2024/2025
    // 2025/2026
    // 2026/2027
    //
    // Pilihan diperbarui otomatis ketika
    // memasuki tahun akademik berikutnya.
    //
    // =========================================

    private function buatPilihanPeriode(): array
    {
        $sekarang = Carbon::now(
            self::ZONA_WAKTU
        );

        $tahunAkademikSekarang =

            $sekarang->month >=
            self::BULAN_AWAL_AKADEMIK

                ? $sekarang->year

                : $sekarang->year - 1;


        $pilihan = [

            self::PERIODE_DEFAULT =>
                'Seluruh Periode',

        ];


        for (

            $tahun = $tahunAkademikSekarang - 2;

            $tahun <= $tahunAkademikSekarang;

            $tahun++

        ) {

            $pilihan[(string) $tahun] =

                $tahun
                . '/'
                . ($tahun + 1);

        }

        return $pilihan;
    }


    // =========================================
    // 6. VALIDASI FILTER GLOBAL
    // =========================================

    private function validasiPeriode(
        mixed $periode,
        array $pilihanPeriode
    ): string {

        if (!is_scalar($periode)) {

            return self::PERIODE_DEFAULT;

        }

        $periode = trim(
            (string) $periode
        );

        if (
            !array_key_exists(
                $periode,
                $pilihanPeriode
            )
        ) {

            return self::PERIODE_DEFAULT;

        }

        return $periode;
    }


    // =========================================
    // 7. MEMBUAT BATAS TAHUN AKADEMIK
    // =========================================
    //
    // Contoh periode 2026/2027:
    //
    // Awal:
    // 1 September 2026, 00:00:00.
    //
    // Akhir eksklusif:
    // 1 September 2027, 00:00:00.
    //
    // Dengan demikian seluruh laporan tanggal
    // 31 Agustus 2027 tetap terhitung.
    //
    // =========================================

    private function buatBatasPeriode(
        string $periode
    ): array {

        if (
            $periode === self::PERIODE_DEFAULT
        ) {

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

        $akhir = $awal
            ->copy()
            ->addYear();

        return [

            'awal' => $awal,

            'akhir' => $akhir,

        ];
    }


    // =========================================
    // 8. TERAPKAN FILTER PADA QUERY
    // =========================================

    private function terapkanFilterPeriode(
        Builder $query,
        ?Carbon $tanggalMulai,
        ?Carbon $tanggalAkhir
    ): void {

        // Seluruh Periode tidak memiliki
        // batas tanggal pengaduan.

        if (
            !$tanggalMulai
            || !$tanggalAkhir
        ) {

            return;

        }

        $query

            ->where(

                'created_at',

                '>=',

                $tanggalMulai

            )

            ->where(

                'created_at',

                '<',

                $tanggalAkhir

            );
    }


    // =========================================
    // 9. NORMALISASI STATUS LAPORAN
    // =========================================
    //
    // Menyamakan definisi status dengan
    // StatistikLaporanController.
    //
    // =========================================

    private function normalisasiStatus(
        ?string $status
    ): string {

        return strtolower(

            str_replace(

                ' ',

                '_',

                trim(
                    $status ?? ''
                )

            )

        );
    }
}
