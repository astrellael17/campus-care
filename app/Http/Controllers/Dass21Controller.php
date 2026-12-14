<?php

namespace App\Http\Controllers;

use App\Models\HasilDass21;
use App\Models\Pengaduan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Dass21Controller extends Controller
{
    // ==========================================
    // SUBSKALA PEMERIKSAAN AWAL
    // ==========================================

    private const SUBSKALA = [
        'depresi' => [3, 5, 10, 13, 16, 17, 21],
        'kecemasan' => [2, 4, 7, 9, 15, 19, 20],
        'stres' => [1, 6, 8, 11, 12, 14, 18],
    ];


    // ==========================================
    // 1. VALIDASI AKSES PENGGUNA
    // ==========================================

    private function periksaPengguna(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user &&
            $user->is_active &&
            $user->role?->name === 'pengguna',
            403,
            'Halaman ini hanya dapat diakses pengguna aktif CampusCare.'
        );
    }


    // ==========================================
    // 2. VALIDASI PENGADUAN MILIK KORBAN
    // ==========================================

    private function cariPengaduanKorban(
        Request $request,
        int $pengaduanId
    ): Pengaduan {

        return Pengaduan::query()
            ->whereKey($pengaduanId)
            ->where('user_id', $request->user()->id)
            ->where('hubungan_dengan_korban', 'korban')
            ->firstOrFail();
    }


    // ==========================================
    // 3. MENAMPILKAN PEMERIKSAAN AWAL
    // ==========================================

    public function index(Request $request)
    {
        $this->periksaPengguna($request);

        $data = $request->validate([
            'sumber' => [
                'nullable',
                Rule::in([
                    'pengaduan',
                ]),
            ],

            'pengaduan_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $sumber = $data['sumber'] ?? null;

        $pengaduanId = $data['pengaduan_id'] ?? null;


        // Identitas pengaduan selalu menentukan
        // konteks pemeriksaan, bukan sekadar
        // pilihan sumber dari pengguna.

        if ($pengaduanId !== null) {

            if (
                $sumber !== null &&
                $sumber !== 'pengaduan'
            ) {
                throw ValidationException::withMessages([
                    'sumber' =>
                        'Sumber pemeriksaan tidak sesuai dengan pengaduan.',
                ]);
            }

            $pengaduan = $this->cariPengaduanKorban(
                $request,
                (int) $pengaduanId
            );

            $sumber = 'pengaduan';


            // Jika pemeriksaan laporan ini sudah ada,
            // arahkan ke halaman konfirmasi pemeriksaan.

            $hasilSebelumnya = HasilDass21::query()
                ->where('user_id', $request->user()->id)
                ->where('pengaduan_id', $pengaduan->id)
                ->latest('id')
                ->first();

            if ($hasilSebelumnya) {
                return redirect()->route(
                    'dass21.hasil',
                    ['hasil' => $hasilSebelumnya->id]
                );
            }

        } else {

            throw ValidationException::withMessages([
                'pengaduan_id' => 'Pemeriksaan Awal hanya tersedia melalui pengaduan korban.',
            ]);
        }

        return view('pelapor.dass21.index', [
            'sumberPemeriksaan' => $sumber,
            'pengaduanId' => $pengaduanId,
        ]);
    }


    // ==========================================
    // 4. MENYIMPAN PEMERIKSAAN AWAL
    // ==========================================

    public function store(Request $request)
    {
        $this->periksaPengguna($request);


        // ======================================
        // VALIDASI KONTEKS DAN JAWABAN
        // ======================================

        $rules = [
            'sumber_pemeriksaan' => [
                'required',
                Rule::in([
                    'pengaduan',
                ]),
            ],

            'pengaduan_id' => [
                'required',
                'integer',
                'min:1',
            ],

            'jawaban' => [
                'required',
                'array',
                'size:21',
            ],
        ];

        for ($nomor = 1; $nomor <= 21; $nomor++) {
            $rules["jawaban.$nomor"] = [
                'required',
                'integer',
                'between:0,3',
            ];
        }

        $data = $request->validate($rules, [
            'sumber_pemeriksaan.required' =>
                'Sumber pemeriksaan tidak ditemukan.',

            'sumber_pemeriksaan.in' =>
                'Sumber pemeriksaan tidak valid.',

            'jawaban.required' =>
                'Jawaban Pemeriksaan Awal wajib diisi.',

            'jawaban.size' =>
                'Seluruh 21 pertanyaan harus dijawab.',

            'jawaban.*.required' =>
                'Seluruh pertanyaan harus dijawab.',

            'jawaban.*.integer' =>
                'Nilai jawaban harus berupa angka.',

            'jawaban.*.between' =>
                'Nilai jawaban harus antara 0 sampai 3.',
        ]);

        $sumber = $data['sumber_pemeriksaan'];

        $pengaduanId = $data['pengaduan_id'] ?? null;


        // ======================================
        // VALIDASI HUBUNGAN DENGAN PENGADUAN
        // ======================================

        if ($sumber === 'pengaduan') {

            if ($pengaduanId === null) {
                throw ValidationException::withMessages([
                    'pengaduan_id' =>
                        'Identitas laporan pengaduan diperlukan.',
                ]);
            }

            $pengaduan = $this->cariPengaduanKorban(
                $request,
                (int) $pengaduanId
            );

            $pengaduanId = $pengaduan->id;

        } else {
            abort(403);
        }


        // ======================================
        // NORMALISASI 21 JAWABAN
        // ======================================

        $jawaban = [];

        for ($nomor = 1; $nomor <= 21; $nomor++) {
            $jawaban[(string) $nomor] =
                (int) $data['jawaban'][$nomor];
        }


        // ======================================
        // HITUNG SKOR SUBSKALA
        // ======================================

        $skorDepresi = $this->hitungSkor(
            $jawaban,
            self::SUBSKALA['depresi']
        );

        $skorKecemasan = $this->hitungSkor(
            $jawaban,
            self::SUBSKALA['kecemasan']
        );

        $skorStres = $this->hitungSkor(
            $jawaban,
            self::SUBSKALA['stres']
        );


        // ======================================
        // TENTUKAN KATEGORI
        // ======================================

        $kategoriDepresi = $this->kategoriDepresi(
            $skorDepresi
        );

        $kategoriKecemasan = $this->kategoriKecemasan(
            $skorKecemasan
        );

        $kategoriStres = $this->kategoriStres(
            $skorStres
        );


        // ======================================
        // SIMPAN KE DATABASE
        // ======================================

        $hasil = DB::transaction(function () use (
            $request,
            $sumber,
            $pengaduanId,
            $jawaban,
            $skorDepresi,
            $skorKecemasan,
            $skorStres,
            $kategoriDepresi,
            $kategoriKecemasan,
            $kategoriStres
        ) {

            // Untuk pemeriksaan dari pengaduan,
            // kunci laporan agar dua permintaan
            // bersamaan tidak membuat hasil ganda.

            if ($sumber === 'pengaduan') {

                Pengaduan::query()
                    ->whereKey($pengaduanId)
                    ->where('user_id', $request->user()->id)
                    ->where('hubungan_dengan_korban', 'korban')
                    ->lockForUpdate()
                    ->firstOrFail();

                $hasilTersimpan = HasilDass21::query()
                    ->where('user_id', $request->user()->id)
                    ->where('pengaduan_id', $pengaduanId)
                    ->latest('id')
                    ->first();

                if ($hasilTersimpan) {
                    return $hasilTersimpan;
                }
            }

            return HasilDass21::create([
                'user_id' => $request->user()->id,

                'sumber_pemeriksaan' => $sumber,

                'pengaduan_id' => $pengaduanId,

                'jawaban' => $jawaban,

                'skor_depresi' => $skorDepresi,

                'skor_kecemasan' => $skorKecemasan,

                'skor_stres' => $skorStres,

                'kategori_depresi' => $kategoriDepresi,

                'kategori_kecemasan' => $kategoriKecemasan,

                'kategori_stres' => $kategoriStres,
            ]);

        }, 3);


        // Database menjadi sumber utama
        // untuk mengetahui hasil pemeriksaan.

        $request->session()->forget('sudah_isi_dass21');

        return redirect()
            ->route('dass21.hasil', [
                'hasil' => $hasil->id,
            ])
            ->with(
                'success',
                'Hasil Pemeriksaan Awal berhasil disimpan.'
            );
    }


    // ==========================================
    // 5. MENAMPILKAN HASIL TERBARU
    // ==========================================

    public function hasilSaya(Request $request)
    {
        $this->periksaPengguna($request);

        $hasil = HasilDass21::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->first();

        if (!$hasil) {
            return view('dass21.belumAdaHasil');
        }

        return $this->halamanBerhasil($request, $hasil);
    }


    // ==========================================
    // 6. DETAIL HASIL PEMERIKSAAN
    // ==========================================

    public function hasil(
        Request $request,
        HasilDass21 $hasil
    ) {
        $this->periksaPengguna($request);


        // Pengguna hanya dapat melihat
        // hasil pemeriksaannya sendiri.

        abort_unless(
            (int) $hasil->user_id ===
                (int) $request->user()->id,
            404
        );

        return $this->halamanBerhasil($request, $hasil);
    }


    // ==========================================
    // HALAMAN BERHASIL TANPA DATA SKOR
    // ==========================================

    private function halamanBerhasil(Request $request, HasilDass21 $hasil)
    {
        $pengaduan = null;

        if ($hasil->pengaduan_id !== null) {
            $pengaduan = $this->cariPengaduanKorban(
                $request,
                (int) $hasil->pengaduan_id
            );
        }

        // Riwayat lama tanpa pengaduan tidak dapat membuka hasil
        // maupun membuat permintaan pendampingan baru.
        if ($pengaduan === null) {
            return redirect()->route('tracking.index');
        }

        // Pilihan yang sudah tersimpan tidak ditanyakan kembali.
        if ($pengaduan->membutuhkan_pendampingan !== null) {
            return $this->arahkanSetelahPilihan($pengaduan);
        }

        return view('pelapor.dass21.index', [
            'sumberPemeriksaan' => 'pengaduan',
            'hasilId' => $hasil->id,
            'pengaduanId' => $pengaduan?->id,
            'nomorLaporan' => $pengaduan?->nomor_laporan,
            'membutuhkanPendampingan' => $pengaduan?->membutuhkan_pendampingan,
        ]);
    }

    // ==========================================
    // SIMPAN PILIHAN KEBUTUHAN PENDAMPINGAN
    // ==========================================

    public function simpanKebutuhanPendampingan(Request $request, HasilDass21 $hasil)
    {
        $this->periksaPengguna($request);

        abort_unless(
            (int) $hasil->user_id === (int) $request->user()->id
                && $hasil->pengaduan_id !== null,
            404
        );

        $request->validate([
            'membutuhkan_pendampingan' => ['required', 'boolean'],
        ]);

        $pilihan = $request->boolean('membutuhkan_pendampingan');

        $pengaduan = DB::transaction(function () use ($request, $hasil, $pilihan) {
            $pengaduan = Pengaduan::query()
                ->whereKey($hasil->pengaduan_id)
                ->where('user_id', $request->user()->id)
                ->where('hubungan_dengan_korban', 'korban')
                ->lockForUpdate()
                ->firstOrFail();

            // Pilihan pertama bersifat final untuk pelapor.
            if ($pengaduan->membutuhkan_pendampingan === null) {
                $pengaduan->membutuhkan_pendampingan = $pilihan;
                $pengaduan->kebutuhan_pendampingan_diisi_pada = now();
                $pengaduan->save();
            }

            return $pengaduan;
        }, 3);

        return $this->arahkanSetelahPilihan($pengaduan);
    }

    // Arahkan berdasarkan pilihan database, bukan request terakhir.
    private function arahkanSetelahPilihan(Pengaduan $pengaduan)
    {
        if ($pengaduan->membutuhkan_pendampingan) {
            return redirect()->route('konsultasi.index', [
                'pengaduan_id' => $pengaduan->id,
            ]);
        }

        return redirect()->route('tracking.index', [
            'nomor_laporan' => $pengaduan->nomor_laporan,
        ]);
    }


    // ==========================================
    // 7. PERHITUNGAN SKOR
    // ==========================================

    private function hitungSkor(
        array $jawaban,
        array $nomorPertanyaan
    ): int {

        $total = 0;

        foreach ($nomorPertanyaan as $nomor) {
            $total += (int) $jawaban[(string) $nomor];
        }


        // Skor DASS-21 dikalikan dua
        // untuk menggunakan batas kategori
        // yang setara dengan DASS-42.

        return $total * 2;
    }


    // ==========================================
    // 8. KATEGORI DEPRESI
    // ==========================================

    private function kategoriDepresi(int $skor): string
    {
        if ($skor <= 9) {
            return 'Normal';
        }

        if ($skor <= 13) {
            return 'Ringan';
        }

        if ($skor <= 20) {
            return 'Sedang';
        }

        if ($skor <= 27) {
            return 'Berat';
        }

        return 'Sangat Berat';
    }


    // ==========================================
    // 9. KATEGORI KECEMASAN
    // ==========================================

    private function kategoriKecemasan(int $skor): string
    {
        if ($skor <= 7) {
            return 'Normal';
        }

        if ($skor <= 9) {
            return 'Ringan';
        }

        if ($skor <= 14) {
            return 'Sedang';
        }

        if ($skor <= 19) {
            return 'Berat';
        }

        return 'Sangat Berat';
    }


    // ==========================================
    // 10. KATEGORI STRES
    // ==========================================

    private function kategoriStres(int $skor): string
    {
        if ($skor <= 14) {
            return 'Normal';
        }

        if ($skor <= 18) {
            return 'Ringan';
        }

        if ($skor <= 25) {
            return 'Sedang';
        }

        if ($skor <= 33) {
            return 'Berat';
        }

        return 'Sangat Berat';
    }
}
