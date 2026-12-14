@extends('dashboard.layout')

@section('title', 'Dashboard ' . ucfirst(str_replace('_', ' ', $role)))

@section('content')

@php
    $namaRole = [
        'admin' => 'Admin',
        'divisi_penanganan' => 'Divisi Penanganan',
        'ketua_satgas' => 'Ketua Satgas',
        'divisi_riset' => 'Divisi Riset',
        'psikolog' => 'Psikolog',
        'rektorat' => 'Rektorat',
    ];

    $namaTampil = $namaRole[$role] ?? 'Petugas';

    $maksKategori = max(
        1,
        (int) ($kategori->max('jumlah') ?? 0)
    );

    $maksStatus = max(
        1,
        (int) ($status->max('jumlah') ?? 0)
    );

    $namaStatus = [
        'laporan_masuk' => 'Laporan Masuk',
        'pemeriksaan_awal' => 'Pemeriksaan Awal',
        'diterima_tim_penanganan' => 'Diterima Tim',
        'wawancara_awal_pelapor' => 'Wawancara Awal',
        'investigasi_lanjutan' => 'Investigasi',
        'evaluasi' => 'Evaluasi',
        'rekomendasi_akhir' => 'Rekomendasi',
        'selesai' => 'Selesai',
    ];
@endphp

<!-- =====================================
     HERO DASHBOARD
     ===================================== -->

<section class="dashboard-hero">

    <div class="hero-content">

        <span class="hero-eyebrow">
            RUANG KENDALI
        </span>

        <h1>
            Selamat datang, {{ $namaTampil }}
        </h1>

        <p>
            @if ($role === 'admin')
                Kelola sistem, akun pengguna, dan layanan
                CampusCare dalam satu ruang kerja.
            @elseif ($role === 'divisi_penanganan')
                Pantau laporan masuk dan dukung proses
                penanganan kasus di lingkungan kampus.
            @elseif ($role === 'divisi_riset')
                Pantau statistik agregat untuk mendukung
                analisis dan evaluasi pencegahan.
            @elseif ($role === 'psikolog')
                Ruang kerja untuk mendukung layanan
                konsultasi kesehatan mental.
            @else
                Pantau perkembangan penanganan kasus
                sesuai kewenangan Ketua Satgas.
            @endif
        </p>

    </div>

    <div class="hero-decoration"
        aria-hidden="true">
        ♡
    </div>

</section>

<!-- =====================================
     INFORMASI ROLE
     ===================================== -->

<section class="dashboard-role-banner">

    <div class="role-banner-icon">♜</div>

    <div class="role-banner-text">

        <strong>
            Sistem Berbasis Peran (Role-Based Access)
        </strong>

        <p>
            Anda masuk sebagai
            <b>{{ $namaTampil }}</b>.
            Menu dan data disesuaikan dengan
            kewenangan akun Anda.
        </p>

    </div>

    <span class="role-banner-badge">
        {{ $namaTampil }}
    </span>

</section>

<!-- =====================================
     STATISTIK UTAMA
     ===================================== -->

<section class="stats-grid">

    @foreach ($cards as $card)

        <article class="stat-card">

            <div class="stat-card-icon">
                {{ $card['icon'] }}
            </div>

            <div class="stat-card-content">

                <span>{{ $card['label'] }}</span>

                <strong>{{ $card['value'] }}</strong>

            </div>

        </article>

    @endforeach

</section>

<!-- =====================================
     KONTEN BERDASARKAN ROLE
     ===================================== -->

