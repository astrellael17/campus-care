@php
    // Manajemen Pendampingan Psikologis khusus Divisi Penanganan.
    abort_unless(auth()->user()?->is_active && auth()->user()?->role?->name === 'divisi_penanganan', 403);
@endphp

@extends('dashboard.layout')

@section('title', match ($mode ?? 'index') {
    'create' => 'Tambah Jadwal Pendampingan',
    'edit' => 'Edit Jadwal Pendampingan',
    'kelola-status' => 'Kelola Status Pendampingan',
    default => 'Manajemen Pendampingan Psikologis',
})

@section('content')

@php
    // ==========================================
    // KONFIGURASI HALAMAN
    // ==========================================

    $modeHalaman = $mode ?? 'index';

    $isFormJadwal = in_array(
        $modeHalaman,
        ['create', 'edit'],
        true
    );

    $isEditJadwal = $modeHalaman === 'edit';
    $isKelolaStatus = $modeHalaman === 'kelola-status';

    $tabAktif = $tab ?? 'tim';

    $bolehKelolaPermintaan =
        $bolehKelolaPermintaan ?? false;

    $totalTim = $statistik['total_tim'] ?? 0;
    $timAktif = $statistik['tim_aktif'] ?? 0;
    $jadwalTersedia = $statistik['jadwal_tersedia'] ?? 0;
    $permintaanMenunggu = $statistik['menunggu'] ?? 0;

    $labelStatusPermintaan = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'dijadwalkan' => 'Dijadwalkan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    $labelStatusJadwal = [
        'tersedia' => 'Tersedia',
        'penuh' => 'Penuh',
        'dibatalkan' => 'Dibatalkan',
    ];

    $urlDaftarTim = route(
        'dashboard.konsultasi.index',
        ['tab' => 'tim']
    );

    $urlDaftarJadwal = route(
        'dashboard.konsultasi.index',
        ['tab' => 'jadwal']
    );

    $urlDaftarPermintaan = route(
        'dashboard.konsultasi.index',
        ['tab' => 'permintaan']
    );
@endphp


{{-- ==================================================
     1. HALAMAN KELOLA STATUS PENDAMPINGAN
     ================================================== --}}

