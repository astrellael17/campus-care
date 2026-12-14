{{-- Tampilan hasil lama dipertahankan, tetapi tidak pernah dirender untuk pelapor. --}}
@php
    abort(403, 'Akses hasil Pemeriksaan Awal dinonaktifkan.');
@endphp
@if (false)
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>Hasil Pemeriksaan Awal | CampusCare</title>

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
        'resources/css/beranda.css',
        'resources/css/navbar.css',
        'resources/css/hasil-dass.css',
        'resources/js/hasil-dass.js',
        'resources/js/navbar.js',
    ])

</head>

@php

    /*
    |--------------------------------------------------------------------------
    | 1. DATA HASIL PEMERIKSAAN AWAL
    |--------------------------------------------------------------------------
    | Seluruh skor dan kategori berasal dari record database.
    | Tidak menghitung ulang jawaban pemeriksaan.
    */

    $skorDepresi = (int) $hasil->skor_depresi;

    $skorKecemasan = (int) $hasil->skor_kecemasan;

    $skorStres = (int) $hasil->skor_stres;

    $kategoriDepresi = $hasil->kategori_depresi;

    $kategoriKecemasan = $hasil->kategori_kecemasan;

    $kategoriStres = $hasil->kategori_stres;

    $totalSkor =
        $skorDepresi +
        $skorKecemasan +
        $skorStres;

    $maksimalSkor = 126;

    $maksimalSubskala = 42;


    /*
    |--------------------------------------------------------------------------
    | 2. PERSENTASE GRAFIK
    |--------------------------------------------------------------------------
    */

    $persenDepresi = min(
        100,
        max(0, $skorDepresi / 42 * 100)
    );

    $persenKecemasan = min(
        100,
        max(0, $skorKecemasan / 42 * 100)
    );

    $persenStres = min(
        100,
        max(0, $skorStres / 42 * 100)
    );


    /*
    |--------------------------------------------------------------------------
    | 3. KATEGORI DAN CLASS BADGE
    |--------------------------------------------------------------------------
    */

    $badgeKategori = [
        'Normal' => 'normal',
        'Ringan' => 'ringan',
        'Sedang' => 'sedang',
        'Berat' => 'berat',
        'Sangat Berat' => 'sangat-berat',
    ];


    /*
    |--------------------------------------------------------------------------
    | 4. TANGGAL PEMERIKSAAN
    |--------------------------------------------------------------------------
    */

    $tanggalSkrining = $hasil->created_at
        ? $hasil->created_at
            ->copy()
            ->locale('id')
            ->translatedFormat('d F Y, H:i')
        : 'Tidak tersedia';


    /*
    |--------------------------------------------------------------------------
    | 5. IDENTITAS PEMERIKSAAN UNTUK PDF
    |--------------------------------------------------------------------------
    */

    $namaPengguna =
        $hasil->user?->name
        ?? auth()->user()?->name
        ?? 'Pengguna CampusCare';

    $kodeHasil = 'CC-PA-' .
        str_pad(
            (string) $hasil->id,
            4,
            '0',
            STR_PAD_LEFT
        );


    /*
    |--------------------------------------------------------------------------
    | 6. DATA TIGA SUBSKALA
    |--------------------------------------------------------------------------
    | Jenis warna dipisahkan dari data skor.
    | Warna halaman diatur oleh CSS.
    | Warna lama untuk data PDF tetap dipertahankan.
    */

    $dataSubskala = [
        [
            'nama' => 'Depresi',
            'slug' => 'depresi',
            'skor' => $skorDepresi,
            'kategori' => $kategoriDepresi,
            'persen' => $persenDepresi,
            'warna' => '#850f30',
        ],
        [
            'nama' => 'Kecemasan',
            'slug' => 'kecemasan',
            'skor' => $skorKecemasan,
            'kategori' => $kategoriKecemasan,
            'persen' => $persenKecemasan,
            'warna' => '#d97793',
        ],
        [
            'nama' => 'Stres',
            'slug' => 'stres',
            'skor' => $skorStres,
            'kategori' => $kategoriStres,
            'persen' => $persenStres,
            'warna' => '#e9a9bb',
        ],
    ];


    /*
    |--------------------------------------------------------------------------
    | 7. INTERPRETASI KATEGORI
    |--------------------------------------------------------------------------
    */

    $interpretasiKategori = [
        'Normal' =>
            'Skor berada dalam rentang normal berdasarkan batas kategori pada aspek ini.',

        'Ringan' =>
            'Skor berada pada kategori ringan dan menunjukkan adanya gejala yang perlu diperhatikan.',

        'Sedang' =>
            'Skor berada pada kategori sedang. Pemantauan kondisi dan konsultasi profesional dapat dipertimbangkan.',

        'Berat' =>
            'Skor berada pada kategori berat. Konsultasi dengan tenaga profesional dianjurkan untuk memperoleh penilaian lebih lanjut.',

        'Sangat Berat' =>
            'Skor berada pada kategori sangat berat. Penilaian dan dukungan dari tenaga profesional sangat dianjurkan.',
    ];

    foreach ($dataSubskala as &$subskala) {
        $subskala['interpretasi'] =
            $interpretasiKategori[
                $subskala['kategori']
            ] ?? 'Interpretasi kategori tidak tersedia.';
    }

    unset($subskala);


    /*
    |--------------------------------------------------------------------------
    | 8. KESIMPULAN PEMERIKSAAN
    |--------------------------------------------------------------------------
    | Menggunakan kategori yang tersimpan.
    | Tidak menentukan ulang kategori dari skor.
    */

    $tingkatKategori = [
        'Normal' => 0,
        'Ringan' => 1,
        'Sedang' => 2,
        'Berat' => 3,
        'Sangat Berat' => 4,
    ];

    $kategoriTertinggi = 0;

    $aspekPerhatian = [];

    foreach ($dataSubskala as $subskala) {

        $tingkat = $tingkatKategori[
            $subskala['kategori']
        ] ?? 0;

        if ($tingkat > $kategoriTertinggi) {
            $kategoriTertinggi = $tingkat;
        }

        if ($tingkat > 0) {
            $aspekPerhatian[] = $subskala['nama'];
        }
    }

    if ($kategoriTertinggi === 0) {

        $kesimpulanPdf =
            'Berdasarkan jawaban yang diberikan, skor pada '
            . 'aspek depresi, kecemasan, dan stres berada '
            . 'dalam rentang kategori normal. Hasil ini '
            . 'menggambarkan kondisi selama satu minggu '
            . 'terakhir dan tidak dapat digunakan untuk '
            . 'menetapkan diagnosis.';

    } else {

        $daftarAspek = implode(
            ', ',
            $aspekPerhatian
        );

        $kesimpulanPdf =
            'Berdasarkan jawaban yang diberikan, terdapat '
            . 'skor di luar kategori normal pada aspek '
            . $daftarAspek
            . '. Hasil pemeriksaan menunjukkan tingkat '
            . 'gejala yang perlu diperhatikan dan dapat '
            . 'menjadi bahan pertimbangan untuk memperoleh '
            . 'dukungan atau penilaian lebih lanjut dari '
            . 'tenaga profesional.';
    }


    /*
    |--------------------------------------------------------------------------
    | 9. REKOMENDASI TINDAK LANJUT
    |--------------------------------------------------------------------------
    */

    $rekomendasiPdf = [
        'Perhatikan perubahan suasana hati, pola tidur, dan kemampuan menjalankan aktivitas sehari-hari.',

        'Pertimbangkan konsultasi dengan psikolog atau tenaga profesional apabila keluhan menetap atau mengganggu aktivitas.',

        'Gunakan hasil pemeriksaan ini sebagai informasi pendukung ketika mengakses layanan konsultasi atau pendampingan.',
    ];


    /*
    |--------------------------------------------------------------------------
    | 10. DAFTAR 21 PERTANYAAN ASLI
    |--------------------------------------------------------------------------
    | Diperlukan untuk data PDF.
    | Nomor, isi, urutan, dan subskala tetap.
    */

    $daftarPertanyaan = [
        [
            'number' => 1,
            'scale' => 'S',
            'text' => 'Saya merasa sulit untuk tenang setelah sesuatu yang membuat saya kesal.',
        ],
        [
            'number' => 2,
            'scale' => 'A',
            'text' => 'Saya menyadari mulut saya terasa kering.',
        ],
        [
            'number' => 3,
            'scale' => 'D',
            'text' => 'Saya sama sekali tidak merasakan perasaan positif.',
        ],
        [
            'number' => 4,
            'scale' => 'A',
            'text' => 'Saya mengalami kesulitan bernapas (misalnya napas terengah-engah atau napas pendek tanpa sebab fisik).',
        ],
        [
            'number' => 5,
            'scale' => 'D',
            'text' => 'Saya merasa sulit untuk memulai melakukan sesuatu.',
        ],
        [
            'number' => 6,
            'scale' => 'S',
            'text' => 'Saya cenderung bereaksi berlebihan terhadap suatu situasi.',
        ],
        [
            'number' => 7,
            'scale' => 'A',
            'text' => 'Saya merasakan gemetar (misalnya pada tangan).',
        ],
        [
            'number' => 8,
            'scale' => 'S',
            'text' => 'Saya merasa banyak menghabiskan energi karena kecemasan.',
        ],
        [
            'number' => 9,
            'scale' => 'A',
            'text' => 'Saya merasa khawatir dengan situasi di mana saya mungkin panik dan mempermalukan diri sendiri.',
        ],
        [
            'number' => 10,
            'scale' => 'D',
            'text' => 'Saya merasa tidak ada yang bisa saya nantikan.',
        ],
        [
            'number' => 11,
            'scale' => 'S',
            'text' => 'Saya merasa mudah gelisah.',
        ],
        [
            'number' => 12,
            'scale' => 'S',
            'text' => 'Saya merasa sangat sulit untuk rileks.',
        ],
        [
            'number' => 13,
            'scale' => 'D',
            'text' => 'Saya merasa sedih dan tertekan.',
        ],
        [
            'number' => 14,
            'scale' => 'S',
            'text' => 'Saya tidak tahan jika ada sesuatu yang menghambat saya dari apa yang sedang saya lakukan.',
        ],
        [
            'number' => 15,
            'scale' => 'A',
            'text' => 'Saya merasa hampir panik.',
        ],
        [
            'number' => 16,
            'scale' => 'D',
            'text' => 'Saya tidak bisa antusias terhadap apapun.',
        ],
        [
            'number' => 17,
            'scale' => 'D',
            'text' => 'Saya merasa diri saya tidak berharga.',
        ],
        [
            'number' => 18,
            'scale' => 'S',
            'text' => 'Saya merasa mudah tersinggung.',
        ],
        [
            'number' => 19,
            'scale' => 'A',
            'text' => 'Saya merasakan detak jantung saya berubah tanpa melakukan aktivitas fisik (misalnya jantung berdegup kencang atau melambat).',
        ],
        [
            'number' => 20,
            'scale' => 'A',
            'text' => 'Saya merasa takut tanpa alasan yang jelas.',
        ],
        [
            'number' => 21,
            'scale' => 'D',
            'text' => 'Saya merasa hidup ini tidak berarti.',
        ],
    ];


    /*
    |--------------------------------------------------------------------------
    | 11. JAWABAN TERSIMPAN UNTUK PDF
    |--------------------------------------------------------------------------
    | Jawaban kosong tidak dianggap sebagai skor 0.
    */

    $jawabanTersimpan = is_array($hasil->jawaban)
        ? $hasil->jawaban
        : [];

    $jawabanPdf = [];

    foreach ($daftarPertanyaan as $pertanyaan) {

        $nomor = $pertanyaan['number'];

        $nilai = $jawabanTersimpan[
            (string) $nomor
        ] ?? $jawabanTersimpan[$nomor] ?? null;

        $nilaiValid =
            $nilai !== null &&
            in_array(
                (string) $nilai,
                ['0', '1', '2', '3'],
                true
            );

        $jawabanPdf[(string) $nomor] =
            $nilaiValid ? (int) $nilai : null;
    }


    /*
    |--------------------------------------------------------------------------
    | 12. INFORMASI SKALA JAWABAN
    |--------------------------------------------------------------------------
    */

    $skalaJawaban = [
        [
            'nilai' => 0,
            'label' => 'Tidak pernah',
        ],
        [
            'nilai' => 1,
            'label' => 'Kadang-kadang',
        ],
        [
            'nilai' => 2,
            'label' => 'Cukup sering',
        ],
        [
            'nilai' => 3,
            'label' => 'Sangat sering / hampir selalu',
        ],
    ];


    /*
    |--------------------------------------------------------------------------
    | 13. DATA LENGKAP UNTUK PDF
    |--------------------------------------------------------------------------
    | Struktur data ini tetap digunakan oleh hasil-dass.js.
    */

    $dataPdf = [
        'id' => $hasil->id,

        'kode_hasil' => $kodeHasil,

        'nama_pengguna' => $namaPengguna,

        'tanggal' => $tanggalSkrining,

        'judul' => 'Hasil Pemeriksaan Awal',

        'total' => $totalSkor,

        'maksimal_total' => $maksimalSkor,

        'maksimal_subskala' => $maksimalSubskala,

        'subskala' => $dataSubskala,

        'kesimpulan' => $kesimpulanPdf,

        'rekomendasi' => $rekomendasiPdf,

        'pertanyaan' => $daftarPertanyaan,

        'jawaban' => $jawabanPdf,

        'skala_jawaban' => $skalaJawaban,

        'sumber_pemeriksaan' =>
            $hasil->sumber_pemeriksaan
            ?? 'tidak_tersedia',

        'catatan_pengguna' => null,

        'disclaimer' =>
            'Pemeriksaan Awal merupakan alat skrining '
            . 'untuk mengenali gejala depresi, kecemasan, '
            . 'dan stres. Hasil pemeriksaan ini bukan '
            . 'diagnosis medis maupun psikologis dan '
            . 'tidak menggantikan penilaian tenaga profesional.',
    ];


    /*
    |--------------------------------------------------------------------------
    | 14. TUJUAN TINDAK LANJUT
    |--------------------------------------------------------------------------
    */

    $dariPengaduan =
        $hasil->sumber_pemeriksaan === 'pengaduan'
        && $hasil->pengaduan_id !== null;

    $urlTindakLanjut = $dariPengaduan
        ? route('tracking.index')
        : route('konsultasi.index');

    $labelTindakLanjut = $dariPengaduan
        ? 'Lihat Tracking →'
        : 'Lanjut ke Konsultasi →';

