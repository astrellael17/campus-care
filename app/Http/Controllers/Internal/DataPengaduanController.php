<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\BuktiPengaduan;
use App\Models\DokumenRekomendasi;
use App\Models\KategoriPengaduan;
use App\Models\Pengaduan;
use App\Notifications\StatusPengaduanUpdated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DataPengaduanController extends Controller
{
    // =========================================
    // 1. KONFIGURASI HAK AKSES
    // =========================================

    private const ROLE_PENGELOLA = [
        'divisi_penanganan',
    ];


    // =========================================
    // 2. KONFIGURASI DOKUMEN PENDUKUNG
    // =========================================

    private const DIREKTORI_REKOMENDASI =
        'dokumen-rekomendasi';

    private const MAKSIMAL_DOKUMEN = 10240;
    private const MAKSIMAL_JUMLAH_DOKUMEN = 5;
    private const MAKSIMAL_TOTAL_DOKUMEN = 52428800;


    // =========================================
    // 3. DELAPAN TAHAPAN TRACKING CAMPUSCARE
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
    // 4. PEMBATASAN HAK AKSES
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
            'Anda tidak memiliki izin untuk mengakses Data Pengaduan.'
        );
    }


    // =========================================
    // 5. OTORISASI PENANGANAN KASUS
    // =========================================

    private function periksaAksesPenanganan(
        Request $request
    ): void {

        $this->periksaAkses($request);
    }


    // =========================================
    // 6. DAFTAR PENGADUAN
    // =========================================

    public function index(Request $request)
    {
        $this->periksaAkses($request);

        $bolehMenangani = true;
        $bolehLihatDetail = true;

        $validated = $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        $search = trim(
            (string) ($validated['search'] ?? '')
        );

        $laporan = Pengaduan::query()
            ->with(['kategoriResmi', 'kategoriAwal'])
            ->when(
                $search !== '',
                function ($query) use ($search) {
                    $query->where(
                        'nomor_laporan',
                        'like',
                        '%' . $search . '%'
                    );
                }
            )
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $namaKategori = Pengaduan::labelKategoriStatistik();

        // Kategori resmi diprioritaskan, kemudian kategori awal dan data historis.
        $laporan->getCollection()->each(function (Pengaduan $item) use ($namaKategori) {
            $kategoriEfektif = $item->kategoriResmi->isNotEmpty()
                ? $item->kategoriResmi
                : $item->kategoriAwal;

            if ($kategoriEfektif->isNotEmpty()) {
                $kode = $kategoriEfektif->pluck('kode_kategori')->all();
                $label = array_intersect_key($namaKategori, array_flip($kode));
                $item->label_kategori = $label !== []
                    ? implode(', ', $label)
                    : 'Kategori Perlu Verifikasi';
            } else {
                $kode = trim((string) $item->jenis_kekerasan);
                $item->label_kategori = $namaKategori[$kode]
                    ?? ($kode === 'permasalahan_kesehatan_mental'
                        ? 'Permasalahan Kesehatan Mental (Historis)'
                        : ($kode === '' ? 'Tidak Tersedia' : 'Kategori Perlu Verifikasi'));
            }
        });

        return view(
            'dashboard.pengaduan',
            compact(
                'laporan',
                'search',
                'bolehMenangani',
                'bolehLihatDetail'
            )
        );
    }


    // =========================================
    // 7. DETAIL PENGADUAN
    // =========================================

    public function show(
        Request $request,
        Pengaduan $pengaduan
    ) {

        $this->periksaAkses($request);

        $bolehMenangani = true;
        $bolehUnduhPdf = true;
        $bolehUnduhBukti = true;
        $bolehUnduhDokumenRekomendasi = true;

        $pengaduan->load([
            'user',
            'riwayat.petugas',
            'bukti',
            'kategoriAwal',
            'kategoriResmi',
            'dokumenRekomendasi',
        ]);

        $daftarKategoriPengaduan = KategoriPengaduan::aktif()->terurut()->get();
        $kategoriAwal = $pengaduan->kategoriAwal;
        $kategoriResmi = $pengaduan->kategoriResmi;
        $kategoriInvestigasi = $kategoriResmi->isNotEmpty() ? $kategoriResmi : $kategoriAwal;

        $tahapan = self::TAHAPAN;

        $statusAktif = $pengaduan->status_laporan;

        $urutanAktif = self::TAHAPAN[
            $statusAktif
        ]['urutan'] ?? null;

        $statusBerikutnya = null;

        if (
            $urutanAktif !== null
            && $urutanAktif < 7
        ) {
            foreach (self::TAHAPAN as $kode => $data) {
                if (
                    $data['urutan']
                    === $urutanAktif + 1
                ) {
                    $statusBerikutnya = $kode;
                    break;
                }
            }
        }


        // =====================================
        // CATATAN INTERNAL PENANGANAN
        // =====================================

        $hasilWawancara =
            $pengaduan->hasil_wawancara_awal;

        $hasilInvestigasi =
            $pengaduan->hasil_investigasi;

        $rekomendasiAkhir =
            $pengaduan->rekomendasi_akhir;


        // =====================================
        // METADATA WAWANCARA AWAL
        // =====================================

        $wawancaraDicatatPada =
            $pengaduan->wawancara_dicatat_pada;

        $wawancaraDicatatOleh =
            $pengaduan->wawancara_dicatat_oleh;

        $wawancaraDiperbaruiPada =
            $pengaduan->wawancara_diperbarui_pada;

        $wawancaraDiperbaruiOleh =
            $pengaduan->wawancara_diperbarui_oleh;


        // =====================================
        // METADATA INVESTIGASI
        // =====================================

        $investigasiDicatatPada =
            $pengaduan->investigasi_dicatat_pada;

        $investigasiDicatatOleh =
            $pengaduan->investigasi_dicatat_oleh;

        $investigasiDiperbaruiPada =
            $pengaduan->investigasi_diperbarui_pada;

        $investigasiDiperbaruiOleh =
            $pengaduan->investigasi_diperbarui_oleh;


        // =====================================
        // METADATA REKOMENDASI AKHIR
        // =====================================

        $rekomendasiDicatatPada =
            $pengaduan->rekomendasi_dicatat_pada;

        $rekomendasiDicatatOleh =
            $pengaduan->rekomendasi_dicatat_oleh;

        $rekomendasiDiperbaruiPada =
            $pengaduan->rekomendasi_diperbarui_pada;

        $rekomendasiDiperbaruiOleh =
            $pengaduan->rekomendasi_diperbarui_oleh;


        // =====================================
        // KONFIGURASI SANKSI
        // =====================================

        $daftarHasilPenanganan =
            Pengaduan::HASIL_PENANGANAN;

        $daftarTingkatSanksi =
            Pengaduan::TINGKAT_SANKSI;

        $daftarSanksi = Pengaduan::daftarSanksi(
            $pengaduan->status_terlapor
        );

        $hasilPenanganan =
            $pengaduan->hasil_penanganan;

        $tingkatSanksi =
            $pengaduan->tingkat_sanksi;

        $bentukSanksi =
            $pengaduan->bentuk_sanksi;


        // =====================================
        // DOKUMEN PENDUKUNG
        // =====================================

        $dokumenRekomendasiTersedia =
            $this->pathDokumenValid(
                $pengaduan->dokumen_rekomendasi_path,
                $pengaduan->id
            )
            && Storage::disk('local')->exists(
                $pengaduan->dokumen_rekomendasi_path
            );

        $dokumenRekomendasiNama =
            $pengaduan->dokumen_rekomendasi_nama;

        $dokumenRekomendasiUkuran =
            $pengaduan->dokumen_rekomendasi_ukuran;


        $daftarDokumenRekomendasi = $pengaduan->dokumenRekomendasi;

        // Koordinasi WhatsApp: hanya nomor pelapor yang menyetujui kontak.
        $persetujuanWhatsApp = in_array(
            strtolower(trim((string) $pengaduan->bersedia_dihubungi)),
            ['ya', '1', 'yes', 'true'],
            true
        );

        $nomorWhatsAppKoordinasi = trim((string) $pengaduan->telepon_pelapor);
        $nomorWhatsAppKoordinasi = preg_replace('/[\s().-]+/', '', $nomorWhatsAppKoordinasi);

        if (str_starts_with($nomorWhatsAppKoordinasi, '+62')) {
            $nomorWhatsAppKoordinasi = substr($nomorWhatsAppKoordinasi, 1);
        } elseif (str_starts_with($nomorWhatsAppKoordinasi, '08')) {
            $nomorWhatsAppKoordinasi = '62' . substr($nomorWhatsAppKoordinasi, 1);
        } elseif (str_starts_with($nomorWhatsAppKoordinasi, '8')) {
            $nomorWhatsAppKoordinasi = '62' . $nomorWhatsAppKoordinasi;
        }

        $bisaWhatsApp = $persetujuanWhatsApp
            && preg_match('/^628[1-9][0-9]{7,10}$/D', $nomorWhatsAppKoordinasi) === 1;

        $pesanWhatsApp = 'Halo, kami dari Divisi Penanganan CampusCare. '
            . 'Kami ingin berkoordinasi mengenai jadwal wawancara awal. '
            . 'Apakah saat ini Anda bersedia dan aman untuk berkomunikasi? Terima kasih.';

        $urlWhatsApp = $bisaWhatsApp
            ? 'https://wa.me/' . $nomorWhatsAppKoordinasi . '?text=' . rawurlencode($pesanWhatsApp)
            : null;


        // =====================================
        // KIRIM DATA KE BLADE
        // =====================================

        return response()->view(
            'dashboard.detail-pengaduan',
            compact(
                'bisaWhatsApp',
                'urlWhatsApp',
                'bolehMenangani',
                'bolehUnduhPdf',
                'bolehUnduhBukti',
                'bolehUnduhDokumenRekomendasi',
                'pengaduan',
                'tahapan',
                'statusAktif',
                'statusBerikutnya',

                'hasilWawancara',
                'hasilInvestigasi',
                'daftarKategoriPengaduan',
                'kategoriAwal',
                'kategoriResmi',
                'kategoriInvestigasi',
                'rekomendasiAkhir',

                'wawancaraDicatatPada',
                'wawancaraDicatatOleh',
                'wawancaraDiperbaruiPada',
                'wawancaraDiperbaruiOleh',

                'investigasiDicatatPada',
                'investigasiDicatatOleh',
                'investigasiDiperbaruiPada',
                'investigasiDiperbaruiOleh',

                'rekomendasiDicatatPada',
                'rekomendasiDicatatOleh',
                'rekomendasiDiperbaruiPada',
                'rekomendasiDiperbaruiOleh',

                'daftarHasilPenanganan',
                'daftarTingkatSanksi',
                'daftarSanksi',

                'hasilPenanganan',
                'tingkatSanksi',
                'bentukSanksi',

                'dokumenRekomendasiTersedia',
                'dokumenRekomendasiNama',
                'dokumenRekomendasiUkuran',
                'daftarDokumenRekomendasi'
            )
        )->header(
            'Cache-Control',
            'private, no-store, max-age=0'
        );
    }


    // =========================================
    // 8. UPDATE STATUS PENGADUAN
    // =========================================

    public function updateStatus(
        Request $request,
        Pengaduan $pengaduan
    ) {

        $this->periksaAksesPenanganan($request);


        // =====================================
        // VALIDASI INPUT
        // =====================================

        $validated = $request->validate([
            'status_laporan' => [
                'required',
                'string',
                Rule::in(array_keys(self::TAHAPAN)),
            ],

            'deskripsi' => [
                'required',
                'string',
                'max:2000',
            ],
        ], [
            'status_laporan.required' =>
                'Pilih status penanganan terlebih dahulu.',

            'status_laporan.in' =>
                'Status penanganan tidak valid.',

            'deskripsi.required' =>
                'Catatan penanganan wajib diisi.',

            'deskripsi.max' =>
                'Catatan maksimal 2000 karakter.',
        ]);

        $statusBaru = $validated['status_laporan'];

        $catatan = trim($validated['deskripsi']);

        if ($catatan === '') {
            throw ValidationException::withMessages([
                'deskripsi' =>
                    'Catatan penanganan wajib diisi.',
            ]);
        }


        // =====================================
        // TRANSAKSI DATABASE
        // =====================================

        DB::transaction(function () use (
            $request,
            $pengaduan,
            $statusBaru,
            $catatan
        ) {

            $laporan = Pengaduan::query()
                ->whereKey($pengaduan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusLama = $laporan->status_laporan;


            // Periksa status saat ini.

            if (!isset(self::TAHAPAN[$statusLama])) {
                throw ValidationException::withMessages([
                    'status_laporan' =>
                        'Status laporan saat ini tidak dikenali.',
                ]);
            }

            $urutanLama =
                self::TAHAPAN[$statusLama]['urutan'];

            $urutanBaru =
                self::TAHAPAN[$statusBaru]['urutan'];


            // Cegah status duplikat.

            if ($statusLama === $statusBaru) {
                throw ValidationException::withMessages([
                    'status_laporan' =>
                        'Pilih tahapan berikutnya. Status laporan belum berubah.',
                ]);
            }


            // Cegah perubahan laporan selesai.

            if ($statusLama === 'selesai') {
                throw ValidationException::withMessages([
                    'status_laporan' =>
                        'Laporan yang sudah selesai tidak dapat diperbarui statusnya.',
                ]);
            }


            // Validasi urutan Tracking.

            if ($urutanBaru !== $urutanLama + 1) {
                throw ValidationException::withMessages([
                    'status_laporan' =>
                        'Status harus diperbarui secara berurutan sesuai tahapan Tracking.',
                ]);
            }


            // Identifikasi pemilik laporan.

            $pemilikLaporan = $laporan
                ->user()
                ->firstOrFail();

            $waktuPerubahan = now();


            // Simpan status utama.

            $laporan->status_laporan = $statusBaru;

            $laporan->saveOrFail();


            // Simpan riwayat Tracking.

            $riwayat = $laporan->riwayat()->create([
                'urutan_step' =>
                    $urutanBaru,

                'kode_status' =>
                    $statusBaru,

                'judul_status' =>
                    self::TAHAPAN[$statusBaru]['judul'],

                'deskripsi' =>
                    $catatan,

                'diproses_oleh' =>
                    $request->user()->id,

                'waktu_status' =>
                    $waktuPerubahan,
            ]);

            $pemilikLaporan->notify(
                new StatusPengaduanUpdated(
                    $laporan,
                    $riwayat
                )
            );

        }, 3);


        // =====================================
        // REDIRECT SETELAH BERHASIL
        // =====================================

        return redirect()
            ->route(
                'dashboard.data-pengaduan.show',
                $pengaduan->id
            )
            ->with(
                'success',
                'Status pengaduan berhasil diperbarui, riwayat Tracking telah disimpan, dan notifikasi berhasil dibuat untuk pelapor.'
            );
    }


    // =========================================
    // 9. DOWNLOAD BUKTI PENGADUAN
    // =========================================

    public function downloadBukti(
    Request $request,
    Pengaduan $pengaduan,
    BuktiPengaduan $bukti
): StreamedResponse {

    // ==========================================
    // 1. VALIDASI HAK AKSES
    // ==========================================

    $this->periksaAksesPenanganan($request);

    abort_unless(
        (int) $bukti->pengaduan_id === (int) $pengaduan->id,
        404,
        'Bukti tidak ditemukan pada laporan ini.'
    );

    // ==========================================
    // 2. VALIDASI PATH FILE
    // ==========================================

    $path = $bukti->path_file;

    abort_if(
        !is_string($path) || $path === '',
        404,
        'Lokasi file bukti tidak tersedia.'
    );

    abort_if(
        str_starts_with($path, '/') ||
        str_starts_with($path, '\\') ||
        preg_match('/^[A-Za-z]:/', $path) ||
        str_contains($path, '..') ||
        str_contains($path, '\\') ||
        str_contains($path, "\0"),
        404,
        'Lokasi file bukti tidak valid.'
    );

    // ==========================================
    // 3. PEMILIHAN STORAGE
    // ==========================================

    $prefixCloud = 'bukti-pengaduan/cloud/';

    if (str_starts_with($path, $prefixCloud)) {

        $prefixLaporan =
            $prefixCloud . $pengaduan->id . '/';

        abort_unless(
            str_starts_with($path, $prefixLaporan)
            && strlen($path) > strlen($prefixLaporan)
            && !str_contains(
                substr($path, strlen($prefixLaporan)),
                '/'
            ),
            404,
            'Lokasi file bukti tidak valid.'
        );

        $disk = Storage::disk('b2_evidence');

    } else {

        abort_unless(
            str_starts_with($path, 'bukti-pengaduan/'),
            404
        );

        $disk = Storage::disk('local');
    }

    // ==========================================
    // 4. VALIDASI KEBERADAAN FILE
    // ==========================================

    abort_unless(
        $disk->exists($path),
        404,
        'File bukti tidak ditemukan di penyimpanan.'
    );

    // ==========================================
    // 5. IDENTIFIKASI NAMA DAN UKURAN FILE
    // ==========================================

    $namaFile = $bukti->nama_asli
        ?: 'bukti-pengaduan-' . $bukti->id;

    $namaFile = $this->bersihkanNamaFile($namaFile);

    $ukuranFile = $disk->size($path);

    abort_if(
        $bukti->ukuran_file !== null
        && (int) $bukti->ukuran_file !== $ukuranFile,
        409,
        'Ukuran file bukti tidak sesuai dengan data asli.'
    );

    // ==========================================
    // 6. MEMBUKA STREAM FILE
    // ==========================================

    $stream = $disk->readStream($path);

    abort_unless(
        is_resource($stream),
        500,
        'File bukti tidak dapat dibaca.'
    );

    // ==========================================
    // 7. STREAMING DOWNLOAD
    // ==========================================

    return response()->streamDownload(
        function () use ($stream) {

            try {

                while (!feof($stream)) {

                    $chunk = fread($stream, 1024 * 1024);

                    if ($chunk === false) {
                        throw new \RuntimeException(
                            'Gagal membaca stream bukti.'
                        );
                    }

                    echo $chunk;

                    flush();
                }

            } finally {

                if (is_resource($stream)) {
                    fclose($stream);
                }
            }

        },
        $namaFile,
        [
            'Content-Type' => 'application/octet-stream',
            'Content-Length' => (string) $ukuranFile,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Accel-Buffering' => 'no',
        ]
    );
}


    // =========================================
    // 10. SIMPAN WAWANCARA DAN INVESTIGASI
    // =========================================

    public function storeCatatan(
        Request $request,
        Pengaduan $pengaduan
    ) {

        $this->periksaAksesPenanganan($request);


        // =====================================
        // VALIDASI INPUT
        // =====================================

        $validated = $request->validate([
            'jenis_catatan' => [
                'required',
                'string',
                Rule::in([
                    'wawancara_awal',
                    'investigasi',
                ]),
            ],

            'isi_catatan' => [
                'required',
                'string',
                'max:20000',
            ],
        ], [
            'jenis_catatan.required' =>
                'Jenis catatan harus ditentukan.',

            'jenis_catatan.in' =>
                'Jenis catatan tidak valid.',

            'isi_catatan.required' =>
                'Isi catatan tidak boleh kosong.',

            'isi_catatan.max' =>
                'Catatan maksimal 20.000 karakter.',
        ]);

        $jenisCatatan = $validated['jenis_catatan'];
        $dataKategori = [];

        if ($jenisCatatan === 'investigasi') {
            $dataKategori = $request->validate([
                'kategori_investigasi' => ['required', 'array', 'min:1'],
                'kategori_investigasi.*' => ['required', 'string', 'distinct', Rule::exists('kategori_pengaduan', 'kode_kategori')->where('is_active', true)],
                'keterangan_lainnya_investigasi' => ['nullable', 'string', 'max:1000'],
                'alasan_perubahan_kategori' => ['nullable', 'string', 'max:2000'],
            ], [
                'kategori_investigasi.required' => 'Pilih minimal satu kategori hasil investigasi.',
                'kategori_investigasi.min' => 'Pilih minimal satu kategori hasil investigasi.',
                'kategori_investigasi.*.exists' => 'Kategori pengaduan tidak aktif atau tidak valid.',
                'kategori_investigasi.*.distinct' => 'Kategori pengaduan tidak boleh duplikat.',
            ]);
        }

        $isiCatatan = trim(
            $validated['isi_catatan']
        );

        if ($isiCatatan === '') {
            throw ValidationException::withMessages([
                'isi_catatan' =>
                    'Isi catatan tidak boleh kosong.',
            ]);
        }


        // =====================================
        // KONFIGURASI KOLOM CATATAN
        // =====================================

        if ($jenisCatatan === 'wawancara_awal') {

            $kolomIsi = 'hasil_wawancara_awal';

            $prefix = 'wawancara';

            $namaCatatan = 'Hasil wawancara awal';

        } else {

            $kolomIsi = 'hasil_investigasi';

            $prefix = 'investigasi';

            $namaCatatan = 'Hasil investigasi';
        }


        // =====================================
        // SIMPAN CATATAN DAN METADATA
        // =====================================

        $aksi = DB::transaction(function () use (
            $request,
            $pengaduan,
            $isiCatatan,
            $kolomIsi,
            $prefix,
            $jenisCatatan,
            $dataKategori
        ) {

            $laporan = Pengaduan::query()
                ->whereKey($pengaduan->id)
                ->lockForUpdate()
                ->firstOrFail();

            $isiLama = $laporan->getAttribute(
                $kolomIsi
            );

            $sudahTercatat =
                filled($isiLama)
                || $laporan->getAttribute(
                    $prefix . '_dicatat_pada'
                ) !== null
                || $laporan->getAttribute(
                    $prefix . '_diperbarui_pada'
                ) !== null;


            $kategoriBerubah = $jenisCatatan === 'investigasi'
                ? $this->simpanKategoriInvestigasi($laporan, $request, $dataKategori)
                : false;

            // Tidak ada perubahan isi maupun kategori.

            if (
                $sudahTercatat &&
                trim((string) $isiLama) === $isiCatatan &&
                !$kategoriBerubah
            ) {
                return 'tidak_berubah';
            }

            $data = [
                $kolomIsi => $isiCatatan,
            ];

            $waktu = now();

            $petugas = $request->user()->name;


            // Pencatatan pertama.

            if (!$sudahTercatat) {

                $data[
                    $prefix . '_dicatat_pada'
                ] = $waktu;

                $data[
                    $prefix . '_dicatat_oleh'
                ] = $petugas;

                $aksi = 'dicatat';

            } else {

                // Pembaruan catatan.
                // Metadata awal tetap dipertahankan.

                $data[
                    $prefix . '_diperbarui_pada'
                ] = $waktu;

                $data[
                    $prefix . '_diperbarui_oleh'
                ] = $petugas;

                $aksi = 'diperbarui';
            }

            DB::table($laporan->getTable())
                ->where(
                    $laporan->getKeyName(),
                    $laporan->getKey()
                )
                ->update($data);

            // Tidak mengubah tahapan Tracking.

            return $aksi;

        }, 3);


        return $this->redirectHasilCatatan(
            $pengaduan,
            $namaCatatan,
            $aksi
        );
    }


    // =========================================
    // PENETAPAN KATEGORI RESMI (TRANSAKSI CATATAN)
    // =========================================

    private function simpanKategoriInvestigasi(
        Pengaduan $laporan,
        Request $request,
        array $data
    ): bool {
        $laporan->load(['kategoriAwal', 'kategoriResmi']);
        $pertama = $laporan->kategoriResmi->isEmpty();
        $sebelum = $this->snapshotKategori(
            $pertama ? $laporan->kategoriAwal : $laporan->kategoriResmi
        );

        $kode = $data['kategori_investigasi'];
        $master = KategoriPengaduan::aktif()->whereIn('kode_kategori', $kode)
            ->terurut()->lockForUpdate()->get();

        if ($master->count() !== count($kode)) {
            throw ValidationException::withMessages([
                'kategori_investigasi' => 'Kategori tidak valid atau sudah tidak aktif.',
            ]);
        }

        $lainnya = trim((string) ($data['keterangan_lainnya_investigasi'] ?? ''));
        if (in_array(KategoriPengaduan::KATEGORI_LAINNYA, $kode, true) && $lainnya === '') {
            throw ValidationException::withMessages([
                'keterangan_lainnya_investigasi' => 'Jelaskan kategori pengaduan lainnya.',
            ]);
        }

        $sesudah = [];
        $pivot = [];
        $waktu = now();
        foreach ($master as $kategori) {
            $keterangan = $kategori->isLainnya() ? $lainnya : null;
            $sesudah[] = [
                'kategori_id' => (int) $kategori->id,
                'kode_kategori' => $kategori->kode_kategori,
                'nama_kategori' => $kategori->nama_kategori,
                'keterangan_lainnya' => $keterangan,
            ];
            $pivot[$kategori->id] = [
                'keterangan_lainnya' => $keterangan,
                'ditetapkan_oleh' => $request->user()->id,
                'ditetapkan_pada' => $waktu,
            ];
        }

        $identitas = static function (array $snapshot): array {
            $hasil = [];
            foreach ($snapshot as $item) {
                $hasil[$item['kategori_id']] = $item['keterangan_lainnya'];
            }
            ksort($hasil);
            return $hasil;
        };
        $berubah = $identitas($sebelum) !== $identitas($sesudah);
        if (!$pertama && !$berubah) {
            return false;
        }

        $alasan = trim((string) ($data['alasan_perubahan_kategori'] ?? ''));
        if ($berubah && $alasan === '') {
            throw ValidationException::withMessages([
                'alasan_perubahan_kategori' => 'Alasan perubahan kategori wajib diisi.',
            ]);
        }

        // Kategori awal dan kolom kompatibilitas lama tidak ditimpa.
        $laporan->kategoriResmi()->sync($pivot);
        $laporan->riwayatKategori()->create([
            'jenis_perubahan' => $pertama ? 'penetapan_awal' : 'perubahan_kategori',
            'kategori_sebelum' => $sebelum,
            'kategori_sesudah' => $sesudah,
            'alasan_perubahan' => $berubah ? $alasan : 'Kategori resmi sesuai dengan kategori awal pelapor.',
            'diubah_oleh' => $request->user()->id,
            'nama_petugas' => $request->user()->name,
            'diubah_pada' => $waktu,
        ]);

        return true;
    }

    private function snapshotKategori(iterable $kategori): array
    {
        $hasil = [];
        foreach ($kategori as $item) {
            $keterangan = trim((string) $item->pivot->keterangan_lainnya);
            $hasil[] = [
                'kategori_id' => (int) $item->id,
                'kode_kategori' => $item->kode_kategori,
                'nama_kategori' => $item->nama_kategori,
                'keterangan_lainnya' => $item->isLainnya() && $keterangan !== '' ? $keterangan : null,
            ];
        }
        return $hasil;
    }


    // =========================================
    // 11. SIMPAN REKOMENDASI AKHIR
    // =========================================

    public function storeRekomendasi(
        Request $request,
        Pengaduan $pengaduan
    ) {

        $this->periksaAksesPenanganan($request);


        // =====================================
        // VALIDASI INPUT
        // =====================================

        $validated = $request->validate([

            'hasil_penanganan' => [
                'required',
                'string',
                Rule::in(
                    array_keys(
                        Pengaduan::HASIL_PENANGANAN
                    )
                ),
            ],

            'tingkat_sanksi' => [
                'nullable',
                'required_if:hasil_penanganan,sanksi',
                'string',
                Rule::in(
                    array_keys(
                        Pengaduan::TINGKAT_SANKSI
                    )
                ),
            ],

            'bentuk_sanksi' => [
                'nullable',
                'required_if:hasil_penanganan,sanksi',
                'string',
                'max:100',
            ],

            'rekomendasi_akhir' => [
                'required',
                'string',
                'max:20000',
            ],

            'dokumen_rekomendasi' => ['nullable', 'array', 'max:5'],
            'dokumen_rekomendasi.*' => [
                'required', 'file', 'mimes:pdf,docx,xlsx',
                'max:' . self::MAKSIMAL_DOKUMEN,
            ],
            'hapus_dokumen_rekomendasi' => ['nullable', 'array', 'max:5'],
            'hapus_dokumen_rekomendasi.*' => ['required', 'integer', 'min:1', 'distinct'],

        ], [

            'hasil_penanganan.required' =>
                'Pilih hasil penanganan terlebih dahulu.',

            'hasil_penanganan.in' =>
                'Hasil penanganan tidak valid.',

            'tingkat_sanksi.required_if' =>
                'Pilih tingkat sanksi terlebih dahulu.',

            'tingkat_sanksi.in' =>
                'Tingkat sanksi tidak valid.',

            'bentuk_sanksi.required_if' =>
                'Pilih bentuk sanksi terlebih dahulu.',

            'rekomendasi_akhir.required' =>
                'Isi rekomendasi akhir terlebih dahulu.',

            'rekomendasi_akhir.max' =>
                'Rekomendasi maksimal 20.000 karakter.',

            'dokumen_rekomendasi.max' => 'Maksimal lima dokumen.',
            'dokumen_rekomendasi.*.file' => 'Dokumen pendukung tidak valid.',
            'dokumen_rekomendasi.*.mimes' => 'Dokumen harus berformat PDF, DOCX atau XLSX.',
            'dokumen_rekomendasi.*.max' => 'Ukuran setiap dokumen maksimal 10 MB.',

        ]);

        $hasilPenanganan =
            $validated['hasil_penanganan'];

        $tingkatSanksi =
            $hasilPenanganan === 'sanksi'
                ? ($validated['tingkat_sanksi'] ?? null)
                : null;

        $bentukSanksi =
            $hasilPenanganan === 'sanksi'
                ? ($validated['bentuk_sanksi'] ?? null)
                : null;

        $rekomendasi = trim(
            $validated['rekomendasi_akhir']
        );

        if ($rekomendasi === '') {
            throw ValidationException::withMessages([
                'rekomendasi_akhir' =>
                    'Isi rekomendasi akhir tidak boleh kosong.',
            ]);
        }

        $fileBaru = $request->file('dokumen_rekomendasi', []);
        $hapusDokumen = array_map('intval', $validated['hapus_dokumen_rekomendasi'] ?? []);
        $pathBaru = [];

        // =====================================
        // TRANSAKSI REKOMENDASI AKHIR
        // =====================================

        try {

            $aksi = DB::transaction(function () use (
                $request,
                $pengaduan,
                $hasilPenanganan,
                $tingkatSanksi,
                $bentukSanksi,
                $rekomendasi,
                $fileBaru,
                $hapusDokumen,
                &$pathBaru
            ) {

                $laporan = Pengaduan::query()
                    ->whereKey($pengaduan->id)
                    ->lockForUpdate()
                    ->firstOrFail();


                // =============================
                // VALIDASI SANKSI
                // =============================

                if ($hasilPenanganan === 'sanksi') {

                    $daftarSanksi =
                        Pengaduan::daftarSanksi(
                            $laporan->status_terlapor
                        );

                    if (empty($daftarSanksi)) {
                        throw ValidationException::withMessages([
                            'hasil_penanganan' =>
                                'Status civitas terlapor belum mendukung pemilihan sanksi.',
                        ]);
                    }

                    $daftarBentuk =
                        Pengaduan::daftarBentukSanksi(
                            $laporan->status_terlapor,
                            $tingkatSanksi
                        );

                    if (
                        !is_string($bentukSanksi)
                        || !array_key_exists(
                            $bentukSanksi,
                            $daftarBentuk
                        )
                    ) {
                        throw ValidationException::withMessages([
                            'bentuk_sanksi' =>
                                'Bentuk sanksi tidak sesuai dengan status civitas atau tingkat sanksi yang dipilih.',
                        ]);
                    }
                }


                // =============================
                // DATA REKOMENDASI LAMA
                // =============================

                $sudahTercatat =
                    filled($laporan->rekomendasi_akhir)
                    || $laporan->rekomendasi_dicatat_pada !== null
                    || $laporan->rekomendasi_diperbarui_pada !== null;

                $data = [
                    'hasil_penanganan' =>
                        $hasilPenanganan,

                    'tingkat_sanksi' =>
                        $tingkatSanksi,

                    'bentuk_sanksi' =>
                        $bentukSanksi,

                    'rekomendasi_akhir' =>
                        $rekomendasi,
                ];


                // Validasi dan simpan dokumen dalam transaksi yang sama.
                $adaPerubahan = $this->simpanDokumenRekomendasi(
                    $laporan, $request, $fileBaru, $hapusDokumen, $pathBaru
                );

                foreach ($data as $kolom => $nilai) {

                    $nilaiLama =
                        $laporan->getAttribute($kolom);

                    if ($nilaiLama !== $nilai) {
                        $adaPerubahan = true;
                        break;
                    }
                }

                if (
                    $sudahTercatat
                    && !$adaPerubahan
                ) {
                    return 'tidak_berubah';
                }


                // =============================
                // METADATA PENCATATAN
                // =============================

                $waktu = now();

                $petugas = $request->user()->name;

                if (!$sudahTercatat) {

                    $data[
                        'rekomendasi_dicatat_pada'
                    ] = $waktu;

                    $data[
                        'rekomendasi_dicatat_oleh'
                    ] = $petugas;

                    $aksi = 'dicatat';

                } else {

                    $data[
                        'rekomendasi_diperbarui_pada'
                    ] = $waktu;

                    $data[
                        'rekomendasi_diperbarui_oleh'
                    ] = $petugas;

                    $aksi = 'diperbarui';
                }


                // =============================
                // SIMPAN KE DATABASE
                // =============================

                DB::table($laporan->getTable())
                    ->where(
                        $laporan->getKeyName(),
                        $laporan->getKey()
                    )
                    ->update($data);

                // Tidak mengubah status laporan.
                // Tidak membuat riwayat Tracking publik.

                return $aksi;

            });

        } catch (Throwable $exception) {

            // Bersihkan hanya file baru apabila transaksi gagal.
            foreach ($pathBaru as $path) {
                $this->hapusFileRekomendasi($path, $pengaduan->id);
            }
            throw $exception;
        }

        // =====================================
        // NOTIFIKASI REKOMENDASI AKHIR
        // =====================================

        return $this->redirectHasilCatatan(
            $pengaduan,
            'Rekomendasi akhir',
            $aksi
        );
    }


    private function simpanDokumenRekomendasi(
        Pengaduan $laporan, Request $request, array $files,
        array $hapus, array &$pathBaru
    ): bool {
        $aktif = $laporan->dokumenRekomendasi()->lockForUpdate()->get();
        if (array_diff($hapus, $aktif->pluck('id')->map(fn ($id) => (int) $id)->all())) {
            throw ValidationException::withMessages([
                'hapus_dokumen_rekomendasi' => 'Dokumen tidak ditemukan atau sudah dihapus.',
            ]);
        }
        $tersisa = $aktif->reject(fn ($d) => in_array((int) $d->id, $hapus, true));
        if ($tersisa->count() + count($files) > self::MAKSIMAL_JUMLAH_DOKUMEN) {
            throw ValidationException::withMessages(['dokumen_rekomendasi' => 'Maksimal lima dokumen aktif.']);
        }
        $total = $tersisa->sum('ukuran_file');
        $hashes = $tersisa->pluck('file_hash')->filter()->all();
        $metadata = [];
        foreach ($files as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, ['pdf', 'docx', 'xlsx'], true) || strtolower($file->extension()) !== $ext) {
                throw ValidationException::withMessages(['dokumen_rekomendasi' => 'Ekstensi dan isi dokumen harus sesuai (PDF, DOCX, XLSX).']);
            }
            $total += $file->getSize();
            $hash = hash_file('sha256', $file->getRealPath());
            if ($hash === false || in_array($hash, $hashes, true)) {
                throw ValidationException::withMessages(['dokumen_rekomendasi' => 'Dokumen duplikat atau tidak dapat dibaca.']);
            }
            $hashes[] = $hash;
            $metadata[] = [$file, $hash, $ext];
        }
        if ($total > self::MAKSIMAL_TOTAL_DOKUMEN) {
            throw ValidationException::withMessages(['dokumen_rekomendasi' => 'Total ukuran dokumen maksimal 50 MB.']);
        }
        foreach ($aktif as $dokumen) {
            if (in_array((int) $dokumen->id, $hapus, true)) {
                $dokumen->dihapus_oleh = $request->user()->id;
                $dokumen->saveOrFail();
                if (!$dokumen->delete()) {
                    throw new \RuntimeException('Gagal menghapus dokumen.');
                }
            }
        }
        foreach ($metadata as [$file, $hash, $ext]) {
            $path = $file->storeAs(self::DIREKTORI_REKOMENDASI . '/' . $laporan->id,
                bin2hex(random_bytes(24)) . '.' . $ext, 'local');
            if (!$this->pathDokumenValid($path, $laporan->id)) {
                throw new \RuntimeException('Gagal menyimpan dokumen.');
            }
            $pathBaru[] = $path;
            $laporan->dokumenRekomendasi()->create([
                'nama_file' => $this->bersihkanNamaFile($file->getClientOriginalName()),
                'path_file' => $path, 'disk' => 'local',
                'mime_type' => $file->getMimeType(), 'ukuran_file' => $file->getSize(),
                'file_hash' => $hash, 'diunggah_oleh' => $request->user()->id,
            ]);
        }
        return count($files) > 0 || count($hapus) > 0;
    }

    public function downloadDokumenIndividual(Request $request, Pengaduan $pengaduan, DokumenRekomendasi $dokumen): BinaryFileResponse
    {
        $this->periksaAksesPenanganan($request);
        abort_unless((int) $dokumen->pengaduan_id === (int) $pengaduan->id && !$dokumen->trashed(), 404);
        $path = $this->lokasiDokumenAktif($pengaduan, $dokumen);
        return response()->download($path, $this->bersihkanNamaFile($dokumen->nama_file), [
            'Content-Type' => 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function lokasiDokumenAktif(Pengaduan $pengaduan, DokumenRekomendasi $dokumen): string
    {
        abort_unless($dokumen->disk === 'local' && $this->pathDokumenValid($dokumen->path_file, $pengaduan->id), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($dokumen->path_file), 404, 'File dokumen tidak tersedia.');
        return $disk->path($dokumen->path_file);
    }

    // =========================================
    // 12. DOWNLOAD DOKUMEN PENDUKUNG
    // =========================================

    public function downloadDokumenRekomendasi(
        Request $request,
        Pengaduan $pengaduan
    ): BinaryFileResponse {

        $this->periksaAksesPenanganan($request);

        $path =
            $pengaduan->dokumen_rekomendasi_path;

        abort_unless(
            $this->pathDokumenValid(
                $path,
                $pengaduan->id
            ),
            404,
            'Dokumen pendukung tidak ditemukan.'
        );

        $disk = Storage::disk('local');

        abort_unless(
            $disk->exists($path),
            404,
            'File dokumen tidak tersedia.'
        );

        $namaFile =
            $pengaduan->dokumen_rekomendasi_nama
            ?: 'Dokumen_Rekomendasi.pdf';

        return response()->download(
            $disk->path($path),

            $this->bersihkanNamaFile(
                $namaFile
            ),

            [
                'Content-Type' =>
                    'application/octet-stream',

                'X-Content-Type-Options' =>
                    'nosniff',

                'Cache-Control' =>
                    'private, no-store, max-age=0',
            ]
        );
    }


    // =========================================
    // 13. HELPER NOTIFIKASI
    // =========================================

    private function redirectHasilCatatan(
        Pengaduan $pengaduan,
        string $namaCatatan,
        string $aksi
    ) {

        $judul = match ($aksi) {

            'dicatat' =>
                'Data berhasil dicatat!',

            'diperbarui' =>
                'Data berhasil diperbarui!',

            default =>
                'Tidak ada perubahan data.',
        };

        $pesan = match ($aksi) {

            'dicatat' =>
                $namaCatatan
                    . ' telah berhasil dicatat.',

            'diperbarui' =>
                $namaCatatan
                    . ' telah berhasil diperbarui.',

            default =>
                $namaCatatan
                    . ' tidak mengalami perubahan.',
        };

        return redirect()
            ->route(
                'dashboard.data-pengaduan.show',
                $pengaduan->id
            )
            ->with(
                'success',
                $pesan
            )
            ->with('ccd_toast', [
                'type' =>
                    $aksi === 'tidak_berubah'
                        ? 'info'
                        : 'success',

                'title' =>
                    $judul,

                'message' =>
                    $pesan,

                'duration' =>
                    4000,
            ])
            ->with('ccd_page', 2);
    }


    // =========================================
    // 14. VALIDASI PATH DOKUMEN
    // =========================================

    private function pathDokumenValid(
        mixed $path,
        int|string $pengaduanId
    ): bool {

        if (
            !is_string($path)
            || $path === ''
        ) {
            return false;
        }

        $prefix =
            self::DIREKTORI_REKOMENDASI
            . '/'
            . $pengaduanId
            . '/';

        return str_starts_with($path, $prefix)
            && strlen($path) > strlen($prefix)
            && !str_contains($path, '..')
            && !str_contains($path, '\\')
            && !str_contains($path, "\0")
            && !str_contains(
                substr($path, strlen($prefix)),
                '/'
            );
    }


    // =========================================
    // 15. HAPUS FILE DOKUMEN
    // =========================================

    private function hapusFileRekomendasi(
        mixed $path,
        int|string $pengaduanId
    ): void {

        if (
            !$this->pathDokumenValid(
                $path,
                $pengaduanId
            )
        ) {
            return;
        }

        try {

            $disk = Storage::disk('local');

            if (
                $disk->exists($path)
                && !$disk->delete($path)
            ) {
                report(new \RuntimeException(
                    'Dokumen rekomendasi lama gagal dibersihkan.'
                ));
            }

        } catch (Throwable $exception) {

            report($exception);
        }
    }


    // =========================================
    // 16. PEMBERSIHAN NAMA FILE
    // =========================================

    private function bersihkanNamaFile(
        string $namaFile
    ): string {

        $namaFile = str_replace(
            ['/', '\\', "\r", "\n", "\0"],
            '_',
            $namaFile
        );

        $namaFile = preg_replace(
            '/[\x00-\x1F\x7F]/u',
            '',
            $namaFile
        ) ?? '';

        $namaFile = trim($namaFile);

        return $namaFile !== ''
            ? mb_strcut($namaFile, 0, 255)
            : 'Dokumen.pdf';
    }
}
