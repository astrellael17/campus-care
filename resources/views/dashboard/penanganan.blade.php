@extends('dashboard.layout')

@section('title', 'Dashboard Divisi Penanganan')

@section('content')

@php
    // =========================================
    // 1. STATISTIK UTAMA
    // =========================================

    $totalLaporan = (int) ($cards[0]['value'] ?? 0);
    $laporanBaru = (int) ($cards[1]['value'] ?? 0);
    $dalamProses = (int) ($cards[2]['value'] ?? 0);
    $laporanSelesai = (int) ($cards[3]['value'] ?? 0);


    // =========================================
    // 2. STATUS TRACKING
    // =========================================

    $statusLabels = [
        'laporan_masuk' => 'Laporan Masuk',
        'pemeriksaan_awal' => 'Pemeriksaan Awal',
        'diterima_tim_penanganan' => 'Diterima Tim Penanganan',
        'wawancara_awal_pelapor' => 'Wawancara Awal',
        'investigasi_lanjutan' => 'Investigasi',
        'evaluasi' => 'Evaluasi',
        'rekomendasi_akhir' => 'Rekomendasi Akhir',
        'selesai' => 'Selesai',
    ];


    // =========================================
    // 3. DATA GRAFIK STATUS
    // =========================================

    $statusGrafik = $statistikStatusGrafik ?? [
        'total' => $totalLaporan,
        'baru' => $laporanBaru,
        'proses' => $dalamProses,
        'selesai' => $laporanSelesai,
    ];

    $totalGrafik = (int) ($statusGrafik['total'] ?? 0);
    $baruGrafik = (int) ($statusGrafik['baru'] ?? 0);
    $prosesGrafik = (int) ($statusGrafik['proses'] ?? 0);
    $selesaiGrafik = (int) ($statusGrafik['selesai'] ?? 0);


    // =========================================
    // 4. PERSENTASE DONUT CHART
    // =========================================

    $batasBaru = $totalGrafik > 0
        ? round($baruGrafik / $totalGrafik * 100, 2)
        : 0;

    $batasProses = $totalGrafik > 0
        ? round(
            ($baruGrafik + $prosesGrafik) / $totalGrafik * 100,
            2
        )
        : 0;


    // =========================================
    // 5. SKALA BAR CHART VERTIKAL
    // =========================================

    $maksKategori = max(
        1,
        (int) ($kategori->max('jumlah') ?? 0)
    );

    $skalaGrafik = max(
        4,
        (int) (ceil($maksKategori / 4) * 4)
    );

    $jumlahGaris = 4;
@endphp


<!-- =========================================
     1. HERO DASHBOARD DIVISI PENANGANAN
     ========================================= -->

<section class="dashboard-hero penanganan-hero penanganan-dashboard-hero">

    <div class="hero-content">

        <span class="hero-eyebrow">
            RUANG KENDALI PENANGANAN
        </span>

        <h1>
            Selamat datang, Divisi Penanganan
        </h1>

        <p>
            Pantau pengaduan yang masuk, periksa perkembangan
            kasus, dan lakukan tindak lanjut secara terarah.
        </p>

    </div>

</section>


<!-- =========================================
     2. INFORMASI HAK AKSES
     ========================================= -->

<section class="dashboard-role-banner penanganan-role-banner">

    <div class="role-banner-text">

        <strong>
            Ruang Kerja Divisi Penanganan
        </strong>

        <p>
            Anda memiliki akses untuk memeriksa pengaduan
            dan menangani perkembangan kasus sesuai kewenangan.
        </p>

    </div>

    <span class="role-banner-badge">
        Divisi Penanganan
    </span>

</section>


<!-- =========================================
     3. FILTER GLOBAL TAHUN AKADEMIK
     =========================================

     Seluruh komponen dashboard mengikuti
     satu periode yang dipilih:

     - Empat kartu statistik
     - Grafik jenis pengaduan
     - Grafik komposisi status
     - Pengaduan terbaru

     ========================================= -->

