@extends('dashboard.layout')

@section('title', 'Monitoring Penanganan')

@section('content')

@php

    // ==========================================
    // 1. IDENTIFIKASI HAK AKSES
    // ==========================================

    abort_unless(auth()->user()?->role?->name === 'divisi_penanganan', 403);

    $bolehMenangani = $bolehMenangani
        ?? (auth()->user()?->role?->name === 'divisi_penanganan');


    // ==========================================
    // 2. OTORISASI DETAIL PENGADUAN
    // ==========================================

    $bolehLihatDetail = $bolehLihatDetail ?? $bolehMenangani;

    $bolehLihatKategori =
        $bolehLihatKategori ?? $bolehMenangani;

    abort_unless($bolehMenangani, 403);

    $labelAksi = 'Kelola Tracking';


    // ==========================================
    // 3. DATA STATISTIK MONITORING
    // ==========================================

    $totalLaporan = $statistik['total'] ?? 0;

    $laporanBaru = $statistik['baru'] ?? 0;

    $dalamProses = $statistik['proses'] ?? 0;

    $laporanSelesai = $statistik['selesai'] ?? 0;


    // ==========================================
    // 4. DATA PENCARIAN DAN FILTER
    // ==========================================

    $search = $search ?? '';

    $filterStatus = $filterStatus ?? '';

    $filterKategori = $bolehLihatKategori
        ? ($filterKategori ?? '')
        : '';

    $filterPrioritas = $filterPrioritas ?? '';

    $batasHariPemantauan =
        $batasHariPemantauan ?? 7;

    $jumlahTahapan = count($tahapan);

    $jumlahFilterAktif = 0;

    if ($search !== '') {
        $jumlahFilterAktif++;
    }

    if ($filterStatus !== '') {
        $jumlahFilterAktif++;
    }

    if (
        $bolehLihatKategori
        && $filterKategori !== ''
    ) {
        $jumlahFilterAktif++;
    }

    if ($filterPrioritas !== '') {
        $jumlahFilterAktif++;
    }


    // ==========================================
    // 5. JUMLAH KOLOM TABEL DINAMIS
    // ==========================================

    $jumlahKolom = 5

        + ($bolehLihatKategori ? 1 : 0)

        + ($bolehLihatDetail ? 1 : 0);


    // ==========================================
    // 6. KONFIGURASI KARTU STATISTIK
    // ==========================================

    $daftarStatistik = [

        [
            'kode' => 'total',
            'label' => 'Total Laporan',
            'jumlah' => $totalLaporan,
            'deskripsi' => 'Seluruh pengaduan',
        ],

        [
            'kode' => 'baru',
            'label' => 'Laporan Baru',
            'jumlah' => $laporanBaru,
            'deskripsi' => 'Menunggu pemeriksaan',
        ],

        [
            'kode' => 'proses',
            'label' => 'Dalam Proses',
            'jumlah' => $dalamProses,
            'deskripsi' => 'Sedang ditangani',
        ],

        [
            'kode' => 'selesai',
            'label' => 'Selesai',
            'jumlah' => $laporanSelesai,
            'deskripsi' => 'Penanganan selesai',
        ],

    ];

@endphp


{{-- ==========================================
     HALAMAN MONITORING PENANGANAN
     ========================================== --}}

<div
    class="mp-page"
    id="monitoringPenangananPage"
    data-role="divisi_penanganan"
    data-read-only="{{ $bolehMenangani ? '0' : '1' }}"
    data-can-view-detail="{{ $bolehLihatDetail ? '1' : '0' }}"
