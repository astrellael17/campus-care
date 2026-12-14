@extends('dashboard.layout')

@section('title', 'Dashboard Administrator')

@section('content')

@php
    // Data akun dan periode berasal dari DashboardController.
    $maksRole = max(1, (int) $roleChart->max('jumlah'));
    $nilaiSumbuMaks = max(4, (int) ceil($maksRole / 4) * 4);
    $nilaiGrid = [$nilaiSumbuMaks, $nilaiSumbuMaks * 0.75,
        $nilaiSumbuMaks * 0.5, $nilaiSumbuMaks * 0.25, 0];
    $warnaRole = [
        'pengguna' => '#A9D9B0',
        'divisi_penanganan' => '#F3D98C',
        'divisi_riset' => '#D5B9E3',
        'admin' => '#78B7F5',
    ];
@endphp


<!-- ========================================================
     1. HERO DASHBOARD ADMINISTRATOR
     ======================================================== -->

<section class="dashboard-hero admin-hero admin-hero-penanganan">

    <div class="hero-content">

        <span class="hero-eyebrow">
            RUANG KENDALI ADMINISTRATOR
        </span>

        <h1>
            Selamat datang, Admin
        </h1>

        <p>
            Kelola akun pengguna, atur peran petugas,
            dan dukung operasional layanan CampusCare
            dalam satu ruang kerja.
        </p>

    </div>

</section>


<!-- ========================================================
     2. INFORMASI HAK AKSES ADMINISTRATOR
     ======================================================== -->

<section class="dashboard-role-banner admin-role-banner">

    <div class="role-banner-text">

        <strong>
            Ruang Kerja Administrator
        </strong>

        <p>
            Anda memiliki akses untuk mengelola akun pengguna
            dan konfigurasi peran sesuai kewenangan Administrator.
        </p>

    </div>

    <span class="role-banner-badge">
        Administrator
    </span>

</section>


<!-- ========================================================
     3. KARTU STATISTIK
     Data keseluruhan berasal dari controller.
     ======================================================== -->

<form method="GET" action="{{ url()->current() }}"
      class="admin-chart-filter-form admin-global-period">
    <label for="periodeAdmin">Periode Data</label>
    <select id="periodeAdmin" name="periode"
            class="admin-chart-period-select" onchange="this.form.submit()">
        @foreach ($pilihanPeriode as $nilai => $label)
            <option value="{{ $nilai }}" @selected($periode === $nilai)>
                {{ $label }}
            </option>
        @endforeach
    </select>
    <noscript><button type="submit">Terapkan</button></noscript>
</form>

<section class="stats-grid admin-stats-grid">

    @foreach ($cards as $card)

        <article class="stat-card admin-stat-card">

            <div class="stat-card-content">

                <span>
                    {{ $card['label'] }}
                </span>

                <strong>
                    {{ $card['value'] }}
                </strong>

            </div>

        </article>

    @endforeach

</section>


<!-- ========================================================
     4. AREA GRAFIK
     ======================================================== -->