<form
    method="GET"
    action="{{ route('dashboard.index') }}"
    class="penanganan-period-form">

    <label
        for="tahunAkademik"
        style="display: inline-block; font-size: 13px; font-weight: 600; color: #00315B; margin-right: 12px; white-space: nowrap;">

        Periode Data

    </label>

    <select
        id="tahunAkademik"
        name="tahun"
        class="penanganan-period-select"
        onchange="this.form.submit()">

        @foreach ($pilihanPeriode as $nilai => $label)

            <option
                value="{{ $nilai }}"
                @selected($periode === (string) $nilai)>

                {{ $label }}

            </option>

        @endforeach

    </select>

    <noscript>
        <button type="submit">
            Terapkan
        </button>
    </noscript>

</form>


<!-- =========================================
     4. EMPAT KARTU STATISTIK
     ========================================= -->

<section class="stats-grid penanganan-dashboard-stats">

    @foreach ($cards as $card)

        <article class="stat-card">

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


<!-- =========================================
     5. DUA GRAFIK UTAMA
     ========================================= -->

<section class="penanganan-analytics-grid">

    <!-- =====================================
         A. JENIS PENGADUAN TERBANYAK
         BAR CHART VERTIKAL
         ===================================== -->

    <article class="dashboard-panel penanganan-chart-panel">

        <!-- JUDUL GRAFIK -->

        <div class="panel-heading penanganan-chart-heading">

            <h2>
                Jenis Pengaduan Terbanyak
            </h2>

        </div>


        <!-- =================================
             AREA GRAFIK BATANG VERTIKAL
             ================================= -->

        @if ($kategori->isEmpty())

            <div class="empty-state">

                Belum ada data pengaduan pada periode ini.

            </div>

        @else

            <div
                class="penanganan-vertical-chart"
                role="group"
                aria-label="Grafik batang vertikal jumlah pengaduan berdasarkan kategori">


                <!-- =================================
                     SUMBU Y
                     ================================= -->

                <div
                    class="penanganan-chart-y-axis"
                    aria-hidden="true">

                    @for ($i = $jumlahGaris; $i >= 0; $i--)

                        <span>

                            {{ (int) round($skalaGrafik * $i / $jumlahGaris) }}

                        </span>

                    @endfor

                </div>


                <!-- =================================
                     AREA BATANG DAN GRID
                     ================================= -->

                <div class="penanganan-vertical-chart-content">

                    <div class="penanganan-vertical-chart-plot">


                        <!-- GARIS PANDUAN HORIZONTAL -->

                        <div
                            class="penanganan-vertical-grid"
                            aria-hidden="true">

                            @for ($i = 0; $i <= $jumlahGaris; $i++)

                                <span></span>

                            @endfor

                        </div>


                        <!-- =================================
                             BATANG KATEGORI
                             ================================= -->

                        <div class="penanganan-vertical-bars">

                            @foreach ($kategori as $item)

                                @php

                                    $namaJenis =
                                        $namaKategori[$item->jenis_kekerasan]
                                        ?? 'Tidak Diketahui';

                                    $jumlahJenis = (int) $item->jumlah;

                                    $tinggiBatang = round(
                                        ($jumlahJenis / $skalaGrafik) * 100,
                                        2
                                    );

                                @endphp

                                <div class="penanganan-vertical-bar-column">

                                    <div
                                        class="penanganan-vertical-bar-value"
                                        aria-label="{{ $namaJenis }}: {{ $jumlahJenis }} laporan">

                                        <div
                                            class="penanganan-vertical-bar"
                                            style="--bar-height: {{ $tinggiBatang }}%;"
                                            title="{{ $namaJenis }}: {{ $jumlahJenis }} laporan">

                                            <span class="penanganan-vertical-bar-number">

                                                {{ $jumlahJenis }}

                                            </span>

                                        </div>

                                    </div>

                                </div>

                            @endforeach

                        </div>

                    </div>


                    <!-- =================================
                         LABEL SUMBU X
                         ================================= -->

                    <div class="penanganan-vertical-chart-labels">

                        @foreach ($kategori as $item)

                            <div class="penanganan-vertical-chart-category">

                                {{ $namaKategori[$item->jenis_kekerasan] ?? 'Tidak Diketahui' }}

                            </div>

                        @endforeach

                    </div>

                </div>

            </div>

        @endif

    </article>


    <!-- =====================================
         B. KOMPOSISI STATUS LAPORAN
         DONUT CHART
         ===================================== -->

    <article class="dashboard-panel penanganan-chart-panel">


        <!-- JUDUL GRAFIK -->

        <div class="panel-heading penanganan-chart-heading">

            <h2>
                Komposisi Status Laporan
            </h2>

        </div>


        <!-- =================================
             DONUT CHART
             ================================= -->

        <div class="penanganan-composition">

            <div
                class="penanganan-donut {{ $totalGrafik === 0 ? 'is-empty' : '' }}"
                role="img"
                aria-label="Total {{ $totalGrafik }} laporan, baru {{ $baruGrafik }}, diproses {{ $prosesGrafik }}, selesai {{ $selesaiGrafik }}"
                style="
                    --status-baru: {{ $batasBaru }}%;
                    --status-proses: {{ $batasProses }}%;
                ">

                <div class="penanganan-donut-center">

                    <strong>
                        {{ $totalGrafik }}
                    </strong>

                    <span>
                        Total Laporan
                    </span>

                </div>

            </div>


            <!-- =================================
                 LEGENDA STATUS
                 ================================= -->

            <div class="penanganan-legend">


                <!-- LAPORAN BARU -->

                <div class="penanganan-legend-row">

                    <span class="legend-dot baru"></span>

                    <span>
                        Baru
                    </span>

                    <strong>
                        {{ $baruGrafik }}
                    </strong>

                </div>


                <!-- LAPORAN DALAM PROSES -->

                <div class="penanganan-legend-row">

                    <span class="legend-dot proses"></span>

                    <span>
                        Diproses
                    </span>

                    <strong>
                        {{ $prosesGrafik }}
                    </strong>

                </div>


                <!-- LAPORAN SELESAI -->

                <div class="penanganan-legend-row">

                    <span class="legend-dot selesai"></span>

                    <span>
                        Selesai
                    </span>

                    <strong>
                        {{ $selesaiGrafik }}
                    </strong>

                </div>

            </div>

        </div>

    </article>

