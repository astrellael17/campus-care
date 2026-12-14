<?php

namespace App\Http\Controllers;

use App\Models\HasilDass21;
use App\Models\Pengaduan;
use App\Models\PermintaanKonsultasi;
use App\Models\PolaJadwalKonsultasi;
use App\Models\TimKonseling;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KonsultasiController extends Controller
{
    // ==========================================
    // 1. KONFIGURASI
    // ==========================================

    private const TIMEZONE = 'Asia/Jakarta';

    private const STATUS_AKTIF = [
        'menunggu_konfirmasi',
        'dijadwalkan',
    ];

    private const JADWAL_PER_HALAMAN = 10;

    // Rentang pencarian slot otomatis.
    // Tidak memengaruhi masa berlaku pola rutin.
    private const RENTANG_JADWAL_HARI = 30;

    // ==========================================
    // 2. VALIDASI AKSES PENGGUNA
    // ==========================================

    private function periksaPengguna(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user
            && $user->is_active
            && $user->role?->name === 'pengguna',
            403,
            'Halaman ini hanya untuk pengguna CampusCare.'
        );
    }

    // ==========================================
    // 3. HASIL PEMERIKSAAN AWAL
    // ==========================================

    private function pengaduanLayak(int $userId)
    {
        return Pengaduan::query()
            ->where('user_id', $userId)
            ->where('hubungan_dengan_korban', 'korban')
            ->where('membutuhkan_pendampingan', true)
            ->whereHas('hasilDass21', function ($query) use ($userId) {
                $query->where('user_id', $userId);
            });
    }

    private function hasilPemeriksaanTerbaru(
        int $userId,
        int $pengaduanId
    ): ?HasilDass21 {
        return HasilDass21::query()
            ->where('user_id', $userId)
            ->where('pengaduan_id', $pengaduanId)
            ->orderByDesc('id')
            ->first();
    }

    // ==========================================
    // 4. TANGGAL KONSULTASI TERAKHIR SELESAI
    // ==========================================
    //
    // Mendukung:
    // - Jadwal lama berdasarkan tanggal.
    // - Pola jadwal rutin berdasarkan tanggal
    //   aktual permintaan konsultasi.
    // ==========================================

    private function tanggalTerakhirSelesai(
        int $userId
    ): ?string {
        $tanggalLama = DB::table('permintaan_konsultasi')
            ->join(
                'jadwal_konsultasi',
                'permintaan_konsultasi.jadwal_konsultasi_id',
                '=',
                'jadwal_konsultasi.id'
            )
            ->where(
                'permintaan_konsultasi.user_id',
                $userId
            )
            ->where(
                'permintaan_konsultasi.status',
                'selesai'
            )
            ->max('jadwal_konsultasi.tanggal');

        $tanggalRutin = PermintaanKonsultasi::query()
            ->where('user_id', $userId)
            ->where('status', 'selesai')
            ->whereNotNull('pola_jadwal_konsultasi_id')
            ->max('tanggal_konsultasi');

        $daftarTanggal = array_filter([
            $tanggalLama,
            $tanggalRutin,
        ]);

        if (empty($daftarTanggal)) {
            return null;
        }

        return Carbon::parse(
            max($daftarTanggal),
            self::TIMEZONE
        )->toDateString();
    }

    // ==========================================
    // 5. TANGGAL MINIMUM PENDAFTARAN
    // ==========================================

    private function tanggalMinimumPendaftaran(
        int $userId
    ): string {
        $tanggalMinimum = Carbon::today(
            self::TIMEZONE
        )->toDateString();

        $tanggalSelesai = $this
            ->tanggalTerakhirSelesai($userId);

        if ($tanggalSelesai !== null) {
            $hariBerikutnya = Carbon::parse(
                $tanggalSelesai,
                self::TIMEZONE
            )
                ->addDay()
                ->toDateString();

            if ($hariBerikutnya > $tanggalMinimum) {
                $tanggalMinimum = $hariBerikutnya;
            }
        }

        return $tanggalMinimum;
    }

    // ==========================================
    // 6. BATAS AKHIR PEMILIHAN TANGGAL
    // ==========================================

    private function tanggalMaksimumPendaftaran(): string
    {
        return Carbon::today(self::TIMEZONE)
            ->addDays(self::RENTANG_JADWAL_HARI - 1)
            ->toDateString();
    }

    // ==========================================
    // 8. HALAMAN KONSULTASI PENGGUNA
    // ==========================================
    //
    // PERUBAHAN UTAMA:
    //
    // Sebelumnya:
    // Satu pola jadwal diulang menjadi banyak
    // kartu berdasarkan tanggal.
    //
    // Sekarang:
    // Setiap pola jadwal ditampilkan SATU KALI.
    //
    // Contoh:
    // Kartika - Senin–Minggu - 09.00-10.00
    // Siti    - Senin–Minggu - 10.00-11.00
    //
    // Tanggal terdekat ditentukan otomatis oleh server.
    // ==========================================

    // Menentukan slot terdekat dari waktu server (WIB), setiap hari.
    private function slotOtomatis(PolaJadwalKonsultasi $pola, int $userId, string $minimum, string $maksimum): ?array
    {
        $awal = max($minimum, $pola->mulai_berlaku->toDateString());
        if ($awal > $maksimum || (int) $pola->kuota <= 0) {
            return null;
        }

        $sekarang = Carbon::now(self::TIMEZONE);
        $tanggal = Carbon::parse($awal, self::TIMEZONE)->startOfDay();
        $akhir = Carbon::parse($maksimum, self::TIMEZONE)->startOfDay();

        // Ambil permintaan pada rentang yang relevan, termasuk pembatalan sendiri.
        $permintaan = PermintaanKonsultasi::query()
            ->where('pola_jadwal_konsultasi_id', $pola->id)
            ->whereBetween('tanggal_konsultasi', [$awal, $maksimum])
            ->where(function ($query) use ($userId) {
                $query->whereIn('status', self::STATUS_AKTIF)
                    ->orWhere(function ($query) use ($userId) {
                        $query->where('user_id', $userId)->where('status', 'dibatalkan');
                    });
            })
            ->get(['tanggal_konsultasi', 'status', 'user_id'])
            ->groupBy(fn ($item) => Carbon::parse($item->tanggal_konsultasi, self::TIMEZONE)->toDateString());

        for (; $tanggal->lte($akhir); $tanggal->addDay()) {
            $hari = $tanggal->toDateString();
            $mulai = Carbon::parse($hari . ' ' . $pola->jam_mulai, self::TIMEZONE);
            if ($mulai->lte($sekarang)) {
                continue;
            }
            $data = $permintaan->get($hari, collect());
            if ($data->contains(fn ($item) => (int) $item->user_id === $userId && $item->status === 'dibatalkan')) {
                continue;
            }
            $jumlah = $data->whereIn('status', self::STATUS_AKTIF)->count();
            if ($jumlah < (int) $pola->kuota) {
                return ['tanggal' => $hari, 'jumlah_pendaftar' => $jumlah];
            }
        }
        return null;
    }

    public function index(Request $request)
    {
        $this->periksaPengguna($request);

        $userId = (int) $request->user()->id;

        // ======================================
        // A. TAB AKTIF
        // ======================================

        $tab = $request->query('tab', 'jadwal');

        if (
            !in_array(
                $tab,
                ['jadwal', 'riwayat'],
                true
            )
        ) {
            $tab = 'jadwal';
        }

        // ======================================
        // B. JUMLAH RIWAYAT
        // ======================================

        $jumlahRiwayat = PermintaanKonsultasi::query()
            ->where('user_id', $userId)
            ->count();

        $jumlahMenunggu = PermintaanKonsultasi::query()
            ->where('user_id', $userId)
            ->where('status', 'menunggu_konfirmasi')
            ->count();

        // ======================================
        // C. VALIDASI KONSULTASI AKTIF
        // ======================================

        $konsultasiAktif = PermintaanKonsultasi::query()
            ->where('user_id', $userId)
            ->whereIn('status', self::STATUS_AKTIF)
            ->exists();

        // ======================================
        // D. PEMERIKSAAN AWAL
        // ======================================

        $filter = $request->validate([
            'pengaduan_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $daftarPengaduanPendampingan = $this->pengaduanLayak($userId)
            ->orderByDesc('id')
            ->get(['id', 'nomor_laporan']);

        $pengaduanPendampingan = isset($filter['pengaduan_id'])
            ? $daftarPengaduanPendampingan->firstWhere('id', (int) $filter['pengaduan_id'])
            : ($daftarPengaduanPendampingan->count() === 1
                ? $daftarPengaduanPendampingan->first() : null);

        if (isset($filter['pengaduan_id'])) {
            abort_unless($pengaduanPendampingan, 403);
        }

        abort_unless($jumlahRiwayat > 0 || $daftarPengaduanPendampingan->isNotEmpty(), 403);

        $pengaduanId = $pengaduanPendampingan?->id;
        // Kompatibilitas Blade: hanya metadata ID, bukan skor atau jawaban.
        $hasilPemeriksaan = $pengaduanId
            ? $this->hasilPemeriksaanTerbaru($userId, (int) $pengaduanId)?->only(['id', 'pengaduan_id'])
            : null;
        $hasilPemeriksaan = $hasilPemeriksaan ? (object) $hasilPemeriksaan : null;
        $perluPemeriksaanAwal = false;
        $bolehMendaftar = !$konsultasiAktif && $hasilPemeriksaan !== null;

        if ($jumlahRiwayat > 0 && !$bolehMendaftar && $daftarPengaduanPendampingan->isEmpty()) {
            $tab = 'riwayat';
        }

        // ======================================
        // E. BATAS TANGGAL PENDAFTARAN
        // ======================================
        //
        // Variabel dikirim ke Blade agar
        // tanggal otomatis dapat ditentukan.
        // ======================================

        $tanggalMinimum = $this
            ->tanggalMinimumPendaftaran($userId);

        $tanggalMaksimum = $this
            ->tanggalMaksimumPendaftaran();

        // ======================================
        // F. AMBIL POLA JADWAL RUTIN
        // ======================================
        //
        // Tidak ada loop tanggal.
        //
        // Tidak membuat salinan pola.
        //
        // Tidak membuat record harian.
        //
        // Jadwal aktif ditampilkan sesuai
        // jumlah pola yang tersimpan.
        // ======================================

        $queryJadwal = PolaJadwalKonsultasi::query()
            ->with('timKonseling')

            // Hanya pola tersedia dengan
            // anggota Tim Konseling aktif.
            ->dapatDipesan()

            // Kuota pola harus valid.
            ->where('kuota', '>', 0)

            // Pola sudah atau akan berlaku
            // dalam rentang pendaftaran.
            ->whereDate(
                'mulai_berlaku',
                '<=',
                $tanggalMaksimum
            )

            // Urutkan berdasarkan jam.
            ->orderBy('jam_mulai', 'asc')
            ->orderBy('id', 'asc');

        // Pengguna dengan konsultasi aktif
        // tidak ditawarkan pendaftaran baru.

        if (!$bolehMendaftar) {
            $queryJadwal->whereRaw('1 = 0');
        }

        // Jika tidak ada lagi tanggal yang
        // memenuhi aturan pendaftaran,
        // daftar jadwal juga dikosongkan.

        if ($tanggalMinimum > $tanggalMaksimum) {
            $queryJadwal->whereRaw('1 = 0');
        }

        // ======================================
        // G. PAGINATION POLA JADWAL
        // ======================================
        //
        // Pagination langsung dari database.
        //
        // Satu record pola = satu kartu.
        // ======================================

        $jadwalKonsultasi = $queryJadwal
            ->paginate(
                self::JADWAL_PER_HALAMAN,
                ['*'],
                'halaman_jadwal'
            )
            ->withQueryString();

        $jadwalKonsultasi->through(function ($pola) use ($userId, $tanggalMinimum, $tanggalMaksimum) {
            $slot = $this->slotOtomatis($pola, $userId, $tanggalMinimum, $tanggalMaksimum);
            $pola->setAttribute('tanggal_otomatis', $slot['tanggal'] ?? null);
            $pola->setAttribute('jumlah_pendaftar', $slot['jumlah_pendaftar'] ?? (int) $pola->kuota);
            return $pola;
        });


        // ======================================
        // H. RIWAYAT KONSULTASI
        // ======================================
        //
        // Mendukung jadwal lama dan rutin.
        // ======================================

        $riwayatKonsultasi =
            PermintaanKonsultasi::query()
                ->where('user_id', $userId)
                ->with([
                    'jadwalKonsultasi.timKonseling',
                    'polaJadwalKonsultasi.timKonseling',
                    'timKonselingPelaksana',
                ])
                ->latest()
                ->paginate(
                    10,
                    ['*'],
                    'halaman_riwayat'
                )
                ->withQueryString();

        // ======================================
        // I. TAMPILKAN HALAMAN
        // ======================================

        return view(
            'pelapor.konsultasi.index',
            compact(
                'tab',
                'jadwalKonsultasi',
                'riwayatKonsultasi',
                'jumlahRiwayat',
                'jumlahMenunggu',
                'konsultasiAktif',
                'hasilPemeriksaan',
                'perluPemeriksaanAwal',
                'bolehMendaftar',
                'tanggalMinimum',
                'tanggalMaksimum',
                'pengaduanId',
                'pengaduanPendampingan',
                'daftarPengaduanPendampingan'
            )
        );
    }

    // ==========================================
    // 9. PENDAFTARAN KONSULTASI RUTIN
    // ==========================================
    //
    // Setelah mahasiswa memilih pola,
    // server menentukan tanggal terdekat secara otomatis.
    //
    // Controller memvalidasi ulang:
    // - Tanggal Senin–Minggu
    // - Masa berlaku pola
    // - Status anggota
    // - Status pola
    // - Kuota per tanggal
    // - Konsultasi aktif sebelumnya
    // ==========================================

    public function store(Request $request)
    {
        $this->periksaPengguna($request);

        // ======================================
        // A. VALIDASI INPUT
        // ======================================

        $data = $request->validate([
            'pengaduan_id' => ['required', 'integer', 'min:1'],

            'pola_jadwal_konsultasi_id' => [
                'required',
                'integer',
                'exists:pola_jadwal_konsultasi,id',
            ],

            'tanggal_konsultasi' => [
                'required',
                'date_format:Y-m-d',
            ],
        ], [
            'pola_jadwal_konsultasi_id.required' =>
                'Pilih jadwal pendampingan psikologis terlebih dahulu.',

            'pola_jadwal_konsultasi_id.exists' =>
                'Jadwal pendampingan psikologis tidak ditemukan.',

            'tanggal_konsultasi.required' =>
                'Tanggal otomatis belum tersedia. Silakan muat ulang halaman.',

            'tanggal_konsultasi.date_format' =>
                'Format tanggal pendampingan psikologis tidak valid.',
        ]);

        // ======================================
        // B. TRANSAKSI PENDAFTARAN
        // ======================================

        DB::transaction(function () use ($request, $data) {
            // ==================================
            // C. KUNCI AKUN PENGGUNA
            // ==================================

            $user = $request->user()
                ->newQuery()
                ->whereKey(
                    $request->user()->getKey()
                )
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $user->is_active
                && $user->role?->name === 'pengguna',
                403,
                'Anda tidak memiliki akses untuk mendaftar pendampingan psikologis.'
            );

            // ==================================
            // D. VALIDASI PEMERIKSAAN AWAL
            // ==================================

            $pengaduan = $this->pengaduanLayak((int) $user->id)
                ->whereKey($data['pengaduan_id'])
                ->lockForUpdate()
                ->first();

            abort_unless($pengaduan, 403, 'Laporan tidak memenuhi ketentuan pendampingan psikologis.');

            $hasilPemeriksaan = $this->hasilPemeriksaanTerbaru(
                (int) $user->id,
                (int) $pengaduan->id
            );

            if (!$hasilPemeriksaan) {
                throw ValidationException::withMessages([
                    'pemeriksaan_awal' => 'Pemeriksaan Awal untuk laporan ini belum tersedia.',
                ]);
            }

            // ==================================
            // E. CEGAH PENDAFTARAN GANDA
            // ==================================

            $memilikiKonsultasiAktif =
                PermintaanKonsultasi::query()
                    ->where('user_id', $user->id)
                    ->whereIn(
                        'status',
                        self::STATUS_AKTIF
                    )
                    ->exists();

            if ($memilikiKonsultasiAktif) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Anda masih memiliki permohonan pendampingan psikologis aktif. Silakan lihat Riwayat Pendampingan.',
                ]);
            }

            // ==================================
            // F. VALIDASI TANGGAL
            // ==================================

            $tanggalMinimum = $this->tanggalMinimumPendaftaran((int) $user->id);
            $tanggalMaksimum = $this->tanggalMaksimumPendaftaran();

            // ==================================
            // H. KUNCI ANGGOTA DAN POLA
            // ==================================
            //
            // Urutan penguncian dipertahankan
            // sesuai proses pengelolaan jadwal.
            // ==================================

            $polaAwal = PolaJadwalKonsultasi::query()
                ->whereKey(
                    $data['pola_jadwal_konsultasi_id']
                )
                ->first();

            if (!$polaAwal) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Jadwal pendampingan psikologis tidak ditemukan.',
                ]);
            }

            $anggota = TimKonseling::query()
                ->whereKey(
                    $polaAwal->tim_konseling_id
                )
                ->lockForUpdate()
                ->first();

            $pola = PolaJadwalKonsultasi::query()
                ->whereKey($polaAwal->id)
                ->lockForUpdate()
                ->first();

            if (
                !$pola
                || !$anggota
                || (int) $pola->tim_konseling_id
                    !== (int) $anggota->id
            ) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Data jadwal telah berubah. Silakan pilih ulang jadwal pendampingan psikologis.',
                ]);
            }

            // ==================================
            // I. VALIDASI ANGGOTA
            // ==================================

            if (
                !$anggota->is_active
                || $anggota->trashed()
            ) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Anggota Tim Konseling sedang tidak tersedia.',
                ]);
            }

            // ==================================
            // J. VALIDASI STATUS POLA
            // ==================================

            if ($pola->status !== 'tersedia') {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Jadwal ini sudah tidak tersedia.',
                ]);
            }

            // ==================================
            // K. VALIDASI MASA BERLAKU
            // ==================================

            // Hitung ulang setelah penguncian pola. Tanggal dari form hanya
            // untuk memastikan pengguna menyetujui slot yang ditampilkan.
            $slot = $this->slotOtomatis($pola, (int) $user->id, $tanggalMinimum, $tanggalMaksimum);
            if (!$slot || $slot['tanggal'] !== $data['tanggal_konsultasi']) {
                throw ValidationException::withMessages([
                    'tanggal_konsultasi' => 'Jadwal telah berubah atau tidak tersedia. Silakan muat ulang halaman dan konfirmasi jadwal terbaru.',
                ]);
            }
            $tanggalString = $slot['tanggal'];

            if (
                $tanggalString <
                $pola->mulai_berlaku->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'tanggal_konsultasi' =>
                        'Jadwal belum berlaku pada tanggal yang dipilih.',
                ]);
            }

            // ==================================
            // L. VALIDASI JAM MULAI
            // ==================================

            $waktuMulai = Carbon::parse(
                $tanggalString . ' ' . $pola->jam_mulai,
                self::TIMEZONE
            );

            if (
                $waktuMulai->lessThanOrEqualTo(
                    Carbon::now(self::TIMEZONE)
                )
            ) {
                throw ValidationException::withMessages([
                    'tanggal_konsultasi' =>
                        'Waktu pendampingan psikologis sudah berlalu. Silakan muat ulang halaman.',
                ]);
            }

            // ==================================
            // M. CEK PEMBATALAN SEBELUMNYA
            // ==================================
            //
            // Pembatasan hanya berlaku untuk
            // kombinasi pola dan tanggal
            // yang pernah dibatalkan.
            // ==================================

            $pernahDibatalkan =
                PermintaanKonsultasi::query()
                    ->where('user_id', $user->id)
                    ->where(
                        'pola_jadwal_konsultasi_id',
                        $pola->id
                    )
                    ->whereDate(
                        'tanggal_konsultasi',
                        $tanggalString
                    )
                    ->where('status', 'dibatalkan')
                    ->exists();

            if ($pernahDibatalkan) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Pendaftaran pada jadwal dan tanggal ini pernah dibatalkan. Silakan pilih jadwal lain atau muat ulang halaman.',
                ]);
            }

            // ==================================
            // N. HITUNG KUOTA PER TANGGAL
            // ==================================
            //
            // Contoh:
            //
            // Kartika, Senin: 1/2 peserta.
            // Kartika, Selasa: 0/2 peserta.
            //
            // Kuota masing-masing hari terpisah.
            // ==================================

            $jumlahPendaftar =
                PermintaanKonsultasi::query()
                    ->where(
                        'pola_jadwal_konsultasi_id',
                        $pola->id
                    )
                    ->whereDate(
                        'tanggal_konsultasi',
                        $tanggalString
                    )
                    ->whereIn(
                        'status',
                        self::STATUS_AKTIF
                    )
                    ->count();

            if ($jumlahPendaftar >= $pola->kuota) {
                throw ValidationException::withMessages([
                    'tanggal_konsultasi' =>
                        'Kuota pada tanggal tersebut sudah penuh. Silakan muat ulang halaman.',
                ]);
            }

            // ==================================
            // O. SIMPAN PERMINTAAN
            // ==========================================
            //
            // Snapshot anggota, jam, dan lokasi
            // dipertahankan untuk riwayat.
            // ==================================

            $atributPermintaan = [
                'user_id' => $user->id,
                'pengaduan_id' => $pengaduan->id,

                'jadwal_konsultasi_id' => null,

                'pola_jadwal_konsultasi_id' =>
                    $pola->id,

                'tanggal_konsultasi' =>
                    $tanggalString,

                'tim_konseling_pelaksana_id' =>
                    $anggota->id,

                'jam_mulai_konsultasi' =>
                    $pola->jam_mulai,

                'jam_selesai_konsultasi' =>
                    $pola->jam_selesai,

                'lokasi_konsultasi' =>
                    $pola->lokasi,

                'keperluan' => null,

                'status' => 'menunggu_konfirmasi',

                'catatan_admin' => null,

                'diproses_oleh' => null,

                'waktu_diproses' => null,
            ];

            // ==================================
            // P. PERTAHANKAN RELASI DASS-21
            // ==================================

            $atributPermintaan['hasil_dass21_id'] = $hasilPemeriksaan->id;

            $permintaan = new PermintaanKonsultasi();

            $permintaan
                ->forceFill($atributPermintaan)
                ->save();

            // Tidak mengubah status pola menjadi
            // penuh karena kuota per tanggal.

        }, 3);

        // ======================================
        // Q. REDIRECT BERHASIL
        // ======================================

        return redirect()
            ->route(
                'konsultasi.index',
                ['tab' => 'riwayat', 'pengaduan_id' => $data['pengaduan_id']]
            )
            ->with(
                'success',
                'Pendaftaran pendampingan psikologis berhasil dikirim. Silakan menunggu konfirmasi dari Divisi Penanganan.'
            );
    }
}
