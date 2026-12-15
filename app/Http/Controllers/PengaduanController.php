<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use App\Models\KategoriPengaduan;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;
use Throwable;

class PengaduanController extends Controller
{
    private const DISK_BUKTI = 'b2_evidence';

    public function store(Request $request)
    {
        // ==========================================
        // 1. OTORISASI PENGGUNA
        // ==========================================

        $user = $request->user();

        abort_unless(
            $user &&
            $user->is_active &&
            $user->role?->name === 'pengguna',
            403,
            'Akun ini tidak memiliki izin mengirim pengaduan.'
        );


        // ==========================================
        // 2. IDENTIFIKASI KATEGORI PENGADUAN
        // ==========================================

        $terlaporWajib = true;

        $kodeKategoriAktif = KategoriPengaduan::aktif()
            ->where('kode_kategori', '!=', KategoriPengaduan::KATEGORI_KESEHATAN_MENTAL)
            ->terurut()
            ->pluck('kode_kategori')
            ->all();

        $pilihanKategori = $request->input('jenis_kekerasan');

        // Kompatibilitas sementara dengan formulir lama.
        if (is_string($pilihanKategori)) {
            $request->merge(['jenis_kekerasan' => [$pilihanKategori]]);
        }


        // ==========================================
        // 3. DAFTAR FAKULTAS DAN PROGRAM STUDI
        // ==========================================

        $daftarProdi = [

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


        // ==========================================
        // 4. DAFTAR BIRO DAN UNIT KERJA
        // ==========================================

        $daftarUnit = [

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

        $daftarAsal = array_merge(
            array_keys($daftarProdi),
            $daftarUnit,
            ['lainnya']
        );


        // ==========================================
        // 5. IDENTIFIKASI ASAL PELAPOR DAN TERLAPOR
        // ==========================================

        $asalPelapor = $request->input(
            'fakultas_pelapor'
        );

        $asalTerlapor = $request->input(
            'fakultas_terlapor'
        );

        $pelaporDariFakultas = array_key_exists(
            (string) $asalPelapor,
            $daftarProdi
        );

        $terlaporDariFakultas = array_key_exists(
            (string) $asalTerlapor,
            $daftarProdi
        );

        $prodiPelaporValid = $pelaporDariFakultas
            ? $daftarProdi[$asalPelapor]
            : [];

        $prodiTerlaporValid = $terlaporDariFakultas
            ? $daftarProdi[$asalTerlapor]
            : [];


        // ==========================================
        // 6. VALIDASI FORMULIR PENGADUAN
        // ==========================================

        $validated = $request->validate([

            // A. INFORMASI PELAPORAN

            'email_pelapor' => [
                'required',
                'email',
                'max:255',
            ],

            'tempat_pelaporan' => [
                'required',
                'string',
                'max:255',
            ],

            'jenis_kekerasan' => [
                'required',
                'array',
                'min:1',
                'max:' . count($kodeKategoriAktif),
            ],

            'jenis_kekerasan.*' => [
                'bail',
                'required',
                'string',
                'distinct:strict',
                Rule::in($kodeKategoriAktif),
            ],

            'keterangan_lainnya' => [
                Rule::requiredIf(fn () => in_array(
                    KategoriPengaduan::KATEGORI_LAINNYA,
                    (array) $request->input('jenis_kekerasan'),
                    true
                )),
                'nullable',
                'string',
                'max:1000',
            ],


            // B. IDENTITAS PELAPOR

            'nama_pelapor' => [
                'required',
                'string',
                'max:255',
            ],

            'identitas_pelapor' => [
                'required',
                'string',
                'max:50',
            ],

            'jenis_kelamin_pelapor' => [
                'required',
                Rule::in([
                    'laki-laki',
                    'perempuan',
                ]),
            ],


            // C. STATUS PELAPOR

            'status_pelapor' => [
                'required',
                Rule::in([
                    'dosen',
                    'tenaga_kependidikan',
                    'mahasiswa',
                    'lainnya',
                ]),
            ],

            'status_pelapor_lainnya' => [
                Rule::requiredIf(
                    fn () =>
                        $request->input('status_pelapor')
                        === 'lainnya'
                ),
                'nullable',
                'string',
                'max:150',
            ],


            // D. ASAL PELAPOR

            'fakultas_pelapor' => [
                'required',
                Rule::in($daftarAsal),
            ],

            'asal_pelapor_lainnya' => [
                Rule::requiredIf(
                    fn () => $asalPelapor === 'lainnya'
                ),
                'nullable',
                'string',
                'max:150',
            ],

            'prodi_pelapor' => [
                Rule::requiredIf(
                    fn () => $pelaporDariFakultas
                ),
                'nullable',
                'string',
                'max:150',
                Rule::in(
                    $pelaporDariFakultas
                        ? $prodiPelaporValid
                        : [null, '']
                ),
            ],


            // E. KONTAK PELAPOR

            'telepon_pelapor' => [
                'required',
                'string',
                'max:30',
                'regex:/^[0-9+()\s-]+$/',
            ],


            // F. HUBUNGAN PELAPOR DENGAN KORBAN

            'hubungan_dengan_korban' => [
                'required',
                Rule::in([
                    'korban',
                    'saksi',
                    'lainnya',
                ]),
            ],

            'uraian_hubungan_lainnya' => [
                Rule::requiredIf(
                    fn () =>
                        $request->input(
                            'hubungan_dengan_korban'
                        ) === 'lainnya'
                ),
                'nullable',
                'string',
                'max:150',
            ],


            // G. KESEDIAAN DIHUBUNGI

            'bersedia_dihubungi' => [
                'required',
                Rule::in([
                    'ya',
                    'tidak',
                ]),
            ],


            // H. IDENTITAS TERLAPOR

            'nama_terlapor' => [
                Rule::requiredIf(
                    fn () => $terlaporWajib
                ),
                'nullable',
                'string',
                'max:255',
            ],

            'telepon_terlapor' => [
                Rule::requiredIf(
                    fn () => $terlaporWajib
                ),
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+()\s-]+$/',
            ],

            'status_terlapor' => [
                Rule::requiredIf(
                    fn () => $terlaporWajib
                ),
                'nullable',
                Rule::in([
                    'dosen',
                    'tenaga_kependidikan',
                    'mahasiswa',
                    'lainnya',
                ]),
            ],

            'status_terlapor_lainnya' => [
                Rule::requiredIf(
                    fn () =>
                        $terlaporWajib
                        && $request->input(
                            'status_terlapor'
                        ) === 'lainnya'
                ),
                'nullable',
                'string',
                'max:150',
            ],


            // I. ASAL TERLAPOR

            'fakultas_terlapor' => [
                Rule::requiredIf(
                    fn () => $terlaporWajib
                ),
                'nullable',
                Rule::in($daftarAsal),
            ],

            'asal_terlapor_lainnya' => [
                Rule::requiredIf(
                    fn () =>
                        $terlaporWajib
                        && $asalTerlapor === 'lainnya'
                ),
                'nullable',
                'string',
                'max:150',
            ],

            'prodi_terlapor' => [
                Rule::requiredIf(
                    fn () =>
                        $terlaporWajib
                        && $terlaporDariFakultas
                ),
                'nullable',
                'string',
                'max:150',
                Rule::in(
                    $terlaporDariFakultas
                        ? $prodiTerlaporValid
                        : [null, '']
                ),
            ],


            // J. JENIS KELAMIN TERLAPOR

            'jenis_kelamin_terlapor' => [
                Rule::requiredIf(
                    fn () => $terlaporWajib
                ),
                'nullable',
                Rule::in([
                    'laki-laki',
                    'perempuan',
                ]),
            ],


            // K. DETAIL KEJADIAN

            'tanggal_kejadian' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'uraian_kejadian' => [
                'required',
                'string',
                'max:5000',
            ],


            // L. PERNYATAAN PELAPOR

            'pernyataan' => [
                'required',
                'accepted',
            ],


            // M. BUKTI PENDUKUNG

            'bukti' => [
                'nullable',
                'array',
                'max:10',
            ],

            'bukti.*' => [
                'bail',
                'required',
                'file',
                'mimes:jpg,jpeg,png,pdf,zip,mp3,wav,m4a,mp4,mov,webm',
                'extensions:jpg,jpeg,png,pdf,zip,mp3,wav,m4a,mp4,mov,webm',
                'max:51200',
            ],

        ], [

            // ======================================
            // 7. PESAN VALIDASI
            // ======================================

            'required' =>
                ':attribute wajib diisi.',

            'required_if' =>
                ':attribute wajib diisi.',

            'string' =>
                ':attribute harus berupa teks yang valid.',

            'file' =>
                ':attribute harus berupa file yang valid.',

            'uploaded' =>
                ':attribute gagal diunggah. Periksa ukuran file dan coba kembali.',

            'email' =>
                'Format email tidak valid.',

            'date' =>
                ':attribute harus berupa tanggal yang valid.',

            'before_or_equal' =>
                ':attribute tidak boleh melebihi tanggal hari ini.',

            'in' =>
                'Pilihan :attribute tidak valid.',

            'max.string' =>
                ':attribute melebihi batas karakter.',

            'regex' =>
                'Format :attribute tidak valid.',

            'accepted' =>
                'Anda harus menyetujui pernyataan pelapor.',

            'jenis_kekerasan.required' => 'Pilih minimal satu kategori pengaduan.',
            'jenis_kekerasan.array' => 'Kategori pengaduan harus berupa daftar pilihan.',
            'jenis_kekerasan.*.distinct' => 'Kategori pengaduan tidak boleh dipilih berulang.',
            'jenis_kekerasan.*.in' => 'Kategori pengaduan tidak valid atau tidak aktif.',
            'keterangan_lainnya.required' => 'Keterangan kategori Lainnya wajib diisi.',

            'bukti.array' =>
                'Lampiran bukti harus berupa daftar file.',

            'bukti.max' =>
                'Maksimal 10 file lampiran bukti.',

            'bukti.*.mimes' =>
                'Format bukti harus JPG, JPEG, PNG, PDF, ZIP, MP3, WAV, M4A, MP4, MOV, atau WEBM.',

            'bukti.*.extensions' =>
                'Ekstensi file bukti tidak didukung.',

            'bukti.*.max' =>
                'Ukuran setiap file bukti maksimal 50 MB.',

        ], [

            // ======================================
            // 8. NAMA FIELD UNTUK PESAN ERROR
            // ======================================

            'email_pelapor' =>
                'email pelapor',

            'tempat_pelaporan' =>
                'tempat pelaporan',

            'jenis_kekerasan' =>
                'kategori pengaduan',

            'jenis_kekerasan.*' => 'kategori pengaduan',
            'keterangan_lainnya' => 'keterangan kategori lainnya',

            'nama_pelapor' =>
                'nama pelapor',

            'identitas_pelapor' =>
                'nomor identitas pelapor',

            'jenis_kelamin_pelapor' =>
                'jenis kelamin pelapor',

            'status_pelapor' =>
                'status pelapor',

            'status_pelapor_lainnya' =>
                'keterangan status pelapor',

            'fakultas_pelapor' =>
                'asal pelapor',

            'asal_pelapor_lainnya' =>
                'keterangan asal pelapor',

            'prodi_pelapor' =>
                'program studi pelapor',

            'telepon_pelapor' =>
                'nomor telepon pelapor',

            'hubungan_dengan_korban' =>
                'hubungan pelapor dengan korban',

            'uraian_hubungan_lainnya' =>
                'keterangan hubungan dengan korban',

            'bersedia_dihubungi' =>
                'kesediaan dihubungi',

            'nama_terlapor' =>
                'nama terlapor',

            'telepon_terlapor' =>
                'nomor telepon terlapor',

            'status_terlapor' =>
                'status terlapor',

            'status_terlapor_lainnya' =>
                'keterangan status terlapor',

            'fakultas_terlapor' =>
                'asal terlapor',

            'asal_terlapor_lainnya' =>
                'keterangan asal terlapor',

            'prodi_terlapor' =>
                'program studi terlapor',

            'jenis_kelamin_terlapor' =>
                'jenis kelamin terlapor',

            'tanggal_kejadian' =>
                'tanggal kejadian',

            'uraian_kejadian' =>
                'uraian kejadian',

            'pernyataan' =>
                'pernyataan pelapor',

            'bukti' =>
                'lampiran bukti',

            'bukti.*' =>
                'lampiran bukti',

        ]);

        // BATAS TOTAL UKURAN LAMPIRAN (200 MB)
        $totalUkuranBukti = 0;

        foreach (($validated['bukti'] ?? []) as $file) {
            $totalUkuranBukti += $file->getSize();
        }

        if ($totalUkuranBukti > 200 * 1024 * 1024) {
            throw ValidationException::withMessages([
                'bukti' => 'Total ukuran seluruh lampiran maksimal 200 MB.',
            ]);
        }


        // ==========================================
        // 9. NORMALISASI DATA KONDISIONAL
        // ==========================================

        if ($validated['status_pelapor'] !== 'lainnya') {

            unset(
                $validated['status_pelapor_lainnya']
            );

        }

        if ($asalPelapor !== 'lainnya') {

            unset(
                $validated['asal_pelapor_lainnya']
            );

        }

        if (!$pelaporDariFakultas) {

            unset(
                $validated['prodi_pelapor']
            );

        }

        if (
            $validated['hubungan_dengan_korban']
            !== 'lainnya'
        ) {

            unset(
                $validated['uraian_hubungan_lainnya']
            );

        }

        if (
            ($validated['status_terlapor'] ?? null)
            !== 'lainnya'
        ) {

            unset(
                $validated['status_terlapor_lainnya']
            );

        }

        if ($asalTerlapor !== 'lainnya') {

            unset(
                $validated['asal_terlapor_lainnya']
            );

        }

        if (!$terlaporDariFakultas) {

            unset(
                $validated['prodi_terlapor']
            );

        }


        // ==========================================
        // 10. SIMPAN LAPORAN DAN BUKTI
        // ==========================================

        $pathBuktiTersimpan = [];

        try {

            $pengaduan = DB::transaction(
                function () use (
                    $validated,
                    $user,
                    $request,
                    &$pathBuktiTersimpan
                ) {

                    // ==================================
                    // NOMOR TRACKING UNIK
                    // ==================================

                    $nomorLaporan =
                        'CC-' .
                        now()->format('Ymd') .
                        '-' .
                        Str::upper(Str::random(16));


                    // ==================================
                    // DATA PENGADUAN
                    // ==================================

                    $data = collect($validated)
                        ->except(['bukti', 'jenis_kekerasan', 'keterangan_lainnya'])
                        ->all();


                    // ==================================
                    // SIMPAN PENGADUAN
                    // ==================================

                    $kategoriTerpilih = KategoriPengaduan::aktif()
                        ->where('kode_kategori', '!=', KategoriPengaduan::KATEGORI_KESEHATAN_MENTAL)
                        ->whereIn('kode_kategori', $validated['jenis_kekerasan'])
                        ->terurut()
                        ->lockForUpdate()
                        ->get();

                    if ($kategoriTerpilih->count() !== count($validated['jenis_kekerasan'])) {
                        throw ValidationException::withMessages([
                            'jenis_kekerasan' => 'Pilihan kategori berubah. Silakan pilih kembali.',
                        ]);
                    }

                    $pengaduan = Pengaduan::create([

                        ...$data,

                        // Nilai tunggal untuk kompatibilitas fitur lama.
                        'jenis_kekerasan' => $kategoriTerpilih->first()->kode_kategori,

                        'nomor_laporan' =>
                            $nomorLaporan,

                        'user_id' =>
                            $user->id,

                        'pernyataan' =>
                            true,

                        'status_laporan' =>
                            'laporan_masuk',

                    ]);


                    // SIMPAN SELURUH KATEGORI AWAL
                    $relasiKategori = [];

                    foreach ($kategoriTerpilih as $item) {
                        $relasiKategori[$item->id] = [
                            'keterangan_lainnya' => $item->isLainnya()
                                ? ($validated['keterangan_lainnya'] ?? null)
                                : null,
                        ];
                    }

                    $pengaduan->kategoriAwal()->attach($relasiKategori);


                    // ======================================
                    // 11. RIWAYAT TRACKING AWAL
                    // ======================================

                    $pengaduan->riwayat()->create([

                        'urutan_step' =>
                            0,

                        'kode_status' =>
                            'laporan_masuk',

                        'judul_status' =>
                            'Laporan berhasil dikirim',

                        'deskripsi' =>
                            'Laporan Anda berhasil diterima '
                            . 'oleh sistem CampusCare dan '
                            . 'menunggu pemeriksaan awal.',

                        'diproses_oleh' =>
                            null,

                        'waktu_status' =>
                            now(),

                    ]);


                    // ======================================
                    // 12. SIMPAN BUKTI SECARA PRIVAT
                    // ======================================

                    foreach (($validated['bukti'] ?? []) as $file) {

                        $direktori = 'bukti-pengaduan/cloud/' . $pengaduan->id;
                        $namaSimpan = $file->hashName();
                        $pathBukti = $direktori . '/' . $namaSimpan;

                        // Catat path sebelum upload agar kegagalan parsial dapat dibersihkan.
                        $pathBuktiTersimpan[] = $pathBukti;

                        $hasilUpload = $file->storeAs(
                            $direktori,
                            $namaSimpan,
                            ['disk' => self::DISK_BUKTI, 'visibility' => 'private']
                        );


                        if ($hasilUpload !== $pathBukti) {

                            throw new \RuntimeException(
                                'Gagal menyimpan lampiran pengaduan.'
                            );

                        }


                        $pengaduan->bukti()->create([

                            'nama_asli' =>
                                $file->getClientOriginalName(),

                            'path_file' =>
                                $pathBukti,

                            'tipe_file' =>
                                $file->getMimeType(),

                            'ukuran_file' =>
                                $file->getSize(),

                        ]);

                    }

                    return $pengaduan;

                }
            );

        } catch (Throwable $e) {

            // ======================================
            // 13. PENANGANAN GAGAL SIMPAN
            // ======================================

            foreach ($pathBuktiTersimpan as $pathBukti) {

                try {
                    if (!Storage::disk(self::DISK_BUKTI)->delete($pathBukti)) {
                        report(new \RuntimeException(
                            'Gagal menghapus lampiran setelah transaksi gagal.'
                        ));
                    }
                } catch (Throwable $cleanupError) {
                    report($cleanupError);
                }

            }

            if ($e instanceof ValidationException) {
                throw $e;
            }

            report($e);

            return back()

                ->withInput(
                    $request->except('bukti')
                )

                ->withErrors([

                    'pengaduan' =>
                        'Laporan belum berhasil disimpan. '
                        . 'Silakan coba kembali.',

                ]);

        }


        // ==========================================
        // 14. POPUP BERHASIL
        // ==========================================

        return redirect()

            ->route('pengaduan.index')


            // Nomor tracking pengaduan.

            ->with(
                'pengaduan_success',
                $pengaduan->nomor_laporan
            )


            // ID laporan untuk menghubungkan
            // Pemeriksaan Awal dengan pengaduan.

            ->with(
                'pengaduan_id',
                $pengaduan->id
            )


            // Kategori pengaduan.

            ->with(
                'pengaduan_kategori',
                $pengaduan->jenis_kekerasan
            )


            // Seluruh kode kategori untuk integrasi popup berikutnya.
            ->with('pengaduan_kategori_awal', $validated['jenis_kekerasan'])

            // Hubungan pelapor dengan korban.

            ->with(
                'pengaduan_hubungan',
                $pengaduan->hubungan_dengan_korban
            );
    }
}
