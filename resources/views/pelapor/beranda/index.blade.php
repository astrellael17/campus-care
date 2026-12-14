<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <title>Beranda | CampusCare</title>

    <meta
        name="description"
        content="CampusCare menyediakan layanan pengaduan dan perlindungan bagi seluruh sivitas akademika untuk mewujudkan lingkungan kampus yang aman dan bebas dari kekerasan."
    >

    <link
        rel="icon"
        type="image/png"
        href="{{ asset('images/logo_campuscare.png') }}"
    >

    <link
        rel="preconnect"
        href="https://fonts.googleapis.com"
    >

    <link
        rel="preconnect"
        href="https://fonts.gstatic.com"
        crossorigin
    >

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    {{-- ========================================================
         CSS BERANDA DAN NAVBAR GLOBAL
         ======================================================== --}}

    @vite([
        'resources/css/navbar.css',
        'resources/css/beranda.css',
        'resources/js/navbar.js',
        'resources/js/beranda.js'
    ])

</head>

<body class="campuscare-beranda">

    @php

        /*
        |--------------------------------------------------------------------------
        | 1. URL NAVIGASI DAN LAYANAN
        |--------------------------------------------------------------------------
        |
        | Menggunakan route Laravel yang sudah tersedia.
        |
        */

        $urlBeranda = route('home');

        $urlPengaduan = route('pengaduan.index');

        $urlTracking = route('tracking.index');

        /*
        |--------------------------------------------------------------------------
        | Pemeriksaan Awal
        |--------------------------------------------------------------------------
        |
        */

        $urlPemeriksaanAwal = url('/dass21');


        /*
        |--------------------------------------------------------------------------
        | 2. PENGAMBILAN ASET GAMBAR
        |--------------------------------------------------------------------------
        |
        */

        $cariGambarBeranda = static function (
            string $nama
        ): ?string {

            $ekstensi = [
                'png',
                'jpg',
                'jpeg',
                'webp',
                'avif'
            ];

            foreach ($ekstensi as $format) {

                $lokasi = public_path(
                    'images/' . $nama . '.' . $format
                );

                if (is_file($lokasi)) {

                    return asset(
                        'images/' . $nama . '.' . $format
                    );

                }

            }

            return null;

        };


        /*
        |--------------------------------------------------------------------------
        | 3. ASET UTAMA BERANDA
        |--------------------------------------------------------------------------
        */

        $gambarHero = $cariGambarBeranda('hero');

        $slideHero = array_values(array_filter([
            ['src' => $gambarHero, 'alt' => 'Mahasiswa memperoleh dukungan dalam penanganan laporan CampusCare'],
            ['src' => $cariGambarBeranda('hero2'), 'alt' => 'Layanan Pengaduan Digital CampusCare'],
            ['src' => $cariGambarBeranda('hero3'), 'alt' => 'Penanganan dan Tracking Laporan CampusCare'],
        ], static fn (array $slide): bool => $slide['src'] !== null));


    @endphp


    {{-- ============================================================
         4. NAVBAR GLOBAL CAMPUSCARE
         ============================================================ --}}

    @include('partials.navbar')


    {{-- ============================================================
         5. KONTEN UTAMA BERANDA
         ============================================================ --}}

    <main
        class="beranda-main"
        id="konten-utama"
    >


        {{-- ========================================================
             SECTION 1: HERO CAMPUSCARE
             ======================================================== --}}

        <section
            class="beranda-hero-section"
            aria-labelledby="beranda-hero-title"
        >

            <div class="beranda-section-container">

                <div class="beranda-hero">

                    <div class="beranda-hero-inner">


                        {{-- ========================================
                             HERO KIRI: INFORMASI CAMPUSCARE
                             ======================================== --}}

                        <div class="beranda-hero-content">


                            {{-- LABEL KEAMANAN --}}

                            <div class="beranda-eyebrow">

                                <span
                                    class="beranda-eyebrow-icon"
                                    aria-hidden="true"
                                >

                                    <svg
                                        width="20"
                                        height="20"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.9"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >

                                        <path
                                            d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"
                                        />

                                        <path
                                            d="m9 12 2 2 4-4"
                                        />

                                    </svg>

                                </span>

                                <span>
                                    Dukungan &amp; Keamanan di Lingkungan Kampus
                                </span>

                            </div>


                            {{-- JUDUL HERO --}}

                            <h1 id="beranda-hero-title">
                                CampusCare
                            </h1>


                            {{-- DESKRIPSI HERO --}}

                            <p class="beranda-hero-description">

                                Layanan pengaduan dan perlindungan bagi seluruh
                                sivitas akademika untuk mewujudkan lingkungan
                                kampus yang aman dan bebas dari kekerasan.

                            </p>


                            {{-- TOMBOL UTAMA --}}

                            <div class="beranda-hero-actions">

                                <a
                                    href="{{ $urlPengaduan }}"
                                    class="beranda-primary-button"
                                >

                                    <span>
                                        Ajukan Pengaduan
                                    </span>

                                    <svg
                                        width="21"
                                        height="21"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >

                                        <path d="M5 12h14"/>

                                        <path d="m12 5 7 7-7 7"/>

                                    </svg>

                                </a>

                            </div>


                            {{-- INFORMASI KERAHASIAAN --}}

                            <div class="beranda-hero-assurance">

                                <span
                                    class="beranda-assurance-icon"
                                    aria-hidden="true"
                                >

                                    <svg
                                        width="21"
                                        height="21"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >

                                        <path
                                            d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"
                                        />

                                        <path
                                            d="m9 12 2 2 4-4"
                                        />

                                    </svg>

                                </span>

                                <span>

                                    Laporan Anda aman, rahasia,
                                    dan ditangani secara profesional.

                                </span>

                            </div>

                        </div>


                        {{-- ========================================
                             HERO KANAN: FOTO LAYANAN
                             ======================================== --}}

                        <div class="beranda-hero-visual">
                            <div class="beranda-carousel" data-beranda-carousel
                                role="region" aria-roledescription="carousel"
                                aria-label="Layanan CampusCare">
                                <div class="beranda-hero-photo-frame" id="beranda-hero-slides">
                                    @if (count($slideHero))
                                        @foreach ($slideHero as $slide)
                                            <div class="beranda-hero-slide{{ $loop->first ? ' is-active' : '' }}"
                                                data-hero-slide role="group" aria-roledescription="slide"
                                                aria-label="{{ $loop->iteration }} dari {{ count($slideHero) }}"
                                                aria-hidden="{{ $loop->first ? 'false' : 'true' }}">
                                                <img src="{{ $slide['src'] }}" alt="{{ $slide['alt'] }}"
                                                    class="beranda-hero-image" loading="eager"
                                                    fetchpriority="{{ $loop->first ? 'high' : 'low' }}" decoding="async">
                                            </div>
                                        @endforeach
                                    @else
                                        <div class="beranda-image-unavailable" role="img"
                                            aria-label="Foto layanan CampusCare belum tersedia">
                                            Foto layanan CampusCare belum tersedia.
                                        </div>
                                    @endif
                                    <div class="beranda-carousel-fallback" data-hero-fallback hidden>
                                        Foto layanan CampusCare belum tersedia.
                                    </div>
                                </div>
                                @if (count($slideHero) > 1)
                                    <div class="beranda-carousel-controls" data-hero-controls hidden>
                                        <div class="beranda-carousel-dots" role="group" aria-label="Pilih gambar hero">
                                            @foreach ($slideHero as $slide)
                                                <button type="button" class="beranda-carousel-dot"
                                                    data-hero-dot aria-controls="beranda-hero-slides"
                                                    aria-label="Tampilkan gambar {{ $loop->iteration }}"
                                                    aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>


                    </div>

                </div>

            </div>

        </section>



        {{-- ========================================================
             SECTION 2: KEUNGGULAN CAMPUSCARE
             ======================================================== --}}

        <section
            class="beranda-benefits-section"
            aria-labelledby="beranda-benefits-title"
        >

            <div class="beranda-section-container">

                <div class="beranda-benefits">


                    {{-- ============================================
                         JUDUL BANNER
                         ============================================ --}}

                    <div class="beranda-benefits-heading">

                        <h2 id="beranda-benefits-title">

                            Keunggulan
                            CampusCare

                        </h2>

                    </div>


                    {{-- ============================================
                         DESKRIPSI BANNER
                         ============================================ --}}

                    <div class="beranda-benefits-description">

                        <p>

                            Satu platform terpadu untuk
                            menciptakan lingkungan kampus
                            yang aman, sehat, dan mendukung
                            kesejahteraan seluruh civitas
                            akademika.

                        </p>

                    </div>


                    {{-- ============================================
                         DAFTAR KEUNGGULAN
                         ============================================ --}}

                    <div class="beranda-benefits-list">


                        {{-- KEUNGGULAN 1 --}}

                        <div class="beranda-benefit-item">

                            <span
                                class="beranda-benefit-icon"
                                aria-hidden="true"
                            >

                                <svg
                                    width="34"
                                    height="34"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >

                                    <path
                                        d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"
                                    />

                                    <path
                                        d="m9 12 2 2 4-4"
                                    />

                                </svg>

                            </span>

                            <h3>
                                Aman &amp; Rahasia
                            </h3>

                            <p>
                                Data Anda terlindungi
                            </p>

                        </div>


                        {{-- KEUNGGULAN 2 --}}

                        <div class="beranda-benefit-item">

                            <span
                                class="beranda-benefit-icon"
                                aria-hidden="true"
                            >

                                <svg
                                    width="34"
                                    height="34"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >

                                    <path
                                        d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                                    />

                                    <circle
                                        cx="9"
                                        cy="7"
                                        r="4"
                                    />

                                    <path
                                        d="M22 21v-2a4 4 0 0 0-3-3.87"
                                    />

                                    <path
                                        d="M16 3.13a4 4 0 0 1 0 7.75"
                                    />

                                </svg>

                            </span>

                            <h3>
                                Profesional
                            </h3>

                            <p>
                                Petugas berwenang
                            </p>

                        </div>


                        {{-- KEUNGGULAN 3 --}}

                        <div class="beranda-benefit-item">

                            <span
                                class="beranda-benefit-icon"
                                aria-hidden="true"
                            >

                                <svg
                                    width="34"
                                    height="34"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >

                                    <path
                                        d="m12 2 9 5-9 5-9-5 9-5Z"
                                    />

                                    <path
                                        d="m3 12 9 5 9-5"
                                    />

                                    <path
                                        d="m3 17 9 5 9-5"
                                    />

                                </svg>

                            </span>

                            <h3>
                                Transparan
                            </h3>

                            <p>
                                Proses dapat dipantau
                            </p>

                        </div>


                    </div>

                </div>

            </div>

        </section>



        {{-- ========================================================
             SECTION 3: DUA CARD LAYANAN
             ======================================================== --}}

        <section
            class="beranda-services-section"
            aria-labelledby="beranda-services-title"
        >

            <div class="beranda-section-container">


                <div class="beranda-services-panel">
                <header class="beranda-services-heading">
                    <div class="beranda-services-heading-copy">
                        <h2 id="beranda-services-title">Layanan CampusCare</h2>
                        <p>Akses layanan pengaduan dan pemantauan laporan dengan mudah.</p>
                    </div>
                </header>

                <div class="beranda-services-grid">


                    {{-- ============================================
                         CARD 1: PENGADUAN AMAN
                         ============================================ --}}

                    <article class="beranda-service-card beranda-service-card--pengaduan">


                        {{-- FOTO CARD --}}

                        <div class="beranda-service-image-wrapper">

                            <img src="{{ asset('images/pengaduan.png') }}"
                                 alt="Formulir pengaduan CampusCare"
                                 class="beranda-service-image" loading="lazy" decoding="async">

                        </div>


                        {{-- KONTEN CARD --}}

                        <div class="beranda-service-content">



                            <div class="beranda-service-text">

                                <h3>
                                    Pengaduan Aman
                                </h3>

                                <p>

                                    Sampaikan laporan secara aman,
                                    mudah,
                                    dan rahasia.

                                </p>

                            </div>


                            <a
                                href="{{ $urlPengaduan }}"
                                class="beranda-service-button"
                            >

                                <span>
                                    Ajukan Pengaduan
                                </span>

                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >

                                    <path d="M5 12h14"/>

                                    <path d="m12 5 7 7-7 7"/>

                                </svg>

                            </a>


                        </div>

                    </article>



                    {{-- ============================================
                         CARD 2: TRACKING DAN TINDAK LANJUT
                         ============================================ --}}

                    <article class="beranda-service-card beranda-service-card--tracking">


                        {{-- FOTO CARD --}}

                        <div class="beranda-service-image-wrapper">

                            <img src="{{ asset('images/tracking.png') }}"
                                 alt="Pemantauan status laporan CampusCare"
                                 class="beranda-service-image" loading="lazy" decoding="async">

                        </div>


                        {{-- KONTEN CARD --}}

                        <div class="beranda-service-content">



                            <div class="beranda-service-text">

                                <h3>
                                    Tracking &amp; Tindak Lanjut
                                </h3>

                                <p>

                                    Pantau perkembangan laporan
                                    dan tindak lanjutnya.

                                </p>

                            </div>


                            <a
                                href="{{ $urlTracking }}"
                                class="beranda-service-button"
                            >

                                <span>
                                    Cek Status Laporan
                                </span>

                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >

                                    <path d="M5 12h14"/>

                                    <path d="m12 5 7 7-7 7"/>

                                </svg>

                            </a>


                        </div>

                    </article>


                </div>
                </div> {{-- /beranda-services-panel --}}

            </div>

        </section>



        {{-- ========================================================
             SECTION 4: ALUR LAYANAN CAMPUSCARE
             ======================================================== --}}

        <section
            class="beranda-flow-section"
            id="alur-layanan"
            aria-labelledby="beranda-flow-title"
        >

            <div class="beranda-section-container">

                <div class="beranda-flow-panel">


                    {{-- ============================================
                         JUDUL ALUR LAYANAN
                         ============================================ --}}

                    <div class="beranda-flow-header">

                        <h2 id="beranda-flow-title">

                            Alur Layanan
                            CampusCare

                        </h2>

                        <span
                            class="beranda-flow-heading-line"
                            aria-hidden="true"
                        ></span>

                    </div>


                    {{-- ============================================
                         DESKRIPSI ALUR LAYANAN
                         ============================================ --}}

                    <div class="beranda-flow-introduction">

                        <p>

                            Ikuti alur layanan yang sistematis
                            untuk memastikan laporan Anda
                            ditangani dengan cepat,
                            tepat, dan aman.

                        </p>

                    </div>


                    {{-- ============================================
                         EMPAT TAHAPAN LAYANAN
                         ============================================ --}}

                    <div class="beranda-flow-grid">


                        {{-- ========================================
                             TAHAP 1: AJUKAN LAPORAN
                             ======================================== --}}

                        <div class="beranda-flow-item">

                            <div class="beranda-flow-visual">

                                <span
                                    class="beranda-flow-icon"
                                    aria-hidden="true"
                                >

                                    <svg
                                        width="27"
                                        height="27"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >

                                        <path
                                            d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"
                                        />

                                        <path d="M14 2v6h6"/>

                                        <path d="M8 13h6"/>

                                        <path d="M8 17h4"/>

                                        <path
                                            d="m15 15 4-4 2 2-4 4-3 1Z"
                                        />

                                    </svg>

                                </span>

                            </div>


                            <div class="beranda-flow-text">

                                <h3>
                                    Ajukan Laporan
                                </h3>

                                <p>

                                    Sampaikan laporan
                                    melalui CampusCare
                                    dengan data
                                    yang lengkap.

                                </p>

                            </div>

                        </div>


                        {{-- PANAH PENGHUBUNG 1 --}}

                        <span
                            class="beranda-flow-arrow"
                            aria-hidden="true"
                        >

                            <svg
                                width="23"
                                height="23"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >

                                <path d="M4 12h16"/>

                                <path d="m13 5 7 7-7 7"/>

                            </svg>

                        </span>



                        {{-- ========================================
                             TAHAP 2: PEMERIKSAAN AWAL
                             ======================================== --}}

                        <div class="beranda-flow-item">

                            <div class="beranda-flow-visual">

                                <span
                                    class="beranda-flow-icon"
                                    aria-hidden="true"
                                >

                                    <svg
                                        width="27"
                                        height="27"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >

                                        <rect
                                            x="5"
                                            y="4"
                                            width="14"
                                            height="18"
                                            rx="2"
                                        />

                                        <path
                                            d="M9 4.5h6"
                                        />

                                        <path
                                            d="M9 2h6v5H9z"
                                        />

                                        <path
                                            d="M9 12h6"
                                        />

                                        <path
                                            d="M9 16h6"
                                        />

                                        <path
                                            d="m8 11 1 1 2-2"
                                        />

                                    </svg>

                                </span>

                            </div>


                            <div class="beranda-flow-text">

                                <h3>
                                    Pemeriksaan Awal
                                </h3>

                                <p>

                                    Pemeriksaan kondisi emosional
                                    bagi pelapor yang merupakan
                                    korban.

                                </p>

                            </div>

                        </div>


                        {{-- PANAH PENGHUBUNG 2 --}}

                        <span
                            class="beranda-flow-arrow"
                            aria-hidden="true"
                        >

                            <svg
                                width="23"
                                height="23"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >

                                <path d="M4 12h16"/>

                                <path d="m13 5 7 7-7 7"/>

                            </svg>

                        </span>



                        {{-- ========================================
                             TAHAP 3: PENANGANAN LAPORAN
                             ======================================== --}}

                        <div class="beranda-flow-item">

                            <div class="beranda-flow-visual">

                                <span
                                    class="beranda-flow-icon"
                                    aria-hidden="true"
                                >

                                    <svg
                                        width="27"
                                        height="27"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >

                                        <path
                                            d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"
                                        />

                                        <circle
                                            cx="9"
                                            cy="7"
                                            r="4"
                                        />

                                        <path
                                            d="M22 21v-2a4 4 0 0 0-3-3.87"
                                        />

                                        <path
                                            d="M16 3.13a4 4 0 0 1 0 7.75"
                                        />

                                    </svg>

                                </span>

                            </div>


                            <div class="beranda-flow-text">

                                <h3>
                                    Pendampingan Psikologis
                                </h3>

                                <p>

                                    Laporan ditangani Tim Satgas,
                                    termasuk pendampingan
                                    sesuai kebutuhan korban.

                                </p>

                            </div>

                        </div>


                        {{-- PANAH PENGHUBUNG 3 --}}

                        <span
                            class="beranda-flow-arrow"
                            aria-hidden="true"
                        >

                            <svg
                                width="23"
                                height="23"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >

                                <path d="M4 12h16"/>

                                <path d="m13 5 7 7-7 7"/>

                            </svg>

                        </span>



                        {{-- ========================================
                             TAHAP 4: TRACKING LAPORAN
                             ======================================== --}}

                        <div class="beranda-flow-item">

                            <div class="beranda-flow-visual">

                                <span
                                    class="beranda-flow-icon"
                                    aria-hidden="true"
                                >

                                    <svg
                                        width="27"
                                        height="27"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    >

                                        <rect
                                            x="3"
                                            y="5"
                                            width="18"
                                            height="16"
                                            rx="2"
                                        />

                                        <path d="M16 3v4"/>

                                        <path d="M8 3v4"/>

                                        <path d="M3 10h18"/>

                                        <path d="m8 16 2 2 5-5"/>

                                    </svg>

                                </span>

                            </div>


                            <div class="beranda-flow-text">

                                <h3>
                                    Tracking Laporan
                                </h3>

                                <p>

                                    Pantau perkembangan
                                    penanganan laporan
                                    Anda secara real-time.

                                </p>

                            </div>

                        </div>


                    </div>


                </div>

            </div>

        </section>



        {{-- ========================================================
             SECTION 5: INFORMASI AKUN UNTUK PENGUNJUNG
             ======================================================== --}}

        @guest

            <section
                class="beranda-account-section"
                aria-labelledby="beranda-account-title"
            >

                <div class="beranda-section-container">

                    <div class="beranda-account-card">


                        {{-- IKON AKUN --}}

                        <div
                            class="beranda-account-icon"
                            aria-hidden="true"
                        >

                            <svg
                                width="27"
                                height="27"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >

                                <circle
                                    cx="12"
                                    cy="8"
                                    r="4"
                                />

                                <path
                                    d="M4 21v-2a8 8 0 0 1 16 0v2"
                                />

                            </svg>

                        </div>


                        {{-- INFORMASI AKUN --}}

                        <div class="beranda-account-text">

                            <h2 id="beranda-account-title">
                                Masuk atau Daftar Terlebih Dahulu
                            </h2>

                            <p>

                                Untuk mengisi formulir
                                pengaduan, mengakses
                                layanan pribadi, dan memantau
                                laporan, Anda perlu memiliki
                                akun CampusCare.

                            </p>

                        </div>


                        {{-- TOMBOL AKUN --}}

                        <div class="beranda-account-actions">


                            <a
                                href="{{ route('login') }}"
                                class="beranda-account-login"
                            >

                                Masuk

                            </a>


                            @if (Route::has('register'))

                                <a
                                    href="{{ route('register') }}"
                                    class="beranda-account-register"
                                >

                                    <span>
                                        Daftar Sekarang
                                    </span>

                                    <svg
                                        width="17"
                                        height="17"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        aria-hidden="true"
                                    >

                                        <path d="M5 12h14"/>

                                        <path d="m12 5 7 7-7 7"/>

                                    </svg>

                                </a>

                            @endif


                        </div>


                    </div>

                </div>

            </section>

        @endguest


    </main>

</body>

</html>
