<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Tracking Pengaduan | CampusCare</title>

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/logo_campuscare.png') }}"
    >

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@4.3.1/dist/css/bootstrap.min.css"
    >

    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
    >

    @vite([
        'resources/css/tracking.css',
        'resources/css/navbar.css',
        'resources/js/navbar.js'
    ])
</head>

<body>

    {{-- =====================================================
         1. NAVBAR GLOBAL CAMPUSCARE
         ===================================================== --}}

    @include('partials.navbar')

    {{-- =====================================================
         2. BANNER MAROON TRACKING
         ===================================================== --}}

    <section class="tracking-hero tracking-hero-aligned">

        <div class="tracking-hero-inner">

            <span class="tracking-hero-eyebrow">
                PANTAU LAPORANMU
            </span>

            <h1>
                Tracking Pengaduan
            </h1>

            <p>
                Pantau perkembangan laporan pengaduanmu
                secara aman dan berkala. Lihat status penanganan,
                tahapan proses, serta riwayat perkembangan laporan
                melalui CampusCare.
            </p>

        </div>

    </section>

    {{-- =====================================================
         3. KONTEN UTAMA TRACKING
         ===================================================== --}}

    <main class="tracking-page tracking-page-aligned">

        {{-- =================================================
             4. PILIH LAPORAN
             ================================================= --}}

        <section class="tracking-header tracking-header-below-hero">

            <div class="tracking-heading tracking-heading-compact">

                <div
                    class="heading-icon"
                    aria-hidden="true"
                >
                    ▤
                </div>

                <div>

                    <h2>
                        Pilih Laporan Pengaduan
                    </h2>

                    <p>
                        Pilih laporan yang ingin kamu pantau
                        untuk melihat status dan perkembangan
                        penanganannya.
                    </p>

                </div>

            </div>

            <form
                method="GET"
                action="{{ route('tracking.index') }}"
                class="tracking-search"
                id="trackingPilihLaporan"
            >

                <label for="nomor_laporan">
                    Pilih Laporan Kamu
                </label>

                <div class="search-controls">

                    <div class="tracking-select-wrapper">

                        <select
                            name="nomor_laporan"
                            id="nomor_laporan"
                            class="tracking-report-select"
                            aria-label="Pilih laporan pengaduan kamu"
                            @disabled($daftarPengaduan->isEmpty())
                        >

                            @if ($daftarPengaduan->isEmpty())

                                <option value="">
                                    Belum ada laporan pengaduan
                                </option>

                            @else

                                @foreach ($daftarPengaduan as $laporan)

                                    <option
                                        value="{{ $laporan->nomor_laporan }}"
                                        @selected(
                                            $pengaduan
                                                ? (int) $pengaduan->id ===
                                                  (int) $laporan->id
                                                : (string) $nomorLaporan ===
                                                  (string) $laporan->nomor_laporan
                                        )
                                    >
                                        {{ $laporan->created_at
                                            ? $laporan->created_at
                                                ->copy()
                                                ->timezone('Asia/Jakarta')
                                                ->translatedFormat('d M Y')
                                            : 'Tanggal tidak tersedia'
                                        }}
                                        — {{ $laporan->nomor_laporan }}
                                    </option>

                                @endforeach

                            @endif

                        </select>

                        <span
                            class="tracking-select-arrow"
                            aria-hidden="true"
                        >
                            <svg
                                width="17"
                                height="17"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <path d="m6 9 6 6 6-6"></path>
                            </svg>
                        </span>

                    </div>

                    <button
                        type="submit"
                        class="btn-search"
                        @disabled($daftarPengaduan->isEmpty())
                    >
                        Lihat Laporan →
                    </button>

                </div>

            </form>

        </section>

        {{-- =================================================
             5. VALIDASI LAPORAN
             ================================================= --}}

        @error('nomor_laporan')

            <div
                class="alert alert-danger tracking-validation-alert"
                role="alert"
            >
                {{ $message }}
            </div>

        @enderror

        @if ($tidakDitemukan)

            <div class="tracking-alert" role="alert">

                <strong>
                    Laporan Tidak Tersedia
                </strong>

                <p>
                    Laporan yang dipilih tidak ditemukan
                    dalam akun Anda. Silakan pilih laporan
                    lain yang tersedia pada daftar di atas.
                </p>

                <a
                    href="{{ route('tracking.index') }}"
                    class="tracking-alert-reset"
                >
                    Tampilkan Laporan Terbaru →
                </a>

            </div>

        @endif

        {{-- =================================================
             6. DATA LAPORAN
             ================================================= --}}

        @if ($pengaduan)

            @php
                $riwayat = $pengaduan->riwayat;

                $riwayatTerakhir = $riwayat->last();

                $tahapAktif = collect($tahapan)
                    ->firstWhere('urutan', $stepAktif);

                $judulAktif = $tahapAktif['judul']
                    ?? 'Laporan sedang ditangani';

                $deskripsiAktif =
                    $riwayatTerakhir?->deskripsi
                    ?? 'Silakan pantau halaman ini untuk perkembangan selanjutnya.';

                $tanggalLaporan = $pengaduan->created_at
                    ? $pengaduan->created_at
                        ->copy()
                        ->timezone('Asia/Jakarta')
                        ->translatedFormat('d F Y, H:i')
                    : '-';
            @endphp

            <section class="tracking-card">

                <div class="tracking-content">

                    {{-- ======================================
                         7. KOLOM KIRI
                         ====================================== --}}

                    <div class="tracking-main">

                        {{-- DETAIL LAPORAN --}}

                        <div class="report-summary">

                            <div class="summary-heading">

                                <span
                                    class="mini-icon"
                                    aria-hidden="true"
                                >
                                    ▤
                                </span>

                                <h2>
                                    Detail Laporan
                                </h2>

                            </div>

                            <div class="summary-grid">

                                {{-- NOMOR TRACKING --}}

                                <div class="summary-item">

                                    <span class="summary-label">
                                        Nomor Tracking
                                    </span>

                                    <strong class="tracking-number">
                                        {{ $pengaduan->nomor_laporan }}
                                    </strong>

                                </div>

                                {{-- TANGGAL LAPORAN --}}

                                <div class="summary-item">

                                    <span class="summary-label">
                                        Tanggal Laporan
                                    </span>

                                    <strong>
                                        {{ $tanggalLaporan }} WIB
                                    </strong>

                                </div>

                                {{-- STATUS SAAT INI --}}

                                <div class="summary-item">

                                    <span class="summary-label">
                                        Status Saat Ini
                                    </span>

                                    <span class="status-pill">
                                        {{ $judulAktif }}
                                    </span>

                                </div>

                            </div>

                        </div>

                        {{-- ======================================
                             8. PROGRES PENANGANAN
                             ====================================== --}}

                        <div class="progress-section">

                            <div class="section-title">

                                <h2>
                                    Progres Penanganan
                                </h2>

                                <p>
                                    Ikuti setiap tahapan laporan Anda.
                                </p>

                            </div>

                            <div class="progress-scroll">

                                <div class="progress-track">

                                    @foreach ($tahapan as $tahap)

                                        @php
                                            $urutan = $tahap['urutan'];

                                            $selesai =
                                                $urutan < $stepAktif;

                                            $aktif =
                                                $urutan === $stepAktif;
                                        @endphp

                                        <div
                                            class="progress-step
                                                {{ $selesai ? 'completed' : '' }}
                                                {{ $aktif ? 'current' : '' }}"
                                        >

                                            <div class="progress-node">

                                                @if ($selesai)

                                                    ✓

                                                @else

                                                    {{ str_pad(
                                                        $urutan + 1,
                                                        2,
                                                        '0',
                                                        STR_PAD_LEFT
                                                    ) }}

                                                @endif

                                            </div>

                                            <div class="progress-label">
                                                {{ $tahap['judul'] }}
                                            </div>

                                        </div>

                                    @endforeach

                                </div>

                            </div>

                        </div>

                        {{-- ======================================
                             9. TAHAP SAAT INI
                             ====================================== --}}

                        <div
                            class="current-status current-status-compact"
                        >

                            <div
                                class="current-illustration current-illustration-compact"
                                aria-hidden="true"
                            >
                                <span>⌕</span>
                            </div>

                            <div class="current-details">

                                <span class="status-eyebrow">
                                    Tahap Saat Ini
                                </span>

                                <h2>
                                    {{ $judulAktif }}
                                </h2>

                                <p>
                                    {{ $deskripsiAktif }}
                                </p>

                            </div>

                        </div>

                        {{-- ======================================
                             10. INFORMASI PENTING
                             ====================================== --}}

                        <div
                            class="tracking-note tracking-note-compact"
                        >

                            <div
                                class="note-icon"
                                aria-hidden="true"
                            >
                                ⓘ
                            </div>

                            <div class="tracking-note-content">

                                <h3>
                                    Informasi Penting
                                </h3>

                                <p>
                                    Tracking ini menampilkan perkembangan
                                    penanganan pengaduan Anda.
                                    Informasi wawancara dan investigasi
                                    yang bersifat rahasia tidak ditampilkan
                                    secara terperinci.
                                </p>

                                <p>
                                    Wawancara lanjutan dapat dilaksanakan
                                    apabila diperlukan selama proses penanganan.
                                </p>

                            </div>

                        </div>

                    </div>

                    {{-- ======================================
                         11. KOLOM KANAN
                         ====================================== --}}

                    <aside class="tracking-sidebar">

                        {{-- RIWAYAT AKTIVITAS --}}

                        <div class="activity-heading">

                            <span
                                class="activity-icon"
                                aria-hidden="true"
                            >
                                ◷
                            </span>

                            <h2>
                                Riwayat Aktivitas
                            </h2>

                        </div>

                        @if ($riwayat->isNotEmpty())

                            <div class="activity-timeline">

                                @foreach ($riwayat as $aktivitas)

                                    <div
                                        class="activity-item
                                            {{ $loop->last ? 'latest' : '' }}"
                                    >

                                        <div class="activity-marker">
                                            {{ $loop->last ? '●' : '✓' }}
                                        </div>

                                        <div class="activity-content">

                                            <h3>
                                                {{ $aktivitas->judul_status }}
                                            </h3>

                                            @if ($aktivitas->deskripsi)

                                                <p>
                                                    {{ $aktivitas->deskripsi }}
                                                </p>

                                            @endif

                                            <time
                                                datetime="{{ $aktivitas->waktu_status?->toIso8601String() }}"
                                            >

                                                {{ $aktivitas->waktu_status
                                                    ? $aktivitas->waktu_status
                                                        ->copy()
                                                        ->timezone('Asia/Jakarta')
                                                        ->translatedFormat('d M Y, H:i')
                                                    : '-'
                                                }}
                                                WIB

                                            </time>

                                        </div>

                                    </div>

                                @endforeach

                            </div>

                        @else

                            <div class="empty-activity">

                                Belum ada riwayat perkembangan
                                yang tercatat untuk laporan ini.

                            </div>

                        @endif

                    </aside>

                </div>

            </section>

        {{-- =================================================
             12. BELUM ADA LAPORAN
             ================================================= --}}

        @elseif (!$tidakDitemukan)

            <section class="empty-tracking">

                <div
                    class="empty-icon"
                    aria-hidden="true"
                >
                    ▤
                </div>

                <h2>
                    Belum Ada Pengaduan
                </h2>

                <p>
                    Anda belum memiliki laporan pengaduan
                    yang dapat dilacak. Silakan membuat
                    pengaduan terlebih dahulu untuk
                    memantau perkembangan penanganannya.
                </p>

                <a href="{{ route('pengaduan.index') }}">
                    Buat Pengaduan →
                </a>

            </section>

        @endif

    </main>

</body>
</html>