@if ($isKelolaStatus)

    @php
        $dataPermintaan = $permintaan;
        $dataPelapor = $dataPermintaan->pelapor;

        $dataJadwalLama =
            $dataPermintaan->jadwalKonsultasi;

        $dataPolaJadwal =
            $dataPermintaan->polaJadwalKonsultasi;

        $dataJadwal = $dataJadwalLama
            ?? $dataPolaJadwal;

        $dataPendamping =
            $dataPermintaan->anggota_pelaksana;

        $dataHasilKonsultasi =
            $dataPermintaan->hasilKonsultasi;

        $statusSaatIni = $dataPermintaan->status;

        $statusBisaDiubah = in_array(
            $statusSaatIni,
            ['menunggu_konfirmasi', 'dijadwalkan'],
            true
        );

        $hanyaBaca = !$statusBisaDiubah;

        $daftarRiwayat =
            $riwayatKonsultasi ?? collect();

        // Tanggal aktual konsultasi.
        // Mendukung jadwal lama dan rutin.

        $tanggalAktual =
            $dataPermintaan->tanggal_pelaksanaan;

        $tanggalJadwal = $tanggalAktual
            ? \Illuminate\Support\Carbon::parse(
                $tanggalAktual
            )->format('d/m/Y')
            : '-';

        // Jam berdasarkan pemesanan.
        // Bukan jam pola yang mungkin sudah diedit.

        $jamMulaiKonsultasi =
            $dataPermintaan->jam_mulai_pelaksanaan
                ? substr(
                    (string) $dataPermintaan
                        ->jam_mulai_pelaksanaan,
                    0,
                    5
                )
                : '-';

        $jamSelesaiKonsultasi =
            $dataPermintaan->jam_selesai_pelaksanaan
                ? substr(
                    (string) $dataPermintaan
                        ->jam_selesai_pelaksanaan,
                    0,
                    5
                )
                : '-';

        $lokasiPelaksanaan =
            $dataPermintaan->lokasi_pelaksanaan
                ?: 'Lokasi Belum Tersedia';

        $metodeKonsultasi =
            $dataPermintaan->menggunakan_jadwal_rutin
                ? 'tatap_muka'
                : $dataJadwalLama?->metode;

        $labelMetode = match ($metodeKonsultasi) {
            'online' => 'Online',
            'tatap_muka' => 'Tatap Muka',
            default => 'Tidak Tersedia',
        };

        $nilaiHasilForm = $statusBisaDiubah
            ? old(
                'hasil_konsultasi',
                $dataHasilKonsultasi?->hasil_konsultasi ?? ''
            )
            : '';

        $nilaiTindakLanjutForm = $statusBisaDiubah
            ? old(
                'tindak_lanjut',
                $dataHasilKonsultasi?->tindak_lanjut ?? ''
            )
            : '';

        $nilaiCatatanForm = $statusBisaDiubah
            ? old(
                'catatan_tambahan',
                $dataHasilKonsultasi?->catatan_tambahan ?? ''
            )
            : '';
    @endphp

    <div id="ccKelolaStatus" class="cc-kelola-page">

        {{-- BREADCRUMB --}}

        <nav
            class="cc-kelola-breadcrumb"
            aria-label="Navigasi halaman"
        >
            <a href="{{ route('dashboard.index') }}">
                Dashboard
            </a>

            <span>/</span>

            <a href="{{ $urlDaftarPermintaan }}">
                Manajemen Pendampingan Psikologis
            </a>

            <span>/</span>

            <a href="{{ $urlDaftarPermintaan }}">
                Permintaan Pendampingan
            </a>

            <span>/</span>

            <span aria-current="page">
                {{ $hanyaBaca
                    ? 'Detail Pendampingan'
                    : 'Kelola Status' }}
            </span>
        </nav>


        {{-- BANNER --}}

        <section
            class="cc-kelola-banner"
            aria-labelledby="ccKelolaTitle"
        >
            <div class="cc-kelola-banner-content">

                <h1 id="ccKelolaTitle">
                    {{ $hanyaBaca
                        ? 'Detail Pendampingan'
                        : 'Kelola Status Pendampingan' }}
                </h1>

                <p>
                    @if ($hanyaBaca)
                        Lihat informasi dan riwayat
                        pendampingan yang telah tercatat.
                    @else
                        Perbarui status, catat hasil
                        pendampingan, dan pantau riwayat
                        penanganan.
                    @endif
                </p>

            </div>

            <a
                href="{{ $urlDaftarPermintaan }}"
                class="cc-kelola-back"
            >
                <span aria-hidden="true">←</span>
                Kembali
            </a>
        </section>


        {{-- PESAN VALIDASI --}}

        @if ($errors->any())

            <div
                class="mk-alert mk-alert-error"
                role="alert"
            >
                <div>
                    <strong>
                        Data pendampingan belum dapat disimpan.
                    </strong>

                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

        @endif


        {{-- ==========================================
             INFORMASI PENDAMPINGAN
             ========================================== --}}

        <section class="cc-kelola-card">

            <header class="cc-kelola-card-header">
                <h2>Informasi Pendampingan</h2>
            </header>

            <div class="cc-kelola-card-body">

                <div class="cc-kelola-info-grid">

                    {{-- KOLOM KIRI --}}

                    <div class="cc-kelola-info-column">

                        <div class="cc-kelola-info-row">

                            <span class="cc-kelola-info-icon">
                                ♙
                            </span>

                            <span class="cc-kelola-info-label">
                                Pelapor
                            </span>

                            <span class="cc-kelola-info-value">
                                {{ $dataPelapor?->name
                                    ?? 'Pengguna Tidak Tersedia' }}
                            </span>

                        </div>

                        <div class="cc-kelola-info-row">
                            <span class="cc-kelola-info-icon" aria-hidden="true">▤</span>
                            <span class="cc-kelola-info-label">Nomor Laporan Pengaduan</span>
                            <span class="cc-kelola-info-value">
                                {{ $dataPermintaan->pengaduan && (int) $dataPermintaan->pengaduan->user_id === (int) $dataPermintaan->user_id
                                    ? $dataPermintaan->pengaduan->nomor_laporan : 'Tidak terhubung' }}
                            </span>

                        </div>


                        <div class="cc-kelola-info-row">

                            <span class="cc-kelola-info-icon">
                                ▦
                            </span>

                            <span class="cc-kelola-info-label">
                                Jadwal Pendampingan
                            </span>

                            <span class="cc-kelola-info-value">
                                {{ $tanggalJadwal }}
                                •
                                {{ $jamMulaiKonsultasi }}
                                –
                                {{ $jamSelesaiKonsultasi }}
                                WIB
                            </span>

                        </div>


                        <div class="cc-kelola-info-row">

                            <span class="cc-kelola-info-icon">
                                ♧
                            </span>

                            <span class="cc-kelola-info-label">
                                Lokasi
                            </span>

                            <span class="cc-kelola-info-value">

                                @if ($metodeKonsultasi === 'online')
                                    Pendampingan Online
                                @else
                                    {{ $lokasiPelaksanaan }}
                                @endif

                            </span>

                        </div>

                    </div>


                    {{-- KOLOM KANAN --}}

                    <div class="cc-kelola-info-column">

                        <div class="cc-kelola-info-row">

                            <span class="cc-kelola-info-icon">
                                ♙
                            </span>

                            <span class="cc-kelola-info-label">
                                Pendamping
                            </span>

                            <span class="cc-kelola-info-value">
                                {{ $dataPendamping?->nama_lengkap
                                    ?? 'Belum Ditentukan' }}
                            </span>

                        </div>


                        <div class="cc-kelola-info-row">

                            <span class="cc-kelola-info-icon">
                                ◈
                            </span>

                            <span class="cc-kelola-info-label">
                                Metode
                            </span>

                            <span class="cc-kelola-info-value">
                                <span class="cc-kelola-badge is-method">
                                    {{ $labelMetode }}
                                </span>
                            </span>

                        </div>


                        <div class="cc-kelola-info-row">

                            <span class="cc-kelola-info-icon">
                                ◷
                            </span>

                            <span class="cc-kelola-info-label">
                                Status Pendampingan
                            </span>

                            <span class="cc-kelola-info-value">

                                <span
                                    class="cc-kelola-badge is-{{ $statusSaatIni }}"
                                >
                                    {{ $labelStatusPermintaan[$statusSaatIni]
                                        ?? $statusSaatIni }}
                                </span>

                            </span>

                        </div>

                    </div>

                </div>

            </div>
        </section>


        {{-- HASIL PEMERIKSAAN AWAL (READ-ONLY) --}}
        <section class="cc-kelola-card cc-dass-card">
            <header class="cc-kelola-card-header">
                <h2>Hasil Pemeriksaan Awal</h2>
            </header>
            <div class="cc-kelola-card-body cc-dass-summary">
                <span class="cc-dass-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="18" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="m8 14 3 3 5-6"/></svg>
                </span>
                <div class="cc-dass-summary-text">
                    <strong>Pemeriksaan Awal DASS-21</strong>
                    <p>{{ $hasilPemeriksaanAwal ? 'Hasil pemeriksaan awal tersedia.' : 'Hasil pemeriksaan awal tidak tersedia untuk permintaan ini.' }}</p>
                </div>
                @if ($hasilPemeriksaanAwal)
                    <button type="button" class="cc-kelola-button cc-kelola-button-save cc-dass-view" popovertarget="ccDassDetail" popovertargetaction="show">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                        Lihat Hasil
                    </button>
                @endif
            </div>
        </section>

        @if ($hasilPemeriksaanAwal)
            <div id="ccDassDetail" class="cc-history-detail-popover cc-dass-modal" popover="auto" role="dialog" aria-labelledby="ccDassTitle">
                <header class="cc-history-detail-header">
                    <div>
                        <h2 id="ccDassTitle">Hasil Pemeriksaan Awal</h2>
                        <p>Dokumen pemeriksaan awal pelapor.</p>
                    </div>
                    <button type="button" class="cc-history-detail-close" popovertarget="ccDassDetail" popovertargetaction="hide" aria-label="Tutup hasil pemeriksaan awal">&times;</button>
                </header>
                @php
                    $pa = $hasilPemeriksaanAwal;
                    $kodePA = 'CC-PA-' . str_pad((string) $pa->id, 4, '0', STR_PAD_LEFT);
                    $namaPA = $dataPelapor?->name ?? '-';
                    $tanggalPA = $pa->created_at?->timezone('Asia/Jakarta')->locale('id');
                    $aspekPA = ['depresi' => 'Depresi', 'kecemasan' => 'Kecemasan', 'stres' => 'Stres'];
                    $warnaPA = ['normal'=>'#C1E9CA','ringan'=>'#F8E497','sedang'=>'#FFDAAA','berat'=>'#F9BDBF','sangat berat'=>'#E9C4DB'];
                    $ringkasanPA = [];
                    $diLuarNormalPA = [];
                    foreach ($aspekPA as $kunci => $labelPA) {
                        $skorPA = $pa->{'skor_' . $kunci};
                        $kategoriPA = strtolower(trim(str_replace(['_', '-'], ' ', (string) $pa->{'kategori_' . $kunci})));
                        $validPA = $skorPA !== null && $skorPA >= 0 && $skorPA <= 42 && isset($warnaPA[$kategoriPA]);
                        if ($validPA && $kategoriPA !== 'normal') $diLuarNormalPA[] = $labelPA;
                        $interpretasiPA = !$validPA ? 'Data hasil pemeriksaan belum tersedia atau tidak lengkap.' : ($kategoriPA === 'normal' ? 'Skor gejala ' . $kunci . ' berada dalam rentang normal berdasarkan hasil pemeriksaan.' : 'Skor aspek ' . $kunci . ' berada pada kategori ' . $kategoriPA . '. Hasil ini perlu dipahami sebagai informasi awal, bukan diagnosis.');
                        $ringkasanPA[] = ['label'=>$labelPA,'skor'=>$skorPA,'kategori'=>$kategoriPA,'valid'=>$validPA,'interpretasi'=>$interpretasiPA];
                    }
                    $lengkapPA = collect($ringkasanPA)->every(fn ($a) => $a['valid']);
                    $pertanyaanPA = [
                        'Saya merasa sulit untuk tenang setelah sesuatu yang membuat saya kesal.',
                        'Saya menyadari mulut saya terasa kering.',
                        'Saya sama sekali tidak merasakan perasaan positif.',
                        'Saya mengalami kesulitan bernapas (misalnya napas terengah-engah atau napas pendek tanpa sebab fisik).',
                        'Saya merasa sulit untuk memulai melakukan sesuatu.',
                        'Saya cenderung bereaksi berlebihan terhadap suatu situasi.',
                        'Saya merasakan gemetar (misalnya pada tangan).',
                        'Saya merasa banyak menghabiskan energi karena kecemasan.',
                        'Saya merasa khawatir dengan situasi di mana saya mungkin panik dan mempermalukan diri sendiri.',
                        'Saya merasa tidak ada yang bisa saya nantikan.',
                        'Saya merasa mudah gelisah.',
                        'Saya merasa sangat sulit untuk rileks.',
                        'Saya merasa sedih dan tertekan.',
                        'Saya tidak tahan jika ada sesuatu yang menghambat saya dari apa yang sedang saya lakukan.',
                        'Saya merasa hampir panik.',
                        'Saya tidak bisa antusias terhadap apapun.',
                        'Saya merasa diri saya tidak berharga.',
                        'Saya merasa mudah tersinggung.',
                        'Saya merasakan detak jantung saya berubah tanpa melakukan aktivitas fisik (misalnya jantung berdegup kencang atau melambat).',
                        'Saya merasa takut tanpa alasan yang jelas.',
                        'Saya merasa hidup ini tidak berarti.',
                    ];
                    $jawabanPA = is_array($pa->jawaban) ? $pa->jawaban : [];
                    $jawabanUrutPA = [];
                    // Hanya format urutan yang lengkap dan tidak ambigu.
                    if (array_keys($jawabanPA) === range(0, 20)) {
                        $jawabanUrutPA = array_combine(range(1, 21), $jawabanPA);
                    } elseif (count($jawabanPA) === 21 && !array_diff(range(1, 21), array_keys($jawabanPA))) {
                        $jawabanUrutPA = $jawabanPA;
                    }
                    $jumlahValidPA = count(array_filter($jawabanUrutPA, fn ($v) => (is_int($v) || is_string($v)) && in_array((string) $v, ['0','1','2','3'], true)));
                @endphp
                <div class="cc-history-detail-body cc-dass-body cc-pa-scroll">
                    <article class="cc-pa-sheet">
                        <div class="cc-pa-letterhead"><img src="{{ asset('images/logo_campuscare.png') }}" alt="Logo CampusCare"><div><strong>CampusCare</strong><span>Dokumen Internal - CampusCare</span></div></div>
                        <div class="cc-pa-title"><h3>HASIL PEMERIKSAAN AWAL</h3><p>Pemeriksaan Kondisi Emosional - 21 Pertanyaan</p></div>
                        <div class="cc-pa-info"><span class="cc-pa-clipboard" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="5" y="4" width="14" height="18" rx="2"/><rect x="9" y="2" width="6" height="4" rx="1"/><path d="M8 11h8m-8 4h8m-8 4h8"/></svg></span><dl>
                            <div><dt>Kode Hasil</dt><dd>{{ $kodePA }}</dd></div><div><dt>Pengguna</dt><dd>{{ $namaPA }}</dd></div><div><dt>Tanggal Pemeriksaan</dt><dd>{{ $tanggalPA?->translatedFormat('d F Y, H:i') ?? '-' }}</dd></div><div><dt>Jenis Pemeriksaan</dt><dd>Pemeriksaan Kondisi Emosional - 21 Pertanyaan</dd></div>
                        </dl></div>
                        <h4 class="cc-pa-section"><span aria-hidden="true">▥</span> Ringkasan Hasil</h4>
                        <div class="cc-pa-table-wrap"><table class="cc-pa-table cc-pa-results"><thead><tr><th>Aspek</th><th>Skor (0-42)</th><th>Kategori</th><th>Interpretasi Singkat</th></tr></thead><tbody>
                        @foreach ($ringkasanPA as $a)
                            <tr><th scope="row">{{ $a['label'] }}</th><td><strong>{{ $a['valid'] ? $a['skor'] : '-' }}</strong></td><td><span class="cc-pa-category" style="background:{{ $warnaPA[$a['kategori']] ?? '#EAF4FF' }}">{{ $a['valid'] ? ucwords($a['kategori']) : 'Tidak tersedia' }}</span></td><td>{{ $a['interpretasi'] }}</td></tr>
                        @endforeach
                        </tbody></table></div>
                        <h4 class="cc-pa-section"><span aria-hidden="true">▥</span> Grafik Skor Tiap Aspek</h4>
                        <div class="cc-pa-chart-grid"><div class="cc-pa-chart">
                            @foreach ($ringkasanPA as $i => $a)
                                <div class="cc-pa-chart-row"><strong>{{ $a['label'] }}</strong><div class="cc-pa-track"><div class="cc-pa-bar" style="width:{{ $a['valid'] ? ($a['skor']/42*100) : 0 }}%;background:{{ ['#A9D9B0','#F3D98C','#0067C1'][$i] }}"></div><span>{{ $a['valid'] ? $a['skor'] : '-' }}</span></div></div>
                            @endforeach
                            <div class="cc-pa-axis">@foreach (range(0,42,6) as $tick)<span>{{ $tick }}</span>@endforeach</div><p class="cc-pa-axis-label">Skor</p>
                        </div><div class="cc-pa-legend"><h5>Kategori Skor Depresi</h5>@foreach (['normal'=>'0 - 9','ringan'=>'10 - 13','sedang'=>'14 - 20','berat'=>'21 - 27','sangat berat'=>'28 - 42'] as $kategori => $rentang)<div><i style="background:{{ $warnaPA[$kategori] }}"></i><span>{{ ucwords($kategori) }}</span><span>{{ $rentang }}</span></div>@endforeach</div></div>
                        <h4 class="cc-pa-section"><span aria-hidden="true">▤</span> Kesimpulan Hasil</h4>
                        <p class="cc-pa-paragraph">@if (!$lengkapPA) Data pemeriksaan belum lengkap untuk menyusun kesimpulan. @elseif (count($diLuarNormalPA)) Berdasarkan jawaban yang diberikan, terdapat skor di luar kategori normal pada aspek {{ implode(', ', $diLuarNormalPA) }}. Hasil pemeriksaan menunjukkan tingkat gejala yang perlu diperhatikan dan dapat menjadi bahan pertimbangan untuk memperoleh dukungan atau penilaian lebih lanjut dari tenaga profesional. @else Seluruh aspek berada dalam kategori normal berdasarkan hasil pemeriksaan awal. Hasil ini tidak meniadakan kebutuhan dukungan apabila terdapat keluhan. @endif</p>
                        <h4 class="cc-pa-section"><span aria-hidden="true">✓</span> Rekomendasi Tindak Lanjut</h4>
                        <ul class="cc-pa-recommend"><li>Perhatikan perubahan suasana hati, pola tidur, dan kemampuan menjalankan aktivitas sehari-hari.</li><li>Pertimbangkan pendampingan dengan psikolog atau tenaga profesional apabila keluhan menetap atau mengganggu aktivitas.</li><li>Gunakan hasil pemeriksaan ini sebagai informasi pendukung ketika mengakses layanan pendampingan psikologis.</li></ul>
                        <aside class="cc-pa-note"><strong>ⓘ &nbsp; Catatan untuk Pengguna</strong><p>Hasil pemeriksaan awal menggambarkan kondisi emosional berdasarkan jawaban pengguna saat pengisian. Hasil ini bukan diagnosis medis maupun psikologis. Apabila keluhan menetap atau mengganggu aktivitas, disarankan untuk berkonsultasi dengan psikolog atau konselor melalui layanan CampusCare.</p></aside>
                        <footer class="cc-pa-footer"><strong>CampusCare | Dokumen Rahasia</strong><span>Halaman 1 dari 2</span></footer>
                    </article>
                    <article class="cc-pa-sheet">
                        <div class="cc-pa-letterhead"><img src="{{ asset('images/logo_campuscare.png') }}" alt="Logo CampusCare"><div><strong>CampusCare</strong><span>Dokumen Internal - CampusCare</span></div></div>
                        <div class="cc-pa-title"><h3>RINCIAN JAWABAN PEMERIKSAAN</h3><p>Jawaban pengguna pada setiap pernyataan pemeriksaan</p></div>
                        <div class="cc-pa-compact-meta"><span><b>Kode Hasil</b> : {{ $kodePA }}</span><span><b>Pengguna</b> : {{ $namaPA }}</span><span><b>Tanggal</b> : {{ $tanggalPA?->translatedFormat('d F Y') ?? '-' }}</span></div>
                        @if ($jumlahValidPA !== 21)<p class="cc-pa-paragraph">Rincian jawaban belum lengkap atau format penyimpanan belum sesuai. Jawaban yang tidak dapat diverifikasi tidak ditandai.</p>@endif
                        <div class="cc-pa-table-wrap"><table class="cc-pa-table cc-pa-answers"><thead><tr><th>No.</th><th>Pernyataan</th>@foreach (range(0,3) as $nilai)<th>{{ $nilai }}</th>@endforeach</tr></thead><tbody>
                        @foreach ($pertanyaanPA as $i => $pernyataan)
                            @php $jawab = $jawabanUrutPA[$i+1] ?? null; @endphp
                            <tr><td>{{ $i+1 }}.</td><td>{{ $pernyataan }}</td>@foreach (range(0,3) as $nilai)<td>@if ((is_int($jawab) || is_string($jawab)) && (string) $jawab === (string) $nilai)<span class="cc-pa-check" aria-label="Jawaban {{ $nilai }}">✓</span>@endif</td>@endforeach</tr>
                        @endforeach
                        </tbody></table></div>
                        <div class="cc-pa-bottom-grid"><section class="cc-pa-scale"><h5>Keterangan Skala Jawaban</h5><div>@foreach (['Tidak pernah','Kadang-kadang','Cukup sering','Sangat sering / hampir selalu'] as $nilai => $arti)<p><b>{{ $nilai }}</b> = {{ $arti }}</p>@endforeach</div></section><section class="cc-pa-scale"><h5>Catatan untuk Pengguna</h5><div><p>Ke-21 pernyataan mewakili tiga aspek kondisi emosional:</p><p>• <b>Depresi</b> : item 3, 5, 10, 13, 16, 17, 21</p><p>• <b>Kecemasan</b> : item 2, 4, 7, 9, 15, 19, 20</p><p>• <b>Stres</b> : item 1, 6, 8, 11, 12, 14, 18</p><p><b>Hasil ini merupakan pemeriksaan awal, bukan diagnosis medis atau psikologis.</b></p></div></section></div>
                        <footer class="cc-pa-footer"><strong>CampusCare | Dokumen Rahasia</strong><span>Halaman 2 dari 2</span></footer>
                    </article>
                </div>
                <div class="cc-history-detail-footer">
                    <button type="button" class="cc-kelola-button cc-kelola-button-cancel" popovertarget="ccDassDetail" popovertargetaction="hide">Tutup</button>
                </div>
            </div>
        @endif

        {{-- ==========================================
             CATATAN DAN HASIL PENDAMPINGAN
             ========================================== --}}

        <section class="cc-kelola-card">

            <header class="cc-kelola-card-header">
                <h2>{{ $statusSaatIni === 'menunggu_konfirmasi' ? 'Konfirmasi Permintaan Pendampingan' : 'Catatan dan Hasil Pendampingan' }}</h2>
            </header>

            <div class="cc-kelola-card-body">

                <form
                    id="ccKelolaStatusForm"
                    data-current-status="{{ $statusSaatIni }}"
                    class="cc-kelola-form"
                    method="POST"
                    action="{{ route(
                        'dashboard.konsultasi.permintaan.status',
                        $dataPermintaan->id
                    ) }}"
                >
                    @csrf
                    @method('PATCH')


                    {{-- STATUS PENDAMPINGAN --}}

                    <div class="cc-kelola-form-row">

                        <label
                            for="ccStatusKonsultasi"
                            class="cc-kelola-form-label"
                        >
                            Status Pendampingan

                            @if ($statusBisaDiubah)
                                <span class="cc-kelola-required">
                                    *
                                </span>
                            @endif
                        </label>

                        <div>

                            <select
                                id="ccStatusKonsultasi"
                                name="status"
                                class="cc-kelola-form-control"
                                @if ($statusBisaDiubah)
                                    required
                                @else
                                    disabled
                                @endif
                            >

                                @if (!$statusBisaDiubah)

                                    <option
                                        value="{{ $statusSaatIni }}"
                                        selected
                                    >
                                        {{ $labelStatusPermintaan[$statusSaatIni]
                                            ?? $statusSaatIni }}
                                    </option>

                                @else

                                    <option value="">
                                        Pilih Status
                                    </option>

                                    @if (
                                        $statusSaatIni ===
                                        'menunggu_konfirmasi'
                                    )

                                        <option
                                            value="dijadwalkan"
                                            @selected(
                                                old('status') ===
                                                'dijadwalkan'
                                            )
                                        >
                                            Dijadwalkan
                                        </option>

                                    @endif

                                    @if (
                                        $statusSaatIni ===
                                        'dijadwalkan'
                                    )

                                        <option
                                            value="selesai"
                                            @selected(
                                                old('status') ===
                                                'selesai'
                                            )
                                        >
                                            Selesai
                                        </option>

                                    @endif

                                    <option
                                        value="dibatalkan"
                                        @selected(
                                            old('status') ===
                                            'dibatalkan'
                                        )
                                    >
                                        Dibatalkan
                                    </option>

                                @endif

                            </select>

                            @error('status')
                                <small class="cc-kelola-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>


                    @if ($statusSaatIni === 'dijadwalkan' || $statusSaatIni === 'selesai')
                    {{-- HASIL PENDAMPINGAN --}}

                    <div class="cc-kelola-form-row" data-kelola-result @if ($statusSaatIni === 'dijadwalkan' && old('status') === 'dibatalkan') hidden @endif>

                        <label
                            for="ccHasilKonsultasi"
                            class="cc-kelola-form-label"
                        >
                            Hasil Pendampingan

                            @if ($statusSaatIni === 'dijadwalkan')
                                <span class="cc-kelola-required">
                                    *
                                </span>
                            @endif
                        </label>

                        <div>

                            <textarea
                                id="ccHasilKonsultasi"
                                name="hasil_konsultasi"
                                class="cc-kelola-form-control"
                                rows="2"
                                maxlength="5000"
                                placeholder="{{ $hanyaBaca
                                    ? 'Data tersedia di Riwayat Pendampingan Pelapor'
                                    : 'Tuliskan ringkasan hasil pendampingan...' }}"
                                @disabled($hanyaBaca || old('status') === 'dibatalkan')
                            >{{ $nilaiHasilForm }}</textarea>

                            @error('hasil_konsultasi')
                                <small class="cc-kelola-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>


                    {{-- TINDAK LANJUT --}}

                    <div class="cc-kelola-form-row" data-kelola-result @if ($statusSaatIni === 'dijadwalkan' && old('status') === 'dibatalkan') hidden @endif>

                        <label
                            for="ccTindakLanjut"
                            class="cc-kelola-form-label"
                        >
                            Tindak Lanjut

                            @if ($statusSaatIni === 'dijadwalkan')
                                <span class="cc-kelola-required">
                                    *
                                </span>
                            @endif
                        </label>

                        <div>

                            <textarea
                                id="ccTindakLanjut"
                                name="tindak_lanjut"
                                class="cc-kelola-form-control"
                                rows="2"
                                maxlength="5000"
                                placeholder="{{ $hanyaBaca
                                    ? 'Data tersedia di Riwayat Pendampingan Pelapor'
                                    : 'Rencana pendampingan atau langkah berikutnya...' }}"
                                @disabled($hanyaBaca || old('status') === 'dibatalkan')
                            >{{ $nilaiTindakLanjutForm }}</textarea>

                            @error('tindak_lanjut')
                                <small class="cc-kelola-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>


                    {{-- CATATAN TAMBAHAN --}}

                    <div class="cc-kelola-form-row" data-kelola-result @if ($statusSaatIni === 'dijadwalkan' && old('status') === 'dibatalkan') hidden @endif>

                        <label
                            for="ccCatatanTambahan"
                            class="cc-kelola-form-label"
                        >
                            Catatan Tambahan
                        </label>

                        <div>

                            <textarea
                                id="ccCatatanTambahan"
                                name="catatan_tambahan"
                                class="cc-kelola-form-control"
                                rows="2"
                                maxlength="2000"
                                placeholder="{{ $hanyaBaca
                                    ? 'Data tersedia di Riwayat Pendampingan Pelapor'
                                    : 'Opsional' }}"
                                @disabled($hanyaBaca || old('status') === 'dibatalkan')
                            >{{ $nilaiCatatanForm }}</textarea>

                            @error('catatan_tambahan')
                                <small class="cc-kelola-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>


                    @endif

                    @if ($statusBisaDiubah)
                        <div class="cc-kelola-form-row" data-kelola-cancel @if (old('status') !== 'dibatalkan') hidden @endif>
                            <label for="ccAlasanPembatalan" class="cc-kelola-form-label">Alasan Pembatalan <span class="cc-kelola-required">*</span></label>
                            <div>
                                <textarea id="ccAlasanPembatalan" name="catatan_admin" class="cc-kelola-form-control" rows="2" maxlength="2000" placeholder="Tuliskan alasan pembatalan pendampingan..." @disabled(old('status') !== 'dibatalkan') @required(old('status') === 'dibatalkan')>{{ old('catatan_admin', '') }}</textarea>
                                @error('catatan_admin')<small class="cc-kelola-field-error">{{ $message }}</small>@enderror
                            </div>
                        </div>
                        <noscript><p class="cc-kelola-privacy">Aktifkan JavaScript untuk mengisi formulir sesuai status yang dipilih.</p></noscript>
                    @elseif ($statusSaatIni === 'dibatalkan')
                        <div class="cc-kelola-form-row">
                            <span class="cc-kelola-form-label">Alasan Pembatalan</span>
                            <p class="cc-dass-readonly">{{ $dataHasilKonsultasi?->alasan_pembatalan ?: ($dataPermintaan->catatan_admin ?: 'Alasan pembatalan tidak tersedia.') }}</p>
                        </div>
                    @endif

                    {{-- INFORMASI KERAHASIAAN --}}

                    <div class="cc-kelola-privacy">

                        <span
                            class="cc-kelola-privacy-icon"
                            aria-hidden="true"
                        >
                            🛡
                        </span>

                        <span>
                            @if ($statusSaatIni === 'menunggu_konfirmasi')
                                Pastikan kesediaan pendamping sebelum mengonfirmasi jadwal pendampingan.
                            @else
                                Catatan bersifat rahasia. Hanya petugas berwenang yang dapat mengaksesnya.
                            @endif
                        </span>

                    </div>


                    {{-- TOMBOL FORM --}}

                    <div class="cc-kelola-actions">

                        <a
                            href="{{ $urlDaftarPermintaan }}"
                            class="cc-kelola-button cc-kelola-button-cancel"
                        >
                            {{ $hanyaBaca
                                ? 'Kembali'
                                : 'Batal' }}
                        </a>

                        @if ($statusBisaDiubah)

                            <button
                                type="submit"
                                class="cc-kelola-button cc-kelola-button-save"
                                data-kelola-save
                            >
                                Simpan Status
                            </button>

                        @endif

                    </div>

                </form>

            </div>
        </section>


        {{-- ==========================================
             RIWAYAT PENDAMPINGAN PELAPOR
             ========================================== --}}

        <section class="cc-kelola-card">

            <header class="cc-kelola-card-header">

                <h2>
                    Riwayat Pendampingan Pelapor
                </h2>

                <span class="cc-kelola-history-count">
                    {{ $daftarRiwayat->count() }}
                    riwayat pendampingan
                </span>

            </header>

            <div class="cc-kelola-card-body">

                @if ($daftarRiwayat->isNotEmpty())

                    <ul class="cc-kelola-history-list">

                        @foreach ($daftarRiwayat as $riwayat)

                            @php
                                $hasilRiwayat =
                                    $riwayat->hasilKonsultasi;

                                $tanggalRiwayatAktual =
                                    $riwayat->tanggal_pelaksanaan;

                                $tanggalRiwayat =
                                    $tanggalRiwayatAktual
                                        ? \Illuminate\Support\Carbon::parse(
                                            $tanggalRiwayatAktual
                                        )->locale('id')
                                            ->translatedFormat('d F Y')
                                        : $riwayat->created_at
                                            ?->locale('id')
                                            ->translatedFormat('d F Y');

                                $ringkasanRiwayat =
                                    $hasilRiwayat?->hasil_konsultasi
                                    ?? $hasilRiwayat?->catatan_tambahan
                                    ?? $hasilRiwayat?->alasan_pembatalan
                                    ?? $riwayat->catatan_admin
                                    ?? 'Ringkasan belum tersedia.';

                                $idDetailRiwayat =
                                    'ccRiwayatDetail' . $riwayat->id;

                                $metodeRiwayat =
                                    $riwayat->menggunakan_jadwal_rutin
                                        ? 'Tatap Muka'
                                        : match (
                                            $riwayat->jadwalKonsultasi?->metode
                                        ) {
                                            'online' => 'Online',
                                            'tatap_muka' => 'Tatap Muka',
                                            default => '-',
                                        };

                                $payloadPdfRiwayat = [
                                    'id' => $riwayat->id,

                                    'nomor_laporan' =>
                                        'CC-KONS-' . str_pad(
                                            (string) $riwayat->id,
                                            6,
                                            '0',
                                            STR_PAD_LEFT
                                        ),

                                    'pelapor' =>
                                        $riwayat->pelapor?->name ?? '-',

                                    'tanggal' =>
                                        $tanggalRiwayat ?? '-',

                                    'pendamping' =>
                                        $riwayat
                                            ->anggota_pelaksana
                                            ?->nama_lengkap ?? '-',

                                    'metode' =>
                                        $metodeRiwayat,

                                    'status' =>
                                        $labelStatusPermintaan[$riwayat->status]
                                            ?? $riwayat->status,

                                    'status_kode' =>
                                        $riwayat->status,

                                    'hasil' =>
                                        $hasilRiwayat?->hasil_konsultasi
                                            ?? '',

                                    'tindak_lanjut' =>
                                        $hasilRiwayat?->tindak_lanjut
                                            ?? '',

                                    'catatan' =>
                                        $hasilRiwayat?->catatan_tambahan
                                            ?? '',

                                    'alasan_pembatalan' =>
                                        $hasilRiwayat?->alasan_pembatalan
                                            ?: ($riwayat->catatan_admin ?? ''),

                                    'dicatat_oleh' =>
                                        $hasilRiwayat?->pencatat?->name
                                        ?? $riwayat->adminPemroses?->name
                                        ?? '-',

                                    'dicatat_pada' =>
                                        $hasilRiwayat?->created_at
                                            ? $hasilRiwayat->created_at
                                                ->timezone('Asia/Jakarta')
                                                ->format('d/m/Y H:i')
                                                . ' WIB'
                                            : '-',

                                    'pengunduh' =>
                                        auth()->user()?->name ?? '-',
                                ];
                            @endphp

                            <li class="cc-kelola-history-item">

                                <span class="cc-kelola-history-date">
                                    {{ $tanggalRiwayat ?? '-' }}
                                </span>

                                <span
                                    class="cc-kelola-badge is-{{ $riwayat->status }}"
                                >
                                    {{ $labelStatusPermintaan[$riwayat->status]
                                        ?? $riwayat->status }}
                                </span>

                                <span class="cc-kelola-history-summary">
                                    {{ \Illuminate\Support\Str::limit(
                                        $ringkasanRiwayat,
                                        130
                                    ) }}
                                </span>

                                <div class="cc-kelola-history-actions">

                                    <button
                                        type="button"
                                        class="cc-kelola-history-button"
                                        popovertarget="{{ $idDetailRiwayat }}"
                                        popovertargetaction="show"
                                    >
                                        Lihat Detail
                                    </button>

                                    <button
                                        type="button"
                                        class="cc-kelola-history-pdf"
                                        data-cc-unduh-pdf
                                        data-pdf-payload="{{ json_encode(
                                            $payloadPdfRiwayat,
                                            JSON_HEX_TAG
                                            | JSON_HEX_AMP
                                            | JSON_HEX_APOS
                                            | JSON_HEX_QUOT
                                            | JSON_INVALID_UTF8_SUBSTITUTE
                                        ) }}"
                                        aria-label="Unduh PDF hasil pendampingan"
                                    >
                                        ↓ Unduh PDF
                                    </button>

                                </div>

                            </li>

                        @endforeach

                    </ul>

                @else

                    <div class="cc-kelola-history-empty">
                        Belum ada riwayat pendampingan
                        sebelumnya untuk pelapor ini.
                    </div>

                @endif

            </div>

        </section>


        {{-- ==========================================
             MODAL DETAIL RIWAYAT PENDAMPINGAN
             ========================================== --}}

        @foreach ($daftarRiwayat as $riwayat)

            @php
                $hasilRiwayat =
                    $riwayat->hasilKonsultasi;

                $idDetailRiwayat =
                    'ccRiwayatDetail' . $riwayat->id;

                $nomorLaporan =
                    'CC-KONS-' . str_pad(
                        (string) $riwayat->id,
                        6,
                        '0',
                        STR_PAD_LEFT
                    );

                $tanggalAktualRiwayat =
                    $riwayat->tanggal_pelaksanaan;

                $tanggalDetail =
                    $tanggalAktualRiwayat
                        ? \Illuminate\Support\Carbon::parse(
                            $tanggalAktualRiwayat
                        )->locale('id')
                            ->translatedFormat('d F Y')
                        : '-';

                $metodeDetail =
                    $riwayat->menggunakan_jadwal_rutin
                        ? 'Tatap Muka'
                        : match (
                            $riwayat->jadwalKonsultasi?->metode
                        ) {
                            'online' => 'Online',
                            'tatap_muka' => 'Tatap Muka',
                            default => '-',
                        };

                $statusDetail =
                    $labelStatusPermintaan[$riwayat->status]
                        ?? $riwayat->status;

                $pelaporDetail =
                    $riwayat->pelapor?->name ?? '-';

                $pendampingDetail =
                    $riwayat->anggota_pelaksana
                        ?->nama_lengkap ?? '-';

                $pendampingFotoPath =
                    $riwayat->anggota_pelaksana
                        ?->foto_path;

                $pendampingFotoUrl = $pendampingFotoPath
                    ? \Illuminate\Support\Facades\Storage::disk('b2_photos')
                        ->temporaryUrl($pendampingFotoPath, now()->addMinutes(30))
                    : null;

                $pencatatDetail =
                    $hasilRiwayat?->pencatat?->name
                    ?? $riwayat->adminPemroses?->name
                    ?? '-';

                $tanggalPencatatan =
                    $hasilRiwayat?->created_at
                        ? $hasilRiwayat->created_at
                            ->timezone('Asia/Jakarta')
                            ->format('d/m/Y H:i') . ' WIB'
                        : '-';

                $alasanPembatalan =
                    $hasilRiwayat?->alasan_pembatalan
                    ?: (
                        $riwayat->catatan_admin
                        ?: 'Alasan pembatalan tidak tersedia.'
                    );
            @endphp

            <div
                id="{{ $idDetailRiwayat }}"
                class="cc-history-detail-popover cc-history-report-modal"
                popover="auto"
                role="dialog"
                aria-labelledby="ccDetailTitle{{ $riwayat->id }}"
                aria-modal="true"
            >

                <header class="cc-history-detail-header">

                    <div>

                        <h2 id="ccDetailTitle{{ $riwayat->id }}">
                            Detail Riwayat Pendampingan
                        </h2>

                        <p>
                            Dokumen hasil pendampingan yang telah
                            tercatat dalam sistem CampusCare.
                        </p>

                    </div>

                    <button
                        type="button"
                        class="cc-history-detail-close"
                        popovertarget="{{ $idDetailRiwayat }}"
                        popovertargetaction="hide"
                        aria-label="Tutup detail riwayat pendampingan"
                    >
                        &times;
                    </button>

                </header>


                <div class="cc-history-detail-body cc-history-report-scroll">

                    <article class="cc-history-report-document">

                        {{-- KOP DOKUMEN --}}

                        <div class="cc-history-report-letterhead">

                            <div class="cc-history-report-brand">

                                <div class="cc-history-report-logo">

                                    @if (
                                        file_exists(
                                            public_path(
                                                'images/logo_campuscare.png'
                                            )
                                        )
                                    )

                                        <img
                                            src="{{ asset('images/logo_campuscare.png') }}"
                                            alt="Logo CampusCare"
                                            style="width: 100%; height: 100%; object-fit: contain;"
                                        >

                                    @else

                                        <span aria-label="CampusCare">
                                            CC
                                        </span>

                                    @endif

                                </div>

                                <div class="cc-history-report-brand-text">

                                    <strong>CampusCare</strong>

                                    <span>
                                        Dokumen Internal - Divisi Penanganan
                                    </span>

                                </div>

                            </div>

                            <span class="cc-history-report-confidential">
                                RAHASIA
                            </span>

                        </div>

                        <div class="cc-history-report-rule"></div>


                        {{-- JUDUL LAPORAN --}}

                        <div class="cc-history-report-title">

                            <h3>Laporan Hasil Pendampingan</h3>

                            <p>
                                Kode Pendampingan:
                                <strong>{{ $nomorLaporan }}</strong>
                            </p>

                        </div>


                        {{-- A. INFORMASI PENDAMPINGAN --}}

                        <section class="cc-history-report-section">

                            <h4 class="cc-history-report-section-title">
                                A. Informasi Pendampingan
                            </h4>

                            <dl class="cc-history-report-information">

                                <div class="cc-history-report-info-row">
                                    <dt>Pelapor</dt>
                                    <dd>{{ $pelaporDetail }}</dd>
                                </div>
                                <div class="cc-history-report-info-row">
                                    <dt>Nomor Laporan Pengaduan</dt>
                                    <dd>{{ $riwayat->pengaduan && (int) $riwayat->pengaduan->user_id === (int) $riwayat->user_id
                                        ? $riwayat->pengaduan->nomor_laporan : 'Tidak terhubung' }}</dd>
                                </div>

                               <div class="cc-history-report-info-row">
                                <dt>Pendamping</dt>
                                <dd>{{ $pendampingDetail }}</dd>
                            </div>

                                <div class="cc-history-report-info-row">
                                    <dt>Tanggal Pendampingan</dt>
                                    <dd>{{ $tanggalDetail }}</dd>
                                </div>

                                <div class="cc-history-report-info-row">
                                    <dt>Metode</dt>
                                    <dd>{{ $metodeDetail }}</dd>
                                </div>

                                <div class="cc-history-report-info-row">
                                    <dt>Status</dt>
                                    <dd>{{ $statusDetail }}</dd>
                                </div>

                            </dl>

                        </section>


                        {{-- B. HASIL DAN TINDAK LANJUT --}}

                        <section class="cc-history-report-section">

                            <h4 class="cc-history-report-section-title">
                                B. Hasil Pendampingan dan Tindak Lanjut
                            </h4>

                            <div class="cc-history-report-field">

                                <h5>Hasil Pendampingan</h5>

                                <div class="cc-history-report-value">{{ $hasilRiwayat?->hasil_konsultasi
                                        ?: 'Belum ada hasil pendampingan.' }}</div>

                            </div>

                            <div class="cc-history-report-field">

                                <h5>Tindak Lanjut</h5>

                                <div class="cc-history-report-value">{{ $hasilRiwayat?->tindak_lanjut
                                        ?: 'Belum ada tindak lanjut.' }}</div>

                            </div>

                            <div class="cc-history-report-field">

                                <h5>Catatan Tambahan</h5>

                                <div class="cc-history-report-value">{{ $hasilRiwayat?->catatan_tambahan
                                        ?: 'Tidak ada catatan tambahan.' }}</div>

                            </div>

                            @if ($riwayat->status === 'dibatalkan')

                                <div class="cc-history-report-field">

                                    <h5>Alasan Pembatalan</h5>

                                    <div class="cc-history-report-value">{{ $alasanPembatalan }}</div>

                                </div>

                            @endif

                        </section>


                        {{-- C. INFORMASI PENCATATAN --}}

                        <section class="cc-history-report-section">

                            <h4 class="cc-history-report-section-title">
                                C. Informasi Pencatatan
                            </h4>

                            <dl class="cc-history-report-information">

                                <div class="cc-history-report-info-row">
                                    <dt>Dicatat Oleh</dt>
                                    <dd>{{ $pencatatDetail }}</dd>
                                </div>

                                <div class="cc-history-report-info-row">
                                    <dt>Tanggal Pencatatan</dt>
                                    <dd>{{ $tanggalPencatatan }}</dd>
                                </div>

                            </dl>

                        </section>


                        {{-- KERAHASIAAN --}}

                        <p class="cc-history-report-privacy">
                            Dokumen ini bersifat rahasia dan hanya boleh
                            digunakan oleh petugas yang berwenang untuk
                            penanganan dan evaluasi internal CampusCare.
                            Dilarang menyebarluaskan dokumen tanpa
                            persetujuan pihak yang berwenang.
                        </p>


                        {{-- FOOTER --}}

                        <footer class="cc-history-report-page-footer">

                            <span>
                                CampusCare | Dokumen Rahasia
                            </span>

                            <span>
                                Halaman 1 dari 1
                            </span>

                        </footer>

                    </article>

                </div>


                <div class="cc-history-detail-footer">

                    <button
                        type="button"
                        class="cc-kelola-button cc-kelola-button-cancel"
                        popovertarget="{{ $idDetailRiwayat }}"
                        popovertargetaction="hide"
                    >
                        Tutup
                    </button>

                </div>

            </div>

        @endforeach

    </div>


