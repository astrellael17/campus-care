@extends('dashboard.layout')

@section('title', 'Data Pengaduan')

@section('content')

@php

    // Halaman operasional khusus Divisi Penanganan.
    abort_unless(auth()->user()?->role?->name === 'divisi_penanganan', 403);

    abort_unless($bolehMenangani ?? true, 403);
    $bolehLihatDetail = $bolehLihatDetail ?? true;
    $jumlahKolom = 4 + ($bolehLihatDetail ? 1 : 0);

    // =====================================
    // 6. NILAI PENCARIAN
    // =====================================

    $search = $search ?? '';


    // =====================================
    // 8. NAMA STATUS TRACKING
    // =====================================

    $namaStatus = [

        'laporan_masuk' =>
            'Laporan Masuk',

        'pemeriksaan_awal' =>
            'Pemeriksaan Awal',

        'diterima_tim_penanganan' =>
            'Diterima Tim Penanganan',

        'wawancara_awal_pelapor' =>
            'Wawancara Awal Pelapor',

        'investigasi_lanjutan' =>
            'Investigasi & Pemeriksaan',

        'evaluasi' =>
            'Evaluasi Penanganan',

        'rekomendasi_akhir' =>
            'Rekomendasi Akhir',

        'selesai' =>
            'Selesai',

    ];

@endphp


{{-- =====================================
     HALAMAN UTAMA DATA PENGADUAN
     ===================================== --}}

<div
    class="dp-page"
    id="dataPengaduanPage"
    data-role="divisi_penanganan"
    data-read-only="false"
