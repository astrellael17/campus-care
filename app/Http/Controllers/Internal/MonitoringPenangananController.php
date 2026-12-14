<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\Pengaduan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class MonitoringPenangananController extends Controller
{
    // =========================================
    // 1. KONFIGURASI HAK AKSES
    // =========================================

    private const ROLE_PENGELOLA = [
        'divisi_penanganan',
    ];

    // =========================================
    // 2. TAHAPAN TRACKING CAMPUSCARE
    // =========================================

    private const TAHAPAN = [
        'laporan_masuk' => [
            'urutan' => 0,
            'judul' => 'Laporan Dikirim',
        ],
        'pemeriksaan_awal' => [
            'urutan' => 1,
            'judul' => 'Pemeriksaan Awal & Screening',
        ],
        'diterima_tim_penanganan' => [
            'urutan' => 2,
            'judul' => 'Diterima Tim Penanganan',
        ],
        'wawancara_awal_pelapor' => [
            'urutan' => 3,
            'judul' => 'Wawancara Awal Pelapor',
        ],
        'investigasi_lanjutan' => [
            'urutan' => 4,
            'judul' => 'Investigasi & Pemeriksaan',
        ],
        'evaluasi' => [
            'urutan' => 5,
            'judul' => 'Evaluasi Penanganan',
        ],
        'rekomendasi_akhir' => [
            'urutan' => 6,
            'judul' => 'Rekomendasi Akhir',
        ],
        'selesai' => [
            'urutan' => 7,
            'judul' => 'Penanganan Selesai',
        ],
    ];

    // =========================================
    // 4. BATAS MONITORING
    // =========================================

    private const BATAS_HARI_PEMANTAUAN = 7;

    // =========================================
    // 5. VALIDASI HAK AKSES
    // =========================================

    private function periksaAkses(
        Request $request
    ): void {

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
            'Anda tidak memiliki izin untuk mengakses Monitoring Penanganan.'
        );
    }

    // =========================================
    // 6. HALAMAN UTAMA MONITORING
    // =========================================

    public function index(Request $request)
    {
        // =====================================
        // A. VALIDASI ROLE
        // =====================================

        $this->periksaAkses($request);

        $bolehMenangani = true;
        $bolehLihatDetail = true;
        $bolehLihatKategori = true;

        // =====================================
        // B. VALIDASI PENCARIAN DAN FILTER
        // =====================================

        $kategori = Pengaduan::labelKategoriStatistik();

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'status' => [
                'nullable',
                'string',
                'in:' . implode(
                    ',',
                    array_keys(self::TAHAPAN)
                ),
            ],

            'kategori' => [
                'nullable',
                    'string',
                    'in:' . implode(
                        ',',
                        array_keys($kategori)
                    ),
            ],

            'prioritas' => [
                'nullable',
                'string',
                'in:perlu_ditinjau,normal,selesai',
            ],
        ]);

        // =====================================
        // C. NILAI PENCARIAN DAN FILTER
        // =====================================

        $search = trim(
            (string) ($validated['search'] ?? '')
        );

        $filterStatus =
            $validated['status'] ?? '';

        $filterKategori = $validated['kategori'] ?? '';

        $filterPrioritas =
            $validated['prioritas'] ?? '';

        // =====================================
        // D. SUMBER DATA PENGADUAN AKTIF
        // REVISI TAHAP 4
        // =====================================

        $queryPengaduanAktif = Pengaduan::query();

        if (
            Schema::hasColumn(
                (new Pengaduan())->getTable(),
                'deleted_at'
            )
        ) {
            $queryPengaduanAktif->whereNull(
                'pengaduans.deleted_at'
            );
        }

        // =====================================
        // E. STATISTIK SELURUH LAPORAN
        // =====================================

        $ringkasan = (clone $queryPengaduanAktif)
            ->selectRaw("
                COUNT(*) AS total,

                SUM(
                    CASE
                        WHEN status_laporan = 'laporan_masuk'
                        THEN 1
                        ELSE 0
                    END
                ) AS baru,

                SUM(
                    CASE
                        WHEN status_laporan = 'selesai'
                        THEN 1
                        ELSE 0
                    END
                ) AS selesai
            ")
            ->first();

        $totalLaporan = (int) (
            $ringkasan->total ?? 0
        );

        $laporanBaru = (int) (
            $ringkasan->baru ?? 0
        );

        $laporanSelesai = (int) (
            $ringkasan->selesai ?? 0
        );

        $dalamProses = max(
            0,
            $totalLaporan
                - $laporanBaru
                - $laporanSelesai
        );

        // =====================================
        // F. DASAR WAKTU PEMANTAUAN
        // =====================================
        $waktuSekarang = now();

        $batasWaktu = $waktuSekarang
            ->copy()
            ->subDays(
                self::BATAS_HARI_PEMANTAUAN
            );

        $waktuTerakhirSubquery = function ($query) {

            $query
                ->selectRaw(
                    'MAX(waktu_status)'
                )
                ->from(
                    'riwayat_pengaduans'
                )
                ->whereColumn(
                    'riwayat_pengaduans.pengaduan_id',
                    'pengaduans.id'
                );
        };

        $waktuEfektifSql = "
            COALESCE(
                (
                    SELECT MAX(
                        riwayat_pengaduans.waktu_status
                    )
                    FROM riwayat_pengaduans
                    WHERE riwayat_pengaduans.pengaduan_id
                        = pengaduans.id
                ),
                pengaduans.created_at
            )
        ";

        // =====================================
        // G. QUERY DAFTAR MONITORING
        // REVISI TAHAP 4
        // =====================================
        $query = clone $queryPengaduanAktif;

        // H. DATA OPERASIONAL DIVISI PENANGANAN
        $query->select('pengaduans.*')
            ->with(['kategoriResmi', 'kategoriAwal']);

        // Tambahkan waktu perubahan status terakhir.

        $query->selectSub(
            $waktuTerakhirSubquery,
            'waktu_status_terakhir'
        );

        // =====================================
        // I. PENCARIAN NOMOR LAPORAN
        // =====================================

        if ($search !== '') {

            $query->where(
                'pengaduans.nomor_laporan',
                'like',
                '%' . $search . '%'
            );
        }

        // =====================================
        // J. FILTER STATUS PENANGANAN
        // =====================================

        if ($filterStatus !== '') {

            $query->where(
                'pengaduans.status_laporan',
                $filterStatus
            );
        }

        // =====================================
        // K. FILTER KATEGORI PENGADUAN
        // =====================================


        if (
            $filterKategori !== ''
        ) {
            $cocokKategori = function ($q) use ($filterKategori) {
                $q->where('kategori_pengaduan.kode_kategori', $filterKategori)
                    ->where('kategori_pengaduan.is_active', true);
            };

            $query->where(function ($q) use ($cocokKategori, $filterKategori) {
                $q->whereHas('kategoriResmi', $cocokKategori)
                    ->orWhere(function ($awal) use ($cocokKategori) {
                        $awal->whereDoesntHave('kategoriResmi')
                            ->whereHas('kategoriAwal', $cocokKategori);
                    })
                    ->orWhere(function ($historis) use ($filterKategori) {
                        $historis->whereDoesntHave('kategoriResmi')
                            ->whereDoesntHave('kategoriAwal')
                            ->where('pengaduans.jenis_kekerasan', $filterKategori);
                    });
            });
        }

        // =====================================
        // L. FILTER PRIORITAS PEMANTAUAN
        // =====================================


        $filterLaporanAktif = function ($query) {

            $query
                ->where(
                    'pengaduans.status_laporan',
                    '!=',
                    'selesai'
                )
                ->orWhereNull(
                    'pengaduans.status_laporan'
                );
        };

        // -------------------------------------
        // PERLU DITINJAU
        // -------------------------------------

        if (
            $filterPrioritas === 'perlu_ditinjau'
        ) {

            $query
                ->where(
                    $filterLaporanAktif
                )
                ->whereRaw(
                    $waktuEfektifSql . ' <= ?',
                    [$batasWaktu]
                );

        // -------------------------------------
        // DALAM PEMANTAUAN
        // -------------------------------------

        } elseif (
            $filterPrioritas === 'normal'
        ) {

            $query
                ->where(
                    $filterLaporanAktif
                )
                ->where(
                    function ($q) use (
                        $waktuEfektifSql,
                        $batasWaktu
                    ) {
                        $q->whereRaw(
                            $waktuEfektifSql . ' > ?',
                            [$batasWaktu]
                        )
                        ->orWhereRaw(
                            $waktuEfektifSql . ' IS NULL'
                        );
                    }
                );

        // -------------------------------------
        // PENANGANAN SELESAI
        // -------------------------------------

        } elseif (
            $filterPrioritas === 'selesai'
        ) {

            $query->where(
                'pengaduans.status_laporan',
                'selesai'
            );
        }

        // =====================================
        // M. PENGURUTAN DAN PAGINATION
        // =====================================

        $laporan = $query
            ->orderByRaw("
                CASE
                    WHEN pengaduans.status_laporan = 'selesai'
                    THEN 1
                    ELSE 0
                END ASC
            ")
            ->orderByRaw("
                COALESCE(
                    waktu_status_terakhir,
                    pengaduans.created_at
                ) ASC
            ")
            ->orderBy(
                'pengaduans.id',
                'asc'
            )
            ->paginate(10)
            ->withQueryString();

        // =====================================
        // N. PERSIAPKAN DATA TAMPILAN
        // =====================================

        $laporan->getCollection()->transform(

            function ($item) use (
                $batasWaktu,
                $waktuSekarang,
                $kategori
            ) {

                // ---------------------------------
                // STATUS PENANGANAN
                // ---------------------------------

                $status =
                    $item->status_laporan;

                $tahapan =
                    self::TAHAPAN[$status] ?? null;

                $item->label_status =
                    $tahapan['judul']
                    ?? ucwords(
                        str_replace(
                            '_',
                            ' ',
                            $status ?: 'Tidak Diketahui'
                        )
                    );

                // ---------------------------------
                // POSISI TAHAPAN TRACKING
                // ---------------------------------

                $item->urutan_status =
                    $tahapan['urutan'] ?? null;

                $jumlahIntervalTahapan = max(
                    1,
                    count(self::TAHAPAN) - 1
                );

                $item->persentase_tahap = $tahapan

                    ? (int) round(
                        (
                            $tahapan['urutan']
                            / $jumlahIntervalTahapan
                        ) * 100
                    )

                    : null;

                // ---------------------------------
                // LABEL KATEGORI
                // ---------------------------------

                $kategoriEfektif = $item->kategoriResmi->isNotEmpty()
                    ? $item->kategoriResmi
                    : $item->kategoriAwal;

                if ($kategoriEfektif->isNotEmpty()) {
                    $kodeKategori = $kategoriEfektif->pluck('kode_kategori')->all();
                    $labelKategori = array_intersect_key(
                        $kategori,
                        array_flip($kodeKategori)
                    );

                    $item->label_kategori = $labelKategori !== []
                        ? implode(', ', $labelKategori)
                        : 'Kategori Tidak Dikenali';
                } else {
                    $item->label_kategori = $kategori[$item->jenis_kekerasan ?? '']
                        ?? 'Kategori Tidak Dikenali';
                }

                // ---------------------------------
                // WAKTU PEMBARUAN TERAKHIR
                // ---------------------------------

                $waktuTerakhir =
                    $item->waktu_status_terakhir
                    ?: $item->created_at;

                $item->waktu_pembaruan =
                    $waktuTerakhir

                        ? Carbon::parse(
                            $waktuTerakhir
                        )

                        : null;

                // ---------------------------------
                // HARI TANPA PEMBARUAN
                // ---------------------------------

                $item->hari_tanpa_pembaruan =
                    $item->waktu_pembaruan

                        ? max(
                            0,
                            (int) $item->waktu_pembaruan
                                ->diffInDays(
                                    $waktuSekarang,
                                    false
                                )
                        )

                        : 0;

                // ---------------------------------
                // INDIKATOR PERLU DITINJAU
                // ---------------------------------

                $item->perlu_ditinjau =
                    $status !== 'selesai'
                    && $item->waktu_pembaruan !== null
                    && $item->waktu_pembaruan
                        ->lessThanOrEqualTo(
                            $batasWaktu
                        );

                // ---------------------------------
                // LABEL PEMANTAUAN
                // ---------------------------------

                if ($status === 'selesai') {

                    $item->label_pemantauan =
                        'Selesai';

                } elseif ($item->perlu_ditinjau) {

                    $item->label_pemantauan =
                        'Perlu Ditinjau';

                } else {

                    $item->label_pemantauan =
                        'Dalam Pemantauan';
                }

                return $item;
            }
        );

        // =====================================
        // O. DATA TAHAPAN DAN KATEGORI
        // =====================================

        $tahapan = self::TAHAPAN;

        $batasHariPemantauan =
            self::BATAS_HARI_PEMANTAUAN;

        // =====================================
        // P. DATA STATISTIK RINGKASAN
        // =====================================

        $statistik = [
            'total' =>
                $totalLaporan,

            'baru' =>
                $laporanBaru,

            'proses' =>
                $dalamProses,

            'selesai' =>
                $laporanSelesai,
        ];

        // =====================================
        // Q. KONFIGURASI TOMBOL AKSI
        // =====================================

        $labelAksi = 'Kelola';

        // =====================================
        // R. TAMPILKAN HALAMAN MONITORING
        // =====================================

        return response()
            ->view(
                'dashboard.monitoring-penanganan',
                compact(
                    'laporan',
                    'statistik',
                    'tahapan',
                    'kategori',
                    'search',
                    'filterStatus',
                    'filterKategori',
                    'filterPrioritas',
                    'batasHariPemantauan',
                    'bolehMenangani',
                    'bolehLihatDetail',
                    'bolehLihatKategori',
                    'labelAksi'
                )
            )
            ->header(
                'Cache-Control',
                'private, no-store, max-age=0'
            );
    }
}
