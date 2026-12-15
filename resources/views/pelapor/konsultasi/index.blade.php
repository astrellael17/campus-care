<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>Pendampingan | CampusCare</title>

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/logo_campuscare.png') }}"
    >

    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
    >

    @vite([
        'resources/css/konsultasi.css',
        'resources/css/navbar.css',
        'resources/js/navbar.js'
    ])
</head>

<body>

    @php
        // ==========================================
        // 1. KONFIGURASI HALAMAN
        // ==========================================

        $tabAktif = in_array(
            $tab ?? 'jadwal',
            ['jadwal', 'riwayat'],
            true
        ) ? ($tab ?? 'jadwal') : 'jadwal';

        $labelStatus = [
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'dijadwalkan' => 'Dijadwalkan',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan',
        ];

        $konsultasiAktif = $konsultasiAktif ?? false;

        $bolehMendaftar = $bolehMendaftar ?? false;
        $pengaduanId = $pengaduanId ?? null;
        $pengaduanPendampingan = $pengaduanPendampingan ?? null;
        $daftarPengaduanPendampingan = $daftarPengaduanPendampingan ?? collect();
        $parameterJadwal = array_filter(['tab' => 'jadwal', 'pengaduan_id' => $pengaduanId]);
    @endphp


    {{-- ==========================================
         2. NAVBAR GLOBAL CAMPUSCARE
         ========================================== --}}

    @include('partials.navbar')


    {{-- ==========================================
         3. BANNER KONSULTASI
         ========================================== --}}

    <section
        class="konsultasi-hero konsultasi-hero-compact konsultasi-hero-aligned"
    >
        <div class="konsultasi-hero-inner">

            <span class="konsultasi-eyebrow">
                RUANG DUKUNGAN
            </span>

            <h1>Layanan Pendampingan Psikologis</h1>

            <p>
                Dapatkan dukungan dan pendampingan dari
                tim pendamping CampusCare. Pilih jadwal,
                daftarkan diri, dan pantau status
                permohonan Anda di sini.
            </p>

        </div>
    </section>


    {{-- ==========================================
         4. KONTEN UTAMA
         ========================================== --}}

    <main class="konsultasi-main konsultasi-main-compact">

        <section class="konsultasi-panel konsultasi-panel-compact">