@if (in_array($role, ['divisi_penanganan', 'divisi_riset']))

    <section class="dashboard-chart-grid">

        <!-- JENIS KASUS -->

        <article class="dashboard-panel">

            <div class="panel-heading">

                <h2>Jenis Kasus Terbanyak</h2>

                <span class="panel-tag">
                    Data Keseluruhan
                </span>

            </div>

            @if ($kategori->isEmpty())

                <div class="empty-state">
                    Belum ada kelompok data yang dapat
                    ditampilkan.
                </div>

            @else

                <div class="chart-bar-list">

                    @foreach ($kategori as $item)

                        <div class="chart-bar-item">

                            <div class="chart-bar-label">

                                <span>
                                    {{ $namaKategori[$item->jenis_kekerasan] ?? 'Lainnya' }}
                                </span>

                                <strong>
                                    {{ $item->jumlah }}
                                </strong>

                            </div>

                            <div class="chart-bar-track">

                                <div
                                    class="chart-bar-fill"
                                    style="width: {{ round($item->jumlah / $maksKategori * 100, 2) }}%">
                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        </article>

        <!-- STATUS LAPORAN -->

        <article class="dashboard-panel">

            <div class="panel-heading">

                <h2>Komposisi Status Laporan</h2>

                <span class="panel-tag">
                    Data Keseluruhan
                </span>

            </div>

            @if ($status->isEmpty())

                <div class="empty-state">
                    Belum ada kelompok data yang dapat
                    ditampilkan.
                </div>

            @else

                <div class="chart-bar-list">

                    @foreach ($status as $item)

                        <div class="chart-bar-item">

                            <div class="chart-bar-label">

                                <span>
                                    {{ $namaStatus[$item->status_laporan] ?? ucwords(str_replace('_', ' ', $item->status_laporan ?? 'Lainnya')) }}
                                </span>

                                <strong>
                                    {{ $item->jumlah }}
                                </strong>

                            </div>

                            <div class="chart-bar-track">

                                <div
                                    class="chart-bar-fill chart-bar-fill-light"
                                    style="width: {{ round($item->jumlah / $maksStatus * 100, 2) }}%">
                                </div>

                            </div>

                        </div>

                    @endforeach

                </div>

            @endif

        </article>

    </section>

    @if ($role === 'divisi_riset')
        <p class="dashboard-footnote">
            Untuk menjaga kerahasiaan, kelompok dengan
            kurang dari 5 laporan tidak ditampilkan
            pada grafik ini. Grafik tidak menampilkan
            identitas individu.
        </p>
    @endif

@endif

<!-- =====================================
     AREA AKSI DAN INFORMASI
     ===================================== -->

<section class="dashboard-lower-grid">

    <article class="dashboard-panel">

        <div class="panel-heading">

            <h2>
                @if ($role === 'admin')
                    Pengelolaan Sistem
                @elseif ($role === 'divisi_penanganan')
                    Ruang Kerja Penanganan
                @elseif ($role === 'divisi_riset')
                    Informasi Analisis
                @elseif ($role === 'psikolog')
                    Layanan Konsultasi
                @else
                    Informasi Dashboard
                @endif
            </h2>

        </div>

        @if ($role === 'admin')

            <p class="panel-description">
                Anda memiliki akses pengelolaan akun
                dan konfigurasi sistem. Modul manajemen
                akun serta data psikolog akan ditambahkan
                melalui halaman khusus.
            </p>

        @elseif ($role === 'divisi_penanganan')

            <p class="panel-description">
                Lihat laporan yang masuk ke sistem
                melalui halaman Data Pengaduan.
                Identitas dan rincian kasus hanya
                tersedia bagi petugas berwenang.
            </p>

            <a href="{{ route('dashboard.data-pengaduan') }}"
                class="dashboard-primary-button">
                Buka Data Pengaduan →
            </a>

        @elseif ($role === 'divisi_riset')

            <p class="panel-description">
                Data pada dashboard merupakan ringkasan
                agregat untuk mendukung penelitian,
                evaluasi, dan penyusunan laporan.
                Identitas pelapor dan terlapor
                tidak tersedia pada role ini.
            </p>

        @elseif ($role === 'psikolog')

            <p class="panel-description">
                Modul konsultasi dan penyimpanan
                hasil skrining DASS-21 akan
                dihubungkan dengan akun psikolog
                melalui akses terproteksi.
            </p>

        @else

            <p class="panel-description">
                Dashboard ini menyediakan ringkasan
                sesuai kewenangan Anda.
                Detail laporan individual tidak
                tersedia melalui halaman ini.
            </p>

        @endif

    </article>

    <article class="dashboard-panel privacy-panel">

        <div class="privacy-panel-icon">♙</div>

        <h2>Keamanan & Kerahasiaan Data</h2>

        <p>
            Informasi pengaduan bersifat rahasia.
            Sistem membatasi akses berdasarkan
            peran pengguna dan kewenangannya.
        </p>

        <div class="privacy-line"></div>

        <span>
            CampusCare — Ruang Aman Sivitas Akademika
        </span>

    </article>

</section>

@endsection