>


    {{-- ==========================================
         1. HEADER MONITORING
         ========================================== --}}

    <section
        class="dashboard-hero monitoring-hero monitoring-hero-compact mp-hero"
        aria-labelledby="mpPageTitle"
    >

        <div class="hero-content">

            <h1 id="mpPageTitle">

                Monitoring Penanganan

            </h1>

            <p>

                    Pantau perkembangan laporan,
                    identifikasi laporan yang perlu ditinjau,
                    dan pastikan proses penanganan berjalan
                    secara terstruktur.

            </p>

        </div>

    </section>


    {{-- ==========================================
         2. KARTU STATISTIK MONITORING
         ========================================== --}}

    <section
        class="monitoring-stats-grid mp-stats-grid"
        aria-label="Ringkasan statistik penanganan"
    >

        @foreach ($daftarStatistik as $stat)

            <div
                class="monitoring-stat-card"
                data-stat="{{ $stat['kode'] }}"
            >

                <div class="monitoring-stat-content">

                    <span>

                        {{ $stat['label'] }}

                    </span>

                    <strong>

                        {{ number_format(
                            $stat['jumlah'],
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                    <small>

                        {{ $stat['deskripsi'] }}

                    </small>

                </div>

            </div>

        @endforeach

    </section>




    {{-- ==========================================
         4. INFORMASI PRIORITAS PEMANTAUAN
         ========================================== --}}

    <section
        class="monitoring-guidance mp-guidance"
        aria-labelledby="mpGuidanceTitle"
    >

        <div
            class="monitoring-guidance-icon"
            aria-hidden="true"
        >

            <svg
                viewBox="0 0 24 24"
                width="21"
                height="21"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            >

                <circle cx="12" cy="12" r="9"/>

                <path d="M12 11v5M12 7h.01"/>

            </svg>

        </div>


        <div class="monitoring-guidance-content">

            <strong id="mpGuidanceTitle">

                Informasi Pemantauan

            </strong>

            <p>

                Laporan yang belum selesai dan tidak mengalami
                pembaruan status selama
                {{ $batasHariPemantauan }}
                hari atau lebih akan diberi tanda

                <b>Perlu Ditinjau</b>.

                Penanda ini merupakan pengingat operasional,
                bukan penilaian tingkat keparahan kasus.

            </p>

        </div>

    </section>


    {{-- ==========================================
         5. DAFTAR MONITORING
         ========================================== --}}

    <section
        class="dashboard-panel monitoring-panel mp-panel"
        aria-labelledby="mpReportTitle"
    >


        {{-- ======================================
             5.1. JUDUL DAN AKSI PANEL
             ====================================== --}}

        <div class="monitoring-panel-header">

            <div>

                <h2 id="mpReportTitle">

                    Daftar Monitoring Laporan

                </h2>

                <p>

                    Cari, filter, dan pantau perkembangan
                    setiap laporan pengaduan.

                </p>

            </div>


            <div class="monitoring-header-actions">

                <span class="monitoring-result-badge">

                    {{ number_format(
                        $laporan->total(),
                        0,
                        ',',
                        '.'
                    ) }}

                    laporan ditemukan

                </span>


                <button
                    type="submit"
                    form="monitoringFilterForm"
                    class="monitoring-filter-button"
                >

                    Terapkan Filter

                </button>


                <a
                    href="{{ route(
                        'dashboard.monitoring-penanganan'
                    ) }}"
                    class="monitoring-reset-button"
                >

                    Reset

                </a>

            </div>

        </div>


        {{-- ======================================
             5.2. PESAN VALIDASI FILTER
             ====================================== --}}

        @if ($errors->any())

            <div
                class="mp-filter-errors"
                role="alert"
            >

                <strong>

                    Filter belum dapat diterapkan.

                </strong>

                <ul>

                    @foreach ($errors->all() as $error)

                        <li>

                            {{ $error }}

                        </li>

                    @endforeach

                </ul>

            </div>

        @endif


        {{-- ======================================
             5.3. FORM PENCARIAN DAN FILTER
             ====================================== --}}

        <form
            id="monitoringFilterForm"
            method="GET"
            action="{{ route(
                'dashboard.monitoring-penanganan'
            ) }}"
            class="monitoring-filter-form"
            role="search"
            data-filter-columns="{{ $bolehLihatKategori ? '4' : '3' }}"
        >


            {{-- NOMOR LAPORAN --}}

            <div class="monitoring-filter-group monitoring-search-group">

                <label for="monitoringSearch">

                    Cari Nomor Laporan

                </label>


                <div class="monitoring-input-wrapper">

                    <span
                        class="monitoring-search-icon"
                        aria-hidden="true"
                    >

                        <svg
                            viewBox="0 0 24 24"
                            width="17"
                            height="17"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                        >

                            <circle cx="10.5" cy="10.5" r="6.5"/>

                            <path d="m16 16 4 4"/>

                        </svg>

                    </span>


                    <input
                        type="search"
                        id="monitoringSearch"
                        name="search"
                        value="{{ $search }}"
                        maxlength="100"
                        placeholder="Contoh: CC-2026..."
                        autocomplete="off"
                    >

                </div>

            </div>


            {{-- FILTER STATUS --}}

            <div class="monitoring-filter-group">

                <label for="monitoringStatus">

                    Tahapan Penanganan

                </label>


                <select
                    id="monitoringStatus"
                    name="status"
                >

                    <option value="">

                        Semua Tahapan

                    </option>

                    @foreach ($tahapan as $kode => $data)

                        <option
                            value="{{ $kode }}"
                            @selected($filterStatus === $kode)
                        >

                            {{ $data['judul'] }}

                        </option>

                    @endforeach

                </select>

            </div>


            {{-- ==================================
                 FILTER KATEGORI
                 KHUSUS DIVISI PENANGANAN
                 ================================== --}}

            @if ($bolehLihatKategori)

                <div class="monitoring-filter-group">

                    <label for="monitoringKategori">

                        Kategori Pengaduan

                    </label>


                    <select
                        id="monitoringKategori"
                        name="kategori"
                    >

                        <option value="">

                            Semua Kategori

                        </option>

                        @foreach ($kategori as $kode => $nama)

                            <option
                                value="{{ $kode }}"
                                @selected(
                                    $filterKategori === $kode
                                )
                            >

                                {{ $nama }}

                            </option>

                        @endforeach

                    </select>

                </div>

            @endif


            {{-- FILTER KONDISI PEMANTAUAN --}}

            <div class="monitoring-filter-group">

                <label for="monitoringPrioritas">

                    Kondisi Pemantauan

                </label>


                <select
                    id="monitoringPrioritas"
                    name="prioritas"
                >

                    <option value="">

                        Semua Kondisi

                    </option>


                    <option
                        value="perlu_ditinjau"
                        @selected(
                            $filterPrioritas === 'perlu_ditinjau'
                        )
                    >

                        Perlu Ditinjau

                    </option>


                    <option
                        value="normal"
                        @selected(
                            $filterPrioritas === 'normal'
                        )
                    >

                        Dalam Pemantauan

                    </option>


                    <option
                        value="selesai"
                        @selected(
                            $filterPrioritas === 'selesai'
                        )
                    >

                        Selesai

                    </option>

                </select>

            </div>

        </form>


        {{-- ======================================
             5.4. INFORMASI FILTER AKTIF
             ====================================== --}}

        @if ($jumlahFilterAktif > 0)

            <div class="monitoring-active-filters">

                <span>

                    {{ $jumlahFilterAktif }}

                    filter aktif

                </span>


                <a href="{{ route(
                    'dashboard.monitoring-penanganan'
                ) }}">

                    Hapus Semua Filter

                </a>

            </div>

        @endif


        {{-- ======================================
             5.5. TABEL MONITORING
             ====================================== --}}

        <div class="table-responsive monitoring-table-wrapper">

            <table
                class="dashboard-table monitoring-table"
                aria-label="Daftar monitoring laporan pengaduan"
            >


                {{-- HEADER TABEL --}}

                <thead>

                    <tr>

                        <th scope="col">

                            Nomor Laporan

                        </th>


                        @if ($bolehLihatKategori)

                            <th scope="col">

                                Kategori

                            </th>

                        @endif


                        <th scope="col">

                            Tahapan Saat Ini

                        </th>


                        <th scope="col">

                            Progres Tahapan

                        </th>


                        <th scope="col">

                            Pembaruan Terakhir

                        </th>


                        <th scope="col">

                            Kondisi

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

                        @php

                            $statusLaporan =
                                $item->status_laporan;

                            $statusSelesai =
                                $statusLaporan === 'selesai';

                            $perluDitinjau =
                                (bool) $item->perlu_ditinjau;

                            $statusTidakDikenal =
                                $item->urutan_status === null;

                            $persentase = max(
                                0,
                                min(
                                    100,
                                    (int) (
                                        $item->persentase_tahap
                                        ?? 0
                                    )
                                )
                            );

                            $labelTahap =
                                !$statusTidakDikenal

                                    ? 'Tahap '
                                        . ($item->urutan_status + 1)
                                        . ' dari '
                                        . $jumlahTahapan

                                    : 'Tahapan tidak dikenali';

                            $waktuPembaruan =
                                $item->waktu_pembaruan
                                    ?->copy()
                                    ->timezone('Asia/Jakarta');

                            $tanggalDilaporkan =
                                $item->created_at
                                    ?->copy()
                                    ->timezone('Asia/Jakarta');

                        @endphp


                        <tr data-status="{{ $statusLaporan }}">


                            {{-- =========================
                                 NOMOR LAPORAN
                                 ========================= --}}

                            <td>

                                <strong class="report-number">

                                    {{ $item->nomor_laporan }}

                                </strong>


                                <span class="monitoring-report-date">

                                    Dilaporkan:

                                    {{ $tanggalDilaporkan
                                        ?->format('d/m/Y')
                                        ?? '-'
                                    }}

                                </span>

                            </td>


                            {{-- =========================
                                 KATEGORI
                                 ========================= --}}

                            @if ($bolehLihatKategori)

                                <td>

                                    <span class="monitoring-category">

                                        {{ $item->label_kategori }}

                                    </span>

                                </td>

                            @endif


                            {{-- =========================
                                 TAHAPAN SAAT INI
                                 ========================= --}}

                            <td>

                                <span
                                    class="monitoring-current-stage"
                                    data-stage="{{ $statusLaporan }}"
                                >

                                    {{ $item->label_status }}

                                </span>

                            </td>


                            {{-- =========================
                                 PROGRES TAHAPAN
                                 ========================= --}}

                            <td>

                                @if ($statusTidakDikenal)

                                    <span class="monitoring-progress-unknown">

                                        Belum tersedia

                                    </span>

                                @else

                                    <div class="monitoring-progress">

                                        <div class="monitoring-progress-info">

                                            <span>

                                                {{ $labelTahap }}

                                            </span>


                                            <strong>

                                                {{ $persentase }}%

                                            </strong>

                                        </div>


                                        <progress
                                            class="monitoring-progress-track monitoring-native-progress {{ $statusSelesai ? 'is-complete' : '' }}"
                                            value="{{ $persentase }}"
                                            max="100"
                                            aria-label="Posisi tahapan penanganan laporan {{ $item->nomor_laporan }}"
                                            aria-valuetext="{{ $labelTahap }}, {{ $persentase }} persen"
                                        >

                                            {{ $persentase }}%

                                        </progress>

                                    </div>

                                @endif

                            </td>


                            {{-- =========================
                                 PEMBARUAN TERAKHIR
                                 ========================= --}}

                            <td>

                                <div class="monitoring-update-date">

                                    <strong>

                                        {{ $waktuPembaruan
                                            ?->format('d/m/Y')
                                            ?? '-'
                                        }}

                                    </strong>


                                    <span>

                                        @if ($waktuPembaruan)

                                            {{ $waktuPembaruan
                                                ->format('H:i')
                                            }}

                                            WIB

                                        @else

                                            -

                                        @endif


                                        @if (
                                            !$statusSelesai
                                            && $waktuPembaruan
                                        )

                                            ·

                                            @if (
                                                $item->hari_tanpa_pembaruan === 0
                                            )

                                                Kurang dari 1 hari

                                            @else

                                                {{ $item->hari_tanpa_pembaruan }}

                                                hari lalu

                                            @endif

                                        @endif

                                    </span>

                                </div>

                            </td>


                            {{-- =========================
                                 KONDISI PEMANTAUAN
                                 ========================= --}}

                            <td>

                                @if ($statusSelesai)

                                    <span
                                        class="monitoring-condition monitoring-condition-done"
                                        data-condition="selesai"
                                    >

                                        <span aria-hidden="true">✓</span>

                                        Selesai

                                    </span>


                                @elseif ($statusTidakDikenal)

                                    <span
                                        class="monitoring-condition monitoring-condition-warning"
                                        data-condition="perlu_verifikasi"
                                    >

                                        <span aria-hidden="true">!</span>

                                        Perlu Verifikasi

                                    </span>


                                @elseif ($perluDitinjau)

                                    <span
                                        class="monitoring-condition monitoring-condition-warning"
                                        data-condition="perlu_ditinjau"
                                    >

                                        <span aria-hidden="true">!</span>

                                        Perlu Ditinjau

                                    </span>


                                @else

                                    <span
                                        class="monitoring-condition monitoring-condition-normal"
                                        data-condition="normal"
                                    >

                                        <span aria-hidden="true">◷</span>

                                        Dalam Pemantauan

                                    </span>

                                @endif

                            </td>


                            {{-- =========================
                                 TOMBOL AKSI BERDASARKAN ROLE
                                 ========================= --}}

                            @if ($bolehLihatDetail)

                                <td class="mp-action-cell">

                                    <a
                                        href="{{ route(
                                            'dashboard.data-pengaduan.show',
                                            $item->id
                                        ) }}"
                                        class="monitoring-manage-button mp-action-button"
                                        data-action="manage"
                                        aria-label="{{ $labelAksi }} laporan {{ $item->nomor_laporan }}"
                                    >

                                        {{ $labelAksi }}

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

                            <td colspan="{{ $jumlahKolom }}">

                                <div class="monitoring-empty-state">

                                    <div
                                        class="monitoring-empty-icon"
                                        aria-hidden="true"
                                    >

                                        <svg
                                            viewBox="0 0 24 24"
                                            width="28"
                                            height="28"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.7"
                                            stroke-linecap="round"
                                        >

                                            <circle
                                                cx="10.5"
                                                cy="10.5"
                                                r="6.5"
                                            />

                                            <path d="m16 16 4 4"/>

                                        </svg>

                                    </div>


                                    <strong>

                                        @if ($jumlahFilterAktif > 0)

                                            Tidak Ada Laporan Ditemukan

                                        @else

                                            Belum Ada Laporan

                                        @endif

                                    </strong>


                                    <p>

                                        @if ($jumlahFilterAktif > 0)

                                            Belum ada laporan yang sesuai
                                            dengan pencarian atau filter
                                            yang dipilih.

                                        @else

                                            Laporan pengaduan yang masuk
                                            akan ditampilkan pada halaman ini.

                                        @endif

                                    </p>


                                    @if ($jumlahFilterAktif > 0)

                                        <a
                                            href="{{ route(
                                                'dashboard.monitoring-penanganan'
                                            ) }}"
                                            class="monitoring-empty-reset"
                                        >

                                            Tampilkan Semua Laporan

                                        </a>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>


        {{-- ======================================
             5.6. KETERANGAN PROGRES TAHAPAN
             ====================================== --}}

        @if ($laporan->count() > 0)

            <p class="mp-progress-note">

                Persentase progres menunjukkan posisi laporan
                dalam tahapan Tracking, bukan persentase
                penyelesaian pekerjaan investigasi.

            </p>

        @endif


        {{-- ======================================
             5.7. PAGINATION
             ====================================== --}}

        @if ($laporan->hasPages())

            <div class="monitoring-pagination">

                <div
                    class="monitoring-pagination-links mp-pagination-navigation"
                    aria-label="Navigasi halaman laporan"
                >

                    {{-- Tombol halaman sebelumnya --}}
                    @if ($laporan->onFirstPage())

                        <span
                            class="mp-pagination-control is-disabled"
                            aria-disabled="true"
                        >
                            <span aria-hidden="true">←</span>
                            <span>Sebelumnya</span>
                        </span>

                    @else

                        <a
                            href="{{ $laporan->previousPageUrl() }}"
                            rel="prev"
                            class="mp-pagination-control"
                            aria-label="Ke halaman sebelumnya"
                        >
                            <span aria-hidden="true">←</span>
                            <span>Sebelumnya</span>
                        </a>

                    @endif


                    {{-- Posisi halaman saat ini --}}
                    <span
                        class="mp-pagination-current"
                        aria-current="page"
                    >
                        Halaman
                        <strong>{{ $laporan->currentPage() }}</strong>
                        dari
                        <strong>{{ $laporan->lastPage() }}</strong>
                    </span>


                    {{-- Tombol halaman selanjutnya --}}
                    @if ($laporan->hasMorePages())

                        <a
                            href="{{ $laporan->nextPageUrl() }}"
                            rel="next"
                            class="mp-pagination-control"
                            aria-label="Ke halaman selanjutnya"
                        >
                            <span>Selanjutnya</span>
                            <span aria-hidden="true">→</span>
                        </a>

                    @else

                        <span
                            class="mp-pagination-control is-disabled"
                            aria-disabled="true"
                        >
                            <span>Selanjutnya</span>
                            <span aria-hidden="true">→</span>
                        </span>

                    @endif

                </div>

            </div>


        @elseif ($laporan->total() > 0)

            <div class="monitoring-pagination">

                <div class="monitoring-pagination-info">

                    Menampilkan

                    <strong>

                        {{ $laporan->count() }}

                    </strong>

                    dari

                    <strong>

                        {{ number_format(
                            $laporan->total(),
                            0,
                            ',',
                            '.'
                        ) }}

                    </strong>

                    laporan.

                </div>

            </div>

        @endif

    </section>

</div>

@endsection