{{-- ======================================
                 PESAN VALIDASI
                 ====================================== --}}

            @if ($errors->any())

                <div
                    class="konsultasi-alert konsultasi-alert-error"
                    role="alert"
                >
                    <span aria-hidden="true">!</span>

                    <div>

                        <strong>
                            Pendaftaran belum berhasil.
                        </strong>

                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>

                    </div>
                </div>

            @endif


            {{-- ======================================
                 5. TAB KONSULTASI
                 ====================================== --}}

            <nav
                class="konsultasi-tabs"
                aria-label="Menu pendampingan"
            >

                <a
                    href="{{ route('konsultasi.index', $parameterJadwal) }}"
                    class="konsultasi-tab {{ $tabAktif === 'jadwal' ? 'active' : '' }}"
                    @if ($tabAktif === 'jadwal')
                        aria-current="page"
                    @endif
                >
                    Jadwal Pendampingan
                </a>


                <a
                    href="{{ route('konsultasi.index', ['tab' => 'riwayat']) }}"
                    class="konsultasi-tab {{ $tabAktif === 'riwayat' ? 'active' : '' }}"
                    @if ($tabAktif === 'riwayat')
                        aria-current="page"
                    @endif
                >
                    <span aria-hidden="true">▤</span>

                    Riwayat Pendampingan

                    @if ($jumlahMenunggu > 0)
                        <span class="konsultasi-tab-badge">
                            {{ $jumlahMenunggu }}
                        </span>
                    @endif
                </a>

            </nav>


            {{-- ======================================
                 6. HALAMAN JADWAL KONSULTASI
                 ====================================== --}}

            @if ($tabAktif === 'jadwal')

                <section
                    class="konsultasi-tab-content konsultasi-tab-content-compact"
                >

                    <div class="konsultasi-section-heading">

                        <div
                            class="konsultasi-heading-icon"
                            aria-hidden="true"
                        >
                            ♧
                        </div>

                        <div>

                            <h2>Jadwal Pendampingan Tersedia</h2>

                            <p>
                                Pilih jam dan anggota tim. Tanggal terdekat
                                ditentukan otomatis oleh sistem.
                            </p>

                        </div>

                    </div>


                    {{-- ==================================
                         INFORMASI PENDAFTARAN
                         ================================== --}}

                    <div
                        class="konsultasi-info-box konsultasi-info-inline"
                    >

                        <span
                            class="konsultasi-info-symbol"
                            aria-hidden="true"
                        >
                            ⓘ
                        </span>

                        <p>

                            @if ($konsultasiAktif)

                                <strong>Informasi:</strong>

                                Anda masih memiliki permohonan
                                pendampingan yang sedang diproses
                                atau telah dijadwalkan.

                                Silakan lihat perkembangan
                                status melalui menu
                                <b>Riwayat Pendampingan</b>.

                            @elseif ($daftarPengaduanPendampingan->isEmpty())
                                Pengajuan baru memerlukan laporan yang memenuhi ketentuan layanan.
                                Riwayat pendampingan Anda tetap tersedia.
                            @elseif (!$pengaduanId)
                                Pilih nomor laporan sebelum memilih jadwal.
                            @elseif ($jumlahRiwayat > 0)

                                <strong>Informasi:</strong>

                                Pengajuan baru mengikuti ketentuan layanan.

                                Pilih jadwal baru yang tersedia.
                                Riwayat pendampingan Anda sebelumnya
                                tetap tersimpan.

                            @else

                                <strong>Informasi:</strong>

                                Setelah melakukan pendaftaran,
                                permintaan pendampingan Anda akan
                                diproses oleh Divisi Penanganan.

                                Anda dapat memantau statusnya
                                melalui menu
                                <b>Riwayat Pendampingan</b>.

                            @endif

                        </p>

                    </div>


                    {{-- ==================================
                         KONDISI 1:
                         MASIH ADA KONSULTASI AKTIF
                         ================================== --}}

                    @if (!$konsultasiAktif && $daftarPengaduanPendampingan->isNotEmpty())
                        <div class="konsultasi-info-box konsultasi-report-selector">
                            @if ($daftarPengaduanPendampingan->count() > 1)
                                <form method="GET" action="{{ route('konsultasi.index') }}">
                                    <input type="hidden" name="tab" value="jadwal">
                                    <label for="pengaduanPendampingan">Nomor laporan</label>
                                    <select id="pengaduanPendampingan" name="pengaduan_id" required>
                                        <option value="">Pilih nomor laporan</option>
                                        @foreach ($daftarPengaduanPendampingan as $laporan)
                                            <option value="{{ $laporan->id }}" @selected((int) $pengaduanId === (int) $laporan->id)>{{ $laporan->nomor_laporan }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="konsultasi-empty-action">Pilih Laporan</button>
                                </form>
                            @else
                                <p>Nomor laporan: <strong>{{ $pengaduanPendampingan?->nomor_laporan }}</strong></p>
                            @endif
                        </div>
                    @endif

                    @if ($konsultasiAktif)

                        <div
                            class="konsultasi-schedule-grid konsultasi-schedule-grid-compact"
                        >

                            <div class="konsultasi-empty-state">

                                <span
                                    class="konsultasi-empty-icon"
                                    aria-hidden="true"
                                >
                                    ▦
                                </span>

                                <h3>
                                    Pendaftaran Pendampingan Anda
                                    Sudah Tercatat
                                </h3>

                                <p>
                                    Saat ini Anda masih memiliki
                                    permohonan pendampingan yang
                                    menunggu konfirmasi atau
                                    sudah dijadwalkan.

                                    Pengajuan baru mengikuti ketentuan layanan setelah sesi aktif berakhir.
                                </p>

                                <a
                                    href="{{ route('konsultasi.index', ['tab' => 'riwayat']) }}"
                                    class="konsultasi-empty-action"
                                >
                                    Lihat Riwayat Pendampingan →
                                </a>

                            </div>

                        </div>


                    {{-- ==================================
                         KONDISI 2:
                         PEMILIHAN LAPORAN
                         ================================== --}}

                    @elseif ($bolehMendaftar)

                        <div
                            class="konsultasi-schedule-grid konsultasi-schedule-grid-compact"
                        >

                            @forelse ($jadwalKonsultasi as $jadwal)

                                @php
                                    // ==============================
                                    // DATA ANGGOTA TIM
                                    // ==============================

                                    $anggota = $jadwal->timKonseling;

                                    $namaAnggota =
                                        $anggota?->nama_lengkap
                                        ?? 'Anggota Tim Konseling';

                                    $peranAnggota =
                                        $anggota?->peran === 'psikolog'
                                            ? 'Psikolog'
                                            : 'Tim Pendamping';

                                    // ==============================
                                    // FOTO ANGGOTA
                                    // ==============================

                                    $fotoPath =
                                        $anggota?->foto_path;

                                    $fotoUrl = filled($fotoPath)
                                        ? \Illuminate\Support\Facades\Storage::disk('b2_photos')
                                            ->temporaryUrl($fotoPath, now()->addMinutes(30))
                                        : null;

                                    // ==============================
                                    // POLA JADWAL RUTIN
                                    // ==============================

                                    $polaJadwalId =
                                        $jadwal->pola_jadwal_konsultasi_id
                                        ?? $jadwal->id;

                                    $tanggalAktual = $jadwal->tanggal_otomatis;

                                    $tanggalLabel = $tanggalAktual
                                        ? \Illuminate\Support\Carbon::parse($tanggalAktual, 'Asia/Jakarta')
                                            ->locale('id')->translatedFormat('l, d F Y')
                                        : 'Belum ada slot dalam 30 hari';

                                    // ==============================
                                    // WAKTU KONSULTASI
                                    // ==============================

                                    $jamMulai = substr(
                                        (string) $jadwal->jam_mulai,
                                        0,
                                        5
                                    );

                                    $jamSelesai = substr(
                                        (string) $jadwal->jam_selesai,
                                        0,
                                        5
                                    );

                                    // ==============================
                                    // METODE DAN LOKASI
                                    // ==============================

                                    $metodeLabel = 'Tatap Muka';

                                    $lokasiTersimpan = (string) (
                                        $jadwal->lokasi ?? ''
                                    );

                                    $lokasiLabel =
                                        str_contains(
                                            mb_strtolower($lokasiTersimpan),
                                            'simulasi'
                                        )
                                            ? 'Ruang Konsultasi'
                                            : (
                                                $lokasiTersimpan
                                                ?: 'Lokasi menyusul'
                                            );

                                    // ==============================
                                    // KUOTA PER TANGGAL
                                    // ==============================

                                    $kuota = (int) $jadwal->kuota;

                                    $jumlahPendaftar = (int) (
                                        $jadwal->jumlah_pendaftar ?? 0
                                    );

                                    $sisaKuota = max(
                                        0,
                                        $kuota - $jumlahPendaftar
                                    );

                                    $slotPenuh =
                                        !$tanggalAktual || $sisaKuota <= 0;

                                @endphp


                                {{-- ==============================
                                     KARTU JADWAL
                                     ============================== --}}

                                <article
                                    class="konsultasi-schedule-card konsultasi-schedule-card-compact"
                                >

                                    <div class="konsultasi-card-profile">

                                        <span
                                            class="konsultasi-avatar"
                                            aria-hidden="true"
                                            style="
                                                position: relative;
                                                overflow: hidden;
                                                flex-shrink: 0;
                                            "
                                        >

                                            ♙

                                            @if ($fotoUrl)

                                                <img
                                                    src="{{ $fotoUrl }}"
                                                    alt=""
                                                    loading="lazy"
                                                    decoding="async"
                                                    onerror="this.style.display='none'"
                                                    style="
                                                        position: absolute;
                                                        top: 0;
                                                        left: 0;
                                                        width: 100%;
                                                        height: 100%;
                                                        object-fit: cover;
                                                        object-position: center;
                                                        border-radius: 50%;
                                                        display: block;
                                                    "
                                                >

                                            @endif

                                        </span>


                                        <div class="konsultasi-profile-info">

                                            <h3>
                                                {{ $namaAnggota }}
                                            </h3>

                                            <p>
                                                {{ $peranAnggota }}
                                            </p>

                                            @if ($anggota?->kualifikasi)

                                                <small>
                                                    {{ $anggota->kualifikasi }}
                                                </small>

                                            @endif

                                        </div>

                                    </div>


                                    <div class="konsultasi-card-divider"></div>


                                    <div class="konsultasi-card-details">

                                        <div class="konsultasi-detail-row">

                                            <span
                                                class="konsultasi-detail-icon"
                                                aria-hidden="true"
                                            >
                                                ▦
                                            </span>

                                            <span>
                                                {{ $tanggalLabel }}
                                            </span>

                                        </div>


                                        <div class="konsultasi-detail-row">

                                            <span
                                                class="konsultasi-detail-icon"
                                                aria-hidden="true"
                                            >
                                                ◷
                                            </span>

                                            <span>
                                                {{ $jamMulai }}
                                                –
                                                {{ $jamSelesai }} WIB
                                            </span>

                                        </div>


                                        <div class="konsultasi-detail-row">

                                            <span
                                                class="konsultasi-detail-icon"
                                                aria-hidden="true"
                                            >
                                                ◉
                                            </span>

                                            <span>
                                                {{ $metodeLabel }}
                                                ·
                                                {{ $lokasiLabel }}
                                            </span>

                                        </div>

                                    </div>


                                    <div class="konsultasi-card-meta">

                                        @if ($slotPenuh)

                                            <span
                                                class="konsultasi-slot-status is-full"
                                            >
                                                Jadwal Tidak Tersedia
                                            </span>

                                        @else

                                            <span
                                                class="konsultasi-slot-status is-available"
                                            >
                                                Tersedia
                                            </span>

                                        @endif

                                        <small>
                                            Sisa kuota:
                                            {{ $sisaKuota }}
                                            dari
                                            {{ $kuota }} peserta
                                        </small>

                                    </div>


                                    @if ($slotPenuh)

                                        <button
                                            type="button"
                                            class="konsultasi-register-button"
                                            disabled
                                        >
                                            Jadwal Tidak Tersedia
                                        </button>

                                    @else

                                        <button
                                            type="button"
                                            class="konsultasi-register-button"
                                            data-konsultasi-daftar
                                            data-pola-jadwal-id="{{ $polaJadwalId }}"
                                            data-tanggal-aktual="{{ $tanggalAktual }}"
                                            data-nama="{{ $namaAnggota }}"
                                            data-peran="{{ $peranAnggota }}"
                                            data-tanggal="{{ $tanggalLabel }}"
                                            data-jam="{{ $jamMulai }} – {{ $jamSelesai }} WIB"
                                            data-metode="{{ $metodeLabel }}"
                                            data-lokasi="{{ $lokasiLabel }}"
                                            data-kuota="{{ $sisaKuota }}"
                                        >
                                            Daftar Pendampingan
                                        </button>

                                    @endif

                                </article>


                            @empty

                                <div class="konsultasi-empty-state">

                                    <span
                                        class="konsultasi-empty-icon"
                                        aria-hidden="true"
                                    >
                                        ▦
                                    </span>

                                    <h3>
                                        Belum Ada Jadwal Tersedia
                                    </h3>

                                    <p>
                                        Saat ini belum ada jadwal
                                        pendampingan yang dapat dipilih.

                                        Jadwal tersedia setiap
                                        Senin–Minggu sesuai kesediaan
                                        anggota tim konseling.

                                        Silakan periksa kembali
                                        pada waktu berikutnya.
                                    </p>

                                </div>

                            @endforelse

                        </div>


                        @if ($jadwalKonsultasi->hasPages())

                            <div class="konsultasi-pagination">
                                {{ $jadwalKonsultasi->links() }}
                            </div>

                        @endif

                    @endif

                </section>

            @endif


            {{-- ======================================
                 7. HALAMAN RIWAYAT KONSULTASI
                 ====================================== --}}

            @if ($tabAktif === 'riwayat')

                <section
                    class="konsultasi-tab-content konsultasi-history-content"
                >

                    <div class="konsultasi-section-heading">

                        <div
                            class="konsultasi-heading-icon"
                            aria-hidden="true"
                        >
                            ▤
                        </div>

                        <div>

                            <h2>Riwayat Pendampingan</h2>

                            <p>
                                Lihat detail jadwal pendampingan
                                yang pernah Anda daftarkan
                                beserta status terbarunya.
                            </p>

                        </div>

                    </div>


                    <div class="konsultasi-history-list">

                        @forelse ($riwayatKonsultasi as $riwayat)

                            @php

                                $anggotaRiwayat =
                                    $riwayat->anggota_pelaksana;

                                $namaTim =
                                    $anggotaRiwayat?->nama_lengkap
                                    ?? 'Anggota Tim Tidak Tersedia';

                                $tanggalPelaksanaan =
                                    $riwayat->tanggal_pelaksanaan;

                                $tanggalRiwayat =
                                    $tanggalPelaksanaan
                                        ? \Illuminate\Support\Carbon::parse(
                                            $tanggalPelaksanaan,
                                            'Asia/Jakarta'
                                        )
                                            ->locale('id')
                                            ->translatedFormat(
                                                'l, d F Y'
                                            )
                                        : '-';

                                $jamMulaiRiwayat =
                                    $riwayat->jam_mulai_pelaksanaan;

                                $jamSelesaiRiwayat =
                                    $riwayat->jam_selesai_pelaksanaan;

                                $waktuRiwayat =
                                    $jamMulaiRiwayat
                                    && $jamSelesaiRiwayat
                                        ? substr(
                                            (string) $jamMulaiRiwayat,
                                            0,
                                            5
                                        )
                                        . ' – '
                                        . substr(
                                            (string) $jamSelesaiRiwayat,
                                            0,
                                            5
                                        )
                                        . ' WIB'
                                        : '-';

                                $metodeRiwayat =
                                    $riwayat->menggunakan_jadwal_rutin
                                        ? 'Tatap Muka'
                                        : match (
                                            $riwayat->jadwalKonsultasi
                                                ?->metode
                                        ) {
                                            'online' => 'Online',
                                            'tatap_muka' => 'Tatap Muka',
                                            default => '-',
                                        };

                                $statusRiwayat =
                                    $riwayat->status;

                                $jadwalSudahLewat = false;

                                if (
                                    $tanggalPelaksanaan
                                    && $jamSelesaiRiwayat
                                ) {
                                    $waktuSelesai = \Illuminate\Support\Carbon::parse(
                                        $tanggalPelaksanaan
                                        . ' '
                                        . substr(
                                            (string) $jamSelesaiRiwayat,
                                            0,
                                            5
                                        ),
                                        'Asia/Jakarta'
                                    );

                                    $jadwalSudahLewat =
                                        $waktuSelesai->isPast();
                                }

                            @endphp


                            <article class="konsultasi-history-card">

                                <div class="konsultasi-history-top">

                                    <div class="konsultasi-history-person">

                                        <span
                                            class="konsultasi-avatar"
                                            aria-hidden="true"
                                        >
                                            ♙
                                        </span>

                                        <div>

                                            <h3>
                                                {{ $namaTim }}
                                            </h3>

                                            <small>
                                                Diajukan pada
                                                {{
                                                    $riwayat->created_at
                                                        ? $riwayat->created_at
                                                            ->copy()
                                                            ->timezone('Asia/Jakarta')
                                                            ->format('d/m/Y H:i')
                                                        : '-'
                                                }}
                                            </small>

                                        </div>

                                    </div>


                                    <span
                                        class="konsultasi-history-status status-{{ $statusRiwayat }}"
                                    >
                                        {{ $labelStatus[$statusRiwayat]
                                            ?? $statusRiwayat }}
                                    </span>

                                </div>


                                <div class="konsultasi-history-details">

                                    <div>

                                        <span>
                                            Tanggal Pendampingan
                                        </span>

                                        <strong>
                                            {{ $tanggalRiwayat }}
                                        </strong>

                                    </div>


                                    <div>

                                        <span>
                                            Jam Pendampingan
                                        </span>

                                        <strong>
                                            {{ $waktuRiwayat }}
                                        </strong>

                                    </div>


                                    <div>

                                        <span>
                                            Metode
                                        </span>

                                        <strong>
                                            {{ $metodeRiwayat }}
                                        </strong>

                                    </div>

                                </div>


                                @if ($statusRiwayat === 'menunggu_konfirmasi')

                                    <div class="konsultasi-history-message">
                                        Permintaan Anda sudah diterima sistem
                                        dan sedang menunggu konfirmasi
                                        Divisi Penanganan.
                                    </div>

                                @elseif ($statusRiwayat === 'dijadwalkan')

                                    <div
                                        class="konsultasi-history-message is-confirmed"
                                    >

                                        @if ($jadwalSudahLewat)

                                            Pendaftaran pendampingan Anda telah
                                            dikonfirmasi. Jadwal yang tercatat
                                            sudah berlalu. Silakan hubungi tim
                                            konseling apabila membutuhkan
                                            informasi lebih lanjut.

                                        @else

                                            Pendaftaran Anda telah dikonfirmasi.
                                            Silakan hadir sesuai tanggal dan
                                            waktu pendampingan yang tertera.

                                        @endif

                                    </div>

                                @elseif ($statusRiwayat === 'selesai')

                                    <div
                                        class="konsultasi-history-message is-completed"
                                    >
                                        Sesi pendampingan telah selesai.
                                    </div>

                                @elseif ($statusRiwayat === 'dibatalkan')

                                    <div
                                        class="konsultasi-history-message is-cancelled"
                                    >
                                        Pendaftaran pendampingan telah dibatalkan.
                                    </div>

                                @endif

                            </article>


                        @empty

                            <div class="konsultasi-empty-state">

                                <span
                                    class="konsultasi-empty-icon"
                                    aria-hidden="true"
                                >
                                    ▤
                                </span>

                                <h3>
                                    Belum Ada Riwayat Pendampingan
                                </h3>

                                <p>
                                    Anda belum pernah mendaftar
                                    pendampingan. Pilih jadwal
                                    yang tersedia untuk mengajukan
                                    pendaftaran pertama Anda.
                                </p>

                                <a
                                    href="{{ route('konsultasi.index', $parameterJadwal) }}"
                                    class="konsultasi-empty-action"
                                >
                                    Lihat Jadwal Pendampingan
                                </a>

                            </div>

                        @endforelse

                    </div>


                    @if ($riwayatKonsultasi->hasPages())

                        <div class="konsultasi-pagination">
                            {{ $riwayatKonsultasi->links() }}
                        </div>

                    @endif

                </section>

            @endif

        </section>

    </main>

    @if (session('success'))
        <dialog id="konsultasiSuccessPopup"
                class="konsultasi-success-popup"
                aria-labelledby="konsultasiSuccessTitle"
                aria-describedby="konsultasiSuccessMessage">
            <div class="konsultasi-success-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="34" height="34" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round"
                     stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
            </div>
            <h2 id="konsultasiSuccessTitle" tabindex="-1" autofocus>Pendaftaran Berhasil!</h2>
            <p id="konsultasiSuccessMessage">{{ session('success') }}</p>
            <div class="konsultasi-success-progress" aria-hidden="true"><span></span></div>
            <small>Menutup otomatis setelah 3 detik</small>
        </dialog>
        <script>
            (function () {
                const popup = document.getElementById('konsultasiSuccessPopup');
                if (!popup) return;
                if (typeof popup.showModal === 'function') {
                    popup.showModal();
                } else {
                    popup.setAttribute('open', '');
                }
                const timer = window.setTimeout(function () {
                    if (typeof popup.close === 'function' && popup.open) popup.close();
                    popup.remove();
                }, 3000);
                popup.addEventListener('close', function () {
                    window.clearTimeout(timer);
                    popup.remove();
                }, { once: true });
                window.addEventListener('pagehide', function () {
                    window.clearTimeout(timer);
                    popup.remove();
                }, { once: true });
            })();
        </script>
    @endif




    {{-- ==========================================
         8. MODAL KONFIRMASI PENDAFTARAN
         ========================================== --}}

    @if ($tabAktif === 'jadwal' && $bolehMendaftar)
    <dialog
        id="konsultasiModal"
        class="konsultasi-modal"
        aria-labelledby="konsultasiModalTitle"
    >

        <div class="konsultasi-modal-header">

            <div>

                <span class="konsultasi-modal-eyebrow">
                    KONFIRMASI PENDAFTARAN
                </span>

                <h2 id="konsultasiModalTitle">
                    Daftar Pendampingan
                </h2>

                <p>
                    Periksa kembali jadwal yang Anda
                    pilih sebelum mengirim pendaftaran.
                </p>

            </div>

            <button
                type="button"
                id="konsultasiModalClose"
                class="konsultasi-modal-close"
                aria-label="Tutup konfirmasi"
            >
                ×
            </button>

        </div>


        <form
            method="POST"
            action="{{ route('konsultasi.store') }}"
            id="konsultasiForm"
        >
            @csrf
            <input type="hidden" name="pengaduan_id" value="{{ $pengaduanId }}">

            <input
                type="hidden"
                name="pola_jadwal_konsultasi_id"
                id="konsultasiPolaJadwalId"
                required
            >

            <input
                type="hidden"
                name="tanggal_konsultasi"
                id="konsultasiTanggalAktual"
                required
            >


            <div class="konsultasi-modal-body">

                <div class="konsultasi-confirmation-card">
                    <div class="konsultasi-confirmation-row">
                        <span>Nomor Laporan</span>
                        <strong>{{ $pengaduanPendampingan?->nomor_laporan ?? '-' }}</strong>
                    </div>

                    <div class="konsultasi-confirmation-row">
                        <span>Anggota Tim</span>
                        <strong id="konfirmasiNama">-</strong>
                    </div>

                    <div class="konsultasi-confirmation-row">
                        <span>Peran</span>
                        <strong id="konfirmasiPeran">-</strong>
                    </div>

                    <div class="konsultasi-confirmation-row">
                        <span>Tanggal Otomatis</span>
                        <strong id="konfirmasiTanggal">-</strong>
                    </div>

                    <div class="konsultasi-confirmation-row">
                        <span>Jam</span>
                        <strong id="konfirmasiJam">-</strong>
                    </div>

                    <div class="konsultasi-confirmation-row">
                        <span>Metode</span>
                        <strong id="konfirmasiMetode">-</strong>
                    </div>

                    <div class="konsultasi-confirmation-row">
                        <span>Lokasi</span>
                        <strong id="konfirmasiLokasi">-</strong>
                    </div>

                </div>

                <p class="konsultasi-modal-help">
                    Setelah dikirim, pendaftaran Anda akan
                    berstatus <strong>Menunggu Konfirmasi</strong>
                    sampai diproses oleh Divisi Penanganan CampusCare.
                </p>

            </div>


            <div class="konsultasi-modal-actions">

                <button
                    type="button"
                    id="konsultasiModalCancel"
                    class="konsultasi-cancel-button"
                >
                    Kembali
                </button>

                <button
                    type="submit"
                    id="konsultasiSubmit"
                    class="konsultasi-confirm-button"
                >
                    Kirim Pendaftaran
                </button>

            </div>

        </form>

    </dialog>


    {{-- ==========================================
         9. JAVASCRIPT MODAL PENDAFTARAN
         ========================================== --}}

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            'use strict';

            const modal = document.getElementById(
                'konsultasiModal'
            );

            if (!modal) {
                return;
            }

            const form = document.getElementById(
                'konsultasiForm'
            );

            const polaJadwalInput = document.getElementById(
                'konsultasiPolaJadwalId'
            );

            const tanggalAktualInput = document.getElementById(
                'konsultasiTanggalAktual'
            );

            const namaElement = document.getElementById(
                'konfirmasiNama'
            );

            const peranElement = document.getElementById(
                'konfirmasiPeran'
            );

            const tanggalElement = document.getElementById(
                'konfirmasiTanggal'
            );

            const jamElement = document.getElementById(
                'konfirmasiJam'
            );

            const metodeElement = document.getElementById(
                'konfirmasiMetode'
            );

            const lokasiElement = document.getElementById(
                'konfirmasiLokasi'
            );

            const submitButton = document.getElementById(
                'konsultasiSubmit'
            );

            const closeButton = document.getElementById(
                'konsultasiModalClose'
            );

            const cancelButton = document.getElementById(
                'konsultasiModalCancel'
            );

            const daftarButtons = document.querySelectorAll(
                '[data-konsultasi-daftar]'
            );


            // ======================================
            // BUKA MODAL PENDAFTARAN
            // ======================================

            daftarButtons.forEach(function (button) {

                button.addEventListener('click', function () {

                    const polaJadwalId =
                        button.dataset.polaJadwalId || '';

                    const tanggalAktual =
                        button.dataset.tanggalAktual || '';

                    if (
                        !polaJadwalId
                        || !tanggalAktual
                    ) {
                        console.error(
                            'Data pola jadwal atau tanggal konsultasi belum lengkap.'
                        );

                        return;
                    }


                    // ISI INPUT BACKEND

                    polaJadwalInput.value =
                        polaJadwalId;

                    tanggalAktualInput.value =
                        tanggalAktual;


                    // ISI INFORMASI KONFIRMASI

                    namaElement.textContent =
                        button.dataset.nama || '-';

                    peranElement.textContent =
                        button.dataset.peran || '-';

                    tanggalElement.textContent =
                        button.dataset.tanggal || '-';

                    jamElement.textContent =
                        button.dataset.jam || '-';

                    metodeElement.textContent =
                        button.dataset.metode || '-';

                    lokasiElement.textContent =
                        button.dataset.lokasi || '-';


                    // RESET TOMBOL

                    submitButton.disabled = false;

                    submitButton.textContent =
                        'Kirim Pendaftaran';


                    // TAMPILKAN MODAL

                    if (
                        typeof modal.showModal === 'function'
                    ) {
                        modal.showModal();
                    }
                });
            });


            // ======================================
            // TUTUP MODAL
            // ======================================

            function tutupModal() {
                if (modal.open) {
                    modal.close();
                }
            }

            if (closeButton) {
                closeButton.addEventListener(
                    'click',
                    tutupModal
                );
            }

            if (cancelButton) {
                cancelButton.addEventListener(
                    'click',
                    tutupModal
                );
            }

            modal.addEventListener('click', function (event) {
                if (event.target === modal) {
                    tutupModal();
                }
            });


            // ======================================
            // CEGAH PENGIRIMAN BERULANG
            // ======================================

            form.addEventListener('submit', function (event) {

                if (
                    !polaJadwalInput.value
                    || !tanggalAktualInput.value
                ) {
                    event.preventDefault();
                    return;
                }

                if (submitButton.disabled) {
                    event.preventDefault();
                    return;
                }

                submitButton.disabled = true;

                submitButton.textContent =
                    'Mengirim Pendaftaran...';
            });

        });
    </script>
    @endif

</body>
</html>
