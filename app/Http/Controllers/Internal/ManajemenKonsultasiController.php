<?php

namespace App\Http\Controllers\Internal;

use App\Http\Controllers\Controller;
use App\Models\TimKonseling;
use App\Models\JadwalKonsultasi;
use App\Models\PolaJadwalKonsultasi;
use App\Models\PermintaanKonsultasi;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class ManajemenKonsultasiController extends Controller
{
    // ==================================================
    // 1. KONSTANTA
    // ==================================================

    private const ROLE_PENGELOLA = [
        'divisi_penanganan',
    ];

    private const STATUS_PEMESANAN_AKTIF = [
        'menunggu_konfirmasi',
        'dijadwalkan',
    ];

    private const STATUS_RIWAYAT = [
        'selesai',
        'dibatalkan',
    ];

    private const TIMEZONE = 'Asia/Jakarta';

    private const DISK_FOTO = 'b2_photos';

    // Pembersihan foto tidak boleh menutupi error transaksi atau
    // menggagalkan respons setelah perubahan database berhasil.
    private function hapusFileFoto(string $path): void
    {
        try {
            if (!Storage::disk(self::DISK_FOTO)->delete($path)) {
                throw new \RuntimeException('Foto anggota gagal dihapus dari penyimpanan.');
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    // ==================================================
    // 2. HAK AKSES
    // ==================================================

    private function periksaAkses(Request $request): void
    {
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
            'Anda tidak memiliki izin untuk mengelola pendampingan.'
        );
    }

    private function periksaDivisiPenanganan(
        Request $request
    ): void {
        $this->periksaAkses($request);
    }

    // ==================================================
    // 3. HALAMAN MANAJEMEN KONSULTASI
    // ==================================================

    public function index(Request $request)
    {
        $this->periksaAkses($request);

        $bolehKelolaPermintaan = true;

        $tabDiizinkan = ['tim', 'jadwal', 'permintaan'];

        $tab = $request->query('tab', 'tim');

        if (!in_array($tab, $tabDiizinkan, true)) {
            $tab = 'tim';
        }

        $search = mb_substr(
            trim((string) $request->query('search', '')),
            0,
            100
        );

        // ==========================================
        // DATA TIM KONSELING
        // ==========================================

        $timKonseling = TimKonseling::query()
            ->when(
                $search !== '' && $tab === 'tim',
                function ($query) use ($search) {
                    $query->where(function ($q) use ($search) {
                        $q->where(
                            'nama_lengkap',
                            'like',
                            "%{$search}%"
                        )->orWhere(
                            'email',
                            'like',
                            "%{$search}%"
                        );
                    });
                }
            )
            ->orderBy('nama_lengkap')
            ->paginate(
                10,
                ['*'],
                'halaman_tim'
            )
            ->withQueryString();

        // ==========================================
        // DATA POLA JADWAL RUTIN
        // ==========================================
        //
        // Jadwal rutin tidak difilter menggunakan
        // scope mendatang() karena tidak lagi
        // bergantung pada satu tanggal tertentu.
        //
        // Data anggota nonaktif tetap ditampilkan
        // agar jadwalnya dapat digunakan kembali.
        // ==========================================

        $jadwalKonsultasi = PolaJadwalKonsultasi::query()
            ->with('timKonseling')
            ->orderBy('jam_mulai')
            ->orderBy('id')
            ->paginate(
                10,
                ['*'],
                'halaman_jadwal'
            )
            ->withQueryString();

        // ==========================================
        // DATA PERMINTAAN KONSULTASI
        // ==========================================

        $permintaanKonsultasi = PermintaanKonsultasi::query()
            ->with([
                'pelapor',
                'pengaduan:id,user_id,nomor_laporan,membutuhkan_pendampingan',
                'jadwalKonsultasi.timKonseling',
                'polaJadwalKonsultasi.timKonseling',
                'timKonselingPelaksana',
                'adminPemroses',
            ])
            ->latest()
            ->paginate(
                10,
                ['*'],
                'halaman_permintaan'
            )
            ->withQueryString();

        // ==========================================
        // PILIHAN ANGGOTA TIM AKTIF
        // ==========================================

        $pilihanTim = TimKonseling::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get();

        // ==========================================
        // STATISTIK
        // ==========================================

        $statistik = [
            'total_tim' => TimKonseling::count(),

            'tim_aktif' => TimKonseling::query()
                ->where('is_active', true)
                ->count(),

            'jadwal_tersedia' => PolaJadwalKonsultasi::query()
                ->dapatDipesan()
                ->count(),

            'menunggu' => PermintaanKonsultasi::query()
                ->where('status', 'menunggu_konfirmasi')
                ->count(),
        ];

        return view(
            'dashboard.konsultasi',
            compact(
                'tab',
                'search',
                'timKonseling',
                'jadwalKonsultasi',
                'permintaanKonsultasi',
                'pilihanTim',
                'statistik',
                'bolehKelolaPermintaan'
            )
        );
    }

    // ==================================================
    // 4. TAMBAH ANGGOTA TIM
    // ==================================================

    public function storeTim(Request $request)
    {
        $this->periksaAkses($request);

        $data = $request->validate([
            'nama_lengkap' => [
                'required',
                'string',
                'max:150',
            ],

            'peran' => [
                'required',
                Rule::in([
                    'psikolog',
                    'pendamping',
                ]),
            ],

            'kualifikasi' => [
                'nullable',
                'string',
                'max:150',
            ],

            'spesialisasi' => [
                'nullable',
                'string',
                'max:150',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('tim_konseling', 'email'),
            ],

            'nomor_telepon' => [
                'nullable',
                'string',
                'max:25',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'foto' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],
        ], [
            'nama_lengkap.required' =>
                'Nama lengkap wajib diisi.',

            'peran.required' =>
                'Peran anggota wajib dipilih.',

            'email.email' =>
                'Format email tidak valid.',

            'email.unique' =>
                'Email sudah digunakan anggota lain.',

            'foto.mimes' =>
                'Foto harus berformat JPG, JPEG, atau PNG.',

            'foto.max' =>
                'Ukuran foto maksimal 5 MB.',
        ]);

        $fileFoto = $request->file('foto');

        unset($data['foto']);

        $data['is_active'] = true;
        $data['foto_path'] = null;

        $fotoPath = null;

        try {
            if ($fileFoto) {
                $fotoPath = $fileFoto->store(
                    'anggota-konseling',
                    self::DISK_FOTO
                );

                if (!$fotoPath) {
                    throw new \RuntimeException(
                        'Foto anggota gagal disimpan.'
                    );
                }

                $data['foto_path'] = $fotoPath;
            }

            DB::transaction(function () use ($data) {
                TimKonseling::create($data);
            });
        } catch (Throwable $exception) {
            if ($fotoPath) {
                $this->hapusFileFoto($fotoPath);
            }

            throw $exception;
        }

        return redirect()
            ->route('dashboard.konsultasi.tim.create')
            ->with(
                'success',
                'Anggota tim pendampingan berhasil ditambahkan.'
            )
            ->with(
                'success_redirect',
                route(
                    'dashboard.konsultasi.index',
                    ['tab' => 'tim']
                )
            );
    }

    // ==================================================
    // 5. EDIT ANGGOTA TIM
    // ==================================================

    public function updateTim(
        Request $request,
        TimKonseling $timKonseling
    ) {
        $this->periksaAkses($request);

        $data = $request->validate([
            'nama_lengkap' => [
                'required',
                'string',
                'max:150',
            ],

            'peran' => [
                'required',
                Rule::in([
                    'psikolog',
                    'pendamping',
                ]),
            ],

            'kualifikasi' => [
                'nullable',
                'string',
                'max:150',
            ],

            'spesialisasi' => [
                'nullable',
                'string',
                'max:150',
            ],

            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('tim_konseling', 'email')
                    ->ignore($timKonseling->id),
            ],

            'nomor_telepon' => [
                'nullable',
                'string',
                'max:25',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'foto' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png',
                'max:5120',
            ],

            'hapus_foto' => [
                'nullable',
                'boolean',
            ],
        ], [
            'nama_lengkap.required' =>
                'Nama lengkap wajib diisi.',

            'peran.required' =>
                'Peran anggota wajib dipilih.',

            'email.email' =>
                'Format email tidak valid.',

            'email.unique' =>
                'Email sudah digunakan anggota lain.',

            'foto.mimes' =>
                'Foto harus berformat JPG, JPEG, atau PNG.',

            'foto.max' =>
                'Ukuran foto maksimal 5 MB.',
        ]);

        $fileFoto = $request->file('foto');
        $hapusFoto = $request->boolean('hapus_foto');

        unset($data['foto'], $data['hapus_foto']);

        $fotoPathBaru = null;

        try {
            if ($fileFoto) {
                $fotoPathBaru = $fileFoto->store(
                    'anggota-konseling',
                    self::DISK_FOTO
                );

                if (!$fotoPathBaru) {
                    throw new \RuntimeException(
                        'Foto anggota gagal disimpan.'
                    );
                }
            }

            $fotoPathLama = DB::transaction(
                function () use (
                    $timKonseling,
                    $data,
                    $fotoPathBaru,
                    $hapusFoto
                ) {
                    $anggota = TimKonseling::query()
                        ->whereKey($timKonseling->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $fotoLama = $anggota->foto_path;

                    if ($fotoPathBaru !== null) {
                        $data['foto_path'] = $fotoPathBaru;
                    } elseif ($hapusFoto) {
                        $data['foto_path'] = null;
                    }

                    $anggota->update($data);

                    return $fotoLama;
                }
            );
        } catch (Throwable $exception) {
            if ($fotoPathBaru) {
                $this->hapusFileFoto($fotoPathBaru);
            }

            throw $exception;
        }

        if (
            $fotoPathLama
            && ($fotoPathBaru !== null || $hapusFoto)
            && $fotoPathLama !== $fotoPathBaru
        ) {
            $this->hapusFileFoto($fotoPathLama);
        }

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'tim']
            )
            ->with(
                'success',
                'Data anggota tim berhasil diperbarui.'
            );
    }

    // ==================================================
    // 6. HAPUS ANGGOTA TIM
    // ==================================================

    public function destroyTim(
        Request $request,
        TimKonseling $timKonseling
    ) {
        $this->periksaAkses($request);

        $hasil = DB::transaction(
            function () use ($timKonseling) {
                $anggota = TimKonseling::query()
                    ->whereKey($timKonseling->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $memilikiJadwalLama = DB::table(
                    'jadwal_konsultasi'
                )
                    ->where(
                        'tim_konseling_id',
                        $anggota->id
                    )
                    ->exists();

                $memilikiPolaRutin = DB::table(
                    'pola_jadwal_konsultasi'
                )
                    ->where(
                        'tim_konseling_id',
                        $anggota->id
                    )
                    ->exists();

                $memilikiRiwayatPelaksana =
                    PermintaanKonsultasi::query()
                        ->where(
                            'tim_konseling_pelaksana_id',
                            $anggota->id
                        )
                        ->exists();

                if (
                    $memilikiJadwalLama
                    || $memilikiPolaRutin
                    || $memilikiRiwayatPelaksana
                ) {
                    throw ValidationException::withMessages([
                        'tim' =>
                            'Anggota tidak dapat dihapus permanen karena memiliki jadwal atau riwayat pendampingan. Gunakan tombol Nonaktifkan.',
                    ]);
                }

                $namaAnggota = $anggota->nama_lengkap;
                $fotoPath = $anggota->foto_path;

                $anggota->forceDelete();

                return [
                    'nama' => $namaAnggota,
                    'foto_path' => $fotoPath,
                ];
            }
        );

        if (!empty($hasil['foto_path'])) {
            $this->hapusFileFoto($hasil['foto_path']);
        }

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'tim']
            )
            ->with(
                'success',
                'Data ' . $hasil['nama'] . ' berhasil dihapus.'
            );
    }

    // ==================================================
    // 7. AKTIFKAN / NONAKTIFKAN ANGGOTA
    // ==================================================
    //
    // Ketika anggota dinonaktifkan:
    // - Data anggota tidak dihapus.
    // - Pola jadwal tidak dihapus.
    // - Status pola tidak otomatis dibatalkan.
    // - Jadwal tidak ditawarkan kepada pelapor.
    //
    // Jika masih mempunyai pemesanan mendatang
    // yang aktif, penonaktifan ditolak sampai
    // pemesanan tersebut ditangani terlebih dahulu.
    // ==================================================

    public function toggleStatusTim(
        Request $request,
        TimKonseling $timKonseling
    ) {
        $this->periksaAkses($request);

        DB::transaction(function () use ($timKonseling) {
            $tim = TimKonseling::query()
                ->whereKey($timKonseling->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($tim->is_active) {
                $adaPemesananRutin = PermintaanKonsultasi::query()
                    ->where(
                        'tim_konseling_pelaksana_id',
                        $tim->id
                    )
                    ->aktif()
                    ->whereDate(
                        'tanggal_konsultasi',
                        '>=',
                        Carbon::today(self::TIMEZONE)
                            ->toDateString()
                    )
                    ->exists();

                $adaPemesananLama = JadwalKonsultasi::query()
                    ->where(
                        'tim_konseling_id',
                        $tim->id
                    )
                    ->mendatang()
                    ->whereHas(
                        'permintaanKonsultasi',
                        function ($query) {
                            $query->aktif();
                        }
                    )
                    ->exists();

                if (
                    $adaPemesananRutin
                    || $adaPemesananLama
                ) {
                    throw ValidationException::withMessages([
                        'tim' =>
                            'Anggota masih memiliki pendampingan aktif yang akan datang. Selesaikan atau alihkan pemesanan secara aman sebelum menonaktifkan anggota.',
                    ]);
                }
            }

            $tim->update([
                'is_active' => !$tim->is_active,
            ]);

            // Pola jadwal rutin sengaja tidak diubah.
            // Pola akan kembali dapat dipesan
            // ketika anggota diaktifkan kembali,
            // selama tidak ada bentrok jadwal.
        });

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'tim']
            )
            ->with(
                'success',
                'Status anggota tim berhasil diubah.'
            );
    }

    // ==================================================
    // 8. HALAMAN TAMBAH JADWAL RUTIN
    // ==================================================

    public function createJadwal(Request $request)
    {
        $this->periksaAkses($request);

        $pilihanTim = TimKonseling::query()
            ->where('is_active', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view(
            'dashboard.konsultasi',
            [
                'mode' => 'create',
                'jadwal' => null,
                'pilihanTim' => $pilihanTim,
            ]
        );
    }

    // ==================================================
    // 9. VALIDASI INPUT POLA JADWAL
    // ==================================================
    //
    // Field tanggal, metode, dan link meeting
    // tidak lagi diminta dari Blade.
    //
    // Metode ditentukan server sebagai tatap_muka.
    // ==================================================

    private function validasiPolaJadwal(
        Request $request
    ): array {
        return $request->validate([
            'tim_konseling_id' => [
                'required',
                'integer',
                Rule::exists('tim_konseling', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'lokasi' => [
                'required',
                'string',
                'max:200',
            ],

            'jam_mulai' => [
                'required',
                'date_format:H:i',
            ],

            'jam_selesai' => [
                'required',
                'date_format:H:i',
                'after:jam_mulai',
            ],

            'kuota' => [
                'required',
                'integer',
                'min:1',
                'max:50',
            ],

            'catatan' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'tim_konseling_id.required' =>
                'Anggota Tim Pendampingan wajib dipilih.',

            'tim_konseling_id.exists' =>
                'Anggota tidak tersedia atau sedang nonaktif.',

            'lokasi.required' =>
                'Lokasi pendampingan wajib diisi.',

            'jam_mulai.required' =>
                'Jam mulai wajib diisi.',

            'jam_selesai.required' =>
                'Jam selesai wajib diisi.',

            'jam_selesai.after' =>
                'Jam selesai harus lebih besar daripada jam mulai.',

            'kuota.required' =>
                'Kuota peserta wajib diisi.',

            'kuota.min' =>
                'Kuota minimal 1 peserta.',

            'kuota.max' =>
                'Kuota maksimal 50 peserta.',
        ]);
    }

    // ==================================================
    // 10. SIMPAN JADWAL RUTIN
    // ==================================================

    public function storeJadwal(Request $request)
    {
        $this->periksaAkses($request);

        $data = $this->validasiPolaJadwal($request);

        DB::transaction(function () use ($data) {
            $tim = TimKonseling::query()
                ->whereKey($data['tim_konseling_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (!$tim) {
                throw ValidationException::withMessages([
                    'tim_konseling_id' =>
                        'Anggota Tim Pendampingan tidak tersedia.',
                ]);
            }

            $this->periksaBentrokPolaJadwal(
                $data,
                null
            );

            PolaJadwalKonsultasi::create([
                'tim_konseling_id' =>
                    $data['tim_konseling_id'],

                'mulai_berlaku' =>
                    Carbon::today(self::TIMEZONE)
                        ->toDateString(),

                'jam_mulai' =>
                    $data['jam_mulai'],

                'jam_selesai' =>
                    $data['jam_selesai'],

                'metode' =>
                    'tatap_muka',

                'lokasi' =>
                    $data['lokasi'],

                'kuota' =>
                    $data['kuota'],

                'catatan' =>
                    $data['catatan'] ?? null,

                'status' =>
                    'tersedia',
            ]);
        });

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'jadwal']
            )
            ->with(
                'success',
                'Jadwal rutin Senin–Minggu berhasil ditambahkan.'
            );
    }

    // ==================================================
    // 11. HALAMAN EDIT JADWAL RUTIN
    // ==================================================

    public function editJadwal(
        Request $request,
        PolaJadwalKonsultasi $jadwalKonsultasi
    ) {
        $this->periksaAkses($request);

        $pilihanTim = TimKonseling::query()
            ->where(function ($query) use ($jadwalKonsultasi) {
                $query
                    ->where('is_active', true)
                    ->orWhere(
                        'id',
                        $jadwalKonsultasi->tim_konseling_id
                    );
            })
            ->orderBy('nama_lengkap')
            ->get();

        return view(
            'dashboard.konsultasi',
            [
                'mode' => 'edit',
                'jadwal' => $jadwalKonsultasi,
                'pilihanTim' => $pilihanTim,
            ]
        );
    }

    // ==================================================
    // 12. SIMPAN PERUBAHAN JADWAL RUTIN
    // ==================================================
    //
    // Perubahan pola tidak boleh mengubah diam-diam
    // pemesanan mendatang yang sudah aktif.
    //
    // Jika ada pemesanan aktif mendatang,
    // admin harus menyelesaikan penanganannya
    // sebelum mengubah anggota, waktu,
    // lokasi, atau kuota.
    // ==================================================

    public function updateJadwal(
        Request $request,
        PolaJadwalKonsultasi $jadwalKonsultasi
    ) {
        $this->periksaAkses($request);

        $data = $this->validasiPolaJadwal($request);

        DB::transaction(function () use (
            $jadwalKonsultasi,
            $data
        ) {
            $tim = TimKonseling::query()
                ->whereKey($data['tim_konseling_id'])
                ->lockForUpdate()
                ->first();

            if (!$tim) {
                throw ValidationException::withMessages([
                    'tim_konseling_id' =>
                        'Anggota Tim Pendampingan tidak ditemukan.',
                ]);
            }

            $jadwal = PolaJadwalKonsultasi::query()
                ->whereKey($jadwalKonsultasi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($jadwal->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Jadwal yang dibatalkan tidak dapat diedit.',
                ]);
            }

            $adaPemesananAktifMendatang =
                $jadwal->permintaanKonsultasi()
                    ->aktif()
                    ->whereDate(
                        'tanggal_konsultasi',
                        '>=',
                        Carbon::today(self::TIMEZONE)
                            ->toDateString()
                    )
                    ->exists();

            $kolomOperasional = [
                'tim_konseling_id',
                'jam_mulai',
                'jam_selesai',
                'lokasi',
                'kuota',
            ];

            $adaPerubahanOperasional = false;

            foreach ($kolomOperasional as $kolom) {
                $nilaiLama = $jadwal->{$kolom};
                $nilaiBaru = $data[$kolom];

                if (
                    in_array(
                        $kolom,
                        ['jam_mulai', 'jam_selesai'],
                        true
                    )
                ) {
                    $nilaiLama = substr(
                        (string) $nilaiLama,
                        0,
                        5
                    );
                }

                if (
                    (string) $nilaiLama !==
                    (string) $nilaiBaru
                ) {
                    $adaPerubahanOperasional = true;
                    break;
                }
            }

            if (
                $adaPerubahanOperasional
                && $adaPemesananAktifMendatang
            ) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Jadwal masih memiliki pemesanan aktif mendatang. Tangani pemesanan tersebut terlebih dahulu sebelum mengubah anggota, jam, lokasi, atau kuota.',
                ]);
            }

            if (!$tim->is_active) {
                throw ValidationException::withMessages([
                    'tim_konseling_id' =>
                        'Anggota Tim Pendampingan sedang nonaktif. Aktifkan terlebih dahulu.',
                ]);
            }

            $this->periksaBentrokPolaJadwal(
                $data,
                $jadwal->id
            );

            $jadwal->update([
                'tim_konseling_id' =>
                    $data['tim_konseling_id'],

                'jam_mulai' =>
                    $data['jam_mulai'],

                'jam_selesai' =>
                    $data['jam_selesai'],

                'metode' =>
                    'tatap_muka',

                'lokasi' =>
                    $data['lokasi'],

                'kuota' =>
                    $data['kuota'],

                'catatan' =>
                    $data['catatan'] ?? null,
            ]);
        });

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'jadwal']
            )
            ->with(
                'success',
                'Jadwal rutin berhasil diperbarui.'
            );
    }

    // ==================================================
    // 13. BATALKAN POLA JADWAL
    // ==================================================

    public function batalkanJadwal(
        Request $request,
        PolaJadwalKonsultasi $jadwalKonsultasi
    ) {
        $this->periksaAkses($request);

        DB::transaction(function () use ($jadwalKonsultasi) {
            $jadwal = PolaJadwalKonsultasi::query()
                ->whereKey($jadwalKonsultasi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $adaPermintaanAktif = $jadwal
                ->permintaanKonsultasi()
                ->aktif()
                ->whereDate(
                    'tanggal_konsultasi',
                    '>=',
                    Carbon::today(self::TIMEZONE)
                        ->toDateString()
                )
                ->exists();

            if ($adaPermintaanAktif) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Jadwal mempunyai pemesanan aktif mendatang. Tangani pemesanan tersebut sebelum membatalkan jadwal.',
                ]);
            }

            $jadwal->update([
                'status' => 'dibatalkan',
            ]);
        });

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'jadwal']
            )
            ->with(
                'success',
                'Jadwal rutin berhasil dibatalkan.'
            );
    }

    // ==================================================
    // 14. HAPUS POLA JADWAL
    // ==================================================
    //
    // Penghapusan permanen hanya diperbolehkan
    // jika pola belum mempunyai pemesanan.
    // ==================================================

    public function destroyJadwal(
        Request $request,
        PolaJadwalKonsultasi $jadwalKonsultasi
    ) {
        $this->periksaAkses($request);

        DB::transaction(function () use ($jadwalKonsultasi) {
            $jadwal = PolaJadwalKonsultasi::query()
                ->whereKey($jadwalKonsultasi->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $jadwal->permintaanKonsultasi()
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'jadwal' =>
                        'Jadwal tidak dapat dihapus karena sudah mempunyai pemesanan atau riwayat pendampingan.',
                ]);
            }

            $jadwal->forceDelete();
        });

        return redirect()
            ->route(
                'dashboard.konsultasi.index',
                ['tab' => 'jadwal']
            )
            ->with(
                'success',
                'Jadwal rutin berhasil dihapus.'
            );
    }

    // ==================================================
    // 15. VALIDASI BENTROK POLA JADWAL
    // ==================================================
    //
    // Karena pola berlaku Senin–Minggu,
    // bentrok diperiksa berdasarkan waktu,
    // anggota, dan ruangan.
    //
    // Pola anggota yang nonaktif tidak dihitung
    // sebagai jadwal operasional saat ini.
    // Namun ketika anggota diaktifkan kembali,
    // sistem tetap harus memeriksa bentrok.
    // ==================================================

    private function periksaBentrokPolaJadwal(
        array $data,
        ?int $abaikanId = null
    ): void {
        $queryAnggota = PolaJadwalKonsultasi::query()
            ->where(
                'tim_konseling_id',
                $data['tim_konseling_id']
            )
            ->where('status', 'tersedia')
            ->where(
                'jam_mulai',
                '<',
                $data['jam_selesai']
            )
            ->where(
                'jam_selesai',
                '>',
                $data['jam_mulai']
            );

        if ($abaikanId !== null) {
            $queryAnggota->where(
                'id',
                '!=',
                $abaikanId
            );
        }

        if ($queryAnggota->exists()) {
            throw ValidationException::withMessages([
                'jam_mulai' =>
                    'Anggota Tim Pendampingan sudah mempunyai jadwal rutin pada rentang waktu tersebut.',
            ]);
        }

        // ==========================================
        // BENTROK RUANGAN
        // ==========================================

        $queryRuangan = PolaJadwalKonsultasi::query()
            ->where('status', 'tersedia')
            ->where('lokasi', $data['lokasi'])
            ->where(
                'jam_mulai',
                '<',
                $data['jam_selesai']
            )
            ->where(
                'jam_selesai',
                '>',
                $data['jam_mulai']
            )
            ->whereHas(
                'timKonseling',
                function ($query) {
                    $query->where('is_active', true);
                }
            );

        if ($abaikanId !== null) {
            $queryRuangan->where(
                'id',
                '!=',
                $abaikanId
            );
        }

        if ($queryRuangan->exists()) {
            throw ValidationException::withMessages([
                'lokasi' =>
                    'Ruangan sudah digunakan oleh anggota lain pada rentang waktu tersebut.',
            ]);
        }
    }

    // ==================================================
    // 16. HALAMAN KELOLA STATUS KONSULTASI
    // ==================================================

    public function kelolaStatus(
        Request $request,
        PermintaanKonsultasi $permintaanKonsultasi
    ) {
        $this->periksaDivisiPenanganan($request);

        $permintaanKonsultasi->load([
            'pelapor',
            'pengaduan:id,user_id,nomor_laporan,membutuhkan_pendampingan',
            'jadwalKonsultasi.timKonseling',
            'polaJadwalKonsultasi.timKonseling',
            'timKonselingPelaksana',
            'adminPemroses',
            'hasilKonsultasi',
        ]);

        // Verifikasi kepemilikan pengaduan sebelum menampilkan data sensitif.
        $pengaduanTerkait = $permintaanKonsultasi->pengaduan;
        $pengaduanValid = $permintaanKonsultasi->pengaduan_id === null
            || ($pengaduanTerkait !== null
                && (int) $pengaduanTerkait->user_id === (int) $permintaanKonsultasi->user_id);

        // Hasil harus sesuai dengan permintaan, pelapor, dan pengaduan.
        // Data lama tanpa pengaduan tetap didukung tanpa mengambil hasil lain.
        $hasilPemeriksaanAwal = $pengaduanValid
            ? $permintaanKonsultasi->hasilDass21()
                ->where('user_id', $permintaanKonsultasi->user_id)
                ->where('pengaduan_id', $permintaanKonsultasi->pengaduan_id)
                ->first([
                    'id', 'user_id', 'pengaduan_id', 'created_at', 'jawaban',
                    'skor_depresi', 'kategori_depresi',
                    'skor_kecemasan', 'kategori_kecemasan',
                    'skor_stres', 'kategori_stres',
                ])
            : null;

        $riwayatKonsultasi = PermintaanKonsultasi::query()
            ->where(
                'user_id',
                $permintaanKonsultasi->user_id
            )
            ->whereIn(
                'status',
                self::STATUS_RIWAYAT
            )
            ->with([
                'pelapor',
                'pengaduan:id,user_id,nomor_laporan,membutuhkan_pendampingan',
                'jadwalKonsultasi.timKonseling',
                'polaJadwalKonsultasi.timKonseling',
                'timKonselingPelaksana',
                'adminPemroses',
                'hasilKonsultasi',
            ])
            ->orderByDesc('created_at')
            ->get();

        $hanyaBaca = in_array(
            $permintaanKonsultasi->status,
            self::STATUS_RIWAYAT,
            true
        );

        return view(
            'dashboard.konsultasi',
            [
                'mode' => 'kelola-status',

                'permintaan' =>
                    $permintaanKonsultasi,

                'riwayatKonsultasi' =>
                    $riwayatKonsultasi,

                'bolehKelolaPermintaan' => true,

                'hanyaBaca' => $hanyaBaca,
                'hasilPemeriksaanAwal' => $hasilPemeriksaanAwal,
            ]
        );
    }

    // ==================================================
    // 17. UPDATE STATUS DAN HASIL KONSULTASI
    // ==================================================

    public function updatePermintaan(
        Request $request,
        PermintaanKonsultasi $permintaanKonsultasi
    ) {
        $this->periksaDivisiPenanganan($request);

        // ==========================================
        // VALIDASI INPUT
        // ==========================================

        $data = $request->validate([
            'status' => [
                'required',
                Rule::in([
                    'dijadwalkan',
                    'selesai',
                    'dibatalkan',
                ]),
            ],

            'hasil_konsultasi' => [
                'exclude_unless:status,selesai',
                'nullable',
                'required_if:status,selesai',
                'string',
                'max:5000',
            ],

            'tindak_lanjut' => [
                'exclude_unless:status,selesai',
                'nullable',
                'required_if:status,selesai',
                'string',
                'max:5000',
            ],

            'catatan_tambahan' => [
                'exclude_unless:status,selesai',
                'nullable',
                'string',
                'max:2000',
            ],

            'catatan_admin' => [
                'exclude_unless:status,dibatalkan',
                'required_if:status,dibatalkan',
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'status.required' =>
                'Status pendampingan wajib dipilih.',

            'status.in' =>
                'Status pendampingan tidak valid.',

            'hasil_konsultasi.required_if' =>
                'Hasil pendampingan wajib diisi ketika status Selesai.',

            'tindak_lanjut.required_if' =>
                'Tindak lanjut wajib diisi ketika status Selesai.',

            'hasil_konsultasi.max' =>
                'Hasil pendampingan maksimal 5000 karakter.',

            'tindak_lanjut.max' =>
                'Tindak lanjut maksimal 5000 karakter.',

            'catatan_tambahan.max' =>
                'Catatan tambahan maksimal 2000 karakter.',

            'catatan_admin.required_if' =>
                'Alasan pembatalan wajib diisi.',

            'catatan_admin.max' =>
                'Catatan administratif maksimal 2000 karakter.',
        ]);

        // ==========================================
        // CEK DATA HASIL KONSULTASI
        // ==========================================

        $perluSimpanHasil = $data['status'] === 'selesai';

        if ($perluSimpanHasil) {
            if (!Schema::hasTable('hasil_konsultasi')) {
                throw ValidationException::withMessages([
                    'hasil_konsultasi' =>
                        'Tabel hasil konsultasi belum tersedia. Jalankan migration terlebih dahulu.',
                ]);
            }

            foreach ([
                'permintaan_konsultasi_id',
                'hasil_konsultasi',
                'tindak_lanjut',
                'catatan_tambahan',
                'dicatat_oleh',
            ] as $kolom) {
                if (
                    !Schema::hasColumn(
                        'hasil_konsultasi',
                        $kolom
                    )
                ) {
                    throw ValidationException::withMessages([
                        'hasil_konsultasi' =>
                            'Kolom ' . $kolom .
                            ' belum tersedia pada tabel hasil konsultasi.',
                    ]);
                }
            }
        }

        // ==========================================
        // TRANSAKSI UPDATE STATUS
        // ==========================================

        DB::transaction(function () use (
            $permintaanKonsultasi,
            $data,
            $request,
            $perluSimpanHasil
        ) {
            $permintaan = PermintaanKonsultasi::query()
                ->whereKey($permintaanKonsultasi->id)
                ->lockForUpdate()
                ->firstOrFail();

            $statusLama = $permintaan->status;
            $statusBaru = $data['status'];

            // ======================================
            // VALIDASI TRANSISI STATUS
            // ======================================

            $transisiDiizinkan = [
                'menunggu_konfirmasi' => [
                    'dijadwalkan',
                    'dibatalkan',
                ],

                'dijadwalkan' => [
                    'selesai',
                    'dibatalkan',
                ],

                'selesai' => [],

                'dibatalkan' => [],
            ];

            if (
                !in_array(
                    $statusBaru,
                    $transisiDiizinkan[$statusLama] ?? [],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Perubahan status tidak sesuai dengan alur pendampingan.',
                ]);
            }

            // ======================================
            // VALIDASI KONFIRMASI JADWAL
            // ======================================

            if ($statusBaru === 'dijadwalkan') {
                $this->validasiKonfirmasiPermintaan(
                    $permintaan
                );
            }

            // ======================================
            // SIMPAN HASIL KONSULTASI
            // ======================================

            if ($perluSimpanHasil) {
                $hasil = $permintaan
                    ->hasilKonsultasi()
                    ->lockForUpdate()
                    ->first();

                if (!$hasil) {
                    $hasil = $permintaan
                        ->hasilKonsultasi()
                        ->getRelated()
                        ->newInstance();

                    $hasil->permintaan_konsultasi_id =
                        $permintaan->id;
                }

                foreach ([
                    'hasil_konsultasi',
                    'tindak_lanjut',
                    'catatan_tambahan',
                ] as $kolom) {
                    if (filled($data[$kolom] ?? null)) {
                        $hasil->{$kolom} = $data[$kolom];
                    }
                }

                $hasil->dicatat_oleh =
                    $request->user()->id;

                $hasil->save();
            }

            // ======================================
            // SIMPAN STATUS PERMINTAAN
            // ======================================

            $permintaan->forceFill([
                'status' => $statusBaru,

                'catatan_admin' =>
                    $data['catatan_admin']
                    ?? $permintaan->catatan_admin,

                'diproses_oleh' =>
                    $request->user()->id,

                'waktu_diproses' =>
                    now(),
            ])->save();
        });

        // ==========================================
        // POPUP SUKSES DAN REDIRECT 3 DETIK
        // ==========================================

        return redirect()
            ->route(
                'dashboard.konsultasi.permintaan.kelola',
                $permintaanKonsultasi->id
            )
            ->with(
                'success',
                match ($data['status']) {
                    'dijadwalkan' => 'Jadwal pendampingan berhasil dikonfirmasi.',
                    'dibatalkan' => 'Permintaan pendampingan berhasil dibatalkan.',
                    default => 'Status dan hasil pendampingan berhasil disimpan.',
                }
            )
            ->with(
                'success_redirect',
                route(
                    'dashboard.konsultasi.index',
                    ['tab' => 'permintaan']
                )
            );
    }

    // ==================================================
    // 18. VALIDASI KONFIRMASI PERMINTAAN
    // ==================================================
    //
    // Mendukung:
    // A. Jadwal konsultasi lama.
    // B. Pola jadwal rutin baru.
    //
    // Untuk pola rutin, kuota diperiksa
    // berdasarkan tanggal aktual pemesanan.
    // ==================================================

    private function validasiKonfirmasiPermintaan(
        PermintaanKonsultasi $permintaan
    ): void {
        if (
            $permintaan->pola_jadwal_konsultasi_id !== null
        ) {
            $pola = PolaJadwalKonsultasi::query()
                ->whereKey(
                    $permintaan->pola_jadwal_konsultasi_id
                )
                ->lockForUpdate()
                ->firstOrFail();

            $tanggal = $permintaan->tanggal_konsultasi
                ?->format('Y-m-d');

            if (!$tanggal) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Tanggal pelaksanaan pendampingan belum tersedia.',
                ]);
            }

            if ($pola->status !== 'tersedia') {
                throw ValidationException::withMessages([
                    'status' =>
                        'Pola jadwal pendampingan tidak tersedia.',
                ]);
            }

            $tanggalObjek = Carbon::createFromFormat(
                '!Y-m-d',
                $tanggal,
                self::TIMEZONE
            );

            if (
                !$tanggalObjek
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Tanggal pelaksanaan pendampingan tidak valid.',
                ]);
            }

            if (
                $tanggal < Carbon::today(
                    self::TIMEZONE
                )->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Tanggal pendampingan sudah berlalu.',
                ]);
            }

            // Periksa anggota yang tercatat
            // pada pemesanan, bukan hanya
            // anggota pola saat ini.

            $pelaksana = $permintaan
                ->timKonselingPelaksana;

            if (
                !$pelaksana
                || !$pelaksana->is_active
                || $pelaksana->trashed()
            ) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Anggota pelaksana sedang tidak aktif. Tangani penjadwalan terlebih dahulu.',
                ]);
            }

            $jumlahAktif = $pola
                ->permintaanKonsultasi()
                ->whereDate(
                    'tanggal_konsultasi',
                    $tanggal
                )
                ->aktif()
                ->count();

            if ($jumlahAktif > $pola->kuota) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Jumlah permintaan melebihi kuota pada tanggal tersebut.',
                ]);
            }

            return;
        }

        // ==========================================
        // VALIDASI JADWAL LAMA
        // ==========================================

        $jadwal = JadwalKonsultasi::query()
            ->whereKey(
                $permintaan->jadwal_konsultasi_id
            )
            ->lockForUpdate()
            ->firstOrFail();

        if ($jadwal->status === 'dibatalkan') {
            throw ValidationException::withMessages([
                'status' =>
                    'Jadwal pendampingan sudah dibatalkan.',
            ]);
        }

        if (
            $jadwal->tanggal->toDateString()
            < Carbon::today(self::TIMEZONE)
                ->toDateString()
        ) {
            throw ValidationException::withMessages([
                'status' =>
                    'Jadwal sudah berlalu dan tidak dapat dikonfirmasi.',
            ]);
        }

        $jumlahAktif = $jadwal
            ->permintaanKonsultasi()
            ->aktif()
            ->count();

        if ($jumlahAktif > $jadwal->kuota) {
            throw ValidationException::withMessages([
                'status' =>
                    'Jumlah permintaan melebihi kuota jadwal.',
            ]);
        }
    }

    // ==================================================
    // 19. UNDUH PDF HASIL KONSULTASI
    // ==================================================

    public function unduhPdfKonsultasi(
        Request $request,
        PermintaanKonsultasi $permintaanKonsultasi
    ) {
        $this->periksaDivisiPenanganan($request);

        abort_unless(
            in_array(
                $permintaanKonsultasi->status,
                self::STATUS_RIWAYAT,
                true
            ),
            403,
            'Laporan hanya tersedia untuk pendampingan yang telah selesai atau dibatalkan.'
        );

        $permintaanKonsultasi->load([
            'pelapor',
            'jadwalKonsultasi.timKonseling',
            'polaJadwalKonsultasi.timKonseling',
            'timKonselingPelaksana',
            'adminPemroses',
            'hasilKonsultasi.pencatat',
        ]);

        $nomorLaporan = 'CC-KONS-' . str_pad(
            (string) $permintaanKonsultasi->id,
            6,
            '0',
            STR_PAD_LEFT
        );

        $namaFile = $nomorLaporan . '.pdf';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'dashboard.konsultasi-pdf',
            [
                'permintaan' =>
                    $permintaanKonsultasi,

                'hasil' =>
                    $permintaanKonsultasi->hasilKonsultasi,

                'jadwal' =>
                    $permintaanKonsultasi
                        ->jadwalKonsultasi
                    ?? $permintaanKonsultasi
                        ->polaJadwalKonsultasi,

                'pengunduh' =>
                    $request->user(),

                'nomorLaporan' =>
                    $nomorLaporan,

                'tanggalUnduh' =>
                    now(self::TIMEZONE),
            ]
        );

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download($namaFile);
    }
}