<section class="admin-analytics-grid admin-analytics-grid-penanganan">


    <!-- ====================================================
         4A. DISTRIBUSI ROLE PENGGUNA
         ==================================================== -->

    <article class="dashboard-panel admin-chart-panel">

        <!-- HEADER -->

        <div class="panel-heading">

            <h2>
                Distribusi Role Pengguna
            </h2>


        </div>


        <!-- GRAFIK BATANG VERTIKAL -->

        <div class="admin-vertical-chart">

            <!-- SUMBU Y -->

            <div class="admin-chart-axis">

                @foreach ($nilaiGrid as $nilai)

                    <span>
                        {{ number_format($nilai, 0, ',', '.') }}
                    </span>

                @endforeach

            </div>


            <!-- AREA GRAFIK -->

            <div class="admin-chart-main">

                <div class="admin-chart-plot">

                    <!-- GARIS BANTU -->

                    <div class="admin-chart-gridlines">

                        @foreach ($nilaiGrid as $nilai)

                            <div class="admin-chart-gridline"></div>

                        @endforeach

                    </div>


                    <!-- BATANG GRAFIK -->

                    <div class="admin-vertical-bars">

                        @foreach ($roleChart as $item)

                            @php

                                $jumlah = (int) $item->jumlah;

                                $tinggiPersen =
                                    $nilaiSumbuMaks > 0

                                        ? round(
                                            (
                                                $jumlah
                                                / $nilaiSumbuMaks
                                            ) * 100,
                                            2
                                        )

                                        : 0;


                                $warnaBatang =
                                    $warnaRole[$item->name]
                                    ?? '#A9D9B0';


                                $labelRole =
                                    $namaRole[$item->name]
                                    ?? ucfirst(
                                        str_replace(
                                            '_',
                                            ' ',
                                            $item->name
                                        )
                                    );

                            @endphp

                            <div class="admin-vertical-bar-item">

                                <div class="admin-bar-column">

                                    <!-- JUMLAH AKUN -->

                                    <span class="admin-bar-value">
                                        {{ $jumlah }}
                                    </span>


                                    <!-- BATANG -->

                                    <div
                                        class="admin-vertical-bar"
                                        style="
                                            --admin-bar-height: {{ $tinggiPersen }}%;
                                            --admin-bar-color: {{ $warnaBatang }};
                                        "
                                        role="img"
                                        aria-label="{{ $labelRole }}: {{ $jumlah }} akun">

                                    </div>

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>


                <!-- LABEL ROLE -->

                <div class="admin-chart-labels">

                    @foreach ($roleChart as $item)

                        <div class="admin-chart-category">

                            {{ $namaRole[$item->name]
                                ?? ucfirst(
                                    str_replace(
                                        '_',
                                        ' ',
                                        $item->name
                                    )
                                ) }}

                        </div>

                    @endforeach

                </div>

            </div>

        </div>


        <p class="admin-chart-note">

            Grafik menunjukkan jumlah akun berdasarkan
            role yang terdaftar pada periode yang dipilih
            sesuai kewenangan Administrator.

        </p>

    </article>


    <!-- ====================================================
         4B. KOMPOSISI PENGGUNA
         ==================================================== -->

    <article class="dashboard-panel admin-chart-panel">

        <!-- HEADER -->

        <div class="panel-heading">

            <h2>
                Komposisi Pengguna
            </h2>


        </div>


        <!-- GRAFIK DONUT -->

        <div class="admin-composition admin-composition-penanganan">

            {{-- Nama properti CSS lama dipertahankan
                 agar desain grafik tidak berubah. --}}

            <div
                class="admin-donut{{ $totalPenggunaKomposisi === 0 ? ' is-empty' : '' }}"
                style="
                    --pelapor-percent: {{ $persenPengguna }}%;
                "
                role="img"
                aria-label="Komposisi pengguna: {{ $totalAkunPenggunaKomposisi }} pengguna dan {{ $totalPetugasKomposisi }} petugas">

                <div class="admin-donut-center">

                    <strong>
                        {{ $totalPenggunaKomposisi }}
                    </strong>

                    <span>
                        Total Akun
                    </span>

                </div>

            </div>


            <!-- LEGENDA -->

            <div class="admin-donut-legend">

                <!-- PENGGUNA -->

                <div class="admin-legend-row">

                    {{-- Class CSS lama dipertahankan. --}}

                    <span class="admin-legend-dot pelapor"></span>

                    <div class="admin-legend-detail">

                        <span>
                            Pengguna
                        </span>

                        <small>
                            {{ $persenPengguna }}%
                        </small>

                    </div>

                    <strong>
                        {{ $totalAkunPenggunaKomposisi }}
                    </strong>

                </div>


                <!-- PETUGAS -->

                <div class="admin-legend-row">

                    <span class="admin-legend-dot petugas"></span>

                    <div class="admin-legend-detail">

                        <span>
                            Petugas
                        </span>

                        <small>
                            {{ $persenPetugas }}%
                        </small>

                    </div>

                    <strong>
                        {{ $totalPetugasKomposisi }}
                    </strong>

                </div>

            </div>

        </div>


        <p class="admin-chart-note">

            Grafik menunjukkan perbandingan akun pengguna
            dan petugas yang terdaftar pada periode
            yang dipilih sesuai kewenangan Administrator.

        </p>

    </article>

</section>


<!-- ========================================================
     5. PENGGUNA TERBARU
     Mengikuti filter periode global.
     ======================================================== -->

<section class="admin-recent-section">

    <article class="dashboard-panel admin-recent-panel">

        <!-- HEADER -->

        <div class="panel-heading">

            <h2>
                Pengguna Terbaru
            </h2>

            <span class="panel-tag">
                6 Akun Terakhir
            </span>

        </div>


        <!-- TABEL -->

        <div class="table-responsive">

            <table class="dashboard-table admin-user-table">

                <thead>

                    <tr>

                        <th>
                            Nama Pengguna
                        </th>

                        <th>
                            Role
                        </th>

                        <th>
                            Tanggal Terdaftar
                        </th>

                    </tr>

                </thead>


                <tbody>

                    @forelse ($penggunaTerbaru as $user)

                        <tr>

                            <!-- NAMA PENGGUNA -->

                            <td class="admin-user-cell">

                                <span class="admin-user-avatar">

                                    {{ mb_strtoupper(
                                        mb_substr(
                                            $user->name,
                                            0,
                                            1
                                        )
                                    ) }}

                                </span>

                                <span>
                                    {{ $user->name }}
                                </span>

                            </td>


                            <!-- ROLE PENGGUNA -->

                            <td>

                                <span class="admin-user-role">

                                    {{ $namaRole[$user->role?->name]
                                        ?? 'Tidak tersedia' }}

                                </span>

                            </td>


                            <!-- TANGGAL PENDAFTARAN -->

                            <td>

                                {{ $user->created_at
                                    ? $user->created_at
                                        ->copy()
                                        ->timezone('Asia/Jakarta')
                                        ->format('d/m/Y H:i')
                                    : '-' }}

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="3"
                                class="table-empty">

                                Belum ada pengguna terdaftar.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </article>

</section>

@endsection