>


    {{-- =====================================
         1. HEADER DATA PENGADUAN
         ===================================== --}}

    <section
        class="dashboard-hero penanganan-data-hero dp-hero"
        aria-labelledby="dpPageTitle"
    >

        <div class="hero-content">

            <h1 id="dpPageTitle">

                Data Pengaduan

            </h1>

            <p>


                    Kelola laporan yang masuk ke CampusCare,
                    periksa detail pengaduan, dan pantau
                    perkembangan penanganan kasus.


            </p>

        </div>

    </section>


    {{-- =====================================
         2. INFORMASI HAK AKSES
         ===================================== --}}

    <section
        class="dashboard-role-banner dp-access-banner"
        aria-labelledby="dpAccessTitle"
    >

        <div
            class="role-banner-icon dp-access-icon"
            aria-hidden="true"
        >


                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    width="25"
                    height="25"
                >

                    <rect
                        x="5"
                        y="4"
                        width="14"
                        height="18"
                        rx="2"
                    />

                    <path d="M9 4V2h6v2"/>

                    <path d="M9 10h6M9 14h6M9 18h4"/>

                </svg>


        </div>


        <div class="role-banner-text">

            <strong id="dpAccessTitle">

                Pengelolaan Data Pengaduan

            </strong>


            <p>


                    Divisi Penanganan memiliki kewenangan
                    untuk memeriksa detail laporan,
                    mencatat hasil penanganan,
                    dan memperbarui status pengaduan.


            </p>

        </div>


        <span
            class="role-banner-badge dp-access-badge"
            data-access="management"
        >
            Akses Penanganan


        </span>

    </section>


    {{-- =====================================
         3. PANEL DAFTAR DATA PENGADUAN
         ===================================== --}}

    <section
        class="dashboard-panel dp-report-panel"
        aria-labelledby="dpReportTitle"
    >


        {{-- HEADER PANEL --}}

        <div class="panel-heading dp-panel-heading">

            <h2 id="dpReportTitle">

                Daftar Laporan

            </h2>

            <span class="panel-tag dp-report-count">

                {{ number_format(
                    $laporan->total(),
                    0,
                    ',',
                    '.'
                ) }}

                laporan

            </span>

        </div>


        {{-- =================================
             3.1. FORM PENCARIAN
             ================================= --}}

        <form
            method="GET"
            action="{{ route('dashboard.data-pengaduan') }}"
            class="report-search dp-report-search"
            role="search"
        >

            <input
                type="search"
                name="search"
                id="dpSearchInput"
                value="{{ $search }}"
                placeholder="Cari nomor laporan..."
                aria-label="Cari nomor laporan"
                maxlength="100"
                autocomplete="off"
            >

            <button
                type="submit"
                class="dp-search-button"
            >

                Cari

            </button>


            @if ($search !== '')

                <a
                    href="{{ route('dashboard.data-pengaduan') }}"
                    class="report-reset-button dp-reset-button"
                    aria-label="Reset pencarian laporan"
                >

                    Reset

                </a>

            @endif

        </form>


        {{-- =================================
             3.2. PESAN VALIDASI PENCARIAN
             ================================= --}}

        @error('search')

            <p
                class="report-search-error"
                role="alert"
            >

                {{ $message }}

            </p>

        @enderror


        {{-- =================================
             3.3. INFORMASI HASIL PENCARIAN
             ================================= --}}

        @if ($search !== '')

            <p class="dp-search-information">

                Menampilkan hasil pencarian nomor laporan:

                <strong>
                    {{ $search }}
                </strong>

            </p>

        @endif


        {{-- =================================
             3.4. TABEL DATA PENGADUAN
             ================================= --}}

        <div class="table-responsive dp-table-responsive">

            <table
                class="dashboard-table dp-report-table"
                aria-label="Daftar data pengaduan"
            >


                {{-- HEADER TABEL --}}

                <thead>

                    <tr>

                        <th scope="col">

                            Nomor Laporan

                        </th>


                            <th scope="col">

                                Kategori

                            </th>


                        <th scope="col">

                            Status

                        </th>


                        <th scope="col">

                            Tanggal

                        </th>


                        @if ($bolehLihatDetail)

                            <th scope="col">

                                Aksi

                            </th>

                        @endif

                    </tr>

                </thead>


                {{-- ISI TABEL --}}

                <tbody>

                    @forelse ($laporan as $item)

                        <tr>


                            {{-- =========================
                                 NOMOR LAPORAN
                                 ========================= --}}

                            <td class="report-number">

                                {{ $item->nomor_laporan }}

                            </td>


                            {{-- =========================
                                 KATEGORI PENGADUAN
                                 ========================= --}}

                                <td class="dp-report-category">

                                    {{ $item->label_kategori ?? 'Tidak Tersedia' }}

                                </td>


                            {{-- =========================
                                 STATUS PENGADUAN
                                 ========================= --}}

                            <td>

                                <span
                                    class="report-status dp-report-status"
                                    data-status="{{ $item->status_laporan }}"
                                >

                                    {{ $namaStatus[
                                        $item->status_laporan
                                    ] ?? 'Tidak Diketahui' }}

                                </span>

                            </td>


                            {{-- =========================
                                 TANGGAL PENGADUAN
                                 ========================= --}}

                            <td class="dp-report-date">

                                {{ $item->created_at
                                    ?->format('d/m/Y H:i')
                                    ?? '-'
                                }}

                            </td>


                            {{-- =========================
                                 TOMBOL AKSI
                                 ========================= --}}

                            @if ($bolehLihatDetail)

                                <td class="dp-report-action">

                                    <a
                                        href="{{ route(
                                            'dashboard.data-pengaduan.show',
                                            $item->id
                                        ) }}"
                                        class="report-manage-button dp-action-button"
                                        data-action="manage"
                                        aria-label="Kelola laporan {{ $item->nomor_laporan }}"
                                    >

                                        Kelola

                                        <span aria-hidden="true">

                                            →

                                        </span>

                                    </a>

                                </td>

                            @endif

                        </tr>

                    @empty


                        {{-- =========================
                             KONDISI DATA KOSONG
                             ========================= --}}

                        <tr>

                            <td
                                colspan="{{ $jumlahKolom }}"
                                class="table-empty dp-table-empty"
                            >

                                @if ($search !== '')

                                    Tidak ditemukan laporan
                                    dengan nomor tersebut.

                                @else

                                    Belum ada laporan pengaduan.

                                @endif

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- =================================
             4. PAGINATION
             ================================= --}}

        @if ($laporan->hasPages())

            <nav
                class="pagination-links dp-pagination"
                aria-label="Navigasi halaman data pengaduan"
            >


                {{-- HALAMAN SEBELUMNYA --}}

                @if ($laporan->onFirstPage())

                    <span
                        class="dp-pagination-disabled"
                        aria-disabled="true"
                    >

                        ← Sebelumnya

                    </span>

                @else

                    <a
                        href="{{ $laporan->previousPageUrl() }}"
                        rel="prev"
                        class="dp-pagination-link"
                    >

                        ← Sebelumnya

                    </a>

                @endif


                {{-- INFORMASI NOMOR HALAMAN --}}

                <span class="dp-pagination-information">

                    Halaman {{ $laporan->currentPage() }}

                    dari {{ $laporan->lastPage() }}

                </span>


                {{-- HALAMAN SELANJUTNYA --}}

                @if ($laporan->hasMorePages())

                    <a
                        href="{{ $laporan->nextPageUrl() }}"
                        rel="next"
                        class="dp-pagination-link"
                    >

                        Selanjutnya →

                    </a>

                @else

                    <span
                        class="dp-pagination-disabled"
                        aria-disabled="true"
                    >

                        Selanjutnya →

                    </span>

                @endif

            </nav>

        @endif

    </section>

</div>

@endsection
