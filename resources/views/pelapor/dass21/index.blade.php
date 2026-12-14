<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>Pemeriksaan Awal | CampusCare</title>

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
        'resources/css/dass21.css',
        'resources/js/dass21.js',
        'resources/js/navbar.js',
    ])

    @php
        /*
        |--------------------------------------------------------------------------
        | KONTEKS PEMERIKSAAN
        |--------------------------------------------------------------------------
        */

        $sumberPemeriksaan =
            $sumberPemeriksaan ?? 'pengaduan';

        $pengaduanId = $pengaduanId ?? null;

        $dariPengaduan =
            $sumberPemeriksaan === 'pengaduan';

        $pemeriksaanSelesai = isset($hasilId) && $pengaduanId !== null;

        /*
        |--------------------------------------------------------------------------
        | DAFTAR 21 PERTANYAAN
        |--------------------------------------------------------------------------
        | Nomor, isi pertanyaan, urutan, dan subskala
        | tetap sesuai dengan kode asli.
        */

        $questions = [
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
        | PEMBAGIAN PERTANYAAN
        |--------------------------------------------------------------------------
        | Lima bagian:
        | Bagian 1: Pertanyaan 1-4
        | Bagian 2: Pertanyaan 5-8
        | Bagian 3: Pertanyaan 9-12
        | Bagian 4: Pertanyaan 13-16
        | Bagian 5: Pertanyaan 17-21
        */

        $questionPages = [
            array_slice($questions, 0, 4),
            array_slice($questions, 4, 4),
            array_slice($questions, 8, 4),
            array_slice($questions, 12, 4),
            array_slice($questions, 16, 5),
        ];
    @endphp

</head>

<body class="campuscare-dass21">

    {{-- ========================================================
         1. NAVBAR GLOBAL CAMPUSCARE
         ======================================================== --}}

    <div @if ($pemeriksaanSelesai) inert aria-hidden="true" @endif>
    @include('partials.navbar')


    {{-- ========================================================
         2. BANNER PEMERIKSAAN AWAL
         ======================================================== --}}

    <section
        class="hero-section hero-section-compact"
        aria-labelledby="dassHeroTitle"
    >

        <div class="hero-container">

            <div class="hero-content">

                <div class="hero-label">
                    PEMERIKSAAN AWAL
                </div>

                <h1
                    class="hero-title"
                    id="dassHeroTitle"
                >
                    Pemeriksaan Awal
                </h1>

                <p class="hero-description">
                    Kenali kondisi emosional dan psikologismu
                    melalui beberapa pertanyaan sederhana
                    sebagai langkah awal untuk mendapatkan
                    dukungan yang sesuai.
                </p>

            </div>

        </div>

    </section>


    {{-- ========================================================
         3. KONTEN UTAMA
         ======================================================== --}}

    <main class="dass-main dass-main-wide">

        {{-- ================================================
             3.1 PESAN ERROR SISTEM
             ================================================ --}}

        @if (session('error_dass'))

            <div
                class="alert alert-danger dass-system-alert"
                role="alert"
            >
                {{ session('error_dass') }}
            </div>

        @endif


        {{-- ================================================
             3.2 PESAN ERROR VALIDASI
             ================================================ --}}

        @if ($errors->any())

            <div
                class="alert alert-danger dass-validation-alert"
                role="alert"
            >

                <strong>
                    Pemeriksaan belum dapat dikirim.
                </strong>

                <p>
                    Periksa kembali jawaban dan
                    informasi pemeriksaan kamu.
                </p>

                <ul>

                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach

                </ul>

            </div>

        @endif


        {{-- ====================================================
             4. CARD UTAMA PEMERIKSAAN AWAL
             ==================================================== --}}

        <section
            class="dass-card dass-card-wide"
            id="dassCard"
            aria-labelledby="dassCardTitle"
        >

            {{-- ================================================
                 4.1 HEADER PEMERIKSAAN
                 ================================================ --}}

            <div class="dass-card-header dass-card-header-clean">

                <div class="dass-header-content">

                    <h2 id="dassCardTitle">
                        Pemeriksaan Awal
                    </h2>

                    <p>
                        Pemeriksaan awal untuk memahami
                        kondisi emosional dan psikologis kamu.
                    </p>

                </div>

            </div>


            {{-- =================================================
                 5. EMPAT CARD INFORMASI
                 LAYOUT GRID 2 KOLOM × 2 BARIS
                 ================================================= --}}

            <div class="dass-info-grid">

                {{-- ============================================
                     CARD 1: APA ITU PEMERIKSAAN AWAL?
                     ============================================ --}}

                <article
                    class="dass-information dass-info-card dass-info-about"
                    aria-labelledby="dassInfoAboutTitle"
                >

                    <span
                        class="info-icon dass-info-card-icon"
                        aria-hidden="true"
                    >

                        <svg
                            width="26"
                            height="26"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 11v5"/>
                            <path d="M12 7.5h.01"/>
                        </svg>

                    </span>

                    <div class="dass-info-card-content">

                        <h3 id="dassInfoAboutTitle">
                            Apa Itu Pemeriksaan Awal?
                        </h3>

                        <p>
                            Serangkaian pertanyaan untuk membantu
                            mengenali kondisi emosional dan psikologis,
                            seperti gejala depresi, kecemasan, dan stres.
                        </p>

                        <p>
                            Hasilnya menjadi informasi awal untuk
                            membantu menentukan kebutuhan dukungan,
                            termasuk pendampingan psikologis.
                        </p>

                    </div>

                </article>


                {{-- ============================================
                     CARD 2: KONTEKS PEMERIKSAAN
                     ============================================ --}}

                <article
                    class="dass-alert dass-info-card dass-info-context"
                    aria-labelledby="dassInfoContextTitle"
                >

                    <span
                        class="alert-icon dass-info-card-icon"
                        aria-hidden="true"
                    >

                        <svg
                            width="26"
                            height="26"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <rect
                                x="5"
                                y="4"
                                width="14"
                                height="17"
                                rx="2"
                            />
                            <rect
                                x="9"
                                y="2.5"
                                width="6"
                                height="4"
                                rx="1"
                            />
                            <path d="M9 11h6"/>
                            <path d="M9 15h6"/>
                        </svg>

                    </span>

                    <div class="alert-content dass-info-card-content">

                        @if ($dariPengaduan)

                            <h3 id="dassInfoContextTitle">
                                Pemeriksaan Awal Setelah Pengaduan
                            </h3>

                            <p>
                                Laporan pengaduanmu telah berhasil
                                dikirim. Sebagai pelapor yang
                                merupakan korban, kamu perlu
                                menyelesaikan Pemeriksaan Awal.
                            </p>

                            <p>
                                Hasilnya membantu mengenali kondisi
                                emosional setelah kejadian dan menjadi
                                informasi pendukung dalam proses
                                penanganan serta pendampingan psikologis
                                apabila diperlukan.
                            </p>

                        @endif

                    </div>

                </article>


                {{-- ============================================
                     CARD 3: PETUNJUK PENGISIAN
                     ============================================ --}}

                <article
                    class="dass-instructions dass-info-card dass-info-instructions"
                    aria-labelledby="dassInstructionsTitle"
                >

                    <span
                        class="dass-info-card-icon dass-instructions-icon"
                        aria-hidden="true"
                    >

                        <svg
                            width="26"
                            height="26"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path d="M9 6h11"/>
                            <path d="M9 12h11"/>
                            <path d="M9 18h11"/>
                            <path d="m4 6 1 1 2-2"/>
                            <path d="m4 12 1 1 2-2"/>
                            <path d="m4 18 1 1 2-2"/>
                        </svg>

                    </span>

                    <div class="dass-info-card-content">

                        <h3 id="dassInstructionsTitle">
                            Petunjuk Pengisian
                        </h3>

                        <p>
                            Bacalah setiap pernyataan dengan saksama.
                            Pilih angka yang paling menggambarkan
                            kondisi kamu selama satu minggu terakhir.
                        </p>

                        <p>
                            Tidak ada jawaban benar atau salah.
                            Jawablah dengan jujur dan pastikan
                            seluruh 21 pertanyaan terisi.
                        </p>


                        {{-- SKALA PENILAIAN 0 SAMPAI 3 --}}

                        <div
                            class="scale-legend scale-legend-horizontal"
                            aria-label="Keterangan skala jawaban"
                        >

                            <div class="legend-item">

                                <span class="legend-number">
                                    0
                                </span>

                                <span>
                                    Tidak pernah
                                </span>

                            </div>


                            <div class="legend-item">

                                <span class="legend-number">
                                    1
                                </span>

                                <span>
                                    Kadang-kadang
                                </span>

                            </div>


                            <div class="legend-item">

                                <span class="legend-number">
                                    2
                                </span>

                                <span>
                                    Cukup sering
                                </span>

                            </div>


                            <div class="legend-item">

                                <span class="legend-number">
                                    3
                                </span>

                                <span>
                                    Sangat sering /
                                    hampir selalu
                                </span>

                            </div>

                        </div>

                    </div>

                </article>


                {{-- ============================================
                     CARD 4: INFORMASI PENTING
                     ============================================ --}}

                <article
                    class="dass-information dass-info-card dass-info-important"
                    aria-labelledby="dassInfoImportantTitle"
                >

                    <span
                        class="info-icon dass-info-card-icon"
                        aria-hidden="true"
                    >

                        <svg
                            width="26"
                            height="26"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.9"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        >
                            <path
                                d="M10.3 3.8 2.4 17.5A2 2 0 0 0 4.1 20.5h15.8a2 2 0 0 0 1.7-3L13.7 3.8a2 2 0 0 0-3.4 0Z"
                            />
                            <path d="M12 9v4"/>
                            <path d="M12 17h.01"/>
                        </svg>

                    </span>

                    <div class="dass-info-card-content">

                        <h3 id="dassInfoImportantTitle">
                            Informasi Penting
                        </h3>

                        <p>
                            Pemeriksaan Awal digunakan untuk
                            mengenali gejala yang sedang dialami,
                            bukan untuk menetapkan diagnosis
                            medis maupun psikologis.
                        </p>

                        <p>
                            Hasil pemeriksaan tidak menggantikan
                            penilaian psikolog atau tenaga
                            kesehatan profesional.
                        </p>

                    </div>

                </article>

            </div>


            {{-- =================================================
                 6. FORM PEMERIKSAAN AWAL
                 ================================================= --}}

            @if (!$pemeriksaanSelesai)
            <form
                id="dass21Form"
                method="POST"
                action="{{ route('dass21.store') }}"
                novalidate
            >

                @csrf


                {{-- ============================================
                     6.1 KONTEKS PEMERIKSAAN
                     ============================================ --}}

                <input
                    type="hidden"
                    name="sumber_pemeriksaan"
                    value="{{ $sumberPemeriksaan }}"
                >

                <input
                    type="hidden"
                    name="pengaduan_id"
                    value="{{ $pengaduanId }}"
                >


                {{-- ============================================
                     6.2 PROGRESS BAR
                     ============================================ --}}

                <div
                    class="dass-progress"
                    aria-label="Progres pemeriksaan awal"
                >

                    <div class="progress-heading">

                        <span id="progressTitle">
                            Bagian 1 dari 5
                        </span>

                        <span id="progressPercent">
                            20%
                        </span>

                    </div>

                    <div class="progress-bar-track">

                        <div
                            class="progress-bar-fill"
                            id="progressBarFill"
                            role="progressbar"
                            aria-label="Progres bagian pemeriksaan"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            aria-valuenow="20"
                        ></div>

                    </div>

                    <p id="progressDescription">
                        Pertanyaan 1–4 dari 21
                    </p>

                </div>


                {{-- ============================================
                     6.3 LIMA BAGIAN PERTANYAAN
                     ============================================ --}}

                @foreach ($questionPages as $pageIndex => $pageQuestions)

                    <div
                        class="dass-step {{ $pageIndex === 0 ? 'active' : '' }}"
                        data-step="{{ $pageIndex + 1 }}"
                        @if ($pageIndex !== 0)
                            hidden
                        @endif
                    >

                        {{-- HEADER TABEL --}}

                        <div class="dass-question-table-heading">

                            <span class="table-heading-number">
                                No.
                            </span>

                            <span class="table-heading-statement">
                                Pernyataan
                            </span>

                            <span class="table-heading-score">

                                <strong>0</strong>

                                <small>
                                    Tidak pernah
                                </small>

                            </span>

                            <span class="table-heading-score">

                                <strong>1</strong>

                                <small>
                                    Kadang-kadang
                                </small>

                            </span>

                            <span class="table-heading-score">

                                <strong>2</strong>

                                <small>
                                    Cukup sering
                                </small>

                            </span>

                            <span class="table-heading-score">

                                <strong>3</strong>

                                <small>
                                    Sangat sering /
                                    hampir selalu
                                </small>

                            </span>

                        </div>


                        {{-- ====================================
                             DAFTAR PERTANYAAN
                             ==================================== --}}

                        @foreach ($pageQuestions as $question)

                            <fieldset
                                class="question-card question-card-row"
                                data-question="{{ $question['number'] }}"
                            >

                                <legend class="sr-only">
                                    Pertanyaan {{ $question['number'] }}:
                                    {{ $question['text'] }}
                                </legend>


                                <div class="question-content question-content-row">

                                    {{-- NOMOR PERTANYAAN --}}

                                    <div class="question-number">
                                        {{ $question['number'] }}
                                    </div>


                                    {{-- PERNYATAAN --}}

                                    <p class="question-text">
                                        {{ $question['text'] }}
                                    </p>


                                    {{-- PILIHAN JAWABAN 0-3 --}}

                                    <div
                                        class="answer-options answer-options-horizontal"
                                        role="group"
                                        aria-label="Pilihan jawaban pertanyaan {{ $question['number'] }}"
                                    >

                                        @for ($score = 0; $score <= 3; $score++)

                                            <label class="answer-option">

                                                <input
                                                    type="radio"
                                                    name="jawaban[{{ $question['number'] }}]"
                                                    value="{{ $score }}"
                                                    aria-label="Pertanyaan {{ $question['number'] }}, nilai {{ $score }}"
                                                    @checked(
                                                        (string) old(
                                                            'jawaban.' . $question['number']
                                                        ) === (string) $score
                                                    )
                                                    required
                                                >

                                                <span
                                                    class="radio-circle"
                                                    aria-hidden="true"
                                                ></span>

                                                <span class="answer-value">
                                                    {{ $score }}
                                                </span>

                                            </label>

                                        @endfor

                                    </div>

                                </div>


                                {{-- ERROR JAWABAN --}}

                                <p
                                    class="question-error"
                                    hidden
                                >
                                    Pilih salah satu jawaban
                                    untuk pertanyaan ini.
                                </p>

                            </fieldset>

                        @endforeach

                    </div>

                @endforeach


                {{-- ============================================
                     6.4 NAVIGASI PEMERIKSAAN
                     ============================================ --}}

                <div class="dass-actions">

                    <button
                        type="button"
                        id="prevDassStep"
                        class="btn-dass-back"
                        disabled
                    >
                        ← Kembali
                    </button>

                    <span
                        class="dass-step-counter"
                        id="dassStepCounter"
                        aria-live="polite"
                    >
                        1 / 5
                    </span>

                    <button
                        type="button"
                        id="nextDassStep"
                        class="btn-dass-next"
                    >
                        Selanjutnya →
                    </button>

                    <button
                        type="submit"
                        id="submitDass"
                        class="btn-dass-next"
                        disabled
                        hidden
                    >
                        Kirim Jawaban →
                    </button>

                </div>

            </form>
            @else
                <p class="dass-completed-message">Seluruh 21 pertanyaan telah selesai dijawab.</p>
            @endif


            {{-- =================================================
                 7. INFORMASI PRIVASI
                 ================================================= --}}

            <div class="dass-privacy">

                <span aria-hidden="true">

                    <svg
                        width="18"
                        height="18"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                    >
                        <path
                            d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"
                        />
                    </svg>

                </span>

                <p>
                    Jawaban dan hasil Pemeriksaan Awal merupakan
                    informasi pribadi. Akses terhadap data tersebut
                    dibatasi berdasarkan hak akses yang ditetapkan
                    dalam sistem CampusCare.
                </p>

            </div>

        </section>

    </main>

    </div>

    @if ($pemeriksaanSelesai)
        <div class="dass-success-overlay">
            <section class="dass-success-modal" role="dialog" aria-modal="true"
                aria-labelledby="dassSuccessTitle" aria-describedby="dassSuccessDescription">
                <div class="dass-success-icon" aria-hidden="true">✓</div>
                <h2 id="dassSuccessTitle">Pemeriksaan Awal Berhasil!</h2>
                <p id="dassSuccessDescription">Terima kasih telah menyelesaikan Pemeriksaan Awal. Jawaban Anda telah berhasil disimpan.</p>
                <div class="dass-success-question">
                    <h3>Apakah Anda membutuhkan pendampingan psikologis?</h3>
                    <p>Silakan pilih sesuai kebutuhan Anda saat ini.</p>
                </div>
                <form method="POST" action="{{ route('dass21.pendampingan.store', ['hasil' => $hasilId]) }}" class="dass-success-actions">
                    @csrf
                    @error('membutuhkan_pendampingan')
                        <p role="alert">{{ $message }}</p>
                    @enderror
                    <button type="submit" name="membutuhkan_pendampingan" value="1" class="dass-success-yes" autofocus>Ya, saya membutuhkan</button>
                    <button type="submit" name="membutuhkan_pendampingan" value="0" class="dass-success-no">Tidak, lanjut ke Tracking</button>
                </form>
                <p class="dass-success-privacy">Informasi pemeriksaan Anda dijaga kerahasiaannya.</p>
            </section>
        </div>
    @endif

</body>

</html>
