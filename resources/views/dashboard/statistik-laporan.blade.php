@extends('dashboard.layout')

@section('title', 'Statistik Laporan')

@push('styles')
    @vite('resources/css/statistik-laporan.css')
@endpush

@push('scripts')
    @vite('resources/js/statistik-laporan.js')
@endpush

@section('content')

@php
    // =====================================================
    // 1. KONFIGURASI AKSES
    // =====================================================

    $roleAktif = auth()->user()?->role?->name;
    abort_unless(auth()->user()?->is_active && in_array($roleAktif, ['divisi_penanganan', 'divisi_riset'], true), 403);
    $isDivisiRiset = $roleAktif === 'divisi_riset';

    $bolehLihatDemografi = $bolehLihatDemografi ?? false;
    $kolomSanksiTersedia = $kolomSanksiTersedia ?? false;

    // =====================================================
    // 2. HELPER FORMAT
    // =====================================================

    $formatJumlah = static function ($jumlah) {
        return $jumlah === null
            ? '—'
            : number_format((int) $jumlah, 0, ',', '.');
    };

    $formatPersen = static function ($jumlah, $total) {
        if ($total <= 0) {
            return '0%';
        }

        return rtrim(
            rtrim(
                number_format(($jumlah / $total) * 100, 1, ',', '.'),
                '0'
            ),
            ','
        ) . '%';
    };

    $hitungLebar = static function ($jumlah, $maksimum) {
        return max(
            0,
            min(
                100,
                round(
                    ($jumlah / max(1, $maksimum)) * 100,
                    2
                )
            )
        );
    };

    $normalisasiLabel = static function ($label) {
        $label = mb_strtolower(trim((string) $label));
        $label = str_replace(['_', '-'], ' ', $label);

        return preg_replace('/\s+/', ' ', $label);
    };

    // =====================================================
    // 3. WARNA JENIS PENGADUAN
    // =====================================================

    $warnaKategori = static function ($label) use ($normalisasiLabel) {
        return match ($normalisasiLabel($label)) {
            'permasalahan kesehatan mental',
            'kesehatan mental' => 'mental-health',

            'kekerasan fisik' => 'physical',

            'perundungan' => 'bullying',

            'diskriminasi intoleransi',
            'diskriminasi dan intoleransi' => 'discrimination',

            'kebijakan mengandung kekerasan',
            'kebijakan yang mengandung kekerasan' => 'policy',

            'kekerasan seksual' => 'sexual',

            'kekerasan psikis',
            'kekerasan psikologis' => 'psychological',

            default => 'other',
        };
    };

    $warnaGender = static function ($label) use ($normalisasiLabel) {
        return match ($normalisasiLabel($label)) {
            'perempuan', 'wanita' => 'female',
            'laki laki', 'pria' => 'male',
            default => 'other',
        };
    };

    $warnaCivitas = static function ($label) use ($normalisasiLabel) {
        return match ($normalisasiLabel($label)) {
            'mahasiswa' => 'student',
            'dosen' => 'lecturer',
            'tenaga kependidikan', 'tendik' => 'staff',
            default => 'other',
        };
    };

    // =====================================================
    // 4. EMPAT KPI UTAMA
    // =====================================================

    $daftarKpi = [
        [
            'label' => 'Total Laporan',
            'nilai' => $formatJumlah($totalLaporan),
            'deskripsi' => $seluruhPeriode ? 'Seluruh periode laporan' : 'Tahun akademik ' . $labelPeriode,
        ],
        [
            'label' => 'Laporan Selesai',
            'nilai' => $persenSelesai === null
                ? '—'
                : $persenSelesai . '%',
            'deskripsi' => $kolomStatus
                ? $formatJumlah($laporanSelesai) . ' laporan selesai'
                : 'Status laporan belum tersedia',
        ],
    ];

    if ($bolehLihatDemografi) {
        $daftarKpi[] = [
            'label' => 'Data Pelapor',
            'nilai' => $kolomGenderPelapor || $kolomStatusPelapor
                ? $formatJumlah($totalDataPelapor)
                : '—',
            'deskripsi' => 'Catatan pengaduan dengan data pelapor',
        ];

        $daftarKpi[] = [
            'label' => 'Data Terlapor',
            'nilai' => $kolomGenderTerlapor || $kolomStatusTerlapor
                ? $formatJumlah($totalDataTerlapor)
                : '—',
            'deskripsi' => 'Catatan pengaduan dengan data terlapor',
        ];
    } else {
        $daftarKpi[] = [
            'label' => 'Laporan Baru',
            'nilai' => $kolomStatus
                ? $formatJumlah($laporanBaru)
                : '—',
            'deskripsi' => 'Laporan yang menunggu pemeriksaan',
        ];

        $daftarKpi[] = [
            'label' => 'Dalam Proses',
            'nilai' => $kolomStatus
                ? $formatJumlah($laporanDalamProses ?? max(
                    0,
                    $totalLaporan - $laporanBaru - $laporanSelesai
                ))
                : '—',
            'deskripsi' => 'Laporan dalam proses penanganan',
        ];
    }

    // =====================================================
    // 5. STATISTIK DEMOGRAFI
    // =====================================================

    $daftarDemografi = [];

    if ($bolehLihatDemografi) {
        $daftarDemografi = [
            [
                'judul' => 'Statistik Pelapor',
                'jenis' => 'pelapor',
                'deskripsi' =>
                    'Rekapitulasi karakteristik pelapor berdasarkan formulir pengaduan.',
                'gender' => $genderPelapor,
                'status' => $statusPelapor,
                'total_gender' => $totalGenderPelapor,
                'total_status' => $totalStatusPelapor,
                'catatan' =>
                    'Dihitung berdasarkan catatan pengaduan yang memiliki data pelapor, bukan jumlah individu unik.',
            ],
            [
                'judul' => 'Statistik Terlapor',
                'jenis' => 'terlapor',
                'deskripsi' =>
                    'Rekapitulasi karakteristik pihak yang dilaporkan.',
                'gender' => $genderTerlapor,
                'status' => $statusTerlapor,
                'total_gender' => $totalGenderTerlapor,
                'total_status' => $totalStatusTerlapor,
                'catatan' =>
                    'Statistik terlapor berdasarkan informasi dalam laporan dan tidak menunjukkan bahwa pihak terlapor telah terbukti bersalah.',
            ],
        ];
    }

    // =====================================================
    // 6. KONFIGURASI REKOMENDASI SANKSI
    // =====================================================

    $daftarTingkat = [
        'ringan' => 'Sanksi Ringan',
        'sedang' => 'Sanksi Sedang',
        'berat' => 'Sanksi Berat',
    ];

    $statistikSanksiCivitas = $statistikSanksiCivitas ?? [];
    $trenRekomendasiSanksi = $trenRekomendasiSanksi ?? [];
    $kpiRekomendasiSanksi = $kpiRekomendasiSanksi ?? [];

    $daftarCivitas = [
        'mahasiswa' => [
            'label' => 'Mahasiswa',
            'judul_tren' => 'Tren Rekomendasi Sanksi Mahasiswa',
            'judul_statistik' =>
                'Statistik Rekomendasi Sanksi Mahasiswa',
            'deskripsi' =>
                'Distribusi rekomendasi sanksi bagi mahasiswa yang menjadi pihak terlapor.',
        ],
        'dosen_tendik' => [
            'label' => 'Dosen dan Tendik',
            'judul_tren' =>
                'Tren Rekomendasi Sanksi Dosen dan Tendik',
            'judul_statistik' =>
                'Statistik Rekomendasi Sanksi Dosen dan Tendik',
            'deskripsi' =>
                'Distribusi rekomendasi sanksi bagi dosen dan tenaga kependidikan yang menjadi pihak terlapor.',
        ],
    ];

    // =====================================================
    // 7. CAKUPAN DATA REKOMENDASI
    // =====================================================

    $jumlahTanpaSanksiCivitas = collect(
        $statistikSanksiCivitas
    )->sum('tanpa_sanksi');

    $jumlahTidakDitindaklanjutiCivitas = collect(
        $statistikSanksiCivitas
    )->sum('tidak_dapat_ditindaklanjuti');

    $jumlahBelumLengkapCivitas = collect(
        $statistikSanksiCivitas
    )->sum('belum_lengkap');

    $tanpaSanksiDiLuarCivitas = max(
        0,
        ($totalTanpaSanksi ?? 0) - $jumlahTanpaSanksiCivitas
    );

    $tidakDitindaklanjutiDiLuarCivitas = max(
        0,
        ($totalTidakDapatDitindaklanjuti ?? 0)
            - $jumlahTidakDitindaklanjutiCivitas
    );

    $belumLengkapDiLuarCivitas = max(
        0,
        ($totalRekomendasiBelumLengkap ?? 0)
            - $jumlahBelumLengkapCivitas
    );

    // =====================================================
    // 8. KONFIGURASI SVG GRAFIK GARIS
    // =====================================================

    // Periode tunggal mempertahankan ukuran asli.
    // Seluruh periode menambah lebar grafik sesuai jumlah bulan.
    $jumlahBulanGrafik = count($laporanBulanan);

    $grafikLebar = $seluruhPeriode
        ? max(660, 61 + $jumlahBulanGrafik * 62)
        : 660;
    $grafikTinggi = 220;

    $grafikKiri = 43;
    $grafikKanan = 18;
    $grafikAtas = 18;
    $grafikBawah = 38;

    $grafikAreaLebar =
        $grafikLebar - $grafikKiri - $grafikKanan;

    $grafikAreaTinggi =
        $grafikTinggi - $grafikAtas - $grafikBawah;