@endphp


<body class="hasil-body-override campuscare-hasil-dass">

    {{-- ========================================================
         15. NAVBAR GLOBAL CAMPUSCARE
         ======================================================== --}}

    @include('partials.navbar')


    {{-- ========================================================
         16. DATA JSON UNTUK PDF
         ========================================================
         Penting:
         Elemen ini merupakan data JSON, bukan JavaScript
         yang dieksekusi pada halaman.

         ID hasilPdfData dipertahankan karena digunakan
         oleh resources/js/hasil-dass.js.
         ======================================================== --}}

    <script
        type="application/json"
        id="hasilPdfData"
    >@json($dataPdf, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)</script>


    {{-- ========================================================
         17. KONTEN UTAMA HALAMAN HASIL
         ======================================================== --}}

    <main class="hasil-page-container">

        {{-- ================================================
             17.1 BANNER HASIL PEMERIKSAAN
             ================================================ --}}

        <section
            class="hasil-banner"
            aria-labelledby="hasilBannerTitle"
        >

            <span class="hasil-eyebrow">
                HASIL PEMERIKSAAN AWAL
            </span>

            <h1 id="hasilBannerTitle">
                Hasil Pemeriksaan Awal
            </h1>

            <p>
                Ringkasan kondisi emosionalmu berdasarkan
                jawaban mengenai pengalaman selama
                satu minggu terakhir.
            </p>

        </section>


        {{-- ================================================
             17.2 NOTIFIKASI BERHASIL
             ================================================ --}}

        @if (session('success'))

            <div
                class="hasil-success-message hasil-toast"
                id="hasilSuccessToast"
                role="status"
                aria-live="polite"
                aria-atomic="true"
            >

                <span
                    class="hasil-toast-icon"
                    aria-hidden="true"
                >
                    ✓
                </span>

                <p>
                    Hasil Pemeriksaan Awal berhasil disimpan.
                </p>

            </div>

        @endif


        {{-- ====================================================
             18. CARD UTAMA HASIL PEMERIKSAAN
             ==================================================== --}}

        <section
            class="hasil-card-main"
            aria-labelledby="hasilCardTitle"
        >

            {{-- ================================================
                 18.1 HEADER RINGKASAN
                 ================================================ --}}

            <header class="hasil-card-header">

                <span class="hasil-eyebrow hasil-card-eyebrow">
                    HASIL PEMERIKSAAN
                </span>

                <h2 id="hasilCardTitle">
                    Ringkasan Hasil Pemeriksaan Awal
                </h2>

                <p>
                    Pemeriksaan kondisi emosional
                    melalui 21 pertanyaan.
                </p>

                <div class="hasil-meta">

                    <span>

                        Tanggal Pemeriksaan:

                        <strong>
                            {{ $tanggalSkrining }}
                        </strong>

                    </span>

                    <span>

                        Nomor Hasil:

                        <strong>
                            #{{ $hasil->id }}
                        </strong>

                    </span>

                </div>

            </header>


            {{-- =================================================
                 19. EMPAT CARD RINGKASAN
                 LAYOUT 2 KOLOM × 2 BARIS
                 ================================================= --}}

            <div class="hasil-stats-grid">

                {{-- ============================================
                     CARD 1: TOTAL SKOR
                     ============================================ --}}

                <article class="hasil-stat-box hasil-stat-total">

                    <div
                        class="hasil-stat-icon"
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
                                d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"
                            />
                            <polyline points="14 2 14 8 20 8"/>
                            <path d="M8 13h8"/>
                            <path d="M8 17h8"/>
                        </svg>

                    </div>


                    <div class="hasil-stat-info">

                        <span class="label">
                            Total Skor Tersesuaikan
                        </span>

                        <div class="hasil-stat-value">

                            {{ $totalSkor }}

                            <span class="hasil-stat-max">
                                dari {{ $maksimalSkor }}
                            </span>

                        </div>

                    </div>

                </article>


                {{-- ============================================
                     CARD 2: DEPRESI
                     ============================================ --}}

                <article class="hasil-stat-box hasil-stat-depresi">

                    <div
                        class="hasil-stat-icon"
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
                                d="M20 16.58A5 5 0 0 0 18 7h-1.26A8 8 0 1 0 4 15.25"
                            />
                            <path d="M8 19v2"/>
                            <path d="M12 19v2"/>
                            <path d="M16 19v2"/>
                        </svg>

                    </div>


                    <div class="hasil-stat-info">

                        <span class="label">
                            Depresi
                        </span>

                        <div class="hasil-stat-value">

                            {{ $skorDepresi }}

                            <span
                                class="hasil-category-badge hasil-category-{{ $badgeKategori[$kategoriDepresi] ?? 'normal' }}"
                            >
                                {{ $kategoriDepresi }}
                            </span>

                        </div>

                    </div>

                </article>


                {{-- ============================================
                     CARD 3: KECEMASAN
                     ============================================ --}}

                <article class="hasil-stat-box hasil-stat-kecemasan">

                    <div
                        class="hasil-stat-icon"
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
                            <path d="M12 3v18"/>
                            <path
                                d="M12 5a5 5 0 0 0-7 5 4 4 0 0 0 1 7 4 4 0 0 0 6 2"
                            />
                            <path
                                d="M12 5a5 5 0 0 1 7 5 4 4 0 0 1-1 7 4 4 0 0 1-6 2"
                            />
                        </svg>

                    </div>


                    <div class="hasil-stat-info">

                        <span class="label">
                            Kecemasan
                        </span>

                        <div class="hasil-stat-value">

                            {{ $skorKecemasan }}

                            <span
                                class="hasil-category-badge hasil-category-{{ $badgeKategori[$kategoriKecemasan] ?? 'normal' }}"
                            >
                                {{ $kategoriKecemasan }}
                            </span>

                        </div>

                    </div>

                </article>


                {{-- ============================================
                     CARD 4: STRES
                     ============================================ --}}

                <article class="hasil-stat-box hasil-stat-stres">

                    <div
                        class="hasil-stat-icon"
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
                            <polygon
                                points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"
                            />
                        </svg>

                    </div>


                    <div class="hasil-stat-info">

                        <span class="label">
                            Stres
                        </span>

                        <div class="hasil-stat-value">

                            {{ $skorStres }}

                            <span
                                class="hasil-category-badge hasil-category-{{ $badgeKategori[$kategoriStres] ?? 'normal' }}"
                            >
                                {{ $kategoriStres }}
                            </span>

                        </div>

                    </div>

                </article>

            </div>


            {{-- =================================================
                 20. GRAFIK SKOR TIAP SUBSKALA
                 ================================================= --}}

            <section
                class="hasil-subscale-panel"
                aria-labelledby="hasilSubscaleTitle"
            >

                <div class="hasil-subscale-header">

                    <div>

                        <h3 id="hasilSubscaleTitle">
                            Skor Tiap Subskala
                        </h3>

                        <p>
                            Ringkasan skor depresi, kecemasan,
                            dan stres berdasarkan jawaban
                            Pemeriksaan Awal.
                        </p>

                    </div>

                    <span class="hasil-subscale-label">
                        3 Subskala
                    </span>

                </div>


                {{-- ============================================
                     20.1 DAFTAR GRAFIK DINAMIS
                     ============================================ --}}

                <div class="hasil-subscale-list">

                    @foreach ($dataSubskala as $subskala)

                        <div
                            class="hasil-subscale-item hasil-subscale-{{ $subskala['slug'] }}"
                        >

                            {{-- LABEL DAN NILAI --}}

                            <div class="hasil-subscale-top">

                                <div class="hasil-subscale-name">

                                    <span
                                        class="hasil-subscale-dot"
                                        aria-hidden="true"
                                    ></span>

                                    <strong>
                                        {{ $subskala['nama'] }}
                                    </strong>

                                </div>


                                <div class="hasil-subscale-result">

                                    <span
                                        class="hasil-category-badge hasil-category-{{ $badgeKategori[$subskala['kategori']] ?? 'normal' }}"
                                    >
                                        {{ $subskala['kategori'] }}
                                    </span>


                                    <span class="hasil-subscale-score">

                                        <strong>
                                            {{ $subskala['skor'] }}
                                        </strong>

                                        <small>
                                            / {{ $maksimalSubskala }}
                                        </small>

                                    </span>

                                </div>

                            </div>


                            {{-- =================================
                                 BATANG GRAFIK
                                 =================================
                                 data-percent digunakan untuk
                                 mengatur panjang grafik melalui
                                 hasil-dass.js, bukan CSS inline.
                                 ================================= --}}

                            <div
                                class="hasil-progress-track"
                                role="progressbar"
                                aria-label="Skor {{ $subskala['nama'] }}"
                                aria-valuemin="0"
                                aria-valuemax="{{ $maksimalSubskala }}"
                                aria-valuenow="{{ $subskala['skor'] }}"
                            >

                                <div
                                    class="hasil-progress-fill"
                                    data-percent="{{ $subskala['persen'] }}"
                                ></div>

                            </div>

                        </div>

                    @endforeach

                </div>


                {{-- ============================================
                     20.2 KETERANGAN GRAFIK
                     ============================================ --}}

                <div class="hasil-subscale-note">

                    <span
                        class="hasil-note-icon"
                        aria-hidden="true"
                    >
                        i
                    </span>

                    <p>
                        Setiap subskala memiliki rentang skor
                        tersesuaikan 0–42 dengan batas kategori
                        yang berbeda. Panjang batang menunjukkan
                        skor terhadap maksimum subskala,
                        bukan persentase diagnosis.
                    </p>

                </div>

            </section>


            {{-- =================================================
                 21. REKOMENDASI TINDAK LANJUT
                 ================================================= --}}

            <section
                class="hasil-recommendation"
                aria-labelledby="hasilRecommendationTitle"
            >

                <h3
                    class="hasil-rec-title"
                    id="hasilRecommendationTitle"
                >
                    Rekomendasi Tindak Lanjut
                </h3>

                <p class="hasil-rec-intro">
                    Beberapa langkah yang dapat dilakukan
                    setelah mengetahui hasil pemeriksaan.
                </p>


                <div class="hasil-rec-grid">

                    {{-- ========================================
                         REKOMENDASI 1
                         ======================================== --}}

                    <div class="hasil-rec-item">

                        <span
                            class="hasil-check-icon"
                            aria-hidden="true"
                        >
                            ✓
                        </span>

                        <span>
                            Konsultasikan hasil dengan psikolog
                            apabila keluhan mengganggu aktivitas.
                        </span>

                    </div>


                    {{-- ========================================
                         REKOMENDASI 2
                         ======================================== --}}

                    <div class="hasil-rec-item">

                        <span
                            class="hasil-check-icon"
                            aria-hidden="true"
                        >
                            ✓
                        </span>

                        <span>
                            Perhatikan pola tidur, suasana hati,
                            dan respons terhadap stres sehari-hari.
                        </span>

                    </div>


                    {{-- ========================================
                         REKOMENDASI 3
                         ======================================== --}}

                    <div class="hasil-rec-item">

                        <span
                            class="hasil-check-icon"
                            aria-hidden="true"
                        >
                            ✓
                        </span>

                        <span>
                            Simpan hasil pemeriksaan sebagai
                            informasi pendukung saat berkonsultasi.
                        </span>

                    </div>

                </div>

            </section>


            {{-- =================================================
                 22. INFORMASI PENTING
                 ================================================= --}}

            <aside class="hasil-disclaimer">

                <span
                    class="hasil-disclaimer-icon"
                    aria-hidden="true"
                >
                    i
                </span>

                <p>
                    <strong>Informasi Penting:</strong>

                    Pemeriksaan Awal digunakan untuk mengenali
                    gejala depresi, kecemasan, dan stres.

                    Hasil ini bukan diagnosis medis maupun
                    psikologis dan tidak menggantikan
                    penilaian tenaga profesional.
                </p>

            </aside>


            {{-- =================================================
                 23. TOMBOL AKSI
                 ================================================= --}}

            <div class="hasil-actions">

                {{-- ============================================
                     TOMBOL UNDUH HASIL PDF
                     ============================================ --}}

                <button
                    type="button"
                    id="hasilUnduhButton"
                    class="hasil-download-button"
                    aria-describedby="hasilUnduhError"
                >

                    <span
                        class="hasil-download-icon"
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
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <polyline points="7 10 12 15 17 10"/>
                            <line x1="12" y1="15" x2="12" y2="3"/>
                        </svg>

                    </span>

                    <span id="hasilUnduhText">
                        Unduh Hasil
                    </span>

                </button>


                {{-- ============================================
                     PEMERIKSAAN BARU DAN TINDAK LANJUT
                     ============================================ --}}

                <div class="hasil-actions-right">

                    <a
                        href="{{ route('dass21.index', [
                            'sumber' => 'konsultasi'
                        ]) }}"
                        class="hasil-btn-custom hasil-btn-outline"
                    >
                        Pemeriksaan Baru
                    </a>


                    <a
                        href="{{ $urlTindakLanjut }}"
                        class="hasil-btn-custom hasil-btn-primary"
                    >
                        {{ $labelTindakLanjut }}
                    </a>

                </div>

            </div>


            {{-- ================================================
                 24. ERROR UNDUH PDF
                 ================================================ --}}

            <p
                id="hasilUnduhError"
                class="hasil-download-error"
                role="alert"
                hidden
            ></p>

        </section>

    </main>

</body>

</html>
@endif