{{-- ==================================================
     2. HALAMAN TAMBAH / EDIT JADWAL RUTIN
     ================================================== --}}

@elseif ($isFormJadwal)

    @php
        $judulForm = $isEditJadwal
            ? 'Edit Jadwal Pendampingan'
            : 'Tambah Jadwal Pendampingan';

        $deskripsiForm = $isEditJadwal
            ? 'Perbarui pola jadwal rutin berdasarkan kesediaan anggota tim dan ruangan.'
            : 'Atur jadwal pendampingan rutin Senin–Minggu berdasarkan kesediaan anggota tim dan ruangan.';

        $actionForm = $isEditJadwal
            ? route(
                'dashboard.konsultasi.jadwal.update',
                $jadwal->id
            )
            : route(
                'dashboard.konsultasi.jadwal.store'
            );

        $anggotaTerpilih = old(
            'tim_konseling_id',
            $isEditJadwal
                ? $jadwal->tim_konseling_id
                : ''
        );

        $jamMulai = old(
            'jam_mulai',
            $isEditJadwal
                ? substr((string) $jadwal->jam_mulai, 0, 5)
                : ''
        );

        $jamSelesai = old(
            'jam_selesai',
            $isEditJadwal
                ? substr((string) $jadwal->jam_selesai, 0, 5)
                : ''
        );

        $lokasiTerpilih = old(
            'lokasi',
            $isEditJadwal ? $jadwal->lokasi : ''
        );

        $kuotaTerpilih = old(
            'kuota',
            $isEditJadwal ? $jadwal->kuota : 1
        );

        $catatanTerpilih = old(
            'catatan',
            $isEditJadwal ? $jadwal->catatan : ''
        );
    @endphp

    <div
        id="ccFormJadwal"
        class="cc-jadwal-page"
        data-jadwal-mode="{{ $modeHalaman }}"
    >

        {{-- BREADCRUMB --}}

        <nav
            class="cc-jadwal-breadcrumb"
            aria-label="Navigasi halaman"
        >

            <a href="{{ route('dashboard.index') }}">
                Dashboard
            </a>

            <span>/</span>

            <a href="{{ $urlDaftarJadwal }}">
                Manajemen Pendampingan Psikologis
            </a>

            <span>/</span>

            <span aria-current="page">
                {{ $judulForm }}
            </span>

        </nav>


        {{-- BANNER --}}

        <section class="cc-jadwal-banner">

            <div class="cc-jadwal-banner-text">

                <h1>{{ $judulForm }}</h1>

                <p>
                    {{ $deskripsiForm }}
                </p>

            </div>

            <a
                href="{{ $urlDaftarJadwal }}"
                class="cc-jadwal-back"
            >
                <span aria-hidden="true">←</span>
                Kembali
            </a>

        </section>


        {{-- PESAN VALIDASI --}}

        @if ($errors->any())

            <div
                class="cc-jadwal-error"
                role="alert"
            >

                <strong>
                    Data jadwal belum dapat disimpan.
                </strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>

        @endif


        {{-- ==========================================
             FORM JADWAL RUTIN
             3 BARIS X 2 KOLOM
             ========================================== --}}

        <section class="cc-jadwal-card">

            <header class="cc-jadwal-card-header">

                <h2>
                    Informasi Jadwal Pendampingan
                </h2>

            </header>

            <form
                id="ccJadwalForm"
                method="POST"
                action="{{ $actionForm }}"
                class="cc-jadwal-form"
                data-jadwal-form
            >
                @csrf

                @if ($isEditJadwal)
                    @method('PUT')
                @endif


                <div class="cc-jadwal-body">

                    <div class="cc-jadwal-grid">

                        {{-- ==================================
                             BARIS 1 KOLOM KIRI
                             ANGGOTA TIM PENDAMPINGAN
                             ================================== --}}

                        <div class="cc-jadwal-field">

                            <label for="ccJadwalTim">
                                Anggota Tim Pendampingan
                                <span>*</span>
                            </label>

                            <select
                                id="ccJadwalTim"
                                name="tim_konseling_id"
                                required
                            >

                                <option value="">
                                    Pilih Anggota Tim
                                </option>

                                @foreach ($pilihanTim as $anggota)

                                    <option
                                        value="{{ $anggota->id }}"
                                        @selected(
                                            $anggotaTerpilih == $anggota->id
                                        )
                                    >
                                        {{ $anggota->nama_lengkap }}
                                        —
                                        {{ $anggota->peran === 'psikolog'
                                            ? 'Psikolog'
                                            : 'Pendamping' }}
                                    </option>

                                @endforeach

                            </select>

                            @error('tim_konseling_id')
                                <small class="cc-jadwal-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        {{-- ==================================
                             BARIS 1 KOLOM KANAN
                             LOKASI PENDAMPINGAN
                             ================================== --}}

                        <div class="cc-jadwal-field">

                            <label for="ccJadwalLokasi">
                                Lokasi Pendampingan
                                <span>*</span>
                            </label>

                            <input
                                id="ccJadwalLokasi"
                                type="text"
                                name="lokasi"
                                maxlength="200"
                                value="{{ $lokasiTerpilih }}"
                                placeholder="Contoh: Ruang Konsultasi CampusCare"
                                required
                            >

                            @error('lokasi')
                                <small class="cc-jadwal-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        {{-- ==================================
                             BARIS 2 KOLOM KIRI
                             JAM MULAI
                             ================================== --}}

                        <div class="cc-jadwal-field">

                            <label for="ccJamMulai">
                                Jam Mulai
                                <span>*</span>
                            </label>

                            <input
                                id="ccJamMulai"
                                type="time"
                                name="jam_mulai"
                                value="{{ $jamMulai }}"
                                required
                            >

                            @error('jam_mulai')
                                <small class="cc-jadwal-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        {{-- ==================================
                             BARIS 2 KOLOM KANAN
                             JAM SELESAI
                             ================================== --}}

                        <div class="cc-jadwal-field">

                            <label for="ccJamSelesai">
                                Jam Selesai
                                <span>*</span>
                            </label>

                            <input
                                id="ccJamSelesai"
                                type="time"
                                name="jam_selesai"
                                value="{{ $jamSelesai }}"
                                required
                            >

                            @error('jam_selesai')
                                <small class="cc-jadwal-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        {{-- ==================================
                             BARIS 3 KOLOM KIRI
                             KUOTA PESERTA
                             ================================== --}}

                        <div class="cc-jadwal-field">

                            <label for="ccKuota">
                                Kuota Peserta
                                <span>*</span>
                            </label>

                            <input
                                id="ccKuota"
                                type="number"
                                name="kuota"
                                min="1"
                                max="50"
                                step="1"
                                value="{{ $kuotaTerpilih }}"
                                required
                            >

                            @error('kuota')
                                <small class="cc-jadwal-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        {{-- ==================================
                             BARIS 3 KOLOM KANAN
                             CATATAN JADWAL
                             ================================== --}}

                        <div class="cc-jadwal-field">

                            <label for="ccCatatan">
                                Catatan Jadwal
                            </label>

                            <textarea
                                id="ccCatatan"
                                name="catatan"
                                rows="2"
                                maxlength="2000"
                                placeholder="Keterangan administratif tambahan"
                            >{{ $catatanTerpilih }}</textarea>

                            @error('catatan')
                                <small class="cc-jadwal-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>

                </div>


                {{-- ==================================
                     INFORMASI DAN TOMBOL
                     ================================== --}}

                <footer class="cc-jadwal-footer">

                    <div class="cc-jadwal-information">

                        <span>
                            Metode: Tatap Muka
                        </span>

                        <span class="cc-jadwal-information-divider">
                            |
                        </span>

                        <span>
                            Jadwal layanan rutin Senin–Minggu
                        </span>

                    </div>

                    <div class="cc-jadwal-actions">

                        <a
                            href="{{ $urlDaftarJadwal }}"
                            class="cc-jadwal-cancel"
                        >
                            Batal
                        </a>

                        <button
                            type="submit"
                            class="cc-jadwal-save"
                            data-jadwal-save
                        >
                            {{ $isEditJadwal
                                ? 'Simpan Perubahan'
                                : 'Simpan Jadwal' }}
                        </button>

                    </div>

                </footer>

            </form>

        </section>

    </div>