@endphp

<div
    class="sl-main"
    id="statistikLaporanPage"
    data-role="{{ $isDivisiRiset ? 'divisi_riset' : 'divisi_penanganan' }}"
>

    {{-- =================================================
         1. BANNER STATISTIK LAPORAN
         ================================================= --}}

    <section class="sl-hero" aria-labelledby="slPageTitle">
        <h1 id="slPageTitle">Statistik Laporan</h1>

        <p>
            Pantau perkembangan laporan, distribusi pengaduan,
            karakteristik pelapor dan terlapor, serta rekomendasi
            hasil penanganan yang tercatat dalam sistem CampusCare.
        </p>
    </section>

    {{-- =================================================
         2. FILTER TAHUN AKADEMIK
         ================================================= --}}

    <section class="sl-period" aria-labelledby="slPeriodTitle">
        <div class="sl-period-heading">
            <h2 id="slPeriodTitle">
                Ringkasan Statistik Pengaduan
            </h2>

            <p>
                @if ($seluruhPeriode)
                    Seluruh periode laporan
                @else
                    Tahun akademik {{ $labelPeriode }}, September – Agustus
                @endif
            </p>
        </div>

        <form
            method="GET"
            action="{{ route('penanganan.statistik-laporan') }}"
            id="slPeriodForm"
            class="sl-period-form"
        >
            <label for="tahun">Periode data</label>

            <select
                id="tahun"
                name="tahun"
                data-sl-period
                required
            >
                <option value="semua" @selected($seluruhPeriode)>
                    Seluruh Periode
                </option>

                @foreach ($pilihanTahun as $pilihan)
                    <option
                        value="{{ $pilihan }}"
                        @selected(!$seluruhPeriode && $tahun === $pilihan)
                    >
                        {{ $pilihan }}/{{ $pilihan + 1 }}
                    </option>
                @endforeach
            </select>

            <noscript>
                <button
                    type="submit"
                    class="sl-filter-button"
                >
                    Terapkan
                </button>
            </noscript>
        </form>
    </section>

    {{-- =================================================
         3. EMPAT KPI UTAMA
         ================================================= --}}

    <section
        class="sl-kpi-grid"
        aria-label="Ringkasan data pengaduan"
    >
        @foreach ($daftarKpi as $kpi)
            <article class="sl-kpi">
                <span class="sl-kpi-label">
                    {{ $kpi['label'] }}
                </span>

                <strong class="sl-kpi-value">
                    {{ $kpi['nilai'] }}
                </strong>

                <small class="sl-kpi-description">
                    {{ $kpi['deskripsi'] }}
                </small>
            </article>
        @endforeach
    </section>

    {{-- =================================================
         4. STATISTIK TAHUNAN DAN JENIS PENGADUAN
         ================================================= --}}

    <section class="sl-grid-two sl-overview-grid">

        {{-- LAPORAN PER TAHUN AKADEMIK --}}

        <article
            class="sl-card sl-annual-card"
            aria-labelledby="slAnnualTitle"
        >
            <div class="sl-card-heading">
                <h2 id="slAnnualTitle">
                    Laporan per Tahun Akademik
                </h2>

                <p>
                    Perbandingan jumlah laporan
                    pada periode akademik.
                </p>
            </div>

            <div class="sl-bar-list">
                @forelse ($laporanTahunan as $item)
                    <div class="sl-bar-item">
                        <div class="sl-bar-label">
                            <span>{{ $item['label'] }}</span>

                            <strong>
                                {{ $formatJumlah($item['jumlah']) }}
                            </strong>
                        </div>

                        <div class="sl-track" aria-hidden="true">
                            <div
                                class="sl-fill sl-annual-fill"
                                data-selected="{{ ($seluruhPeriode || $item['label'] === $labelPeriode) ? 'true' : 'false' }}"
                                data-sl-width="{{ $hitungLebar(
                                    $item['jumlah'],
                                    $maksimumTahunan
                                ) }}"
                            ></div>
                        </div>
                    </div>
                @empty
                    <div class="sl-empty">
                        Belum ada data laporan tahunan.
                    </div>
                @endforelse
            </div>
        </article>

        {{-- JENIS PENGADUAN --}}

        <article
            class="sl-card sl-category-card"
            aria-labelledby="slCategoryTitle"
        >
            <div class="sl-card-heading">
                <h2 id="slCategoryTitle">
                    Jenis Pengaduan
                </h2>

                <p>
                    Distribusi berdasarkan kategori laporan.
                </p>
            </div>

            @if ($statistikKategoriDisembunyikan ?? false)
                <div class="sl-empty">
                    Data kategori tidak tersedia
                    sesuai kebijakan akses.
                </div>
            @else
                <div class="sl-bar-list sl-category-list">
                    @forelse ($jenisPengaduan as $jenis => $jumlah)
                        <div
                            class="sl-bar-item"
                            data-category="{{ $warnaKategori($jenis) }}"
                        >
                            <div class="sl-bar-label">
                                <span>{{ $jenis }}</span>

                                <strong>
                                    {{ $formatJumlah($jumlah) }}
                                </strong>
                            </div>

                            <div class="sl-track" aria-hidden="true">
                                <div
                                    class="sl-fill sl-category-fill"
                                    data-sl-width="{{ $hitungLebar(
                                        $jumlah,
                                        $maksimumKategori
                                    ) }}"
                                ></div>
                            </div>
                        </div>
                    @empty
                        <div class="sl-empty">
                            Belum ada data kategori pengaduan
                            pada periode yang dipilih.
                        </div>
                    @endforelse
                </div>
            @endif
        </article>

    </section>

    {{-- =================================================
         5. LAPORAN PER BULAN
         ================================================= --}}

    <section
        class="sl-card sl-month-section"
        aria-labelledby="slMonthlyTitle"
    >
        <div class="sl-card-heading">
            <h2 id="slMonthlyTitle">
                Laporan per Bulan
            </h2>

            <p>
                {{ $labelRentangBulanan }}
            </p>
        </div>

        <div class="sl-month-scroll" @if ($seluruhPeriode) style="overflow-x: auto; min-width: 0; max-width: 100%;" @endif>
            <div
                class="sl-month-chart"
                @if ($seluruhPeriode)
                    style="display: grid; grid-template-columns: repeat({{ count($laporanBulanan) }}, minmax(64px, 1fr)); min-width: {{ count($laporanBulanan) * 76 }}px;"
                @endif
            >
                @foreach ($laporanBulanan as $item)
                    @php
                        $nomorBulan = $item['nomor_bulan'];
                    @endphp

                    <div
                        class="sl-month-column"
                        data-month="{{ $nomorBulan }}"
                    >
                        <div class="sl-month-plot">
                            <span class="sl-month-count">
                                {{ $formatJumlah($item['jumlah']) }}
                            </span>

                            <div
                                class="sl-month-bar"
                                data-sl-height="{{ $hitungLebar(
                                    $item['jumlah'],
                                    $maksimumBulanan
                                ) }}"
                                aria-hidden="true"
                            ></div>
                        </div>

                        <span class="sl-month-name">
                            {{ $item['label'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- =================================================
         6. STATISTIK PELAPOR DAN TERLAPOR
         ================================================= --}}

    @if ($bolehLihatDemografi)
        <section
            class="sl-grid-two sl-demographic-grid"
            aria-label="Statistik pelapor dan terlapor"
        >
            @foreach ($daftarDemografi as $demografi)
                <article
                    class="sl-card sl-demographic-card"
                    data-person="{{ $demografi['jenis'] }}"
                >
                    <div class="sl-card-heading">
                        <h2>{{ $demografi['judul'] }}</h2>
                        <p>{{ $demografi['deskripsi'] }}</p>
                    </div>

                    {{-- STATISTIK JENIS KELAMIN --}}

                    <div class="sl-demographic-section">
                        <h3 class="sl-demographic-heading">
                            Berdasarkan jenis kelamin
                            ({{ $formatJumlah(
                                $demografi['total_gender']
                            ) }})
                        </h3>

                        @if ($demografi['total_gender'] > 0)
                            <div
                                class="sl-gender-bar"
                                aria-hidden="true"
                            >
                                @foreach (
                                    $demografi['gender']
                                    as $label => $jumlah
                                )
                                    <div
                                        class="sl-gender-segment"
                                        data-gender="{{ $warnaGender($label) }}"
                                        data-sl-width="{{ $hitungLebar(
                                            $jumlah,
                                            $demografi['total_gender']
                                        ) }}"
                                        title="{{ $label }}: {{ $formatJumlah($jumlah) }}"
                                    ></div>
                                @endforeach
                            </div>

                            <div class="sl-gender-legend">
                                @foreach (
                                    $demografi['gender']
                                    as $label => $jumlah
                                )
                                    <div
                                        class="sl-legend-item"
                                        data-gender="{{ $warnaGender($label) }}"
                                    >
                                        <span
                                            class="sl-legend-dot"
                                            aria-hidden="true"
                                        ></span>

                                        <span>
                                            {{ $label }}
                                            {{ $formatPersen(
                                                $jumlah,
                                                $demografi['total_gender']
                                            ) }}
                                            ({{ $formatJumlah($jumlah) }})
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="sl-demographic-empty">
                                Belum ada data jenis kelamin
                                {{ $demografi['jenis'] }}
                                pada periode ini.
                            </div>
                        @endif
                    </div>

                    {{-- STATISTIK STATUS CIVITAS --}}

                    <div class="sl-demographic-section">
                        <h3 class="sl-demographic-heading">
                            Berdasarkan status civitas
                        </h3>

                        @if ($demografi['total_status'] > 0)
                            <div class="sl-demographic-list">
                                @foreach (
                                    $demografi['status']
                                    as $label => $jumlah
                                )
                                    <div
                                        class="sl-demographic-row"
                                        data-civitas-status="{{ $warnaCivitas($label) }}"
                                    >
                                        <div class="sl-demographic-label">
                                            <span>{{ $label }}</span>

                                            <div class="sl-demographic-number">
                                                <small>
                                                    {{ $formatPersen(
                                                        $jumlah,
                                                        $demografi['total_status']
                                                    ) }}
                                                </small>

                                                <strong>
                                                    {{ $formatJumlah($jumlah) }}
                                                </strong>
                                            </div>
                                        </div>

                                        <div
                                            class="sl-demographic-track"
                                            aria-hidden="true"
                                        >
                                            <div
                                                class="sl-demographic-fill"
                                                data-sl-width="{{ $hitungLebar(
                                                    $jumlah,
                                                    $demografi['total_status']
                                                ) }}"
                                            ></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="sl-demographic-empty">
                                Belum ada data status civitas
                                {{ $demografi['jenis'] }}
                                pada periode ini.
                            </div>
                        @endif
                    </div>

                    <p class="sl-data-note">
                        {{ $demografi['catatan'] }}
                    </p>
                </article>
            @endforeach
        </section>
    @endif

    {{-- =================================================
         DISTRIBUSI PENGADUAN BERDASARKAN UNIT AKADEMIK
         ================================================= --}}

    @if ($bolehLihatDemografi)
        @php
            $unitAkademik = $distribusiUnitAkademik ?? [];
            $kelompokUnit = [
                'mahasiswa' => [
                    'judul' => 'Pengaduan Mahasiswa',
                    'tabs' => ['fakultas' => 'Fakultas', 'prodi' => 'Program Studi'],
                ],
                'pegawai' => [
                    'judul' => 'Pengaduan Dosen dan Tenaga Kependidikan',
                    'tabs' => ['biro' => 'Biro/Unit Kerja', 'dosen' => 'Dosen'],
                ],
            ];
        @endphp

        <section class="sl-unit-section" aria-labelledby="slUnitTitle" data-sl-unit-section>
            <div class="sl-unit-heading">
                <span class="sl-unit-icon" aria-hidden="true">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.8" stroke-linecap="round"
                         stroke-linejoin="round">
                        <path d="M3 3v18h18M8 17v-5m5 5V8m5 9V4" />
                    </svg>
                </span>
                <div class="sl-unit-heading-copy">
                    <h2 id="slUnitTitle">Distribusi Pengaduan Berdasarkan Unit Akademik</h2>
                    <p>Persebaran jumlah laporan berdasarkan fakultas, program studi, dan unit kerja.</p>
                </div>
                <div class="sl-unit-source">
                    <label for="slUnitSource">Data berdasarkan</label>
                    <select id="slUnitSource" data-sl-unit-source>
                        <option value="pelapor">Pelapor</option>
                        <option value="terlapor">Terlapor</option>
                    </select>
                </div>
            </div>

            @foreach (['pelapor' => 'Pelapor', 'terlapor' => 'Terlapor'] as $pihak => $labelPihak)
                <div class="sl-grid-two sl-unit-grid" data-sl-unit-source-panel="{{ $pihak }}"
                     @if ($pihak !== 'pelapor') hidden @endif>
                    @foreach ($kelompokUnit as $kode => $kelompok)
                        <article class="sl-card sl-unit-card" data-sl-unit-card>
                            <div class="sl-unit-card-heading">
                                <h3>{{ $kelompok['judul'] }}</h3>
                                <div class="sl-unit-tabs" role="tablist"
                                     aria-label="{{ $kelompok['judul'] }} - {{ $labelPihak }}">
                                    @foreach ($kelompok['tabs'] as $tab => $labelTab)
                                        <button type="button" role="tab"
                                                id="slUnitTab-{{ $pihak }}-{{ $kode }}-{{ $tab }}"
                                                class="sl-unit-tab {{ $loop->first ? 'is-active' : '' }}"
                                                data-sl-unit-tab="{{ $tab }}"
                                                aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                                                aria-controls="slUnitPanel-{{ $pihak }}-{{ $kode }}-{{ $tab }}"
                                                tabindex="{{ $loop->first ? '0' : '-1' }}">
                                            {{ $labelTab }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            @foreach ($kelompok['tabs'] as $tab => $labelTab)
                                @php
                                    $set = $unitAkademik[$pihak][$tab] ?? [];
                                    $rows = $set['data'] ?? [];
                                    $maksimum = max([1, ...array_map('intval', array_column($rows, 'jumlah'))]);
                                @endphp
                                <div role="tabpanel" tabindex="0"
                                     id="slUnitPanel-{{ $pihak }}-{{ $kode }}-{{ $tab }}"
                                     aria-labelledby="slUnitTab-{{ $pihak }}-{{ $kode }}-{{ $tab }}"
                                     data-sl-unit-panel="{{ $tab }}"
                                     @if (!$loop->first) hidden @endif>
                                    <p class="sl-unit-subtitle">
                                        {{ $labelPihak }} · {{ $tab === 'dosen' ? 'Fakultas dosen' : $labelTab }}
                                    </p>
                                    @if (!($set['tersedia'] ?? false))
                                        <div class="sl-empty">Kolom data akademik belum tersedia.</div>
                                    @elseif (empty($rows))
                                        <div class="sl-empty">
                                            {{ ($set['disembunyikan'] ?? false)
                                                ? 'Data tidak ditampilkan untuk menjaga kerahasiaan.'
                                                : 'Belum ada data unit akademik tercatat pada periode ini.' }}
                                        </div>
                                    @else
                                        <div class="sl-unit-chart" role="list" aria-label="Jumlah laporan">
                                            @foreach ($rows as $row)
                                                <div class="sl-unit-row" role="listitem" tabindex="0"
                                                     title="{{ $row['label'] }}: {{ $formatJumlah($row['jumlah']) }} laporan">
                                                    <span class="sl-unit-label">{{ $row['label'] }}</span>
                                                    <div class="sl-unit-plot" aria-hidden="true">
                                                        <span class="sl-unit-bar"
                                                              style="--sl-unit-width: {{ $hitungLebar($row['jumlah'], $maksimum) }}%"></span>
                                                    </div>
                                                    <strong>{{ $formatJumlah($row['jumlah']) }}</strong>
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="sl-unit-axis" aria-hidden="true">
                                            <span></span><span><span>0</span><span>{{ $formatJumlah($maksimum) }}</span></span><span></span>
                                        </div>
                                        @if ($set['disembunyikan'] ?? false)
                                            <p class="sl-data-note">Sebagian kelompok tidak ditampilkan untuk menjaga kerahasiaan.</p>
                                        @endif
                                    @endif
                                </div>
                            @endforeach
                        </article>
                    @endforeach
                </div>
            @endforeach
            <p class="sl-unit-note">
                Satuan data adalah laporan, bukan individu unik. Hanya unit yang tercatat dan dikenali yang dihitung.
                Data pelapor dan terlapor ditampilkan terpisah; informasi terlapor bukan bukti kesalahan.
            </p>
        </section>
    @endif

    {{-- =================================================
         7. STATISTIK REKOMENDASI SANKSI
         BERDASARKAN CIVITAS
         ================================================= --}}

    <section
        class="sl-sanction-section sl-civitas-section"
        aria-labelledby="slSanctionTitle"
    >
        <div class="sl-section-heading">
            <div>
                <h2 id="slSanctionTitle">
                    Statistik Rekomendasi Sanksi Berdasarkan Civitas
                </h2>

                <p>
                    Analisis tren, distribusi tingkat sanksi,
                    dan rincian rekomendasi berdasarkan
                    kelompok civitas terlapor.
                </p>
            </div>
        </div>

        @if (!$kolomSanksiTersedia)

            <div class="sl-demographic-empty">
                <strong>
                    Statistik rekomendasi belum tersedia.
                </strong>

                <p class="sl-data-note">
                    Struktur penyimpanan rekomendasi sanksi
                    belum tersedia secara lengkap.
                </p>
            </div>

        @elseif ($statistikSanksiDisembunyikan ?? false)

            <div class="sl-demographic-empty">
                Data rekomendasi tidak tersedia
                sesuai kebijakan akses pengguna.
            </div>

        @else

            {{-- ==========================================
                 BARIS PERTAMA
                 DUA GRAFIK TREN REKOMENDASI
                 ========================================== --}}

            <div class="sl-grid-two sl-sanction-trend-grid">

                @foreach ($daftarCivitas as $kodeCivitas => $civitas)
                    @php
                        $dataCivitas =
                            $statistikSanksiCivitas[$kodeCivitas] ?? [];

                        $dataTren =
                            $trenRekomendasiSanksi[$kodeCivitas] ?? [];

                        $dataKpi =
                            $kpiRekomendasiSanksi[$kodeCivitas] ?? [];

                        $totalSanksi = (int) (
                            $dataCivitas['total_sanksi'] ?? 0
                        );

                        $nilaiTren = array_map(
                            static fn ($item) =>
                                (int) ($item['jumlah'] ?? 0),
                            $dataTren
                        );

                        $maksimumTren = max(
                            1,
                            ...$nilaiTren
                        );

                        // Skala atas dibulatkan ke bilangan bulat.
                        $maksimumSumbu = $maksimumTren;

                        $jumlahTitik = count($dataTren);

                        $koordinatGrafik = [];
                        $koordinatArea = [];

                        foreach ($dataTren as $indeks => $bulanTren) {
                            $nilai = (int) (
                                $bulanTren['jumlah'] ?? 0
                            );

                            $x = $grafikKiri
                                + (
                                    $jumlahTitik > 1
                                        ? $indeks
                                            * $grafikAreaLebar
                                            / ($jumlahTitik - 1)
                                        : $grafikAreaLebar / 2
                                );

                            $y = $grafikAtas
                                + $grafikAreaTinggi
                                - (
                                    $nilai / max(1, $maksimumSumbu)
                                ) * $grafikAreaTinggi;

                            $koordinatGrafik[] =
                                round($x, 2) . ','
                                . round($y, 2);

                            $koordinatArea[] = [
                                'x' => round($x, 2),
                                'y' => round($y, 2),
                                'jumlah' => $nilai,
                                'label' =>
                                    $bulanTren['label_lengkap']
                                    ?? ($bulanTren['label'] ?? '-'),
                            ];
                        }

                        $garisGrafik = implode(
                            ' ',
                            $koordinatGrafik
                        );

                        $garisArea = '';

                        if (!empty($koordinatGrafik)) {
                            $garisArea =
                                $grafikKiri . ','
                                . ($grafikAtas + $grafikAreaTinggi)
                                . ' '
                                . $garisGrafik
                                . ' '
                                . ($grafikKiri + $grafikAreaLebar)
                                . ','
                                . ($grafikAtas + $grafikAreaTinggi);
                        }

                        $statusKpi =
                            $dataKpi['status'] ?? 'tanpa_pembanding';
                    @endphp

                    <article
                        class="sl-card sl-sanction-trend-card"
                        @if ($seluruhPeriode) style="min-width: 0;" @endif
                        data-civitas="{{ $kodeCivitas }}"
                        aria-labelledby="slTrendTitle-{{ $kodeCivitas }}"
                    >
                        <div class="sl-card-heading">
                            <h3 id="slTrendTitle-{{ $kodeCivitas }}">
                                {{ $civitas['judul_tren'] }}
                            </h3>

                            <p>
                                {{ $labelRentangBulanan }}
                            </p>
                        </div>

                        {{-- DUA KPI RINGKAS --}}

                        <div class="sl-sanction-kpi-grid">

                            <div class="sl-sanction-kpi">
                                <span class="sl-sanction-kpi-label">
                                    Total Rekomendasi Sanksi
                                </span>

                                <strong class="sl-sanction-kpi-value">
                                    {{ $formatJumlah($totalSanksi) }}
                                </strong>

                                <small>
                                    Sepanjang periode terpilih
                                </small>
                            </div>

                            <div
                                class="sl-sanction-kpi"
                                data-change="{{ $statusKpi }}"
                            >
                                <span class="sl-sanction-kpi-label">
                                    Perubahan Dibanding Bulan Sebelumnya
                                </span>

                                <strong class="sl-sanction-kpi-value">
                                    {{ $dataKpi['label_perubahan']
                                        ?? 'Belum tersedia' }}
                                </strong>

                                <small>
                                    {{ $dataKpi['bulan_aktif'] ?? '-' }}

                                    @if (
                                        filled(
                                            $dataKpi['bulan_pembanding'] ?? null
                                        )
                                    )
                                        vs
                                        {{ $dataKpi['bulan_pembanding'] }}
                                    @endif
                                </small>
                            </div>

                        </div>

                        {{-- GRAFIK GARIS DINAMIS --}}

                        <div
                            class="sl-sanction-chart-wrapper"
                            @if ($seluruhPeriode) style="overflow-x: auto; min-width: 0; max-width: 100%;" @endif
                        >

                            @if ($jumlahTitik > 0)
                                <svg
                                    class="sl-sanction-line-chart"
                                    @if ($seluruhPeriode)
                                        style="width: 100%; min-width: {{ $grafikLebar }}px; height: auto;"
                                    @endif
                                    viewBox="0 0 {{ $grafikLebar }} {{ $grafikTinggi }}"
                                    role="img"
                                    aria-labelledby="slChartTitle-{{ $kodeCivitas }} slChartDesc-{{ $kodeCivitas }}"
                                    preserveAspectRatio="xMidYMid meet"
                                >
                                    <title id="slChartTitle-{{ $kodeCivitas }}">
                                        {{ $civitas['judul_tren'] }}
                                    </title>

                                    <desc id="slChartDesc-{{ $kodeCivitas }}">
                                        Grafik rekomendasi sanksi selama
                                        periode {{ $labelRentangBulanan }}.
                                        Total {{ $totalSanksi }} laporan.
                                        Periode berdasarkan tanggal laporan dibuat.
                                    </desc>

                                    {{-- GARIS GRID HORIZONTAL --}}

                                    @for ($garis = 0; $garis <= 4; $garis++)
                                        @php
                                            $nilaiSumbu =
                                                $maksimumSumbu
                                                * (4 - $garis) / 4;

                                            $ySumbu =
                                                $grafikAtas
                                                + $grafikAreaTinggi
                                                * $garis / 4;
                                        @endphp

                                        <line
                                            x1="{{ $grafikKiri }}"
                                            y1="{{ round($ySumbu, 2) }}"
                                            x2="{{ $grafikKiri + $grafikAreaLebar }}"
                                            y2="{{ round($ySumbu, 2) }}"
                                            class="sl-sanction-chart-gridline"
                                        />

                                        <text
                                            x="{{ $grafikKiri - 10 }}"
                                            y="{{ round($ySumbu + 4, 2) }}"
                                            text-anchor="end"
                                            class="sl-sanction-chart-axis"
                                        >
                                            {{ number_format(
                                                $nilaiSumbu,
                                                $maksimumSumbu < 4 ? 2 : 0,
                                                ',',
                                                '.'
                                            ) }}
                                        </text>
                                    @endfor

                                    {{-- AREA DI BAWAH GARIS --}}

                                    <polygon
                                        points="{{ $garisArea }}"
                                        class="sl-sanction-chart-area"
                                        data-civitas="{{ $kodeCivitas }}"
                                    />

                                    {{-- GARIS TREN --}}

                                    <polyline
                                        points="{{ $garisGrafik }}"
                                        class="sl-sanction-chart-line"
                                        data-civitas="{{ $kodeCivitas }}"
                                        fill="none"
                                    />

                                    {{-- TITIK GRAFIK --}}

                                    @foreach ($koordinatArea as $titik)
                                        <circle
                                            cx="{{ $titik['x'] }}"
                                            cy="{{ $titik['y'] }}"
                                            r="4.5"
                                            class="sl-sanction-chart-point"
                                            data-civitas="{{ $kodeCivitas }}"
                                        >
                                            <title>
                                                {{ $titik['label'] }}:
                                                {{ $formatJumlah(
                                                    $titik['jumlah']
                                                ) }} rekomendasi sanksi
                                            </title>
                                        </circle>
                                    @endforeach

                                    {{-- LABEL BULAN --}}

                                    @foreach ($dataTren as $indeks => $bulanTren)
                                        @php
                                            $xLabel = $grafikKiri
                                                + (
                                                    $jumlahTitik > 1
                                                        ? $indeks
                                                            * $grafikAreaLebar
                                                            / ($jumlahTitik - 1)
                                                        : $grafikAreaLebar / 2
                                                );
                                        @endphp

                                        <text
                                            x="{{ round($xLabel, 2) }}"
                                            y="{{ $grafikTinggi - 13 }}"
                                            text-anchor="middle"
                                            class="sl-sanction-chart-axis"
                                        >
                                            {{ $bulanTren['label'] ?? '-' }}
                                        </text>
                                    @endforeach
                                </svg>
                            @else
                                <div class="sl-demographic-empty">
                                    Data tren rekomendasi sanksi
                                    belum tersedia.
                                </div>
                            @endif

                        </div>

                        <p class="sl-data-note sl-sanction-trend-note">
                            Grafik menunjukkan jumlah rekomendasi sanksi
                            valid berdasarkan bulan laporan dibuat
                            pada periode {{ $labelRentangBulanan }}.
                        </p>

                        @if (
                            filled($dataKpi['keterangan_perubahan'] ?? null)
                        )
                            <p class="sl-data-note sl-sanction-change-note">
                                {{ $dataKpi['keterangan_perubahan'] }}
                            </p>
                        @endif
                    </article>
                @endforeach

            </div>

            {{-- ==========================================
                 BARIS KEDUA
                 DUA DISTRIBUSI TINGKAT SANKSI
                 ========================================== --}}

            <div class="sl-grid-two sl-sanction-distribution-grid">

                @foreach ($daftarCivitas as $kodeCivitas => $civitas)
                    @php
                        $dataCivitas =
                            $statistikSanksiCivitas[$kodeCivitas] ?? [];

                        $totalSanksi = (int) (
                            $dataCivitas['total_sanksi'] ?? 0
                        );

                        $tingkatCivitas = collect(
                            $dataCivitas['tingkat'] ?? []
                        )->keyBy('kode');
                    @endphp

                    <article
                        class="sl-card sl-sanction-distribution-card"
                        data-civitas="{{ $kodeCivitas }}"
                    >
                        <div class="sl-card-heading">
                            <h3>
                                {{ $civitas['judul_statistik'] }}
                            </h3>

                            <p>
                                {{ $civitas['deskripsi'] }}
                            </p>
                        </div>

                        <div class="sl-sanction-distribution-total">
                            <span>
                                Total Rekomendasi Sanksi
                            </span>

                            <strong>
                                {{ $formatJumlah($totalSanksi) }}
                            </strong>
                        </div>

                        <div class="sl-sanction-level-list">

                            @foreach (
                                $daftarTingkat as $kodeTingkat => $labelTingkat
                            )
                                @php
                                    $jumlahTingkat = (int) data_get(
                                        $tingkatCivitas->get($kodeTingkat),
                                        'jumlah',
                                        0
                                    );

                                    $persentaseTingkat = $hitungLebar(
                                        $jumlahTingkat,
                                        $totalSanksi
                                    );
                                @endphp

                                <div
                                    class="sl-sanction-level-row"
                                    data-level="{{ $kodeTingkat }}"
                                >
                                    <div class="sl-sanction-level-label">
                                        <div class="sl-sanction-level-name">
                                            <span
                                                class="sl-sanction-level-dot"
                                                aria-hidden="true"
                                            ></span>

                                            <span>
                                                {{ $labelTingkat }}
                                            </span>
                                        </div>

                                        <div class="sl-sanction-level-value">
                                            <small>
                                                {{ $formatPersen(
                                                    $jumlahTingkat,
                                                    $totalSanksi
                                                ) }}
                                            </small>

                                            <strong>
                                                {{ $formatJumlah(
                                                    $jumlahTingkat
                                                ) }}
                                            </strong>
                                        </div>
                                    </div>

                                    <div
                                        class="sl-sanction-track"
                                        aria-hidden="true"
                                    >
                                        <div
                                            class="sl-sanction-fill"
                                            data-level="{{ $kodeTingkat }}"
                                            data-sl-width="{{ $persentaseTingkat }}"
                                        ></div>
                                    </div>
                                </div>
                            @endforeach

                        </div>

                        @if ($totalSanksi === 0)
                            <p class="sl-data-note">
                                Belum ada rekomendasi sanksi valid
                                pada kelompok ini selama periode
                                yang dipilih.
                            </p>
                        @endif

                    </article>
                @endforeach

            </div>

            {{-- ==========================================
                 BARIS KETIGA
                 TABEL DETAIL SANKSI
                 ========================================== --}}

            <article
                class="sl-card sl-sanction-detail-card"
                aria-labelledby="slSanctionDetailTitle"
            >
                <div class="sl-sanction-detail-heading">
                    <div class="sl-card-heading">
                        <h3 id="slSanctionDetailTitle">
                            Detail Sanksi
                        </h3>

                        <p>
                            Rincian bentuk rekomendasi sanksi
                            berdasarkan kelompok civitas terlapor.
                        </p>
                    </div>

                    {{-- TAB PILIHAN CIVITAS --}}

                    <div
                        class="sl-sanction-tabs"
                        role="tablist"
                        aria-label="Kelompok civitas detail sanksi"
                    >
                        <button
                            type="button"
                            id="slSanctionTab-mahasiswa"
                            class="sl-sanction-tab is-active"
                            data-sl-sanction-tab="mahasiswa"
                            role="tab"
                            aria-selected="true"
                            aria-controls="slSanctionPanel-mahasiswa"
                            tabindex="0"
                        >
                            Mahasiswa
                        </button>

                        <button
                            type="button"
                            id="slSanctionTab-dosen_tendik"
                            class="sl-sanction-tab"
                            data-sl-sanction-tab="dosen_tendik"
                            role="tab"
                            aria-selected="false"
                            aria-controls="slSanctionPanel-dosen_tendik"
                            tabindex="-1"
                        >
                            Dosen dan Tendik
                        </button>
                    </div>
                </div>

                {{-- TABEL PER KELOMPOK --}}

                @foreach ($daftarCivitas as $kodeCivitas => $civitas)
                    @php
                        $dataCivitas =
                            $statistikSanksiCivitas[$kodeCivitas] ?? [];

                        $daftarBentuk = collect(
                            $dataCivitas['bentuk'] ?? []
                        );

                        $totalSanksi = (int) (
                            $dataCivitas['total_sanksi'] ?? 0
                        );
                    @endphp

                    <div
                        id="slSanctionPanel-{{ $kodeCivitas }}"
                        class="sl-sanction-tab-panel"
                        data-sl-sanction-panel="{{ $kodeCivitas }}"
                        role="tabpanel"
                        aria-labelledby="slSanctionTab-{{ $kodeCivitas }}"
                        tabindex="0"
                        @if ($kodeCivitas !== 'mahasiswa') hidden @endif
                    >
                        <div class="sl-sanction-table-scroll">
                            <table class="sl-sanction-detail-table">
                                <thead>
                                    <tr>
                                        <th scope="col">No</th>
                                        <th scope="col">Jenis Sanksi</th>
                                        <th scope="col">Tingkat Sanksi</th>
                                        <th scope="col">Jumlah Laporan</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    @forelse ($daftarBentuk as $bentuk)
                                        <tr>
                                            <td>
                                                {{ $loop->iteration }}
                                            </td>

                                            <td>
                                                {{ $bentuk['label'] ?? '-' }}
                                            </td>

                                            <td>
                                                @php
                                                    $kodeTingkat =
                                                        $bentuk['tingkat']
                                                        ?? '';
                                                @endphp

                                                <span
                                                    class="sl-sanction-level-badge"
                                                    data-level="{{ $kodeTingkat }}"
                                                >
                                                    {{ $bentuk['label_tingkat']
                                                        ?? ucfirst($kodeTingkat) }}
                                                </span>
                                            </td>

                                            <td>
                                                <strong class="sl-sanction-table-count">
                                                    {{ $formatJumlah(
                                                        $bentuk['jumlah'] ?? 0
                                                    ) }}
                                                </strong>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4">
                                                Belum ada data bentuk sanksi
                                                untuk kelompok ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>

                                <tfoot>
                                    <tr>
                                        <th colspan="3" scope="row">
                                            Total Rekomendasi Sanksi
                                        </th>

                                        <td>
                                            <strong>
                                                {{ $formatJumlah($totalSanksi) }}
                                            </strong>
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>

                        <p class="sl-data-note">
                            Seluruh jenis sanksi mengikuti klasifikasi
                            yang tersedia pada model Pengaduan.
                            Jumlah merupakan laporan dengan
                            rekomendasi sanksi valid.
                        </p>
                    </div>
                @endforeach

            </article>

            {{-- ==========================================
                 RINGKASAN HASIL NON-SANKSI
                 ========================================== --}}

            <div class="sl-sanction-other-results">
                <div class="sl-sanction-other-heading">
                    <h3>Ringkasan Hasil Penanganan Lainnya</h3>

                    <p>
                        Hasil rekomendasi yang tidak termasuk
                        kategori sanksi Ringan, Sedang, dan Berat.
                    </p>
                </div>

                <div class="sl-sanction-other-grid">

                    @foreach ($daftarCivitas as $kodeCivitas => $civitas)
                        @php
                            $dataCivitas =
                                $statistikSanksiCivitas[$kodeCivitas] ?? [];
                        @endphp

                        <div
                            class="sl-sanction-other-card"
                            data-civitas="{{ $kodeCivitas }}"
                        >
                            <strong class="sl-sanction-other-title">
                                {{ $civitas['label'] }}
                            </strong>

                            <div class="sl-sanction-other-values">
                                <div data-outcome="tanpa_sanksi">
                                    <span>Tanpa Sanksi</span>

                                    <strong>
                                        {{ $formatJumlah(
                                            $dataCivitas['tanpa_sanksi']
                                            ?? 0
                                        ) }}
                                    </strong>
                                </div>

                                <div data-outcome="tidak_dapat_ditindaklanjuti">
                                    <span>
                                        Tidak Dapat Ditindaklanjuti
                                    </span>

                                    <strong>
                                        {{ $formatJumlah(
                                            $dataCivitas[
                                                'tidak_dapat_ditindaklanjuti'
                                            ] ?? 0
                                        ) }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>

            {{-- ==========================================
                 INFORMASI CAKUPAN DATA
                 ========================================== --}}

            @if (
                $tanpaSanksiDiLuarCivitas > 0
                || $tidakDitindaklanjutiDiLuarCivitas > 0
                || $belumLengkapDiLuarCivitas > 0
                || ($totalBelumAdaRekomendasi ?? 0) > 0
            )
                <div class="sl-sanction-data-coverage">
                    <h3>Informasi Cakupan Data</h3>

                    @if (
                        $tanpaSanksiDiLuarCivitas > 0
                        || $tidakDitindaklanjutiDiLuarCivitas > 0
                        || $belumLengkapDiLuarCivitas > 0
                    )
                        <p>
                            Terdapat rekomendasi yang belum
                            masuk ke kelompok Mahasiswa atau
                            Dosen dan Tendik pada periode ini.
                        </p>

                        <div class="sl-sanction-coverage-list">

                            @if ($tanpaSanksiDiLuarCivitas > 0)
                                <span>
                                    Tanpa Sanksi:
                                    <strong>
                                        {{ $formatJumlah(
                                            $tanpaSanksiDiLuarCivitas
                                        ) }}
                                    </strong>
                                    laporan
                                </span>
                            @endif

                            @if ($tidakDitindaklanjutiDiLuarCivitas > 0)
                                <span>
                                    Tidak Dapat Ditindaklanjuti:
                                    <strong>
                                        {{ $formatJumlah(
                                            $tidakDitindaklanjutiDiLuarCivitas
                                        ) }}
                                    </strong>
                                    laporan
                                </span>
                            @endif

                            @if ($belumLengkapDiLuarCivitas > 0)
                                <span>
                                    Rekomendasi belum lengkap
                                    di luar kelompok civitas:
                                    <strong>
                                        {{ $formatJumlah(
                                            $belumLengkapDiLuarCivitas
                                        ) }}
                                    </strong>
                                    laporan
                                </span>
                            @endif

                        </div>
                    @endif

                    @if (($totalBelumAdaRekomendasi ?? 0) > 0)
                        <p>
                            Selain itu, terdapat
                            <strong>
                                {{ $formatJumlah(
                                    $totalBelumAdaRekomendasi
                                ) }}
                            </strong>
                            laporan yang belum memiliki
                            rekomendasi akhir pada periode terpilih.
                        </p>
                    @endif
                </div>
            @endif

        @endif

    </section>

</div>

@endsection
