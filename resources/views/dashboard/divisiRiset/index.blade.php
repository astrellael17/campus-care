@extends('dashboard.layout')

@section('title', 'Dashboard Divisi Riset - CampusCare')

@push('styles')
    @vite('resources/css/divisiRiset/divisiRiset.css')
@endpush

@section('content')

@php
    $namaRole = $namaDashboard ?? 'Divisi Riset';
    $daftarAkses = [
        [
            'nama' => 'Statistik Laporan',
            'keterangan' => 'Melihat rekapitulasi dan statistik agregat pengaduan berdasarkan periode akademik.',
            'mode' => 'Analisis',
            'route' => 'penanganan.statistik-laporan',
        ],
    ];
@endphp


<div
    class="riset-dashboard"
    id="divisiRisetDashboard"
>

    {{-- =========================================
         1. HERO DASHBOARD
         ========================================= --}}

    <section class="riset-hero">

        <div class="riset-hero-content">

            <span class="riset-eyebrow">

                DASHBOARD DIVISI RISET

            </span>

            <h1>

                Selamat datang, {{ $namaRole }}

            </h1>

            <p>
                Pantau ringkasan statistik pengaduan, pengguna, dan layanan konsultasi CampusCare untuk kebutuhan riset dan evaluasi.
            </p>

        </div>

    </section>


    {{-- =========================================
         2. INFORMASI HAK AKSES
         ========================================= --}}

    <section class="riset-role-banner">
        <span class="riset-role-icon" aria-hidden="true">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="18" rx="2"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h4"/></svg>
        </span>

        <div class="riset-role-info">

            <strong>

                Pusat Analisis CampusCare

            </strong>

            <p>
                Divisi Riset memiliki akses baca terhadap statistik agregat melalui Dashboard dan Statistik Laporan, tanpa kewenangan pengelolaan kasus, konsultasi, atau akun.
            </p>

        </div>

        <span class="riset-role-badge">
            <svg aria-hidden="true" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>

            {{ $namaRole }}

        </span>

    </section>


    {{-- =========================================
         3. FILTER TAHUN AKADEMIK GLOBAL
         ========================================= --}}

    <section class="riset-global-period" aria-label="Filter tahun akademik">
        <form
            method="GET"
            action="{{ route('dashboard.index') }}"
            class="riset-global-period-form"
            id="divisiRisetAcademicYearForm"
        >
            <label for="tahunAkademikRiset">
                Periode Data
            </label>

            <select
                name="tahun_akademik"
                id="tahunAkademikRiset"
                class="riset-period-select"
                required
            >
                <option value="all" @selected($tahunAkademik === null)>
                    Seluruh Periode
                </option>
                @foreach ($pilihanTahunAkademik as $tahunPilihan)
                    <option
                        value="{{ $tahunPilihan }}"
                        @selected($tahunAkademik === (int) $tahunPilihan)
                    >
                        {{ $tahunPilihan }}/{{ $tahunPilihan + 1 }}
                    </option>
                @endforeach
            </select>

            <noscript>
                <button type="submit" class="riset-global-period-submit">
                    Terapkan
                </button>
            </noscript>
        </form>
    </section>


    {{-- =========================================
         4. KARTU STATISTIK PENGADUAN
         ========================================= --}}

    <section
        class="riset-stats-grid"
        aria-label="Statistik pengaduan"
    >

        @foreach ($cards as $card)

            <article class="riset-stat-card">

                <div class="riset-stat-content">

                    <span>

                        {{ $card['label'] }}

                    </span>

                    <strong>

                        {{ number_format($card['value'], 0, ',', '.') }}

                    </strong>

                </div>

            </article>

        @endforeach

    </section>


    {{-- =========================================
         5. ANALISIS PENGADUAN
         ========================================= --}}

    <section class="riset-analytics-grid">

        {{-- =====================================
             A. GRAFIK JENIS PENGADUAN
             ===================================== --}}

        <article class="riset-panel">

            <div class="riset-panel-heading">

                <h2>
                    Distribusi Jenis Pengaduan
                </h2>


            </div>


            @php
                $maksKategori = max(1, (int) $kategori->max('jumlah'));
                $interval = max(1, (int) ceil($maksKategori / 3));
                $batasGrafik = $interval * 4;
                $labelSingkat = [
                    'kebijakan_mengandung_kekerasan' => 'Kebijakan',
                    'diskriminasi_intoleransi' => 'Diskriminasi',
                ];
            @endphp

            <div class="riset-chart-scroll">
                <div class="riset-vertical-chart" style="--riset-columns: {{ max(1, $kategori->count()) }}">
                    <div class="riset-chart-axis" aria-hidden="true">
                        @for ($i = 4; $i >= 0; $i--)
                            <span>{{ $i * $interval }}</span>
                        @endfor
                    </div>
                    <div class="riset-chart-content">
                        <div class="riset-chart-plot">
                            <div class="riset-chart-gridlines" aria-hidden="true">
                                @for ($i = 0; $i <= 4; $i++)
                                    <span></span>
                                @endfor
                            </div>
                            <div class="riset-vertical-bars">
                                @foreach ($kategori as $item)
                                    @php
                                        $labelKategori = $namaKategori[$item->jenis_kekerasan] ?? 'Lainnya';
                                        $tinggi = ($item->jumlah / $batasGrafik) * 100;
                                    @endphp
                                    <div class="riset-bar-column" role="img" aria-label="{{ $labelKategori }}: {{ $item->jumlah }} laporan">
                                        <div class="riset-vertical-bar" style="--riset-bar-height: {{ $tinggi }}%">
                                            <span class="riset-bar-number">{{ $item->jumlah }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="riset-chart-labels">
                            @foreach ($kategori as $item)
                                <span title="{{ $namaKategori[$item->jenis_kekerasan] ?? 'Lainnya' }}">
                                    {{ $labelSingkat[$item->jenis_kekerasan] ?? $namaKategori[$item->jenis_kekerasan] ?? 'Lainnya' }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

        </article>


        {{-- =====================================
             B. KOMPOSISI STATUS LAPORAN
             ===================================== --}}

        <article class="riset-panel">

            <div class="riset-panel-heading">

                <h2>
                    Komposisi Status Laporan
                </h2>


            </div>


            {{-- =====================================
                 PERHITUNGAN KOMPOSISI STATUS
                 ===================================== --}}

            @php

                $totalGrafik = max(
                    0,
                    (int) $statistikStatusGrafik['total']
                );

                $baruGrafik =
                    (int) $statistikStatusGrafik['baru'];

                $prosesGrafik =
                    (int) $statistikStatusGrafik['proses'];

                $selesaiGrafik =
                    (int) $statistikStatusGrafik['selesai'];


                $persenBaru = $totalGrafik > 0

                    ? ($baruGrafik / $totalGrafik) * 100

                    : 0;


                $persenProses = $totalGrafik > 0

                    ? ($prosesGrafik / $totalGrafik) * 100

                    : 0;


                $batasProses =
                    $persenBaru + $persenProses;

            @endphp


            {{-- =====================================
                 KONDISI DATA LAPORAN KOSONG
                 ===================================== --}}

            @if ($totalGrafik === 0)

                <div class="riset-empty-state">

                    Belum terdapat data laporan
                    pada periode ini.

                </div>

            @else

                {{-- =================================
                     GRAFIK DONUT
                     ================================= --}}

                <div class="riset-composition">

                    <div
                        class="riset-donut"
                        style="
                            --riset-status-baru: {{ $persenBaru }}%;
                            --riset-status-proses: {{ $batasProses }}%;
                        "
                        role="img"
                        aria-label="Komposisi status laporan: {{ $baruGrafik }} baru, {{ $prosesGrafik }} diproses, dan {{ $selesaiGrafik }} selesai"
                    >

                        <div class="riset-donut-center">

                            <strong>

                                {{ number_format(
                                    $totalGrafik,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </strong>

                            <span>

                                Total Laporan

                            </span>

                        </div>

                    </div>


                    {{-- =================================
                         LEGENDA GRAFIK
                         ================================= --}}

                    <div class="riset-legend">

                        {{-- LAPORAN BARU --}}

                        <div class="riset-legend-row">

                            <span class="riset-legend-dot baru"></span>

                            <span>
                                Baru
                            </span>

                            <strong>

                                {{ $baruGrafik }}

                            </strong>

                        </div>


                        {{-- LAPORAN DIPROSES --}}

                        <div class="riset-legend-row">

                            <span class="riset-legend-dot proses"></span>

                            <span>
                                Diproses
                            </span>

                            <strong>

                                {{ $prosesGrafik }}

                            </strong>

                        </div>


                        {{-- LAPORAN SELESAI --}}

                        <div class="riset-legend-row">

                            <span class="riset-legend-dot selesai"></span>

                            <span>
                                Selesai
                            </span>

                            <strong>

                                {{ $selesaiGrafik }}

                            </strong>

                        </div>

                    </div>

                </div>

            @endif


            <p class="riset-chart-note">

                Grafik menampilkan ringkasan status
                tanpa menampilkan identitas individu.

            </p>

        </article>

    </section>


    {{-- =========================================
         5. STATISTIK PENGGUNA DAN KONSULTASI
         ========================================= --}}

    <section class="riset-overview-grid">

        {{-- =====================================
             A. RINGKASAN PENGGUNA
             ===================================== --}}

        <article class="riset-panel">

            <div class="riset-panel-heading">

                <h2>
                    Ringkasan Pengguna
                </h2>

            </div>

            <div class="riset-summary-list">

                {{-- TOTAL SELURUH AKUN --}}

                <div class="riset-summary-item">

                    <span>
                        Total Akun
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikPengguna['total'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>


                {{-- AKUN PENGGUNA --}}

                <div class="riset-summary-item">

                    <span>
                        Akun Pengguna
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikPengguna['pengguna'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>


                {{-- AKUN PETUGAS INTERNAL --}}

                <div class="riset-summary-item">

                    <span>
                        Akun Petugas
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikPengguna['petugas'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>

            </div>

        </article>


        {{-- =====================================
             B. RINGKASAN LAYANAN KONSULTASI
             ===================================== --}}

        <article class="riset-panel">

            <div class="riset-panel-heading">

                <h2>
                    Ringkasan Layanan Konsultasi
                </h2>

            </div>

            <div class="riset-summary-list">

                {{-- TOTAL TIM KONSELING --}}

                <div class="riset-summary-item">

                    <span>
                        Total Tim Konseling
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikKonsultasi['total_tim'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>


                {{-- TIM KONSELING AKTIF --}}

                <div class="riset-summary-item">

                    <span>
                        Tim Aktif
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikKonsultasi['tim_aktif'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>


                {{-- JADWAL TERSEDIA --}}

                <div class="riset-summary-item">

                    <span>
                        Jadwal Tersedia
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikKonsultasi['jadwal_tersedia'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>


                {{-- PERMINTAAN KONSULTASI MENUNGGU --}}

                <div class="riset-summary-item">

                    <span>
                        Permintaan Menunggu
                    </span>

                    <strong>

                        {{ number_format(
                            $statistikKonsultasi['permintaan_menunggu'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                </div>

            </div>

        </article>

    </section>


    {{-- =========================================
         6. AKSES MODUL DIVISI RISET
         ========================================= --}}

    <section class="riset-panel riset-access-panel">

        <div class="riset-panel-heading">

            <h2>

                Akses Modul Divisi Riset

            </h2>

        </div>

        <p class="riset-access-description">

            Akses statistik agregat CampusCare sesuai kewenangan Divisi Riset.
            Pilih modul untuk membuka halaman terkait.

        </p>


        {{-- =====================================
             DAFTAR MODUL
             ===================================== --}}

        <div class="riset-access-list">

            @foreach ($daftarAkses as $akses)

                <div class="riset-access-row">

                    <div class="riset-access-text">

                        <strong>

                            <a
                                href="{{ route($akses['route']) }}"
                                class="riset-access-link"
                            >

                                {{ $akses['nama'] }}

                                <span aria-hidden="true">

                                    →

                                </span>

                            </a>

                        </strong>

                        <p>

                            {{ $akses['keterangan'] }}

                        </p>

                    </div>


                    {{-- JENIS KEWENANGAN MODUL --}}

                    <span class="riset-access-badge">

                        {{ $akses['mode'] }}

                    </span>

                </div>

            @endforeach

        </div>

    </section>

</div>

@endsection

@push('scripts')
<script>
    (() => {
        const initAcademicYearFilter = () => {
            const select = document.getElementById('tahunAkademikRiset');

            if (!select || select.dataset.bound === 'true') {
                return;
            }

            select.dataset.bound = 'true';

            select.addEventListener('change', () => {
                select.form?.requestSubmit();
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAcademicYearFilter, { once: true });
        } else {
            initAcademicYearFilter();
        }
    })();
</script>
@endpush