{{-- ==================================================
     3. HALAMAN UTAMA MANAJEMEN PENDAMPINGAN
     ================================================== --}}

@else

    {{-- BANNER --}}

    <section class="mk-hero mk-hero-compact">

        <div class="mk-hero-content">

            <h1>Manajemen Pendampingan Psikologis</h1>

            <p>
                Kelola anggota tim pendampingan,
                atur jadwal rutin Senin–Minggu,
                serta pantau permintaan pendampingan pelapor.
            </p>

        </div>

    </section>


    {{-- NOTIFIKASI SUKSES --}}

    @if (session('success') && !session('success_redirect'))

        <div
            id="mkSuccessToast"
            class="mk-success-toast"
            role="status"
            aria-live="polite"
        >

            <span class="mk-success-toast-icon">
                ✓
            </span>

            <span class="mk-success-toast-message">
                {{ session('success') }}
            </span>

            <button
                type="button"
                class="mk-success-toast-close"
                aria-label="Tutup notifikasi"
                data-mk-toast-close
            >
                ×
            </button>

        </div>

    @endif


    {{-- NOTIFIKASI ERROR --}}

    @if ($errors->any())

        <div
            class="mk-alert mk-alert-error"
            role="alert"
        >

            <div>

                <strong>
                    Data belum dapat diproses.
                </strong>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>

        </div>

    @endif


    {{-- ==========================================
         STATISTIK
         ========================================== --}}

    <section
        class="mk-stats-grid"
        aria-label="Ringkasan manajemen pendampingan"
    >

        <div class="mk-stat-card">

            <div class="mk-stat-icon mk-stat-total">
                ♙
            </div>

            <div class="mk-stat-content">

                <span>Total Anggota Tim</span>

                <strong>
                    {{ number_format($totalTim, 0, ',', '.') }}
                </strong>

                <small>Anggota terdaftar</small>

            </div>

        </div>


        <div class="mk-stat-card">

            <div class="mk-stat-icon mk-stat-active">
                ✓
            </div>

            <div class="mk-stat-content">

                <span>Anggota Aktif</span>

                <strong>
                    {{ number_format($timAktif, 0, ',', '.') }}
                </strong>

                <small>Aktif dalam layanan</small>

            </div>

        </div>


        <div class="mk-stat-card">

            <div class="mk-stat-icon mk-stat-schedule">
                ◷
            </div>

            <div class="mk-stat-content">

                <span>Jadwal Tersedia</span>

                <strong>
                    {{ number_format($jadwalTersedia, 0, ',', '.') }}
                </strong>

                <small>Pola jadwal aktif</small>

            </div>

        </div>


        <div class="mk-stat-card">

            <div class="mk-stat-icon mk-stat-pending">
                ▤
            </div>

            <div class="mk-stat-content">

                <span>Menunggu Konfirmasi</span>

                <strong>
                    {{ number_format($permintaanMenunggu, 0, ',', '.') }}
                </strong>

                <small>Permintaan pendampingan</small>

            </div>

        </div>

    </section>


    {{-- ==========================================
         PANEL UTAMA
         ========================================== --}}

    <section class="mk-panel">

        <nav
            class="mk-tabs"
            aria-label="Menu Manajemen Pendampingan Psikologis"
        >

            <a
                href="{{ $urlDaftarTim }}"
                class="mk-tab {{ $tabAktif === 'tim' ? 'active' : '' }}"
                @if ($tabAktif === 'tim')
                    aria-current="page"
                @endif
            >
                <span aria-hidden="true">♙</span>
                Data Tim Pendampingan
            </a>


            <a
                href="{{ $urlDaftarJadwal }}"
                class="mk-tab {{ $tabAktif === 'jadwal' ? 'active' : '' }}"
                @if ($tabAktif === 'jadwal')
                    aria-current="page"
                @endif
            >
                <span aria-hidden="true">▦</span>
                Jadwal Pendampingan
            </a>


            @if ($bolehKelolaPermintaan)

                <a
                    href="{{ $urlDaftarPermintaan }}"
                    class="mk-tab {{ $tabAktif === 'permintaan' ? 'active' : '' }}"
                    @if ($tabAktif === 'permintaan')
                        aria-current="page"
                    @endif
                >

                    <span aria-hidden="true">▤</span>
                    Permintaan Pendampingan

                    @if ($permintaanMenunggu > 0)

                        <span class="mk-tab-count">
                            {{ $permintaanMenunggu }}
                        </span>

                    @endif

                </a>

            @endif

        </nav>


        {{-- ==========================================
             TAB DATA TIM PENDAMPINGAN
             ========================================== --}}

        @if ($tabAktif === 'tim')

            <div class="mk-tab-content">

                <div class="mk-section-header">

                    <div>

                        <h2>Data Tim Pendampingan</h2>

                        <p>
                            Kelola anggota tim yang menyediakan
                            layanan pendampingan psikologis.
                        </p>

                    </div>

                    <span class="mk-count-badge">
                        {{ $timKonseling->total() }} anggota
                    </span>

                </div>


                {{-- PENCARIAN --}}

                <form
                    method="GET"
                    action="{{ route('dashboard.konsultasi.index') }}"
                    class="mk-search-form"
                >

                    <input
                        type="hidden"
                        name="tab"
                        value="tim"
                    >

                    <div class="mk-search-box">

                        <span aria-hidden="true">
                            ⌕
                        </span>

                        <input
                            type="search"
                            name="search"
                            value="{{ $search ?? '' }}"
                            maxlength="100"
                            placeholder="Cari nama atau email anggota tim..."
                            aria-label="Cari anggota tim"
                        >

                    </div>

                    <button
                        type="submit"
                        class="mk-button mk-button-primary"
                    >
                        Cari
                    </button>

                    @if (($search ?? '') !== '')

                        <a
                            href="{{ $urlDaftarTim }}"
                            class="mk-button mk-button-outline"
                        >
                            Reset
                        </a>

                    @endif

                </form>


                {{-- TAMBAH ANGGOTA --}}

                <a
                    href="{{ route('dashboard.konsultasi.tim.create') }}"
                    class="mk-add-trigger mk-add-page-link"
                >
                    <span aria-hidden="true">＋</span>
                    Tambah Anggota Tim
                </a>


                {{-- TABEL ANGGOTA --}}

                <div class="mk-table-wrapper">

                    <table class="mk-table">

                        <thead>
                            <tr>
                                <th>Nama Anggota</th>
                                <th>Peran</th>
                                <th>Kualifikasi</th>
                                <th>Bidang Layanan</th>
                                <th>Kontak</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($timKonseling as $anggota)

                                <tr>

                                    <td>

                                        <div class="mk-member">

                                            <span class="mk-member-avatar">

                                                @if ($anggota->foto_path)
                                                    <img
                                                        src="{{ \Illuminate\Support\Facades\Storage::disk('b2_photos')->temporaryUrl($anggota->foto_path, now()->addMinutes(30)) }}"
                                                        alt="Foto {{ $anggota->nama_lengkap }}"
                                                        class="mk-member-avatar-image"
                                                        loading="lazy"
                                                        decoding="async"
                                                        onerror="this.hidden = true; this.nextElementSibling.hidden = false;"
                                                    >
                                                @endif

                                                <span
                                                    class="mk-member-avatar-fallback"
                                                    @if ($anggota->foto_path) hidden @endif
                                                    aria-hidden="true"
                                                >
                                                    {{ mb_strtoupper(
                                                        mb_substr(
                                                            trim($anggota->nama_lengkap),
                                                            0,
                                                            1
                                                        )
                                                    ) }}
                                                </span>

                                            </span>

                                            <strong>
                                                {{ $anggota->nama_lengkap }}
                                            </strong>

                                        </div>

                                    </td>


                                    <td>

                                        <span
                                            class="mk-role-badge {{ $anggota->peran === 'psikolog'
                                                ? 'is-psychologist'
                                                : 'is-companion' }}"
                                        >
                                            {{ $anggota->peran === 'psikolog'
                                                ? 'Psikolog'
                                                : 'Pendamping' }}
                                        </span>

                                    </td>


                                    <td>
                                        {{ $anggota->kualifikasi
                                            ?: 'Belum diinput' }}
                                    </td>


                                    <td>
                                        {{ $anggota->spesialisasi
                                            ?: 'Belum diinput' }}
                                    </td>


                                    <td>

                                        <div class="mk-contact">

                                            <span>
                                                {{ $anggota->email
                                                    ?: 'Belum diinput' }}
                                            </span>

                                            @if ($anggota->nomor_telepon)

                                                <small>
                                                    {{ $anggota->nomor_telepon }}
                                                </small>

                                            @endif

                                        </div>

                                    </td>


                                    <td>

                                        @if ($anggota->is_active)

                                            <span class="mk-status mk-status-active">
                                                ● Aktif
                                            </span>

                                        @else

                                            <span class="mk-status mk-status-inactive">
                                                ● Tidak Aktif
                                            </span>

                                        @endif

                                    </td>


                                    <td>

                                        <div class="mk-row-actions">

                                            {{-- HAPUS ANGGOTA --}}

                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'dashboard.konsultasi.tim.destroy',
                                                    $anggota->id
                                                ) }}"
                                                class="mk-team-delete-form"
                                                data-member-name="{{ $anggota->nama_lengkap }}"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="mk-action-button mk-action-delete"
                                                >
                                                    Hapus
                                                </button>

                                            </form>


                                            {{-- EDIT ANGGOTA --}}

                                            <a
                                                href="{{ route(
                                                    'dashboard.konsultasi.tim.edit',
                                                    $anggota->id
                                                ) }}"
                                                class="mk-action-button mk-team-edit-link"
                                            >
                                                Edit
                                            </a>


                                            {{-- AKTIFKAN / NONAKTIFKAN --}}

                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'dashboard.konsultasi.tim.status',
                                                    $anggota->id
                                                ) }}"
                                                class="mk-team-status-form"
                                                data-member-name="{{ $anggota->nama_lengkap }}"
                                                data-next-action="{{ $anggota->is_active
                                                    ? 'menonaktifkan'
                                                    : 'mengaktifkan' }}"
                                            >
                                                @csrf
                                                @method('PATCH')

                                                <button
                                                    type="submit"
                                                    class="mk-action-button {{ $anggota->is_active
                                                        ? 'mk-action-danger'
                                                        : 'mk-action-success' }}"
                                                >
                                                    {{ $anggota->is_active
                                                        ? 'Nonaktifkan'
                                                        : 'Aktifkan' }}
                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="7">

                                        <div class="mk-empty">

                                            <span aria-hidden="true">
                                                ♙
                                            </span>

                                            <strong>
                                                Belum Ada Anggota Tim
                                            </strong>

                                            <p>
                                                Tambahkan anggota tim pendampingan
                                                untuk mulai mengelola jadwal.
                                            </p>

                                        </div>

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- PAGINATION TIM --}}

                @if ($timKonseling->hasPages())

                    <nav
                        class="mk-pagination"
                        aria-label="Navigasi halaman tim pendampingan"
                    >

                        @if ($timKonseling->onFirstPage())

                            <span class="mk-page-disabled">
                                ‹ Sebelumnya
                            </span>

                        @else

                            <a
                                href="{{ $timKonseling->previousPageUrl() }}"
                                class="mk-page-link"
                            >
                                ‹ Sebelumnya
                            </a>

                        @endif

                        <span class="mk-page-current">
                            Halaman
                            {{ $timKonseling->currentPage() }}
                            dari
                            {{ $timKonseling->lastPage() }}
                        </span>

                        @if ($timKonseling->hasMorePages())

                            <a
                                href="{{ $timKonseling->nextPageUrl() }}"
                                class="mk-page-link"
                            >
                                Selanjutnya ›
                            </a>

                        @else

                            <span class="mk-page-disabled">
                                Selanjutnya ›
                            </span>

                        @endif

                    </nav>

                @endif

            </div>

        @endif


        {{-- ==========================================
             TAB JADWAL PENDAMPINGAN RUTIN
             ========================================== --}}

        @if ($tabAktif === 'jadwal')

            <div class="mk-tab-content">

                <div class="mk-section-header">

                    <div>

                        <h2>Jadwal Pendampingan</h2>

                        <p>
                            Kelola pola jadwal rutin Senin–Minggu
                            berdasarkan kesediaan anggota tim.
                        </p>

                    </div>

                    <span class="mk-count-badge">
                        {{ $jadwalKonsultasi->total() }}
                        jadwal
                    </span>

                </div>


                {{-- TAMBAH JADWAL --}}

                <a
                    href="{{ route('dashboard.konsultasi.jadwal.create') }}"
                    class="mk-add-page-link"
                >
                    <span aria-hidden="true">
                        ＋
                    </span>

                    Tambah Jadwal Pendampingan
                </a>


                {{-- TABEL JADWAL RUTIN --}}

                <div class="mk-table-wrapper">

                    <table class="mk-table">

                        <thead>

                            <tr>
                                <th>Anggota Tim</th>
                                <th>Hari Layanan</th>
                                <th>Jam</th>
                                <th>Metode</th>
                                <th>Lokasi</th>
                                <th>Kuota</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse ($jadwalKonsultasi as $jadwal)

                                @php
                                    $anggotaJadwal =
                                        $jadwal->timKonseling;

                                    $anggotaAktif =
                                        $anggotaJadwal
                                        && $anggotaJadwal->is_active
                                        && !$anggotaJadwal->trashed();

                                    $polaAktif =
                                        $jadwal->status === 'tersedia';

                                    $dapatDipesan =
                                        $polaAktif && $anggotaAktif;

                                    $statusTampilan = !$polaAktif
                                        ? 'dibatalkan'
                                        : (
                                            $anggotaAktif
                                                ? 'tersedia'
                                                : 'nonaktif'
                                        );

                                    $labelStatusTampilan = match (
                                        $statusTampilan
                                    ) {
                                        'tersedia' => 'Tersedia',
                                        'nonaktif' => 'Anggota Nonaktif',
                                        'dibatalkan' => 'Dibatalkan',
                                        default => 'Tidak Tersedia',
                                    };

                                    $jamMulaiTampil = substr(
                                        (string) $jadwal->jam_mulai,
                                        0,
                                        5
                                    );

                                    $jamSelesaiTampil = substr(
                                        (string) $jadwal->jam_selesai,
                                        0,
                                        5
                                    );
                                @endphp

                                <tr>

                                    <td>

                                        <strong class="mk-primary-text">
                                            {{ $anggotaJadwal?->nama_lengkap
                                                ?? 'Anggota Tidak Tersedia' }}
                                        </strong>

                                        <small class="mk-secondary-text">
                                            {{ $anggotaJadwal?->peran === 'psikolog'
                                                ? 'Psikolog'
                                                : 'Pendamping' }}
                                        </small>

                                    </td>


                                    <td>

                                        <strong class="mk-primary-text">
                                            Senin–Minggu
                                        </strong>

                                        <small class="mk-secondary-text">
                                            Rutin setiap hari kerja
                                        </small>

                                    </td>


                                    <td>

                                        <span class="mk-nowrap">
                                            {{ $jamMulaiTampil }}
                                            –
                                            {{ $jamSelesaiTampil }}
                                        </span>

                                        <small class="mk-secondary-text">
                                            WIB
                                        </small>

                                    </td>


                                    <td>

                                        <span class="mk-method-badge">
                                            Tatap Muka
                                        </span>

                                    </td>


                                    <td>

                                        {{ $jadwal->lokasi
                                            ?: 'Lokasi belum diinput' }}

                                    </td>


                                    <td>

                                        <strong class="mk-primary-text">
                                            {{ $jadwal->kuota }}
                                        </strong>

                                        <small class="mk-secondary-text">
                                            Peserta per tanggal
                                        </small>

                                    </td>


                                    <td>

                                        <span
                                            class="mk-status mk-status-{{ $statusTampilan }}"
                                        >
                                            {{ $labelStatusTampilan }}
                                        </span>

                                    </td>


                                    <td>

                                        <div class="mk-row-actions">

                                            <form
                                                method="POST"
                                                action="{{ route(
                                                    'dashboard.konsultasi.jadwal.destroy',
                                                    $jadwal->id
                                                ) }}"
                                                class="mk-jadwal-delete-form"
                                                data-jadwal-name="{{ $anggotaJadwal?->nama_lengkap ?? 'anggota tim' }}"
                                                data-jadwal-tanggal="Senin–Minggu"
                                            >
                                                @csrf
                                                @method('DELETE')

                                                <button
                                                    type="submit"
                                                    class="mk-action-button mk-action-danger"
                                                >
                                                    Hapus
                                                </button>

                                            </form>


                                            @if ($polaAktif)

                                                <a
                                                    href="{{ route(
                                                        'dashboard.konsultasi.jadwal.edit',
                                                        $jadwal->id
                                                    ) }}"
                                                    class="mk-action-button"
                                                >
                                                    Edit
                                                </a>

                                            @endif

                                        </div>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="8">

                                        <div class="mk-empty">

                                            <span aria-hidden="true">
                                                ▦
                                            </span>

                                            <strong>
                                                Belum Ada Jadwal Pendampingan
                                            </strong>

                                            <p>
                                                Tambahkan pola jadwal rutin
                                                setelah mengonfirmasi kesediaan
                                                anggota tim.
                                            </p>

                                        </div>

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- PAGINATION JADWAL --}}

                @if ($jadwalKonsultasi->hasPages())

                    <nav
                        class="mk-pagination"
                        aria-label="Navigasi jadwal"
                    >

                        @if ($jadwalKonsultasi->onFirstPage())

                            <span class="mk-page-disabled">
                                ‹ Sebelumnya
                            </span>

                        @else

                            <a
                                href="{{ $jadwalKonsultasi->previousPageUrl() }}"
                                class="mk-page-link"
                            >
                                ‹ Sebelumnya
                            </a>

                        @endif

                        <span class="mk-page-current">
                            Halaman
                            {{ $jadwalKonsultasi->currentPage() }}
                            dari
                            {{ $jadwalKonsultasi->lastPage() }}
                        </span>

                        @if ($jadwalKonsultasi->hasMorePages())

                            <a
                                href="{{ $jadwalKonsultasi->nextPageUrl() }}"
                                class="mk-page-link"
                            >
                                Selanjutnya ›
                            </a>

                        @else

                            <span class="mk-page-disabled">
                                Selanjutnya ›
                            </span>

                        @endif

                    </nav>

                @endif

            </div>

        @endif


        {{-- ==========================================
             TAB PERMINTAAN PENDAMPINGAN
             ========================================== --}}

        @if (
            $tabAktif === 'permintaan'
            && $bolehKelolaPermintaan
        )

            <div class="mk-tab-content">

                <div class="mk-section-header">

                    <div>

                        <h2>Permintaan Pendampingan</h2>

                        <p>
                            Pantau permintaan pendampingan pelapor
                            dan kelola status konfirmasinya.
                        </p>

                    </div>

                    <span class="mk-count-badge">
                        {{ $permintaanKonsultasi->total() }}
                        permintaan
                    </span>

                </div>


                {{-- INFORMASI --}}

                <div class="mk-notice">

                    <span aria-hidden="true">
                        ⓘ
                    </span>

                    <p>
                        Status pendampingan diperbarui
                        oleh Divisi Penanganan.
                        Pastikan kesediaan anggota tim
                        sebelum mengonfirmasi jadwal.
                        Data pribadi pelapor harus
                        dijaga kerahasiaannya.
                    </p>

                </div>


                {{-- TABEL PERMINTAAN --}}

                <div class="mk-table-wrapper">

                    <table class="mk-table">

                        <thead>

                            <tr>
                                <th>Pelapor</th>
                                <th>Anggota Tim</th>
                                <th>Jadwal</th>
                                <th>Metode</th>
                                <th>Tanggal Pengajuan</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse (
                                $permintaanKonsultasi as $permintaan
                            )

                                @php
                                    $statusPermintaan =
                                        $permintaan->status;

                                    $bolehDiproses = in_array(
                                        $statusPermintaan,
                                        [
                                            'menunggu_konfirmasi',
                                            'dijadwalkan',
                                        ],
                                        true
                                    );

                                    $tanggalPelaksanaan =
                                        $permintaan->tanggal_pelaksanaan;

                                    $jamMulaiPelaksanaan =
                                        $permintaan->jam_mulai_pelaksanaan;

                                    $jamSelesaiPelaksanaan =
                                        $permintaan->jam_selesai_pelaksanaan;

                                    $pendampingPelaksanaan =
                                        $permintaan->anggota_pelaksana;

                                    $metodePelaksanaan =
                                        $permintaan->menggunakan_jadwal_rutin
                                            ? 'tatap_muka'
                                            : $permintaan
                                                ->jadwalKonsultasi
                                                ?->metode;
                                @endphp

                                <tr>

                                    <td>

                                        <strong class="mk-primary-text">
                                            {{ $permintaan->pelapor?->name
                                                ?? 'Pengguna Tidak Tersedia' }}
                                        </strong>

                                        <small class="mk-secondary-text">
                                            {{ $permintaan->pelapor?->email
                                                ?? '-' }}
                                        </small>
                                        <small class="mk-secondary-text">
                                            No. laporan: {{ $permintaan->pengaduan && (int) $permintaan->pengaduan->user_id === (int) $permintaan->user_id
                                                ? $permintaan->pengaduan->nomor_laporan : 'Tidak terhubung' }}
                                        </small>

                                    </td>


                                    <td>

                                        <strong class="mk-primary-text">
                                            {{ $pendampingPelaksanaan?->nama_lengkap
                                                ?? '-' }}
                                        </strong>

                                    </td>


                                    <td>

                                        <strong class="mk-primary-text">
                                            {{ $tanggalPelaksanaan
                                                ? \Illuminate\Support\Carbon::parse(
                                                    $tanggalPelaksanaan
                                                )->format('d/m/Y')
                                                : '-' }}
                                        </strong>

                                        <small class="mk-secondary-text">

                                            @if (
                                                $jamMulaiPelaksanaan
                                                && $jamSelesaiPelaksanaan
                                            )

                                                {{ substr(
                                                    (string) $jamMulaiPelaksanaan,
                                                    0,
                                                    5
                                                ) }}
                                                –
                                                {{ substr(
                                                    (string) $jamSelesaiPelaksanaan,
                                                    0,
                                                    5
                                                ) }}
                                                WIB

                                            @else

                                                Jadwal tidak tersedia

                                            @endif

                                        </small>

                                    </td>


                                    <td>

                                        <span class="mk-method-badge">
                                            {{ $metodePelaksanaan === 'online'
                                                ? 'Online'
                                                : (
                                                    $metodePelaksanaan === 'tatap_muka'
                                                        ? 'Tatap Muka'
                                                        : '-'
                                                ) }}
                                        </span>

                                    </td>


                                    <td>

                                        {{ $permintaan->created_at
                                            ?->format('d/m/Y H:i') ?? '-' }}

                                    </td>


                                    <td>

                                        <span
                                            class="mk-status mk-status-{{ $statusPermintaan }}"
                                        >
                                            {{ $labelStatusPermintaan[$statusPermintaan]
                                                ?? $statusPermintaan }}
                                        </span>

                                    </td>


                                    <td>

                                        <a
                                            href="{{ route(
                                                'dashboard.konsultasi.permintaan.kelola',
                                                $permintaan->id
                                            ) }}"
                                            class="mk-action-button"
                                        >
                                            {{ $bolehDiproses
                                                ? 'Kelola Status'
                                                : 'Lihat Detail' }}
                                        </a>

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="7">

                                        <div class="mk-empty">

                                            <span aria-hidden="true">
                                                ▤
                                            </span>

                                            <strong>
                                                Belum Ada Permintaan Pendampingan
                                            </strong>

                                            <p>
                                                Permintaan dari pelapor
                                                akan muncul di sini.
                                            </p>

                                        </div>

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>


                {{-- PAGINATION PERMINTAAN --}}

                @if ($permintaanKonsultasi->hasPages())

                    <nav
                        class="mk-pagination"
                        aria-label="Navigasi permintaan pendampingan"
                    >

                        @if ($permintaanKonsultasi->onFirstPage())

                            <span class="mk-page-disabled">
                                ‹ Sebelumnya
                            </span>

                        @else

                            <a
                                href="{{ $permintaanKonsultasi->previousPageUrl() }}"
                                class="mk-page-link"
                            >
                                ‹ Sebelumnya
                            </a>

                        @endif

                        <span class="mk-page-current">
                            Halaman
                            {{ $permintaanKonsultasi->currentPage() }}
                            dari
                            {{ $permintaanKonsultasi->lastPage() }}
                        </span>

                        @if ($permintaanKonsultasi->hasMorePages())

                            <a
                                href="{{ $permintaanKonsultasi->nextPageUrl() }}"
                                class="mk-page-link"
                            >
                                Selanjutnya ›
                            </a>

                        @else

                            <span class="mk-page-disabled">
                                Selanjutnya ›
                            </span>

                        @endif

                    </nav>

                @endif

            </div>

        @endif

    </section>


    {{-- ==========================================
         DIALOG HAPUS ANGGOTA
         ========================================== --}}

    <dialog
        id="mkDeleteMemberDialog"
        class="mk-delete-dialog"
        aria-labelledby="mkDeleteMemberTitle"
        aria-describedby="mkDeleteMemberMessage"
    >

        <div class="mk-delete-dialog-content">

            <div class="mk-delete-dialog-icon">
                !
            </div>

            <h2 id="mkDeleteMemberTitle">
                Hapus Anggota Tim?
            </h2>

            <p id="mkDeleteMemberMessage"></p>

            <div class="mk-delete-dialog-actions">

                <button
                    type="button"
                    id="mkDeleteMemberCancel"
                    class="mk-delete-cancel"
                >
                    Batal
                </button>

                <button
                    type="button"
                    id="mkDeleteMemberConfirm"
                    class="mk-delete-confirm"
                >
                    Hapus
                </button>

            </div>

        </div>

    </dialog>


    {{-- ==========================================
         DIALOG HAPUS JADWAL
         ========================================== --}}

    <dialog
        id="mkJadwalDeleteDialog"
        class="mk-delete-dialog"
        aria-labelledby="mkJadwalDeleteTitle"
        aria-describedby="mkJadwalDeleteMessage"
    >

        <div class="mk-delete-dialog-content">

            <div class="mk-delete-dialog-icon">
                !
            </div>

            <h2 id="mkJadwalDeleteTitle">
                Hapus Jadwal Pendampingan?
            </h2>

            <p id="mkJadwalDeleteMessage"></p>

            <div class="mk-delete-dialog-actions">

                <button
                    type="button"
                    id="mkJadwalDeleteCancel"
                    class="mk-delete-cancel"
                >
                    Batal
                </button>

                <button
                    type="button"
                    id="mkJadwalDeleteConfirm"
                    class="mk-delete-confirm"
                >
                    Hapus
                </button>

            </div>

        </div>

    </dialog>


    {{-- ==========================================
         DIALOG STATUS ANGGOTA
         ========================================== --}}

    <dialog
        id="mkStatusConfirmDialog"
        class="mk-status-dialog"
        aria-labelledby="mkStatusDialogTitle"
        aria-describedby="mkStatusDialogMessage"
    >

        <div class="mk-status-dialog-content">

            <div class="mk-status-dialog-top">

                <span class="mk-status-dialog-icon">
                    !
                </span>

                <div>

                    <h2 id="mkStatusDialogTitle">
                        Konfirmasi Status Anggota
                    </h2>

                    <p id="mkStatusDialogMessage"></p>

                </div>

            </div>

            <div class="mk-status-dialog-actions">

                <button
                    type="button"
                    id="mkStatusDialogCancel"
                    class="mk-status-dialog-cancel"
                >
                    Batal
                </button>

                <button
                    type="button"
                    id="mkStatusDialogConfirm"
                    class="mk-status-dialog-confirm"
                >
                    Ya, Lanjutkan
                </button>

            </div>

        </div>

    </dialog>

@endif


{{-- ==================================================
     4. POPUP BERHASIL SIMPAN STATUS
     ================================================== --}}

@if (session('success') && session('success_redirect'))

    <div
        id="popupBerhasilKonsultasi"
        class="cc-success-overlay"
        role="alertdialog"
        aria-modal="true"
        aria-labelledby="ccSuccessTitle"
        aria-describedby="ccSuccessMessage"
        data-success-popup
        data-redirect-url="{{ session('success_redirect') }}"
        data-redirect-delay="3000"
    >

        <div class="cc-success-popup">

            <div class="cc-success-check">
                ✓
            </div>

            <h2 id="ccSuccessTitle">
                Berhasil!
            </h2>

            <p id="ccSuccessMessage">
                {{ session('success') }}
            </p>

            <span class="cc-success-description">
                Mengarahkan kembali ke halaman
                Permintaan Pendampingan...
            </span>

            <div class="cc-success-loading">
                <div class="cc-success-loading-bar"></div>
            </div>

        </div>

    </div>

@endif

@endsection