</section>


<!-- =========================================
     6. PENGADUAN TERBARU
     FULL WIDTH
     ========================================= -->

<section class="penanganan-bottom-grid">

    <article class="dashboard-panel">


        <!-- =================================
             HEADER TABEL
             ================================= -->

        <div class="panel-heading">

            <h2>
                Pengaduan Terbaru
            </h2>

            <a
                href="{{ route('dashboard.data-pengaduan') }}"
                class="penanganan-view-all">

                Lihat Semua →

            </a>

        </div>


        <!-- =================================
             TABEL PENGADUAN TERBARU
             ================================= -->

        <div class="table-responsive">

            <table class="dashboard-table">

                <thead>

                    <tr>

                        <th>Nomor Laporan</th>

                        <th>Kategori</th>

                        <th>Status</th>

                        <th>Tanggal</th>

                        <th>Aksi</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($pengaduanTerbaru as $item)

                        <tr>


                            <!-- NOMOR LAPORAN -->

                            <td class="report-number">

                                {{ $item->nomor_laporan }}

                            </td>


                            <!-- KATEGORI -->

                            <td>

                                {{ $namaKategori[$item->jenis_kekerasan] ?? 'Tidak Diketahui' }}

                            </td>


                            <!-- STATUS -->

                            <td>

                                <span class="report-status">

                                    {{
                                        $statusLabels[$item->status_laporan]
                                        ?? ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $item->status_laporan
                                                ?? 'Tidak diketahui'
                                            )
                                        )
                                    }}

                                </span>

                            </td>


                            <!-- TANGGAL -->

                            <td>

                                {{ $item->created_at?->format('d/m/Y H:i') ?? '-' }}

                            </td>


                            <!-- AKSI -->

                            <td>

                                <a
                                    href="{{ route('dashboard.data-pengaduan.show', $item->id) }}"
                                    class="report-manage-button"
                                    aria-label="Kelola laporan {{ $item->nomor_laporan }}">

                                    Kelola →

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td
                                colspan="5"
                                class="table-empty">

                                Belum ada laporan pada periode ini.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </article>

</section>

@endsection
