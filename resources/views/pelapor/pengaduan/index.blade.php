<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Pengaduan | CampusCare</title>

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

    {{-- FILE CSS DAN JAVASCRIPT EKSTERNAL --}}
    @vite([
        'resources/css/navbar.css',
        'resources/css/pengaduan.css',
        'resources/js/pengaduan.js',
        'resources/js/navbar.js',
    ])

    @php
        /*
        |--------------------------------------------------------------------------
        | DAFTAR FAKULTAS DAN PROGRAM STUDI
        |--------------------------------------------------------------------------
        */

        $daftarProdi = [
            'Fakultas Teknik' => [
                'S1 Teknik Sipil',
                'S1 Arsitektur',
                'S1 Teknik Mesin',
                'S1 Teknik Elektro',
                'S1 Teknik Industri',
                'S2 Teknik Sipil',
                'S2 Arsitektur',
                'S2 Teknik Mesin',
                'S2 Teknik Elektro',
                'S2 Teknik Industri',
                'S3 Teknik Elektro',
                'Profesi Insinyur',
                'Profesi Arsitektur',
            ],

            'Fakultas Ekonomi dan Bisnis' => [
                'D3 Manajemen',
                'D3 Akuntansi',
                'S1 Manajemen',
                'S1 Akuntansi',
                'S2 Manajemen',
                'S2 Akuntansi',
                'S3 Manajemen',
            ],

            'Fakultas Ilmu Komunikasi' => [
                'S1 Ilmu Komunikasi',
                'S2 Ilmu Komunikasi',
                'S3 Ilmu Komunikasi',
            ],

            'Fakultas Ilmu Komputer' => [
                'S1 Teknik Informatika',
                'S1 Sistem Informasi',
                'S2 Sains Data',
            ],

            'Fakultas Psikologi' => [
                'S1 Psikologi',
            ],

            'Fakultas Desain dan Seni Kreatif' => [
                'S1 Desain Produk',
                'S1 Desain Interior',
                'S1 Desain Komunikasi Visual',
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | DAFTAR BIRO DAN UNIT KERJA
        |--------------------------------------------------------------------------
        */

        $daftarUnit = [
            'Biro Penerimaan Mahasiswa',
            'Biro Pembelajaran',
            'Biro Administrasi Keuangan',
            'Biro Kemahasiswaan',
            'Biro Operasional Perkuliahan',
            'Biro Sarana dan Prasarana',
            'Biro Kewirausahaan',
            'Biro Teknologi Informasi',
            'Biro Karir, Hubungan dan Penelusuran Alumni',
            'Biro Kepuasan Pengguna',
            'Biro Kerja Sama',
            'Biro Humas',
            'Biro Administrasi dan Pengembangan Sumber Daya Manusia',
            'Perpustakaan',
            'Lembaga Penelitian dan Pengabdian kepada Masyarakat',
            'Lembaga Sertifikasi Profesi',
            'Pusat Pengembangan Institusi',
            'Sekretariat Universitas',
            'Biro Kampus Cabang',
        ];

        /*
        |--------------------------------------------------------------------------
        | PILIHAN STATUS DAN JENIS KELAMIN
        |--------------------------------------------------------------------------
        */

        $pilihanStatus = [
            'dosen' => 'Dosen',
            'tenaga_kependidikan' => 'Tenaga Kependidikan',
            'mahasiswa' => 'Mahasiswa',
            'lainnya' => 'Lainnya',
        ];

        $pilihanGender = [
            'laki-laki' => 'Laki-Laki',
            'perempuan' => 'Perempuan',
        ];

        /*
        |--------------------------------------------------------------------------
        | DAFTAR TAHAPAN
        |--------------------------------------------------------------------------
        */

        $tahapanPengaduan = [
            1 => 'Informasi Pelaporan',
            2 => 'Identitas Pelapor',
            3 => 'Identitas Terlapor',
            4 => 'Detail dan Bukti',
        ];

        /*
        |--------------------------------------------------------------------------
        | KATEGORI PENGADUAN
        |--------------------------------------------------------------------------
        */

        $kategoriPengaduan = [
            'kekerasan_fisik' => 'Kekerasan Fisik',
            'kekerasan_psikis' => 'Kekerasan Psikis',
            'perundungan' => 'Perundungan',
            'kekerasan_seksual' => 'Kekerasan Seksual',
            'diskriminasi_intoleransi' => 'Diskriminasi dan Intoleransi',
            'kebijakan_mengandung_kekerasan' => 'Kebijakan yang Mengandung Kekerasan',
            \App\Models\KategoriPengaduan::KATEGORI_LAINNYA => 'Lainnya',
        ];
        $kodeKategoriAktif = \App\Models\KategoriPengaduan::aktif()
            ->where('kode_kategori', '!=', \App\Models\KategoriPengaduan::KATEGORI_KESEHATAN_MENTAL)
            ->terurut()->pluck('kode_kategori')->all();
        $kategoriPengaduan = array_replace(array_fill_keys($kodeKategoriAktif, ''), array_intersect_key($kategoriPengaduan, array_flip($kodeKategoriAktif)));
        $kategoriPengaduan = array_filter($kategoriPengaduan);
        $kategoriLainnya = \App\Models\KategoriPengaduan::KATEGORI_LAINNYA;
        $kategoriLama = (array) old('jenis_kekerasan', []);
    @endphp
</head>

<body class="campuscare-pengaduan">

    {{-- ========================================================
         1. NAVBAR GLOBAL CAMPUSCARE
         ======================================================== --}}

    @include('partials.navbar')


    {{-- ========================================================
         2. BANNER LAYANAN DAN DUKUNGAN
         ======================================================== --}}

    <section
        class="hero-section hero-section-compact"
        aria-labelledby="pengaduanHeroTitle"
    >

        <div class="hero-container">

            <div class="hero-label">
                RUANG PRIBADIMU
            </div>

            <h1
                class="hero-title"
                id="pengaduanHeroTitle"
            >
                Layanan &amp; Dukungan
            </h1>

            <p class="hero-description">
                Pilih kebutuhanmu. Semua dimulai dari langkah kecil
                yang berarti.
            </p>

        </div>

    </section>


    {{-- ========================================================
         3. KONTEN UTAMA
         ======================================================== --}}

    <main class="main-content pengaduan-main-wide">

        {{-- INFORMASI PENGUNJUNG BELUM LOGIN --}}

        @guest

            <div class="guest-notice" role="status">

                <span class="notice-icon" aria-hidden="true">

                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <rect x="4" y="11" width="16" height="10" rx="2"/>
                        <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                    </svg>

                </span>

                <p>
                    Silakan
                    <a href="{{ route('login') }}">
                        masuk terlebih dahulu
                    </a>
                    untuk menggunakan layanan dan menyimpan laporan.
                </p>

            </div>

        @endguest


        {{-- ====================================================
             4. LAYOUT UTAMA SIDEBAR DAN FORMULIR
             ==================================================== --}}

        <div class="pengaduan-layout">

            {{-- ================================================
                 4.1 SIDEBAR TAHAPAN
                 ================================================ --}}

            <aside
                class="pengaduan-sidebar"
                aria-label="Tahapan dan informasi pengaduan"
            >

                <div class="pengaduan-stepper-card">

                    <h2 class="pengaduan-sidebar-title">
                        Tahapan Pengaduan
                    </h2>

                    <p class="pengaduan-sidebar-description">
                        Lengkapi setiap tahapan berikut
                        untuk menyampaikan laporan.
                    </p>

                    <nav
                        class="form-stepper form-stepper-four"
                        aria-label="Tahapan pengaduan"
                    >

                        @foreach ($tahapanPengaduan as $nomor => $judul)

                            <div
                                class="step-item {{ $nomor === 1 ? 'active' : '' }}"
                                data-step-indicator="{{ $nomor }}"
                                @if ($nomor === 1)
                                    aria-current="step"
                                @endif
                            >

                                <span
                                    class="step-circle"
                                    aria-hidden="true"
                                >
                                    {{ $nomor }}
                                </span>

                                <span class="step-label">
                                    {{ $judul }}
                                </span>

                            </div>

                        @endforeach

                    </nav>

                </div>


                {{-- ============================================
                     4.2 INFORMASI KERAHASIAAN
                     ============================================ --}}

                <div
                    class="form-privacy-notice pengaduan-sidebar-privacy"
                    role="note"
                >

                    <span
                        class="privacy-icon"
                        aria-hidden="true"
                    >

                        <svg
                            width="21"
                            height="21"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <rect x="4" y="11" width="16" height="10" rx="2"/>
                            <path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                        </svg>

                    </span>

                    <div>

                        <strong>
                            Informasi Kerahasiaan
                        </strong>

                        <p>
                            Formulir ini bersifat
                            <strong>RAHASIA</strong>
                            untuk melindungi pelapor.

                            Kelengkapan data dan bukti dapat
                            membantu proses penanganan laporan.
                        </p>

                    </div>

                </div>

            </aside>


            {{-- ================================================
                 4.3 CARD FORMULIR UTAMA
                 ================================================ --}}

            <section
                class="complaint-card complaint-card-wide"
                id="form-card"
                aria-labelledby="pengaduanFormTitle"
            >

                {{-- HEADER FORMULIR --}}

                <div class="complaint-header">

                    <div>

                        <h2 id="pengaduanFormTitle">
                            Formulir Pengaduan CampusCare
                        </h2>

                        <p>
                            Sampaikan laporan dengan lengkap
                            untuk membantu proses penanganan.
                        </p>

                    </div>

                </div>


                {{-- ============================================
                     PROGRESS BAR
                     ============================================ --}}

                <div class="pengaduan-progress">

                    <div
                        class="pengaduan-progress-track"
                        id="pengaduanProgressTrack"
                        role="progressbar"
                        aria-label="Progres tahapan pengaduan"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-valuenow="25"
                        aria-valuetext="Langkah 1 dari 4"
                    >

                        <div
                            class="pengaduan-progress-fill"
                            id="pengaduanProgressFill"
                        ></div>

                    </div>

                </div>


                {{-- ============================================
                     PESAN ERROR VALIDASI
                     ============================================ --}}

                @if ($errors->any())

                    <div
                        class="alert alert-danger pengaduan-validation-alert"
                        role="alert"
                    >

                        <strong>
                            Laporan belum dapat dikirim.
                        </strong>

                        <ul class="mb-0 mt-2">

                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach

                        </ul>

                    </div>

                @endif


                {{-- ============================================
                     5. FORMULIR PENGADUAN
                     ============================================ --}}

                <form
                    id="pengaduanForm"
                    method="POST"
                    action="{{ route('pengaduan.store') }}"
                    enctype="multipart/form-data"
                    data-daftar-prodi='@json($daftarProdi)'
                    novalidate
                >

                    @csrf


                    {{-- ========================================
                         TAHAP 1: INFORMASI PELAPORAN
                         ======================================== --}}

                    <div
                        class="form-panel active"
                        data-step="1"
                    >

                        <div class="section-heading">

                            <h3>
                                Informasi Pelaporan
                            </h3>

                            <p>
                                Isi informasi awal dan tentukan kategori
                                laporan yang ingin disampaikan.
                            </p>

                        </div>


                        {{-- EMAIL DAN TEMPAT PELAPORAN --}}

                        <div class="form-grid pengaduan-form-grid">

                            {{-- EMAIL --}}

                            <div class="form-group">

                                <label for="email_pelapor">
                                    Email
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="email"
                                    id="email_pelapor"
                                    name="email_pelapor"
                                    class="form-control"
                                    placeholder="Masukkan alamat email"
                                    value="{{ old('email_pelapor', auth()->user()?->email) }}"
                                    autocomplete="email"
                                    required
                                >

                            </div>


                            {{-- TEMPAT PELAPORAN --}}

                            <div class="form-group">

                                <label for="tempat_pelaporan">
                                    Tempat Pelaporan
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="text"
                                    id="tempat_pelaporan"
                                    name="tempat_pelaporan"
                                    class="form-control"
                                    placeholder="Masukkan tempat pelaporan"
                                    value="{{ old('tempat_pelaporan') }}"
                                    required
                                >

                            </div>

                        </div>


                        {{-- KATEGORI PENGADUAN --}}

                        <div class="form-group pengaduan-category-group">

                            <label id="kategoriPengaduanLabel">
                                Kategori Pengaduan
                                <span class="required">*</span>
                            </label>

                            <div
                                class="radio-options violence-options"
                                role="group"
                                aria-labelledby="kategoriPengaduanLabel"
                            >

                                @foreach ($kategoriPengaduan as $value => $label)

                                    <label class="pengaduan-category-option">

                                        <input
                                            type="checkbox"
                                            name="jenis_kekerasan[]"
                                            value="{{ $value }}"
                                            @checked(in_array($value, $kategoriLama, true))
                                            data-category-other="{{ $value === $kategoriLainnya ? 'true' : 'false' }}"
                                        >

                                        <span>
                                            {{ $label }}
                                        </span>

                                    </label>

                                @endforeach

                            </div>

                            <div class="form-group kategori-lainnya-group" id="kategoriLainnyaGroup" @if(!in_array($kategoriLainnya, $kategoriLama, true)) hidden @endif>
                                <label for="keterangan_lainnya">
                                    Jelaskan Kategori Pengaduan Lainnya <span class="required">*</span>
                                </label>
                                <input
                                    type="text"
                                    id="keterangan_lainnya"
                                    name="keterangan_lainnya"
                                    class="form-control"
                                    placeholder="Tuliskan kategori pengaduan lainnya"
                                    maxlength="1000"
                                    value="{{ old('keterangan_lainnya') }}"
                                    @if(in_array($kategoriLainnya, $kategoriLama, true)) required @else disabled @endif
                                >
                            </div>
                            <small class="field-hint">Pilih minimal satu kategori pengaduan. Anda dapat memilih lebih dari satu.</small>
                        </div>

                    </div>


                    {{-- ========================================
                         TAHAP 2: IDENTITAS PELAPOR
                         ======================================== --}}

                    <div
                        class="form-panel"
                        data-step="2"
                        hidden
                    >

                        <div class="section-heading">

                            <h3>
                                Identitas Pelapor
                            </h3>

                            <p>
                                Lengkapi informasi pihak yang
                                menyampaikan laporan.
                            </p>

                        </div>


                        <div class="row pengaduan-identity-row pengaduan-pelapor-row">

                            {{-- KOLOM KIRI --}}

                            <div class="col-12 col-lg-6">

                                {{-- NAMA PELAPOR --}}

                                <div class="form-group">

                                    <label for="nama_pelapor">
                                        Nama (PELAPOR)
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="nama_pelapor"
                                        name="nama_pelapor"
                                        class="form-control"
                                        placeholder="Nama lengkap pelapor"
                                        value="{{ old('nama_pelapor', auth()->user()?->name) }}"
                                        required
                                    >

                                </div>


                                {{-- NOMOR IDENTITAS --}}

                                <div class="form-group">

                                    <label for="identitas_pelapor">
                                        NIM/NIK/No ID (PELAPOR)
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="identitas_pelapor"
                                        name="identitas_pelapor"
                                        class="form-control"
                                        placeholder="Nomor identitas"
                                        value="{{ old('identitas_pelapor', auth()->user()?->identity_number) }}"
                                        required
                                    >

                                </div>


                                {{-- JENIS KELAMIN PELAPOR --}}

                                <div class="form-group">

                                    <label>
                                        Jenis Kelamin (PELAPOR)
                                        <span class="required">*</span>
                                    </label>

                                    <div class="radio-options">

                                        @foreach ($pilihanGender as $value => $label)

                                            <label>

                                                <input
                                                    type="radio"
                                                    name="jenis_kelamin_pelapor"
                                                    value="{{ $value }}"
                                                    @checked(old('jenis_kelamin_pelapor') === $value)
                                                    required
                                                >

                                                {{ $label }}

                                            </label>

                                        @endforeach

                                    </div>

                                </div>

                                {{-- STATUS PELAPOR --}}

                                <div class="form-group">

                                    <label>
                                        Status di Perguruan Tinggi (PELAPOR)
                                        <span class="required">*</span>
                                    </label>

                                    <div class="radio-options two-column">

                                        @foreach ($pilihanStatus as $value => $label)

                                            <label>

                                                <input
                                                    type="radio"
                                                    name="status_pelapor"
                                                    value="{{ $value }}"
                                                    @checked(old('status_pelapor', auth()->user()?->status_civitas) === $value)
                                                    required
                                                >

                                                {{ $label }}

                                            </label>

                                        @endforeach

                                    </div>

                                </div>


                                {{-- STATUS PELAPOR LAINNYA --}}

                                <div
                                    class="form-group"
                                    id="statusPelaporLainnyaGroup"
                                    hidden
                                >

                                    <label for="status_pelapor_lainnya">
                                        Jelaskan Status Pelapor
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="status_pelapor_lainnya"
                                        name="status_pelapor_lainnya"
                                        class="form-control"
                                        maxlength="150"
                                        placeholder="Tuliskan status Anda"
                                        value="{{ old('status_pelapor_lainnya') }}"
                                    >

                                </div>


                            </div>


                            {{-- KOLOM KANAN --}}

                            <div class="col-12 col-lg-6">

                                {{-- ASAL PELAPOR --}}

                                <div class="form-group">

                                    <label for="fakultas_pelapor">
                                        Asal Pelapor
                                        <span class="required">*</span>
                                    </label>

                                    <select
                                        id="fakultas_pelapor"
                                        name="fakultas_pelapor"
                                        class="form-control cc-origin"
                                        data-role="pelapor"
                                        required
                                    >

                                        <option value="">
                                            Pilih asal pelapor
                                        </option>

                                        <optgroup label="Fakultas">

                                            @foreach (array_keys($daftarProdi) as $fakultas)

                                                <option
                                                    value="{{ $fakultas }}"
                                                    @selected(old('fakultas_pelapor') === $fakultas)
                                                >
                                                    {{ $fakultas }}
                                                </option>

                                            @endforeach

                                        </optgroup>

                                        <optgroup label="Biro dan Unit Kerja">

                                            @foreach ($daftarUnit as $unit)

                                                <option
                                                    value="{{ $unit }}"
                                                    @selected(old('fakultas_pelapor') === $unit)
                                                >
                                                    {{ $unit }}
                                                </option>

                                            @endforeach

                                        </optgroup>

                                        <option
                                            value="lainnya"
                                            @selected(old('fakultas_pelapor') === 'lainnya')
                                        >
                                            Lainnya
                                        </option>

                                    </select>

                                </div>


                                {{-- ASAL PELAPOR LAINNYA --}}

                                <div
                                    class="form-group"
                                    id="asalPelaporLainnyaGroup"
                                    hidden
                                >

                                    <label for="asal_pelapor_lainnya">
                                        Tuliskan Asal Pelapor
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="asal_pelapor_lainnya"
                                        name="asal_pelapor_lainnya"
                                        class="form-control"
                                        maxlength="150"
                                        value="{{ old('asal_pelapor_lainnya') }}"
                                        placeholder="Masukkan asal pelapor"
                                    >

                                </div>


                                {{-- PROGRAM STUDI PELAPOR --}}

                                <div
                                    class="form-group"
                                    id="prodiPelaporGroup"
                                >

                                    <label for="prodi_pelapor">
                                        Program Studi (PELAPOR)
                                        <span class="required">*</span>
                                    </label>

                                    <select
                                        id="prodi_pelapor"
                                        name="prodi_pelapor"
                                        class="form-control cc-prodi"
                                        data-role="pelapor"
                                        data-old="{{ old('prodi_pelapor') }}"
                                    >

                                        <option value="">
                                            Pilih asal fakultas dahulu
                                        </option>

                                    </select>

                                </div>


                                {{-- TELEPON PELAPOR --}}

                                <div class="form-group">

                                    <label for="telepon_pelapor">
                                        No Tlp/HP/WA (PELAPOR)
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="tel"
                                        id="telepon_pelapor"
                                        name="telepon_pelapor"
                                        class="form-control"
                                        placeholder="Contoh: 081234567890"
                                        value="{{ old('telepon_pelapor') }}"
                                        required
                                    >

                                </div>


                                {{-- HUBUNGAN DENGAN KORBAN --}}

                                <div class="form-group">

                                    <label>
                                        Hubungan Pelapor dengan Korban
                                        <span class="required">*</span>
                                    </label>

                                    <div class="radio-options">

                                        <label>

                                            <input
                                                type="radio"
                                                name="hubungan_dengan_korban"
                                                value="korban"
                                                @checked(old('hubungan_dengan_korban') === 'korban')
                                                required
                                            >

                                            Korban

                                        </label>

                                        <label>

                                            <input
                                                type="radio"
                                                name="hubungan_dengan_korban"
                                                value="saksi"
                                                @checked(old('hubungan_dengan_korban') === 'saksi')
                                                required
                                            >

                                            Saksi

                                        </label>

                                        <label>

                                            <input
                                                type="radio"
                                                name="hubungan_dengan_korban"
                                                value="lainnya"
                                                @checked(old('hubungan_dengan_korban') === 'lainnya')
                                                required
                                            >

                                            Lainnya

                                        </label>

                                    </div>

                                </div>


                                {{-- HUBUNGAN LAINNYA --}}

                                <div
                                    class="form-group"
                                    id="hubunganLainnyaGroup"
                                    hidden
                                >

                                    <label for="uraian_hubungan_lainnya">
                                        Jelaskan Hubungan dengan Korban
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="uraian_hubungan_lainnya"
                                        name="uraian_hubungan_lainnya"
                                        class="form-control"
                                        maxlength="150"
                                        placeholder="Contoh: Keluarga korban"
                                        value="{{ old('uraian_hubungan_lainnya') }}"
                                    >

                                </div>


                                {{-- BERSEDIA DIHUBUNGI --}}

                                <div class="form-group">

                                    <label>
                                        Apakah bersedia dihubungi
                                        untuk proses lanjutan?
                                        <span class="required">*</span>
                                    </label>

                                    <div class="radio-options">

                                        <label>

                                            <input
                                                type="radio"
                                                name="bersedia_dihubungi"
                                                value="ya"
                                                @checked(old('bersedia_dihubungi') === 'ya')
                                                required
                                            >

                                            Ya

                                        </label>

                                        <label>

                                            <input
                                                type="radio"
                                                name="bersedia_dihubungi"
                                                value="tidak"
                                                @checked(old('bersedia_dihubungi') === 'tidak')
                                                required
                                            >

                                            Tidak

                                        </label>

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- ========================================
                         TAHAP 3: IDENTITAS TERLAPOR
                         ======================================== --}}

                    <div
                        class="form-panel"
                        data-step="3"
                        hidden
                    >

                        <div class="section-heading">

                            <h3>
                                Identitas Terlapor
                            </h3>

                            <p>
                                Isi informasi pihak yang dilaporkan
                                sesuai yang diketahui.
                            </p>

                        </div>


                        <div class="row pengaduan-identity-row">

                            {{-- KOLOM KIRI --}}

                            <div class="col-12 col-lg-6">

                                {{-- NAMA TERLAPOR --}}

                                <div class="form-group">

                                    <label for="nama_terlapor">
                                        Nama / Identitas (TERLAPOR)
                                        <span class="required terlapor-required-mark">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="nama_terlapor"
                                        name="nama_terlapor"
                                        class="form-control"
                                        placeholder="Nama atau identitas pihak terlapor"
                                        value="{{ old('nama_terlapor') }}"
                                        required
                                    >

                                </div>


                                {{-- TELEPON TERLAPOR --}}

                                <div class="form-group">

                                    <label for="telepon_terlapor">
                                        No Tlp/HP/WA (TERLAPOR)
                                        <span class="required terlapor-required-mark">*</span>
                                    </label>

                                    <input
                                        type="tel"
                                        id="telepon_terlapor"
                                        name="telepon_terlapor"
                                        class="form-control"
                                        placeholder="Nomor telepon terlapor"
                                        value="{{ old('telepon_terlapor') }}"
                                        required
                                    >

                                </div>


                                {{-- STATUS TERLAPOR --}}

                                <div class="form-group">

                                    <label>
                                        Status di Perguruan Tinggi (TERLAPOR)
                                        <span class="required terlapor-required-mark">*</span>
                                    </label>

                                    <div class="radio-options two-column">

                                        @foreach ($pilihanStatus as $value => $label)

                                            <label>

                                                <input
                                                    type="radio"
                                                    name="status_terlapor"
                                                    value="{{ $value }}"
                                                    @checked(old('status_terlapor') === $value)
                                                    required
                                                >

                                                {{ $label }}

                                            </label>

                                        @endforeach

                                    </div>

                                </div>


                                {{-- STATUS TERLAPOR LAINNYA --}}

                                <div
                                    class="form-group"
                                    id="statusTerlaporLainnyaGroup"
                                    hidden
                                >

                                    <label for="status_terlapor_lainnya">
                                        Jelaskan Status Terlapor
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="status_terlapor_lainnya"
                                        name="status_terlapor_lainnya"
                                        class="form-control"
                                        maxlength="150"
                                        value="{{ old('status_terlapor_lainnya') }}"
                                        placeholder="Tuliskan status terlapor"
                                    >

                                </div>

                            </div>


                            {{-- KOLOM KANAN --}}

                            <div class="col-12 col-lg-6">

                                {{-- ASAL TERLAPOR --}}

                                <div class="form-group">

                                    <label for="fakultas_terlapor">
                                        Asal Terlapor
                                        <span class="required terlapor-required-mark">*</span>
                                    </label>

                                    <select
                                        id="fakultas_terlapor"
                                        name="fakultas_terlapor"
                                        class="form-control cc-origin"
                                        data-role="terlapor"
                                        required
                                    >

                                        <option value="">
                                            Pilih asal terlapor
                                        </option>

                                        <optgroup label="Fakultas">

                                            @foreach (array_keys($daftarProdi) as $fakultas)

                                                <option
                                                    value="{{ $fakultas }}"
                                                    @selected(old('fakultas_terlapor') === $fakultas)
                                                >
                                                    {{ $fakultas }}
                                                </option>

                                            @endforeach

                                        </optgroup>

                                        <optgroup label="Biro dan Unit Kerja">

                                            @foreach ($daftarUnit as $unit)

                                                <option
                                                    value="{{ $unit }}"
                                                    @selected(old('fakultas_terlapor') === $unit)
                                                >
                                                    {{ $unit }}
                                                </option>

                                            @endforeach

                                        </optgroup>

                                        <option
                                            value="lainnya"
                                            @selected(old('fakultas_terlapor') === 'lainnya')
                                        >
                                            Lainnya
                                        </option>

                                    </select>

                                </div>


                                {{-- ASAL TERLAPOR LAINNYA --}}

                                <div
                                    class="form-group"
                                    id="asalTerlaporLainnyaGroup"
                                    hidden
                                >

                                    <label for="asal_terlapor_lainnya">
                                        Tuliskan Asal Terlapor
                                        <span class="required">*</span>
                                    </label>

                                    <input
                                        type="text"
                                        id="asal_terlapor_lainnya"
                                        name="asal_terlapor_lainnya"
                                        class="form-control"
                                        maxlength="150"
                                        value="{{ old('asal_terlapor_lainnya') }}"
                                        placeholder="Masukkan asal terlapor"
                                    >

                                </div>


                                {{-- PROGRAM STUDI TERLAPOR --}}

                                <div
                                    class="form-group"
                                    id="prodiTerlaporGroup"
                                >

                                    <label for="prodi_terlapor">
                                        Program Studi (TERLAPOR)
                                        <span class="required terlapor-required-mark">*</span>
                                    </label>

                                    <select
                                        id="prodi_terlapor"
                                        name="prodi_terlapor"
                                        class="form-control cc-prodi"
                                        data-role="terlapor"
                                        data-old="{{ old('prodi_terlapor') }}"
                                    >

                                        <option value="">
                                            Pilih asal fakultas dahulu
                                        </option>

                                    </select>

                                </div>


                                {{-- JENIS KELAMIN TERLAPOR --}}

                                <div class="form-group">

                                    <label>
                                        Jenis Kelamin (TERLAPOR)
                                        <span class="required terlapor-required-mark">*</span>
                                    </label>

                                    <div class="radio-options">

                                        @foreach ($pilihanGender as $value => $label)

                                            <label>

                                                <input
                                                    type="radio"
                                                    name="jenis_kelamin_terlapor"
                                                    value="{{ $value }}"
                                                    @checked(old('jenis_kelamin_terlapor') === $value)
                                                    required
                                                >

                                                {{ $label }}

                                            </label>

                                        @endforeach

                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>


                    {{-- ========================================
                         TAHAP 4: DETAIL DAN BUKTI
                         ======================================== --}}

                    <div
                        class="form-panel"
                        data-step="4"
                        hidden
                    >

                        <div class="section-heading detail-final-heading">

                            <h3>
                                Detail Kejadian, Bukti &amp; Pernyataan
                            </h3>

                            <p>
                                Jelaskan kejadian, lampirkan bukti
                                jika tersedia, dan isi pernyataan pelapor.
                            </p>

                        </div>


                        <div class="detail-final-grid">

                            {{-- TANGGAL KEJADIAN --}}

                            <div class="form-group detail-date-group">

                                <label for="tanggal_kejadian">
                                    Tanggal Kejadian
                                    <span class="required">*</span>
                                </label>

                                <input
                                    type="date"
                                    id="tanggal_kejadian"
                                    name="tanggal_kejadian"
                                    class="form-control"
                                    value="{{ old('tanggal_kejadian') }}"
                                    max="{{ now()->toDateString() }}"
                                    required
                                >

                            </div>


                            {{-- PERNYATAAN PELAPOR --}}

                            <div class="form-group detail-statement-group">

                                <label for="pernyataan">
                                    Pernyataan Pelapor
                                    <span class="required">*</span>
                                </label>

                                <div class="statement-box">

                                    <p>
                                        Saya menyatakan bahwa informasi
                                        yang saya berikan adalah benar
                                        sesuai pengetahuan saya.

                                        Saya bersedia mengikuti proses
                                        sesuai prosedur yang berlaku
                                        dan memberikan informasi tambahan
                                        bila diperlukan.
                                    </p>

                                    <label class="statement-checkbox">

                                        <input
                                            type="checkbox"
                                            id="pernyataan"
                                            name="pernyataan"
                                            value="1"
                                            @checked(old('pernyataan'))
                                            required
                                        >

                                        <span>
                                            Ya, saya menyetujui
                                            pernyataan di atas.
                                        </span>

                                    </label>

                                </div>

                            </div>


                            {{-- URAIAN KEJADIAN --}}

                            <div class="form-group detail-description-group">

                                <label for="uraian_kejadian">
                                    Uraian Kejadian / Permasalahan
                                    <span class="required">*</span>
                                </label>

                                <textarea
                                    id="uraian_kejadian"
                                    name="uraian_kejadian"
                                    class="form-control"
                                    rows="5"
                                    maxlength="5000"
                                    placeholder="Ceritakan kejadian atau permasalahan secara jelas..."
                                    required
                                >{{ old('uraian_kejadian') }}</textarea>

                                <small class="field-hint">
                                    Tuliskan kronologi, lokasi, dan informasi
                                    lainnya yang dianggap penting.

                                </small>

                            </div>


                            {{-- LAMPIRAN BUKTI --}}

                            <div class="form-group detail-evidence-group">

                                <label for="bukti">

                                    Lampiran Bukti

                                    <span class="optional-label">
                                        (jika tersedia)
                                    </span>

                                </label>

                                <div class="upload-box">

                                    <span
                                        class="upload-icon"
                                        aria-hidden="true"
                                    >
                                        ⇧
                                    </span>

                                    <strong>
                                        Lampirkan bukti pendukung
                                    </strong>

                                    <p id="buktiUploadHint">
                                        Maksimal 10 file, 50 MB per file, total 200 MB.
                                        JPG, JPEG, PNG, PDF, ZIP, MP3, WAV, M4A, MP4, MOV, WEBM.
                                    </p>

                                    <input
                                        type="file"
                                        id="bukti"
                                        name="bukti[]"
                                        accept=".jpg,.jpeg,.png,.pdf,.zip,.mp3,.wav,.m4a,.mp4,.mov,.webm"
                                        aria-describedby="buktiUploadHint fileError"
                                        multiple
                                    >

                                    <button
                                        type="button"
                                        id="addEvidenceButton"
                                        class="evidence-add-button"
                                        aria-controls="bukti evidenceFileList"
                                        hidden
                                    >
                                        <span aria-hidden="true">+</span>
                                        Upload File
                                    </button>

                                </div>

                                <p
                                    id="fileError"
                                    class="file-error"
                                    role="alert"
                                    hidden
                                ></p>

                                {{-- DAFTAR LAMPIRAN DINAMIS --}}
                                <div
                                    id="evidenceSelection"
                                    class="evidence-selection"
                                    hidden
                                >
                                    <div
                                        class="evidence-summary"
                                        role="status"
                                        aria-live="polite"
                                        aria-atomic="true"
                                    >
                                        <span id="evidenceFileCount">0 file dipilih</span>
                                        <span id="evidenceTotalSize">0 MB / 200 MB</span>
                                    </div>

                                    <ul
                                        id="evidenceFileList"
                                        class="evidence-file-list"
                                        aria-label="Daftar lampiran bukti terpilih"
                                    ></ul>
                                </div>

                            </div>

                        </div>


                        {{-- INFORMASI PENGIRIMAN --}}

                        @auth

                            <div class="submission-note detail-final-note">
                                Setelah dikirim, laporan akan tersimpan
                                dan dapat dipantau melalui halaman Tracking.
                            </div>

                        @else

                            <div class="submission-note detail-final-note">
                                Kamu perlu login sebelum mengirimkan laporan.
                            </div>

                        @endauth

                    </div>


                    {{-- ========================================
                         6. NAVIGASI EMPAT TAHAP
                         ======================================== --}}

                    <div class="form-actions">

                        <button
                            type="button"
                            class="btn-back"
                            id="prevStep"
                            disabled
                        >
                            ← Kembali
                        </button>

                        <span
                            class="step-counter"
                            id="stepCounter"
                            aria-live="polite"
                        >
                            Langkah 1 dari 4
                        </span>

                        <button
                            type="button"
                            class="btn-submit"
                            id="nextStep"
                        >
                            Selanjutnya →
                        </button>

                        <button
                            type="submit"
                            class="btn-submit"
                            id="submitStep"
                            @guest disabled @endguest
                            hidden
                        >
                            Kirim Pengaduan →
                        </button>

                    </div>

                </form>

            </section>

        </div>

    </main>


    {{-- ========================================================
         7. POPUP LAPORAN BERHASIL
         ======================================================== --}}

    @if (session('pengaduan_success'))

        @php
            $pelaporKorban =
                session('pengaduan_hubungan') === 'korban';

            $urlPemeriksaanAwal = route('dass21.index', [
                'sumber' => 'pengaduan',
                'pengaduan_id' => session('pengaduan_id'),
            ]);
        @endphp

        <div
            class="success-modal-overlay"
            id="successModal"
            role="presentation"
            data-requires-assessment="{{ $pelaporKorban ? 'true' : 'false' }}"
        >

            <div
                class="success-modal"
                role="dialog"
                aria-modal="true"
                aria-labelledby="successModalTitle"
                aria-describedby="successModalDescription"
                tabindex="-1"
            >

                {{-- TOMBOL TUTUP UNTUK NON-KORBAN --}}

                <button
                    type="button"
                    class="success-modal-close"
                    id="closeSuccessModal"
                    aria-label="Tutup popup"
                    @if ($pelaporKorban) hidden @endif
                >
                    &times;
                </button>


                {{-- IKON SUKSES --}}

                <div
                    class="success-modal-icon"
                    aria-hidden="true"
                >
                    ✓
                </div>


                {{-- JUDUL SUKSES --}}

                <h2 id="successModalTitle">
                    Laporan Berhasil Direkam!
                </h2>


                {{-- DESKRIPSI SUKSES --}}

                <p id="successModalDescription">
                    Terima kasih telah menyampaikan laporan.

                    Laporan Anda berhasil diterima oleh sistem
                    CampusCare dan akan diproses oleh tim terkait.
                </p>


                {{-- NOMOR TRACKING --}}

                <div class="success-tracking-box">

                    <span class="success-tracking-label">
                        Nomor Tracking Anda
                    </span>

                    <strong id="successTrackingNumber">
                        {{ session('pengaduan_success') }}
                    </strong>

                    <button
                        type="button"
                        id="copyTrackingNumber"
                        class="success-copy-btn"
                    >
                        Salin Nomor
                    </button>

                </div>


                {{-- INFORMASI PEMERIKSAAN AWAL --}}

                @if ($pelaporKorban)

                    <div class="success-assessment-info">

                        <strong class="success-assessment-title">
                            Tahap Selanjutnya: Pemeriksaan Awal
                        </strong>

                        <p>
                            Sebagai pelapor yang merupakan korban,
                            kamu wajib menyelesaikan Pemeriksaan Awal
                            setelah mengirim pengaduan.

                            Pemeriksaan ini membantu mengenali
                            kondisi emosional yang kamu alami
                            sebagai informasi pendukung dalam
                            proses penanganan.
                        </p>

                    </div>


                    {{-- URUTAN PROSES --}}

                    <div class="success-assessment-steps">

                        <p class="assessment-step-done">
                            ✓ 1. Pengaduan berhasil dikirim
                        </p>

                        <p class="assessment-step-current">
                            → 2. Selesaikan Pemeriksaan Awal
                        </p>

                        <p class="assessment-step-next">
                            3. Pantau perkembangan laporan melalui Tracking
                        </p>

                    </div>

                @endif


                {{-- TOMBOL TINDAK LANJUT --}}

                <div class="success-modal-actions">

                    @if ($pelaporKorban)

                        <a
                            href="{{ $urlPemeriksaanAwal }}"
                            class="success-btn-dass"
                        >
                            Lanjut ke Pemeriksaan Awal →
                        </a>

                    @else

                        <a
                            href="{{ route('tracking.index') }}"
                            class="success-btn-tracking"
                        >
                            Lihat Tracking →
                        </a>

                    @endif


                    {{-- TOMBOL TUTUP TETAP ADA DI DOM --}}

                    <button
                        type="button"
                        id="dismissSuccessModal"
                        class="success-btn-close"
                        @if ($pelaporKorban) hidden @endif
                    >
                        Tutup
                    </button>

                </div>


                {{-- CATATAN PENUTUP --}}

                @if ($pelaporKorban)

                    <p class="success-modal-note">
                        Pemeriksaan terdiri dari 21 pertanyaan
                        berdasarkan pengalaman selama tujuh hari
                        terakhir dan bukan merupakan diagnosis.

                        Simpan nomor tracking untuk memantau
                        perkembangan laporan.
                    </p>

                @else

                    <p class="success-modal-note">
                        Simpan nomor tracking untuk memudahkan
                        pemantauan perkembangan laporan.
                    </p>

                @endif

            </div>

        </div>

    @endif

    {{-- KONFIRMASI HAPUS LAMPIRAN BUKTI --}}
    <dialog id="removeEvidenceDialog"
        class="evidence-delete-dialog"
        aria-labelledby="removeEvidenceTitle"
        aria-describedby="removeEvidenceDescription">
        <div class="evidence-delete-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 10v6M14 10v6"/>
            </svg>
        </div>
        <h2 id="removeEvidenceTitle">Hapus Lampiran?</h2>
        <p id="removeEvidenceDescription">Apakah Anda yakin ingin menghapus lampiran berikut?</p>
        <div class="evidence-delete-file">
            <strong id="removeEvidenceName"></strong>
            <span id="removeEvidenceSize"></span>
        </div>
        <p>Lampiran ini tidak akan disertakan dalam pengaduan Anda.</p>
        <div class="evidence-delete-actions">
            <button type="button" id="cancelRemoveEvidence" autofocus>Batal</button>
            <button type="button" id="confirmRemoveEvidence">Ya, Hapus</button>
        </div>
    </dialog>

</body>

</html>
