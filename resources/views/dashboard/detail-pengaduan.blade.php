
@extends('dashboard.layout')

@section('title', 'Detail Pengaduan')

@push('scripts')
    @vite('resources/js/detailPengaduan.js')

    {{-- Hanya mengatur posisi toast; timer dan tombol tutup tetap dikelola detailPengaduan.js. --}}
    <script>
        (() => {
            function siapkanPosisiToast() {
                const page = document.getElementById('detailPengaduanPage');
                const container = document.getElementById('ccdToastContainer');
                const back = page?.querySelector('.ccd-back');

                if (!page || !container || container.dataset.positionReady === '1') return;

                container.dataset.positionReady = '1';

                // Lepaskan dari container layout agar fixed selalu mengikuti viewport.
                // Jalankan setelah inisialisasi toast dari modul Vite selesai.
                document.body.appendChild(container);

                const listeners = new AbortController();

                function tempatkanToast() {
                    if (!container.isConnected) return;

                    // Posisi dasar sama dengan Manajemen Konsultasi.
                    container.style.removeProperty('--ccd-toast-top');

                    if (!back) return;

                    const toastRect = container.getBoundingClientRect();
                    const backRect = back.getBoundingClientRect();
                    const gap = 12;
                    const intersects =
                        toastRect.left < backRect.right + gap &&
                        toastRect.right > backRect.left - gap &&
                        toastRect.top < backRect.bottom + gap &&
                        toastRect.bottom > backRect.top - gap;

                    if (!intersects) return;

                    // Bila tombol Kembali berada di area toast, geser toast,
                    // bukan tombol atau banner.
                    const below = Math.ceil(backRect.bottom + gap);
                    const above = Math.floor(backRect.top - toastRect.height - gap);
                    const baseTop = Math.ceil(toastRect.top);

                    if (below + toastRect.height <= window.innerHeight - gap) {
                        container.style.setProperty('--ccd-toast-top', below + 'px');
                    } else if (above >= baseTop) {
                        container.style.setProperty('--ccd-toast-top', above + 'px');
                    } else if (below + 58 <= window.innerHeight - gap) {
                        container.style.setProperty('--ccd-toast-top', below + 'px');
                    } else {
                        // Pada layar sangat pendek, bergeser ke sisi kiri tombol
                        // jika masih tersedia cukup ruang.
                        const leftWidth = Math.floor(backRect.left - gap - 12);
                        if (leftWidth >= 180) {
                            container.style.setProperty('--ccd-toast-right',
                                Math.ceil(window.innerWidth - backRect.left + gap) + 'px');
                        }
                    }
                }

                // Kembalikan posisi horizontal saat viewport/posisi tombol berubah.
                function perbaruiPosisi() {
                    container.style.removeProperty('--ccd-toast-right');
                    tempatkanToast();
                }

                const observer = new MutationObserver(() => {
                    if (!container.isConnected) {
                        listeners.abort();
                        observer.disconnect();
                    } else {
                        perbaruiPosisi();
                    }
                });

                observer.observe(document.body, { childList: true });
                observer.observe(container, { childList: true });

                window.addEventListener('resize', perbaruiPosisi, {
                    passive: true,
                    signal: listeners.signal,
                });
                window.addEventListener('scroll', perbaruiPosisi, {
                    passive: true,
                    signal: listeners.signal,
                });
                window.addEventListener('pagehide', () => {
                    // Jangan tampilkan kembali flash message dari cache navigasi.
                    container.remove();
                    listeners.abort();
                    observer.disconnect();
                }, { once: true, signal: listeners.signal });

                perbaruiPosisi();
            }

            // Modul existing memasang penangan toast saat DOMContentLoaded.
            // Pindahkan container pada frame berikutnya agar binding tetap utuh.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', () => {
                    window.requestAnimationFrame(siapkanPosisiToast);
                }, { once: true });
            } else {
                window.requestAnimationFrame(siapkanPosisiToast);
            }
        })();
    </script>
@endpush

@section('content')

@php
    // ==========================================
    // 1. HAK AKSES DIVISI PENANGANAN
    // ==========================================

    $user = auth()->user();

    abort_unless(
        $user && $user->is_active
            && $user->role?->name === 'divisi_penanganan',
        403,
        'Anda tidak memiliki akses ke halaman Detail Pengaduan.'
    );

    $bolehMenangani = true;
    $bolehUnduhPdf = $bolehUnduhPdf ?? true;
    $bolehUnduhBukti = true;
    $bolehUnduhDokumenRekomendasi = true;

    // ==========================================
    // 2. KATEGORI PENGADUAN
    // ==========================================

    $namaKategori = [
        'kekerasan_fisik' => 'Kekerasan Fisik',
        'kekerasan_psikis' => 'Kekerasan Psikis',
        'perundungan' => 'Perundungan',
        'kekerasan_seksual' => 'Kekerasan Seksual',
        'diskriminasi_intoleransi' => 'Diskriminasi & Intoleransi',
        'kebijakan_mengandung_kekerasan' => 'Kebijakan Mengandung Kekerasan',
        'permasalahan_kesehatan_mental' => 'Permasalahan Kesehatan Mental',
    ];

    $kategoriLaporan = $namaKategori[
        $pengaduan->jenis_kekerasan
    ] ?? 'Tidak Tersedia';

    if ($kategoriAwal->isNotEmpty()) {
        $kategoriLaporan = $kategoriAwal->map(fn ($kategori) =>
            $kategori->nama_kategori . ($kategori->isLainnya()
                && filled($kategori->pivot->keterangan_lainnya)
                ? ': ' . $kategori->pivot->keterangan_lainnya : '')
        )->implode(', ');
    }

    // ==========================================
    // 3. STATUS PENANGANAN
    // ==========================================

    $statusSekarang = $tahapan[$statusAktif]['judul']
        ?? ucwords(str_replace('_', ' ', $statusAktif ?? 'Tidak Diketahui'));

    $urutanAktif = $tahapan[$statusAktif]['urutan'] ?? null;
    $sudahSelesai = $statusAktif === 'selesai';

    // ==========================================
    // 4. HELPER FORMAT DATA
    // ==========================================

    $formatNilai = static function ($value) {
        return blank($value)
            ? '-'
            : ucwords(str_replace('_', ' ', (string) $value));
    };

    $formatKesediaan = static function ($value) {
        if ($value === null || $value === '') {
            return '-';
        }

        if ($value === true) {
            return 'Ya';
        }

        if ($value === false) {
            return 'Tidak';
        }

        $nilai = strtolower(trim((string) $value));

        if (in_array($nilai, ['1', 'ya', 'yes', 'true'], true)) {
            return 'Ya';
        }

        if (in_array($nilai, ['0', 'tidak', 'no', 'false'], true)) {
            return 'Tidak';
        }

        return ucwords((string) $value);
    };

    $formatTanggalCatatan = static function ($nilai) {
        if (blank($nilai)) {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($nilai)
                ->timezone('Asia/Jakarta')
                ->locale('id')
                ->translatedFormat('d M Y, H:i') . ' WIB';
        } catch (\Throwable $e) {
            return null;
        }
    };

    $formatUkuranFile = static function ($ukuran) {
        if ($ukuran === null) {
            return null;
        }

        $ukuran = (int) $ukuran;

        return $ukuran >= 1048576
            ? number_format($ukuran / 1048576, 1, ',', '.') . ' MB'
            : number_format($ukuran / 1024, 1, ',', '.') . ' KB';
    };

    $tanggalLaporan = $formatTanggalCatatan(
        $pengaduan->created_at
    ) ?? '-';

    // ==========================================
    // 5. BUKTI DAN RIWAYAT
    // ==========================================

    $jumlahBukti = $pengaduan->bukti->count();

    $riwayatPenanganan = $pengaduan->riwayat
        ->sortBy(fn ($item) => $item->waktu_status ?? $item->created_at)
        ->values();

    // ==========================================
    // 6. DATA PENANGANAN
    // ==========================================

    $hasilWawancara = $hasilWawancara
        ?? $pengaduan->hasil_wawancara_awal;

    $hasilInvestigasi = $hasilInvestigasi
        ?? $pengaduan->hasil_investigasi;

    $rekomendasiAkhir = $rekomendasiAkhir
        ?? $pengaduan->rekomendasi_akhir;

    $wawancaraTersimpan = filled($hasilWawancara);
    $investigasiTersimpan = filled($hasilInvestigasi);
    $rekomendasiTersimpan = filled($rekomendasiAkhir);

    // ==========================================
    // 7. METADATA WAWANCARA
    // ==========================================

    $tanggalWawancaraDicatat = $formatTanggalCatatan(
        $pengaduan->wawancara_dicatat_pada
    );

    $tanggalWawancaraDiperbarui = $formatTanggalCatatan(
        $pengaduan->wawancara_diperbarui_pada
    );

    $petugasWawancara = $pengaduan->wawancara_diperbarui_pada
        ? $pengaduan->wawancara_diperbarui_oleh
        : $pengaduan->wawancara_dicatat_oleh;

    // ==========================================
    // 8. METADATA INVESTIGASI
    // ==========================================

    $tanggalInvestigasiDicatat = $formatTanggalCatatan(
        $pengaduan->investigasi_dicatat_pada
    );

    $tanggalInvestigasiDiperbarui = $formatTanggalCatatan(
        $pengaduan->investigasi_diperbarui_pada
    );

    $petugasInvestigasi = $pengaduan->investigasi_diperbarui_pada
        ? $pengaduan->investigasi_diperbarui_oleh
        : $pengaduan->investigasi_dicatat_oleh;

    // ==========================================
    // 9. METADATA REKOMENDASI
    // ==========================================

    $tanggalRekomendasiDicatat = $formatTanggalCatatan(
        $pengaduan->rekomendasi_dicatat_pada
    );

    $tanggalRekomendasiDiperbarui = $formatTanggalCatatan(
        $pengaduan->rekomendasi_diperbarui_pada
    );

    $petugasRekomendasi = $pengaduan->rekomendasi_diperbarui_pada
        ? $pengaduan->rekomendasi_diperbarui_oleh
        : $pengaduan->rekomendasi_dicatat_oleh;

    // ==========================================
    // 10. MODE EDIT
    // ==========================================

    $jenisCatatanLama = old('jenis_catatan');

    $editWawancara = !$wawancaraTersimpan
        || ($errors->any() && $jenisCatatanLama === 'wawancara_awal');

    $editInvestigasi = !$investigasiTersimpan
        || ($errors->any() && $jenisCatatanLama === 'investigasi');

    // Kategori investigasi: baseline tetap mengikuti data tersimpan.
    $kodeKategoriBaseline = $kategoriInvestigasi->pluck('kode_kategori')->all();
    $lainnyaBaseline = trim((string) $kategoriInvestigasi
        ->firstWhere('kode_kategori', 'lainnya')?->pivot?->keterangan_lainnya);
    $ulangInvestigasi = $errors->any() && $jenisCatatanLama === 'investigasi';
    $kodeKategoriForm = $ulangInvestigasi
        ? (array) old('kategori_investigasi', []) : $kodeKategoriBaseline;
    $lainnyaForm = $ulangInvestigasi
        ? (string) old('keterangan_lainnya_investigasi', '') : $lainnyaBaseline;
    $alasanKategoriForm = $ulangInvestigasi
        ? (string) old('alasan_perubahan_kategori', '') : '';
    $kodePembanding = $kodeKategoriForm;
    $kodeBaselineUrut = $kodeKategoriBaseline;
    sort($kodePembanding);
    sort($kodeBaselineUrut);
    $kategoriBerubah = $kodePembanding !== $kodeBaselineUrut
        || (in_array('lainnya', $kodeKategoriForm, true)
            && trim($lainnyaForm) !== $lainnyaBaseline);

    $errorRekomendasi = $errors->hasAny([
        'hasil_penanganan',
        'tingkat_sanksi',
        'bentuk_sanksi',
        'rekomendasi_akhir',
        'dokumen_rekomendasi',
        'dokumen_rekomendasi.*',
        'hapus_dokumen_rekomendasi',
        'hapus_dokumen_rekomendasi.*',
    ]);

    $editRekomendasi = !$rekomendasiTersimpan || $errorRekomendasi;

    // ==========================================
    // 11. NILAI FORM
    // ==========================================

    $isiFormWawancara = $errors->any()
        && $jenisCatatanLama === 'wawancara_awal'
            ? old('isi_catatan', $hasilWawancara ?? '')
            : '';

    $isiFormInvestigasi = $errors->any()
        && $jenisCatatanLama === 'investigasi'
            ? old('isi_catatan', $hasilInvestigasi ?? '')
            : '';

    $isiFormRekomendasi = $errors->any()
        && $errorRekomendasi
            ? old('rekomendasi_akhir', $rekomendasiAkhir ?? '')
            : '';

    // ==========================================
    // 12. KONFIGURASI SANKSI
    // ==========================================

    $daftarHasilPenanganan = $daftarHasilPenanganan
        ?? \App\Models\Pengaduan::HASIL_PENANGANAN;

    $daftarTingkatSanksi = $daftarTingkatSanksi
        ?? \App\Models\Pengaduan::TINGKAT_SANKSI;

    $daftarSanksi = $daftarSanksi
        ?? \App\Models\Pengaduan::daftarSanksi(
            $pengaduan->status_terlapor
        );

    $statusCivitasTerlapor = $formatNilai(
        $pengaduan->status_terlapor
    );

    $mendukungSanksi = !empty($daftarSanksi);

    $hasilPenangananAktif = old(
        'hasil_penanganan',
        $pengaduan->hasil_penanganan ?? ''
    );

    $tingkatSanksiAktif = old(
        'tingkat_sanksi',
        $pengaduan->tingkat_sanksi ?? ''
    );

    $bentukSanksiAktif = old(
        'bentuk_sanksi',
        $pengaduan->bentuk_sanksi ?? ''
    );

    $daftarBentukSanksi = $daftarSanksi[$tingkatSanksiAktif] ?? [];
    $tampilkanSanksi = $hasilPenangananAktif === 'sanksi';

    // ==========================================
    // 13. DOKUMEN PENDUKUNG
    // ==========================================

    $daftarDokumenRekomendasi = $daftarDokumenRekomendasi ?? $pengaduan->dokumenRekomendasi;
    $dokumenRekomendasiTersedia = $daftarDokumenRekomendasi->isNotEmpty();
    $adaReferensiDokumen = $dokumenRekomendasiTersedia;
    $idHapusDokumen = collect(old('hapus_dokumen_rekomendasi', []))
        ->filter(fn ($id) => is_scalar($id) && ctype_digit((string) $id))
        ->map(fn ($id) => (int) $id)
        ->intersect($daftarDokumenRekomendasi->pluck('id'))
        ->unique()->values()->all();
    $dokumenAktifForm = $daftarDokumenRekomendasi->reject(
        fn ($dokumen) => in_array((int) $dokumen->id, $idHapusDokumen, true)
    );
    $jumlahDokumenForm = $dokumenAktifForm->count();
    $totalUkuranDokumenForm = $dokumenAktifForm->sum('ukuran_file');

    // ==========================================
    // 14. KOORDINASI WHATSAPP
    // ==========================================

    // ==========================================
    // 15. NOTIFIKASI DAN HALAMAN AKTIF
    // ==========================================

    $toast = session('ccd_toast');

    $errorCatatan = $errors->any()
        && in_array(
            $jenisCatatanLama,
            ['wawancara_awal', 'investigasi'],
            true
        );

    $halamanAktifAwal = (
        (int) session('ccd_page', 1) === 2
        || $errorCatatan
        || $errorRekomendasi
        || request()->query('halaman') === '2'
    ) ? 2 : 1;

    // ==========================================
    // 16. KONFIGURASI KARTU CATATAN
    // ==========================================

    // Panel aktif mengikuti validasi atau tahapan terakhir yang disimpan.
    $panelPenangananAktif = $errorRekomendasi ? 'rekomendasi'
        : ($errorCatatan ? ($jenisCatatanLama === 'investigasi' ? 'investigasi' : 'wawancara')
        : (!$wawancaraTersimpan ? 'wawancara'
        : (!$investigasiTersimpan || $kategoriResmi->isEmpty() ? 'investigasi' : 'rekomendasi')));
    $panelPenanganan = [
        'wawancara' => ['judul' => 'Wawancara Awal', 'tersimpan' => $wawancaraTersimpan],
        'investigasi' => ['judul' => 'Hasil Investigasi', 'tersimpan' => $investigasiTersimpan && $kategoriResmi->isNotEmpty()],
        'rekomendasi' => ['judul' => 'Rekomendasi Akhir', 'tersimpan' => $rekomendasiTersimpan],
    ];

    $daftarKartuCatatan = [
        [
            'jenis' => 'wawancara',
            'jenis_form' => 'wawancara_awal',
            'judul' => 'Hasil Wawancara Awal',
            'ikon' => '✎',
            'id_textarea' => 'hasil_wawancara_awal',
            'label' => 'Catatan Hasil Wawancara',
            'placeholder' =>
                'Catat hasil wawancara awal dengan pelapor, seperti keterangan inti, penjelasan tambahan, dan informasi penting lainnya.',
            'isi' => $isiFormWawancara,
            'isi_tersimpan' => $hasilWawancara,
            'tersimpan' => $wawancaraTersimpan,
            'mode_edit' => $editWawancara,
            'tanggal_dicatat' => $tanggalWawancaraDicatat,
            'tanggal_diperbarui' => $tanggalWawancaraDiperbarui,
            'petugas' => $petugasWawancara,
        ],
        [
            'jenis' => 'investigasi',
            'jenis_form' => 'investigasi',
            'judul' => 'Hasil Investigasi',
            'ikon' => '⌕',
            'id_textarea' => 'hasil_investigasi',
            'label' => 'Catatan Hasil Investigasi',
            'placeholder' =>
                'Catat hasil investigasi, termasuk kronologi pemeriksaan, temuan, keterangan saksi, dan rencana tindak lanjut.',
            'isi' => $isiFormInvestigasi,
            'isi_tersimpan' => $hasilInvestigasi,
            'tersimpan' => $investigasiTersimpan,
            'mode_edit' => $editInvestigasi,
            'tanggal_dicatat' => $tanggalInvestigasiDicatat,
            'tanggal_diperbarui' => $tanggalInvestigasiDiperbarui,
            'petugas' => $petugasInvestigasi,
        ],
    ];

    // ==========================================
    // 17. DATA PDF
    // ==========================================

    $dataPdf = [];

    if ($bolehUnduhPdf) {
        $dataPdf = [
            'nomor_laporan' => $pengaduan->nomor_laporan,
            'tanggal_laporan' => $tanggalLaporan,
            'kategori' => $kategoriLaporan,
            'status' => $statusSekarang,
            'tempat_pelaporan' =>
                $pengaduan->tempat_pelaporan ?: '-',
            'pengunduh' => auth()->user()?->name ?? '-',
            'role_pengunduh' => 'Divisi Penanganan',
            'civitas_terlapor' => $statusCivitasTerlapor,

            'wawancara' => [
                'judul' => 'Laporan Hasil Wawancara Awal',
                'isi' => $hasilWawancara,
                'dicatat_pada' => $tanggalWawancaraDicatat,
                'dicatat_oleh' =>
                    $pengaduan->wawancara_dicatat_oleh,
                'diperbarui_pada' =>
                    $tanggalWawancaraDiperbarui,
                'diperbarui_oleh' =>
                    $pengaduan->wawancara_diperbarui_oleh,
            ],

            'investigasi' => [
                'judul' => 'Laporan Hasil Investigasi',
                'kategori_resmi' => $kategoriResmi->map(fn ($kategori) =>
                    $kategori->nama_kategori . ($kategori->isLainnya()
                        && filled($kategori->pivot->keterangan_lainnya)
                        ? ': ' . $kategori->pivot->keterangan_lainnya : '')
                )->implode(', '),
                'isi' => $hasilInvestigasi,
                'dicatat_pada' => $tanggalInvestigasiDicatat,
                'dicatat_oleh' =>
                    $pengaduan->investigasi_dicatat_oleh,
                'diperbarui_pada' =>
                    $tanggalInvestigasiDiperbarui,
                'diperbarui_oleh' =>
                    $pengaduan->investigasi_diperbarui_oleh,
            ],

            'rekomendasi' => [
                'judul' => 'Laporan Rekomendasi Akhir',
                'isi' => $rekomendasiAkhir,
                'hasil_penanganan' =>
                    $pengaduan->labelHasilPenanganan(),
                'tingkat_sanksi' =>
                    $pengaduan->labelTingkatSanksi(),
                'bentuk_sanksi' =>
                    $pengaduan->labelBentukSanksi(),
                'dokumen_pendukung' =>
                    $dokumenRekomendasiTersedia
                        ? $daftarDokumenRekomendasi->pluck('nama_file')->implode(', ')
                        : null,
                'dicatat_pada' => $tanggalRekomendasiDicatat,
                'dicatat_oleh' =>
                    $pengaduan->rekomendasi_dicatat_oleh,
                'diperbarui_pada' =>
                    $tanggalRekomendasiDiperbarui,
                'diperbarui_oleh' =>
                    $pengaduan->rekomendasi_diperbarui_oleh,
            ],
        ];
    }

    $jsonFlags = JSON_HEX_TAG
        | JSON_HEX_AMP
        | JSON_HEX_APOS
        | JSON_HEX_QUOT
        | JSON_INVALID_UTF8_SUBSTITUTE;
@endphp

<div
    class="ccd-page"
    id="detailPengaduanPage"
    data-pengaduan-id="{{ $pengaduan->id }}"
    data-initial-page="{{ $halamanAktifAwal }}"
    data-role="divisi_penanganan"
    data-can-manage="1"
    data-can-download-pdf="{{ $bolehUnduhPdf ? '1' : '0' }}"
    data-read-only="0"
    data-has-success="{{ session()->has('success') ? '1' : '0' }}"
    data-has-error="{{ $errors->any() ? '1' : '0' }}"
>

    {{-- ==========================================
         HEADER DAN BREADCRUMB
         ========================================== --}}

    <div class="ccd-heading">
        <div>
            <div class="ccd-breadcrumb">
                <a href="{{ route('dashboard.index') }}">
                    Dashboard
                </a>

                <span>›</span>

                <a href="{{ route('dashboard.data-pengaduan') }}">
                    Data Pengaduan
                </a>

                <span>›</span>
                <span>Detail Pengaduan</span>
            </div>

            <h1>Detail Pengaduan</h1>

            <p>
                Informasi lengkap pengaduan, kronologi,
                bukti, serta catatan hasil penanganan.
            </p>
        </div>

        <a
            href="{{ route('dashboard.data-pengaduan') }}"
            class="ccd-back"
        >
            ← Kembali ke Daftar
        </a>
    </div>

    {{-- ==========================================
         NOTIFIKASI
         ========================================== --}}

    @if (is_array($toast) || session('success') || session('error') || $errors->any())
        <div
            class="ccd-toast-container"
            id="ccdToastContainer"
        >
            {{-- Satu toast untuk seluruh pesan gagal/validasi. --}}
            @if (session('error') || $errors->any())
                <div
                    class="ccd-toast ccd-toast-error"
                    data-ccd-toast
                    data-duration="6000"
                    role="alert"
                >
                    <span class="ccd-toast-icon" aria-hidden="true">!</span>

                    <div class="ccd-toast-content">
                        @if ($errors->any())
                            <strong>Pembaruan belum berhasil.</strong>
                        @endif

                        @if (session('error'))
                            <p>{{ session('error') }}</p>
                        @endif

                        @if ($errors->any())
                            <ul>
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        @endif
                    </div>

                    <button
                        type="button"
                        class="ccd-toast-close"
                        data-ccd-toast-close
                        aria-label="Tutup notifikasi"
                    >×</button>
                </div>
            @endif

            {{-- Pesan terstruktur untuk catatan dan rekomendasi. --}}
            @if (is_array($toast))
                @php
                    $jenisToast = match ($toast['type'] ?? 'success') {
                        'info' => 'info',
                        'error', 'danger' => 'error',
                        default => 'success',
                    };
                @endphp

                <div
                    class="ccd-toast ccd-toast-{{ $jenisToast }}"
                    data-ccd-toast
                    data-duration="3000"
                    role="{{ $jenisToast === 'error' ? 'alert' : 'status' }}"
                >
                    <span class="ccd-toast-icon" aria-hidden="true">
                        {{ match ($jenisToast) {
                            'info' => 'ⓘ',
                            'error' => '!',
                            default => '✓',
                        } }}
                    </span>

                    <div class="ccd-toast-content">
                        <strong>{{ $toast['title'] ?? 'Informasi' }}</strong>
                        <p>{{ $toast['message'] ?? '' }}</p>
                    </div>

                    <button
                        type="button"
                        class="ccd-toast-close"
                        data-ccd-toast-close
                        aria-label="Tutup notifikasi"
                    >×</button>
                </div>

            {{-- Pesan sukses pembaruan status dari controller. --}}
            @elseif (session('success'))
                <div
                    class="ccd-toast ccd-toast-success"
                    data-ccd-toast
                    data-duration="3000"
                    role="status"
                >
                    <span class="ccd-toast-icon" aria-hidden="true">✓</span>

                    <div class="ccd-toast-content">
                        <p>{{ session('success') }}</p>
                    </div>

                    <button
                        type="button"
                        class="ccd-toast-close"
                        data-ccd-toast-close
                        aria-label="Tutup notifikasi"
                    >×</button>
                </div>
            @endif
        </div>
    @endif

    {{-- ==========================================
         HALAMAN 1
         INFORMASI DAN RIWAYAT PENGADUAN
         ========================================== --}}

    <section
        class="ccd-pagination-page {{ $halamanAktifAwal === 1 ? 'is-active' : '' }}"
        data-ccd-page="1"
        @if ($halamanAktifAwal !== 1) hidden @endif
    >

        <div class="ccd-grid ccd-grid-page-one">

            {{-- KOLOM KIRI --}}

            <div class="ccd-column ccd-column-left">

                {{-- NOMOR LAPORAN --}}

                <section class="ccd-card ccd-summary">
                    <div class="ccd-summary-top">
                        <div class="ccd-summary-number">
                            <span class="ccd-small-label">
                                Nomor Laporan
                            </span>

                            <strong>
                                {{ $pengaduan->nomor_laporan }}
                            </strong>
                        </div>

                        <span class="ccd-pill">
                            {{ $statusSekarang }}
                        </span>
                    </div>

                    <div class="ccd-summary-meta">
                        <div>
                            <span class="ccd-small-label">
                                Tanggal Laporan
                            </span>
                            <strong>{{ $tanggalLaporan }}</strong>
                        </div>

                        <div>
                            <span class="ccd-small-label">
                                Kategori
                            </span>
                            <strong>{{ $kategoriLaporan }}</strong>
                        </div>

                        <div>
                            <span class="ccd-small-label">
                                Sifat Laporan
                            </span>
                            <strong>Rahasia</strong>
                        </div>
                    </div>
                </section>

                {{-- IDENTITAS PELAPOR --}}

                <section class="ccd-card">
                    <div class="ccd-card-header">
                        <h2>
                            <span class="ccd-icon" aria-hidden="true">
                                ♙
                            </span>
                            Identitas Pelapor
                        </h2>

                        <span class="ccd-pill">Data Rahasia</span>
                    </div>

                    @php
                        $identitasPelapor = [
                            'Nama Pelapor' =>
                                $pengaduan->nama_pelapor ?: '-',
                            'Identitas Pelapor' =>
                                $pengaduan->identitas_pelapor ?: '-',
                            'Status di Kampus' =>
                                $formatNilai($pengaduan->status_pelapor),
                            'Jenis Kelamin' =>
                                $formatNilai($pengaduan->jenis_kelamin_pelapor),
                            'Email' =>
                                $pengaduan->email_pelapor ?: '-',
                            'Nomor Telepon' =>
                                $pengaduan->telepon_pelapor ?: '-',
                            'Hubungan dengan Korban' =>
                                $formatNilai($pengaduan->hubungan_dengan_korban),
                            'Bersedia Dihubungi' =>
                                $formatKesediaan($pengaduan->bersedia_dihubungi),
                            'Kebutuhan Pendampingan Psikologis' =>
                                $pengaduan->hubungan_dengan_korban !== 'korban'
                                    ? 'Tidak Berlaku'
                                    : match ($pengaduan->membutuhkan_pendampingan) {
                                        true => 'Membutuhkan Pendampingan',
                                        false => 'Tidak Membutuhkan Pendampingan',
                                        default => 'Belum Menentukan Pilihan',
                                    },
                        ];
                    @endphp

                    <div class="ccd-info-grid">
                        @foreach ($identitasPelapor as $label => $nilai)
                            <div class="ccd-info-item">
                                <span>{{ $label }}</span>
                                <strong>{{ $nilai }}</strong>
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- IDENTITAS TERLAPOR --}}

                <section class="ccd-card">
                    <div class="ccd-card-header">
                        <h2>
                            <span class="ccd-icon" aria-hidden="true">
                                ♧
                            </span>
                            Identitas Terlapor
                        </h2>

                        <span class="ccd-pill">Data Rahasia</span>
                    </div>

                    @if (
                        blank($pengaduan->nama_terlapor)
                        && blank($pengaduan->status_terlapor)
                        && blank($pengaduan->jenis_kelamin_terlapor)
                        && blank($pengaduan->telepon_terlapor)
                    )
                        <div class="ccd-empty">
                            Identitas terlapor tidak dicantumkan
                            pada laporan ini.

                            @if (
                                $pengaduan->jenis_kekerasan ===
                                'permasalahan_kesehatan_mental'
                            )
                                <p>
                                    Pada laporan kesehatan mental,
                                    identitas terlapor bersifat opsional.
                                </p>
                            @endif
                        </div>
                    @else
                        @php
                            $identitasTerlapor = [
                                'Nama Terlapor' =>
                                    $pengaduan->nama_terlapor ?: '-',
                                'Status Terlapor' =>
                                    $statusCivitasTerlapor,
                                'Jenis Kelamin' =>
                                    $formatNilai(
                                        $pengaduan->jenis_kelamin_terlapor
                                    ),
                                'Nomor Telepon' =>
                                    $pengaduan->telepon_terlapor ?: '-',
                            ];
                        @endphp

                        <div class="ccd-info-grid">
                            @foreach ($identitasTerlapor as $label => $nilai)
                                <div class="ccd-info-item">
                                    <span>{{ $label }}</span>
                                    <strong>{{ $nilai }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                {{-- KRONOLOGI KEJADIAN --}}

                <section class="ccd-card">
                    <div class="ccd-card-header">
                        <h2>
                            <span class="ccd-icon" aria-hidden="true">
                                ▤
                            </span>
                            Kronologi Kejadian
                        </h2>
                    </div>

                    <div class="ccd-chronology">{{ trim(
                        $pengaduan->uraian_kejadian
                        ?: 'Belum ada kronologi yang dicantumkan.'
                    ) }}</div>

                    <div class="ccd-location">
                        <span>Tempat Pelaporan:</span>
                        <strong>
                            {{ $pengaduan->tempat_pelaporan ?: '-' }}
                        </strong>
                    </div>
                </section>

                {{-- BUKTI PENGADUAN --}}

                <section class="ccd-card">
                    <div class="ccd-card-header">
                        <h2>
                            <span class="ccd-icon" aria-hidden="true">
                                ♧
                            </span>
                            Bukti Pengaduan
                        </h2>

                        <span class="ccd-pill">
                            {{ $jumlahBukti }} berkas
                        </span>
                    </div>

                    @if ($pengaduan->bukti->isEmpty())
                        <div class="ccd-empty">
                            Tidak ada berkas bukti yang
                            dilampirkan pada laporan ini.
                        </div>
                    @else
                        @foreach ($pengaduan->bukti as $bukti)
                            <div class="ccd-evidence">
                                <span class="ccd-icon">▤</span>

                                <div class="ccd-file-info">
                                    <strong>
                                        {{ $bukti->nama_asli
                                            ?: 'Bukti Pengaduan' }}
                                    </strong>

                                    <small>
                                        {{ $bukti->tipe_file
                                            ?: 'Berkas pendukung' }}

                                        @if ($bukti->ukuran_file !== null)
                                            · {{ $formatUkuranFile(
                                                $bukti->ukuran_file
                                            ) }}
                                        @endif
                                    </small>
                                </div>

                                <a
                                    href="{{ route(
                                        'dashboard.data-pengaduan.bukti.download',
                                        [
                                            'pengaduan' => $pengaduan->id,
                                            'bukti' => $bukti->id,
                                        ]
                                    ) }}"
                                    class="ccd-file-button"
                                >
                                    ↓ Unduh
                                </a>
                            </div>
                        @endforeach

                        <p class="ccd-evidence-note">
                            Bukti pengaduan merupakan dokumen rahasia
                            yang hanya boleh diakses oleh petugas
                            yang berwenang.
                        </p>
                    @endif
                </section>

            </div>

            {{-- KOLOM TENGAH: KELOLA PENANGANAN --}}

            <div class="ccd-column ccd-column-middle">
                <section class="ccd-card ccd-management">
                    <div class="ccd-card-header">
                        <h2>
                            <span class="ccd-icon" aria-hidden="true">
                                ⚙
                            </span>
                            Kelola Penanganan
                        </h2>
                    </div>

                    <form
                        method="POST"
                        action="{{ route(
                            'dashboard.data-pengaduan.update-status',
                            $pengaduan->id
                        ) }}"
                        data-ccd-form
                    >
                        @csrf
                        @method('PATCH')

                        <div class="ccd-form-group">
                            <label for="status_laporan">
                                Perbarui Status Laporan
                                <span class="ccd-required">*</span>
                            </label>

                            @if ($sudahSelesai)
                                <div class="ccd-empty">
                                    ✓ Laporan sudah selesai ditangani.
                                    Status tidak dapat diubah lagi.
                                </div>

                            @elseif ($statusBerikutnya)
                                <select
                                    name="status_laporan"
                                    id="status_laporan"
                                    class="ccd-control"
                                    required
                                >
                                    @foreach ($tahapan as $kode => $data)
                                        <option
                                            value="{{ $kode }}"
                                            @selected(
                                                old(
                                                    'status_laporan',
                                                    $statusBerikutnya
                                                ) === $kode
                                            )
                                            @disabled($kode !== $statusBerikutnya)
                                        >
                                            {{ $data['urutan'] + 1 }}.
                                            {{ $data['judul'] }}

                                            @if ($kode === $statusBerikutnya)
                                                (Tahap Berikutnya)
                                            @endif
                                        </option>
                                    @endforeach
                                </select>

                                <p class="ccd-help">
                                    Status hanya dapat diperbarui
                                    ke tahapan berikutnya agar riwayat
                                    Tracking tetap konsisten.
                                </p>
                            @else
                                <div class="ccd-empty">
                                    Status laporan belum dapat diperbarui
                                    karena tahapan saat ini tidak dikenali.
                                </div>
                            @endif
                        </div>

                        <div class="ccd-stage-box">
                            <strong>Tahapan Status Penanganan</strong>

                            <ol class="ccd-stage-list">
                                @foreach ($tahapan as $kode => $data)
                                    <li
                                        class="{{ $urutanAktif !== null
                                            && $data['urutan'] < $urutanAktif
                                            ? 'stage-complete' : '' }}
                                            {{ $kode === $statusAktif
                                            ? 'stage-active' : '' }}"
                                    >
                                        {{ $data['judul'] }}

                                        @if ($kode === $statusAktif)
                                            <span>(Saat Ini)</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ol>
                        </div>

                        <div class="ccd-form-group">
                            <label for="deskripsi">
                                Catatan Penanganan
                                <span class="ccd-required">*</span>
                            </label>

                            <textarea
                                name="deskripsi"
                                id="deskripsi"
                                class="ccd-control"
                                rows="5"
                                maxlength="2000"
                                placeholder="Tuliskan hasil pemeriksaan, koordinasi, atau perkembangan penanganan..."
                                @disabled($sudahSelesai || !$statusBerikutnya)
                                @if (!$sudahSelesai && $statusBerikutnya)
                                    required
                                @endif
                            >{{ old('deskripsi') }}</textarea>

                            <p class="ccd-help">
                                Maksimal 2000 karakter.
                                Catatan perkembangan akan tersimpan
                                pada riwayat Tracking.
                                Jangan mencantumkan informasi
                                sensitif yang tidak diperlukan.
                            </p>
                        </div>

                        <button
                            type="submit"
                            class="ccd-button-primary ccd-button-block"
                            @disabled($sudahSelesai || !$statusBerikutnya)
                        >
                            ▣ Simpan Perubahan
                        </button>
                    </form>
                </section>
            </div>

            {{-- KOLOM KANAN: RIWAYAT PENANGANAN --}}

            <div class="ccd-column ccd-column-history">
                <section class="ccd-card">
                    <div class="ccd-card-header">
                        <h2>
                            <span class="ccd-icon" aria-hidden="true">
                                ◷
                            </span>
                            Riwayat Penanganan
                        </h2>

                        <span class="ccd-pill">
                            {{ $riwayatPenanganan->count() }} aktivitas
                        </span>
                    </div>

                    @if ($riwayatPenanganan->isEmpty())
                        <div class="ccd-empty">
                            Belum ada riwayat penanganan.
                        </div>
                    @else
                        <div class="ccd-timeline">
                            @foreach ($riwayatPenanganan as $riwayat)
                                <div class="ccd-timeline-item">
                                    <span
                                        class="ccd-timeline-dot"
                                        aria-hidden="true"
                                    ></span>

                                    <strong>
                                        {{ trim(
                                            (string) (
                                                $riwayat->judul_status
                                                ?? 'Aktivitas Penanganan'
                                            )
                                        ) }}
                                    </strong>

                                    <span class="ccd-timeline-date">
                                        {{ $formatTanggalCatatan(
                                            $riwayat->waktu_status
                                            ?? $riwayat->created_at
                                        ) ?? '-' }}
                                    </span>

                                    @if (filled($riwayat->deskripsi))
                                        <p>{{ trim(
                                            (string) $riwayat->deskripsi
                                        ) }}</p>
                                    @endif

                                    <small>
                                        Diproses oleh:
                                        {{ $riwayat->petugas?->name
                                            ?? 'Sistem CampusCare' }}
                                    </small>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

        </div>

        {{-- PAGINATION HALAMAN 1 --}}

        <nav
            class="ccd-pagination"
            data-ccd-pagination
            aria-label="Navigasi halaman detail"
        >
            <button
                type="button"
                class="ccd-page-button ccd-page-arrow"
                data-ccd-prev
                aria-label="Halaman sebelumnya"
                disabled
            >‹</button>

            <button
                type="button"
                class="ccd-page-button is-current"
                data-ccd-go="1"
                aria-current="page"
            >1</button>

            <button
                type="button"
                class="ccd-page-button"
                data-ccd-go="2"
            >2</button>

            <button
                type="button"
                class="ccd-page-button ccd-page-arrow"
                data-ccd-next
                aria-label="Halaman berikutnya"
            >›</button>

            <span class="ccd-page-caption" data-ccd-caption>
                Halaman 1 dari 2
            </span>
        </nav>

    </section>

    {{-- ==========================================
         HALAMAN 2
         DOKUMENTASI HASIL PENANGANAN
         ========================================== --}}

    <section
        class="ccd-pagination-page {{ $halamanAktifAwal === 2 ? 'is-active' : '' }}"
        data-ccd-page="2"
        @if ($halamanAktifAwal !== 2) hidden @endif
    >

        <div class="ccd-page-two-layout">

            {{-- ======================================
                 PANEL WHATSAPP HORIZONTAL
                 ====================================== --}}

            <section
                class="ccd-coordination-banner ccd-coordination-card"
                aria-labelledby="ccdCoordinationTitle"
            >
                <div class="ccd-coordination-main">
                    <span
                        class="ccd-coordination-logo"
                        aria-hidden="true"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="currentColor"
                            xmlns="http://www.w3.org/2000/svg"
                        >
                            <path d="M20.52 3.48A11.87 11.87 0 0 0 12.05 0C5.45 0 .08 5.37.08 11.97c0 2.1.55 4.16 1.59 5.98L0 24l6.21-1.63a11.93 11.93 0 0 0 5.84 1.49h.01c6.6 0 11.97-5.37 11.97-11.97 0-3.2-1.25-6.2-3.51-8.41ZM12.05 21.84a9.88 9.88 0 0 1-5.04-1.38l-.36-.21-3.69.97.98-3.6-.23-.37a9.92 9.92 0 1 1 8.34 4.59Zm5.44-7.43c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.66.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.08-.3-.15-1.26-.47-2.4-1.48-.89-.79-1.49-1.76-1.66-2.06-.18-.3-.02-.46.13-.61.14-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.38-.02-.53-.08-.15-.67-1.61-.92-2.2-.24-.58-.48-.5-.66-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.49s1.07 2.89 1.22 3.09c.15.2 2.11 3.22 5.12 4.51.72.31 1.29.5 1.73.63.73.23 1.4.2 1.93.12.59-.09 1.76-.72 2.01-1.42.25-.7.25-1.3.17-1.42-.07-.13-.27-.2-.57-.35Z"/>
                        </svg>
                    </span>

                    <div class="ccd-coordination-text">
                        <h2 id="ccdCoordinationTitle">
                            Koordinasi Wawancara
                        </h2>

                        <p>
                            Hubungi pelapor untuk mengatur jadwal
                            wawancara awal secara cepat dan rapi.
                        </p>
                    </div>
                </div>

                <div class="ccd-coordination-action">
                    @if ($bisaWhatsApp)
                        <a
                            href="{{ $urlWhatsApp }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="ccd-whatsapp-button"
                        >
                            <svg
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M21 11.5a9 9 0 0 1-13.4 7.9L3 21l1.6-4.6A9 9 0 1 1 21 11.5Z"/>
                                <path d="M8.5 7.5c-.5 0-1 .5-1 1.2 0 3 3.8 6.8 6.8 6.8.8 0 1.2-.5 1.2-1l-2-1.4-1 1c-1.4-.7-2.9-2.2-3.6-3.6l1-1-1.4-2Z"/>
                            </svg>

                            <span>Hubungi via WhatsApp</span>
                            <span aria-hidden="true">→</span>
                        </a>
                    @else
                        <span
                            class="ccd-whatsapp-button is-disabled"
                            aria-disabled="true"
                        >
                            WhatsApp Tidak Tersedia
                        </span>

                        <small class="ccd-whatsapp-help">
                            Nomor pelapor tidak valid atau pelapor
                            tidak menyetujui untuk dihubungi.
                        </small>
                    @endif
                </div>
            </section>

            {{-- ======================================
                 NAVIGASI TAHAPAN DAN PANEL PENANGANAN
                 ====================================== --}}

            <div class="ccd-page-two-grid ccd-stage-workspace"
                data-handling-workspace data-initial-stage="{{ $panelPenangananAktif }}">
                <nav class="ccd-handling-navigation" aria-label="Tahapan penanganan">
                    <h2 class="ccd-handling-title">Tahapan Penanganan</h2>
                    <ol class="ccd-handling-steps">
                        @foreach ($panelPenanganan as $kodePanel => $panel)
                            <li class="ccd-handling-step">
                                <button type="button"
                                    class="ccd-handling-step-button {{ $panelPenangananAktif === $kodePanel ? 'is-active' : '' }}"
                                    data-handling-stage="{{ $kodePanel }}"
                                    aria-controls="ccdHandlingPanel-{{ $kodePanel }}"
                                    aria-expanded="{{ $panelPenangananAktif === $kodePanel ? 'true' : 'false' }}">
                                    <span class="ccd-handling-step-number">{{ $loop->iteration }}</span>
                                    <span class="ccd-handling-step-content">
                                        <strong>{{ $panel['judul'] }}</strong>
                                        <small>{{ $panel['tersimpan'] ? 'Tersimpan' : 'Belum Dicatat' }}</small>
                                    </span>
                                </button>
                            </li>
                        @endforeach
                    </ol>
                </nav>
                <div class="ccd-handling-panels">

                {{-- WAWANCARA AWAL DAN INVESTIGASI --}}

                @foreach ($daftarKartuCatatan as $catatan)
                    <section
                        class="ccd-card ccd-note-card ccd-handling-panel"
                        id="ccdHandlingPanel-{{ $catatan['jenis'] }}"
                        data-handling-panel="{{ $catatan['jenis'] }}"
                        @if ($panelPenangananAktif !== $catatan['jenis']) hidden @endif
                        data-note="{{ $catatan['jenis'] }}"
                        data-saved="{{ $catatan['tersimpan'] ? '1' : '0' }}"
                        data-editing="{{ $catatan['mode_edit'] ? '1' : '0' }}"
                        data-read-only="0"
                        data-has-validation-error="{{ $jenisCatatanLama === $catatan['jenis_form'] && $errors->any() ? '1' : '0' }}"
                    >
                        <div class="ccd-note-header">
                            <div class="ccd-note-heading">
                                <span
                                    class="ccd-icon"
                                    aria-hidden="true"
                                >
                                    {{ $catatan['ikon'] }}
                                </span>

                                <div class="ccd-note-heading-content">
                                    <h2>{{ $catatan['judul'] }}</h2>
                                    <p class="ccd-handling-stage-caption">Tahap {{ $loop->iteration }} dari 3</p>

                                    <div class="ccd-note-status">
                                        @if ($catatan['tersimpan'])
                                            <span class="ccd-pill ccd-pill-success">
                                                ✓ Tersimpan
                                            </span>
                                        @else
                                            <span class="ccd-pill">
                                                Belum Dicatat
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="ccd-note-actions">
                                <button
                                    type="button"
                                    class="ccd-button-outline"
                                    data-edit="{{ $catatan['jenis'] }}"
                                    aria-controls="{{ $catatan['id_textarea'] }}"
                                    @disabled($catatan['mode_edit'])
                                >
                                    ✎ Edit
                                </button>

                                @if ($bolehUnduhPdf)
                                    <button
                                        type="button"
                                        class="ccd-button-primary ccd-button-pdf"
                                        data-pdf="{{ $catatan['jenis'] }}"
                                        @disabled(!$catatan['tersimpan'])
                                    >
                                        ↓ Unduh PDF
                                    </button>
                                @endif
                            </div>
                        </div>

                        <form
                            method="POST"
                            action="{{ route(
                                'dashboard.data-pengaduan.catatan.store',
                                $pengaduan->id
                            ) }}"
                            class="ccd-note-form"
                            data-ccd-form
                            data-note-form="{{ $catatan['jenis'] }}"
                        >
                            @csrf

                            <input
                                type="hidden"
                                name="jenis_catatan"
                                value="{{ $catatan['jenis_form'] }}"
                            >

                            <div class="ccd-form-group ccd-note-field">
                                <label
                                    for="{{ $catatan['id_textarea'] }}"
                                    class="ccd-input-label"
                                >
                                    {{ $catatan['label'] }}
                                </label>

                                <textarea
                                    name="isi_catatan"
                                    id="{{ $catatan['id_textarea'] }}"
                                    class="ccd-control ccd-note-textarea"
                                    rows="5"
                                    maxlength="20000"
                                    placeholder="{{ $catatan['placeholder'] }}"
                                    data-note-input
                                    data-saved-value="{{ $catatan['isi_tersimpan'] ?? '' }}"
                                    required
                                    @if (!$catatan['mode_edit']) readonly @endif
                                >{{ $catatan['isi'] }}</textarea>

                                @if (
                                    $jenisCatatanLama === $catatan['jenis_form']
                                    && $errors->has('isi_catatan')
                                )
                                    <span class="ccd-field-error">
                                        {{ $errors->first('isi_catatan') }}
                                    </span>
                                @endif
                            </div>

                            @if ($catatan['jenis'] === 'investigasi')
                                <div class="ccd-investigation-categories" data-investigation-categories
                                    data-baseline-codes="{{ json_encode($kodeKategoriBaseline, $jsonFlags) }}"
                                    data-baseline-other="{{ $lainnyaBaseline }}">
                                    <div class="ccd-category-original">
                                        <strong class="ccd-input-label">Kategori Pengaduan Awal</strong>
                                        <ul class="ccd-category-original-list">
                                            @forelse ($kategoriAwal as $kategori)
                                                <li>{{ $kategori->nama_kategori }}@if ($kategori->isLainnya() && filled($kategori->pivot->keterangan_lainnya)): {{ $kategori->pivot->keterangan_lainnya }}@endif</li>
                                            @empty
                                                <li>{{ $kategoriLaporan }}</li>
                                            @endforelse
                                        </ul>
                                        <p class="ccd-help">Kategori yang dipilih oleh pelapor.</p>
                                    </div>

                                    <fieldset class="ccd-category-fieldset" data-category-fieldset
                                        @disabled(!$catatan['mode_edit'])>
                                        <legend class="ccd-input-label">Kategori Hasil Investigasi <span class="ccd-required">*</span></legend>
                                        <p class="ccd-help" id="ccdCategoryHelp">Sesuaikan kategori berdasarkan hasil investigasi. Pilih minimal satu kategori. Anda dapat memilih lebih dari satu.</p>
                                        <div class="ccd-category-options" aria-describedby="ccdCategoryHelp">
                                            @foreach ($daftarKategoriPengaduan as $kategori)
                                                <label class="ccd-category-option">
                                                    <input type="checkbox" name="kategori_investigasi[]"
                                                        value="{{ $kategori->kode_kategori }}" data-category-checkbox
                                                        @checked(in_array($kategori->kode_kategori, $kodeKategoriForm, true))>
                                                    <span>{{ $kategori->nama_kategori }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                        @if ($kategoriInvestigasi->contains(fn ($kategori) => !$kategori->is_active))
                                            <p class="ccd-help">Kategori sebelumnya yang sudah nonaktif tidak dapat dipilih kembali. Sesuaikan dengan kategori aktif.</p>
                                        @endif
                                        <span class="ccd-field-error" data-category-error role="alert" hidden></span>
                                        @if ($ulangInvestigasi)
                                            @foreach (array_merge($errors->get('kategori_investigasi'), $errors->get('kategori_investigasi.*')) as $pesanKategori)
                                                @foreach ((array) $pesanKategori as $pesan)
                                                    <span class="ccd-field-error">{{ $pesan }}</span>
                                                @endforeach
                                            @endforeach
                                        @endif

                                        <div class="ccd-form-group ccd-category-extra" data-category-other-group
                                            @if (!in_array('lainnya', $kodeKategoriForm, true)) hidden @endif>
                                            <label for="ccdInvestigationOther" class="ccd-input-label">Jelaskan Kategori Pengaduan Lainnya <span class="ccd-required">*</span></label>
                                            <textarea id="ccdInvestigationOther" name="keterangan_lainnya_investigasi"
                                                class="ccd-control" rows="2" maxlength="1000" data-category-other
                                                placeholder="Contoh: Pelanggaran Kode Etik"
                                                @disabled(!in_array('lainnya', $kodeKategoriForm, true))
                                                @if (in_array('lainnya', $kodeKategoriForm, true)) required @endif>{{ $lainnyaForm }}</textarea>
                                            @error('keterangan_lainnya_investigasi')
                                                <span class="ccd-field-error">{{ $message }}</span>
                                            @enderror
                                        </div>

                                        <div class="ccd-form-group ccd-category-extra" data-category-reason-group
                                            @if (!$kategoriBerubah) hidden @endif>
                                            <label for="ccdCategoryReason" class="ccd-input-label">Alasan Perubahan Kategori <span class="ccd-required">*</span></label>
                                            <textarea id="ccdCategoryReason" name="alasan_perubahan_kategori"
                                                class="ccd-control" rows="3" maxlength="2000" data-category-reason
                                                placeholder="Jelaskan alasan perubahan kategori pengaduan."
                                                @disabled(!$kategoriBerubah)
                                                @if ($kategoriBerubah) required @endif>{{ $alasanKategoriForm }}</textarea>
                                            @error('alasan_perubahan_kategori')
                                                <span class="ccd-field-error">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </fieldset>
                                </div>
                            @endif

                            <div class="ccd-form-actions">
                                @if ($catatan['tersimpan'])
                                    <button
                                        type="button"
                                        class="ccd-button-outline ccd-cancel-edit"
                                        data-cancel-edit="{{ $catatan['jenis'] }}"
                                        @if (!$catatan['mode_edit']) hidden @endif
                                    >
                                        Batal
                                    </button>
                                @endif

                                <button
                                    type="submit"
                                    class="ccd-button-primary ccd-button-block ccd-note-save"
                                    data-note-save
                                    @disabled(!$catatan['mode_edit'])
                                >
                                    Simpan {{ $catatan['judul'] }}
                                </button>
                            </div>
                        </form>

                        <div class="ccd-note-meta">
                            @if ($catatan['tersimpan'])
                                @if ($catatan['tanggal_diperbarui'])
                                    <span class="ccd-meta-time">
                                        <span aria-hidden="true">◷</span>
                                        <strong>Terakhir diperbarui:</strong>
                                        {{ $catatan['tanggal_diperbarui'] }}
                                    </span>
                                @elseif ($catatan['tanggal_dicatat'])
                                    <span class="ccd-meta-time">
                                        <span aria-hidden="true">◷</span>
                                        <strong>Dicatat pada:</strong>
                                        {{ $catatan['tanggal_dicatat'] }}
                                    </span>
                                @else
                                    <span>Catatan tersimpan dalam sistem.</span>
                                @endif

                                @if (filled($catatan['petugas']))
                                    <span class="ccd-meta-divider"></span>
                                    <span>Oleh: {{ $catatan['petugas'] }}</span>
                                @endif
                            @else
                                <span>Catatan internal Divisi Penanganan</span>
                            @endif
                        </div>
                    </section>
                @endforeach

                {{-- ==================================
                     REKOMENDASI AKHIR
                     ================================== --}}

                <section
                    class="ccd-card ccd-note-card ccd-recommendation-card ccd-handling-panel"
                    id="ccdHandlingPanel-rekomendasi"
                    data-handling-panel="rekomendasi"
                    @if ($panelPenangananAktif !== 'rekomendasi') hidden @endif
                    data-note="rekomendasi"
                    data-saved="{{ $rekomendasiTersimpan ? '1' : '0' }}"
                    data-editing="{{ $editRekomendasi ? '1' : '0' }}"
                    data-read-only="0"
                >
                    <div class="ccd-note-header">
                        <div class="ccd-note-heading">
                            <span class="ccd-icon" aria-hidden="true">
                                ⚑
                            </span>

                            <div class="ccd-note-heading-content">
                                <h2>Rekomendasi Akhir</h2>
                                <p class="ccd-handling-stage-caption">Tahap 3 dari 3</p>

                                <div class="ccd-note-status">
                                    @if ($rekomendasiTersimpan)
                                        <span class="ccd-pill ccd-pill-success">
                                            ✓ Tersimpan
                                        </span>
                                    @else
                                        <span class="ccd-pill">
                                            Belum Dicatat
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="ccd-note-actions">
                            <button
                                type="button"
                                class="ccd-button-outline"
                                data-edit="rekomendasi"
                                aria-controls="rekomendasi_akhir"
                                @disabled($editRekomendasi)
                            >
                                ✎ Edit
                            </button>

                            @if ($bolehUnduhPdf)
                                <button
                                    type="button"
                                    class="ccd-button-primary ccd-button-pdf"
                                    data-pdf="rekomendasi"
                                    @disabled(!$rekomendasiTersimpan)
                                >
                                    ↓ Unduh PDF
                                </button>
                            @endif
                        </div>
                    </div>

                    <p class="ccd-card-description">
                        Berikan rekomendasi akhir atau saran
                        tindak lanjut setelah investigasi selesai.
                    </p>

                    <form
                        method="POST"
                        action="{{ route(
                            'dashboard.data-pengaduan.rekomendasi.store',
                            $pengaduan->id
                        ) }}"
                        enctype="multipart/form-data"
                        class="ccd-note-form ccd-recommendation-form"
                        id="ccdRecommendationForm"
                        data-ccd-form
                        data-note-form="rekomendasi"
                    >
                        @csrf

                        <div class="ccd-recommendation-fields">

                            {{-- STATUS CIVITAS --}}

                            <div class="ccd-recommendation-field">
                                <label
                                    for="ccdStatusCivitas"
                                    class="ccd-input-label"
                                >
                                    Status Civitas Terlapor
                                </label>

                                <div class="ccd-field-content">
                                    <input
                                        type="text"
                                        class="ccd-control ccd-readonly-field"
                                        id="ccdStatusCivitas"
                                        value="{{ $statusCivitasTerlapor }}"
                                        readonly
                                    >

                                    @if (!$mendukungSanksi)
                                        <small class="ccd-help">
                                            Status civitas belum tersedia
                                            atau tidak mendukung
                                            pemilihan sanksi.
                                        </small>
                                    @endif
                                </div>
                            </div>

                            {{-- HASIL PENANGANAN --}}

                            <div class="ccd-recommendation-field">
                                <label
                                    for="hasil_penanganan"
                                    class="ccd-input-label"
                                >
                                    Hasil Penanganan
                                    <span class="ccd-required">*</span>
                                </label>

                                <div class="ccd-field-content">
                                    <select
                                        name="hasil_penanganan"
                                        id="hasil_penanganan"
                                        class="ccd-control"
                                        data-recommendation-input
                                        data-enabled="1"
                                        required
                                        @disabled(!$editRekomendasi)
                                    >
                                        <option value="">
                                            Pilih hasil penanganan
                                        </option>

                                        @foreach (
                                            $daftarHasilPenanganan as $kode => $label
                                        )
                                            <option
                                                value="{{ $kode }}"
                                                @selected(
                                                    $hasilPenangananAktif === $kode
                                                )
                                                @disabled(
                                                    $kode === 'sanksi'
                                                    && !$mendukungSanksi
                                                )
                                            >
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('hasil_penanganan')
                                        <span class="ccd-field-error">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            {{-- TINGKAT SANKSI --}}

                            <div
                                class="ccd-recommendation-field"
                                data-sanction-field
                                @if (!$tampilkanSanksi) hidden @endif
                            >
                                <label
                                    for="tingkat_sanksi"
                                    class="ccd-input-label"
                                >
                                    Tingkat Sanksi
                                    <span class="ccd-required">*</span>
                                </label>

                                <div class="ccd-field-content">
                                    <select
                                        name="tingkat_sanksi"
                                        id="tingkat_sanksi"
                                        class="ccd-control"
                                        data-recommendation-input
                                        @disabled(
                                            !$editRekomendasi
                                            || !$tampilkanSanksi
                                            || !$mendukungSanksi
                                        )
                                        @if ($tampilkanSanksi) required @endif
                                    >
                                        <option value="">
                                            Pilih tingkat sanksi
                                        </option>

                                        @foreach (
                                            $daftarTingkatSanksi as $kode => $label
                                        )
                                            <option
                                                value="{{ $kode }}"
                                                @selected(
                                                    $tingkatSanksiAktif === $kode
                                                )
                                                @disabled(
                                                    empty($daftarSanksi[$kode])
                                                )
                                            >
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('tingkat_sanksi')
                                        <span class="ccd-field-error">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            {{-- BENTUK SANKSI --}}

                            <div
                                class="ccd-recommendation-field"
                                data-sanction-field
                                @if (!$tampilkanSanksi) hidden @endif
                            >
                                <label
                                    for="bentuk_sanksi"
                                    class="ccd-input-label"
                                >
                                    Bentuk Sanksi
                                    <span class="ccd-required">*</span>
                                </label>

                                <div class="ccd-field-content">
                                    <select
                                        name="bentuk_sanksi"
                                        id="bentuk_sanksi"
                                        class="ccd-control"
                                        data-recommendation-input
                                        @disabled(
                                            !$editRekomendasi
                                            || !$tampilkanSanksi
                                            || empty($daftarBentukSanksi)
                                        )
                                        @if ($tampilkanSanksi) required @endif
                                    >
                                        <option value="">
                                            Pilih bentuk sanksi
                                        </option>

                                        @foreach (
                                            $daftarBentukSanksi as $kode => $label
                                        )
                                            <option
                                                value="{{ $kode }}"
                                                @selected(
                                                    $bentukSanksiAktif === $kode
                                                )
                                            >
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>

                                    <small
                                        class="ccd-help"
                                        id="ccdSanctionHelp"
                                        aria-live="polite"
                                        hidden
                                    ></small>

                                    @error('bentuk_sanksi')
                                        <span class="ccd-field-error">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            {{-- ISI REKOMENDASI --}}

                            <div
                                class="ccd-recommendation-field ccd-recommendation-text-field"
                            >
                                <label
                                    for="rekomendasi_akhir"
                                    class="ccd-input-label"
                                >
                                    Isi Rekomendasi Akhir
                                    <span class="ccd-required">*</span>
                                </label>

                                <div class="ccd-field-content">
                                    <textarea
                                        name="rekomendasi_akhir"
                                        id="rekomendasi_akhir"
                                        class="ccd-control ccd-note-textarea"
                                        rows="4"
                                        maxlength="20000"
                                        placeholder="Tuliskan rekomendasi penyelesaian, bentuk penanganan, atau rujukan ke unit terkait..."
                                        data-note-input
                                        data-recommendation-input
                                        required
                                        @if (!$editRekomendasi) readonly @endif
                                    >{{ $isiFormRekomendasi }}</textarea>

                                    @error('rekomendasi_akhir')
                                        <span class="ccd-field-error">
                                            {{ $message }}
                                        </span>
                                    @enderror
                                </div>
                            </div>

                            {{-- DOKUMEN PENDUKUNG --}}
                            <div class="ccd-recommendation-field ccd-document-field"
                                data-recommendation-documents data-max-files="5"
                                data-max-file-size="10485760" data-max-total-size="52428800">
                                <div class="ccd-document-heading">
                                    <label for="dokumen_rekomendasi" class="ccd-input-label">
                                        Dokumen Pendukung <small class="ccd-optional-label">(Opsional)</small>
                                    </label>
                                    <small class="ccd-help" id="ccdDocumentCount" aria-live="polite">{{ $jumlahDokumenForm }}/5 dokumen</small>
                                </div>
                                <div class="ccd-field-content">
                                    <div id="ccdDocumentDeleteInputs">
                                        @foreach ($idHapusDokumen as $idDokumen)
                                            <input type="hidden" name="hapus_dokumen_rekomendasi[]" value="{{ $idDokumen }}">
                                        @endforeach
                                    </div>
                                    <div id="ccdExistingDocuments" class="ccd-document-list">
                                        @foreach ($daftarDokumenRekomendasi as $dokumen)
                                            <div class="ccd-document-existing" data-existing-document
                                                data-document-id="{{ $dokumen->id }}"
                                                data-document-name="{{ $dokumen->nama_file }}"
                                                data-document-size="{{ $dokumen->ukuran_file }}"
                                                data-document-hash="{{ $dokumen->file_hash }}"
                                                @if (in_array((int) $dokumen->id, $idHapusDokumen, true)) hidden @endif>
                                                <span class="ccd-document-icon" aria-hidden="true">▤</span>
                                                <div class="ccd-document-info">
                                                    <strong title="{{ $dokumen->nama_file }}">{{ $dokumen->nama_file }}</strong>
                                                    <small>{{ $formatUkuranFile($dokumen->ukuran_file) }}</small>
                                                </div>
                                                @if ($bolehUnduhDokumenRekomendasi)
                                                    <a href="{{ route('dashboard.data-pengaduan.rekomendasi.dokumen.individual.download', ['pengaduan' => $pengaduan->id, 'dokumen' => $dokumen->id]) }}"
                                                        class="ccd-document-download" title="Unduh dokumen"
                                                        aria-label="Unduh {{ $dokumen->nama_file }}">↓</a>
                                                @endif
                                                <button type="button" class="ccd-document-remove" data-remove-existing-document
                                                    title="Hapus dokumen" aria-label="Hapus {{ $dokumen->nama_file }}"
                                                    @if (!$editRekomendasi) hidden disabled @endif>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <path d="M3 6h18M8 6V3h8v3M5 6l1 15h12l1-15M10 10v7M14 10v7"/>
                                                    </svg>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                    <div id="ccdPendingDocuments" class="ccd-document-list" aria-live="polite"></div>
                                    <div class="ccd-upload-wrapper" id="ccdUploadWrapper" @if (!$editRekomendasi) hidden @endif>
                                        <label for="dokumen_rekomendasi" class="ccd-upload-zone" id="ccdUploadZone">
                                            <svg
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                aria-hidden="true"
                                            >
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/>
                                                <path d="M14 2v6h6M12 17v-6M9 14l3-3 3 3"/>
                                            </svg>

                                            <span>
                                                <strong>Tambah Dokumen Pendukung</strong>
                                                <small>PDF, DOCX, XLSX · Maksimal 10 MB/file</small>
                                            </span>
                                        </label>
                                        <input type="file" name="dokumen_rekomendasi[]" id="dokumen_rekomendasi"
                                            class="ccd-file-input" multiple
                                            accept=".pdf,.docx,.xlsx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                            aria-describedby="ccdDocumentLimits ccdDocumentError" data-recommendation-input
                                            @disabled(!$editRekomendasi)>
                                        <p class="ccd-help" id="ccdDocumentLimits">Maksimal 5 dokumen dengan total 50 MB.</p>
                                        <small class="ccd-help" id="ccdDocumentTotal" aria-live="polite">Total: {{ $formatUkuranFile($totalUkuranDokumenForm) }} / 50 MB</small>
                                    </div>
                                    <div class="ccd-document-removal" id="ccdDocumentRemoval" aria-live="polite" @if (empty($idHapusDokumen)) hidden @endif>
                                        <span>Dokumen yang dipilih akan dihapus setelah disimpan.</span>
                                        <button type="button" class="ccd-button-outline" data-undo-remove-documents>Urungkan</button>
                                    </div>
                                    <div class="ccd-document-empty" id="ccdDocumentEmpty" @if ($jumlahDokumenForm || $editRekomendasi) hidden @endif>
                                        Tidak ada dokumen pendukung.
                                    </div>
                                    <span class="ccd-field-error" id="ccdDocumentError" role="alert" hidden></span>
                                    @foreach (['dokumen_rekomendasi', 'dokumen_rekomendasi.*', 'hapus_dokumen_rekomendasi', 'hapus_dokumen_rekomendasi.*'] as $fieldDokumen)
                                        @foreach ($errors->get($fieldDokumen) as $pesanDokumen)
                                            @foreach ((array) $pesanDokumen as $pesan)
                                                <span class="ccd-field-error">{{ $pesan }}</span>
                                            @endforeach
                                        @endforeach
                                    @endforeach
                                    @if ($errorRekomendasi)
                                        <p class="ccd-help">Jika sebelumnya memilih file baru, pilih kembali file tersebut sebelum menyimpan.</p>
                                    @endif
                                </div>
                            </div>

                        </div>

                        {{-- TOMBOL SIMPAN REKOMENDASI --}}

                        <div class="ccd-form-actions">
                            @if ($rekomendasiTersimpan)
                                <button
                                    type="button"
                                    class="ccd-button-outline ccd-cancel-edit"
                                    data-cancel-edit="rekomendasi"
                                    @if (!$editRekomendasi) hidden @endif
                                >
                                    Batal
                                </button>
                            @endif

                            <button
                                type="submit"
                                class="ccd-button-primary ccd-button-block ccd-note-save"
                                data-note-save
                                @disabled(!$editRekomendasi)
                            >
                                Simpan Rekomendasi Akhir
                            </button>
                        </div>
                    </form>

                    {{-- METADATA REKOMENDASI --}}

                    <div class="ccd-note-meta">
                        @if ($rekomendasiTersimpan)
                            @if ($tanggalRekomendasiDiperbarui)
                                <span class="ccd-meta-time">
                                    <span aria-hidden="true">◷</span>
                                    <strong>Terakhir diperbarui:</strong>
                                    {{ $tanggalRekomendasiDiperbarui }}
                                </span>

                            @elseif ($tanggalRekomendasiDicatat)
                                <span class="ccd-meta-time">
                                    <span aria-hidden="true">◷</span>
                                    <strong>Dicatat pada:</strong>
                                    {{ $tanggalRekomendasiDicatat }}
                                </span>

                            @else
                                <span>
                                    Rekomendasi tersimpan dalam sistem.
                                </span>
                            @endif

                            @if (filled($petugasRekomendasi))
                                <span class="ccd-meta-divider"></span>
                                <span>
                                    Oleh: {{ $petugasRekomendasi }}
                                </span>
                            @endif
                        @else
                            <span>
                                Catatan internal Divisi Penanganan
                            </span>
                        @endif
                    </div>

                </section>

                </div>
            </div>
            {{-- AKHIR NAVIGASI DAN PANEL PENANGANAN --}}

        </div>
        {{-- AKHIR LAYOUT HALAMAN KEDUA --}}

        {{-- PAGINATION HALAMAN 2 --}}

        <nav
            class="ccd-pagination"
            data-ccd-pagination
            aria-label="Navigasi halaman detail"
        >
            <button
                type="button"
                class="ccd-page-button ccd-page-arrow"
                data-ccd-prev
                aria-label="Halaman sebelumnya"
            >‹</button>

            <button
                type="button"
                class="ccd-page-button"
                data-ccd-go="1"
            >1</button>

            <button
                type="button"
                class="ccd-page-button is-current"
                data-ccd-go="2"
                aria-current="page"
            >2</button>

            <button
                type="button"
                class="ccd-page-button ccd-page-arrow"
                data-ccd-next
                aria-label="Halaman berikutnya"
                disabled
            >›</button>

            <span class="ccd-page-caption" data-ccd-caption>
                Halaman 2 dari 2
            </span>
        </nav>

    </section>

    {{-- ==========================================
         DATA PDF UNTUK JAVASCRIPT
         ========================================== --}}

    @if ($bolehUnduhPdf)
        <div
            id="ccdPdfData"
            data-payload="{{ json_encode($dataPdf, $jsonFlags) }}"
            hidden
        ></div>
    @endif

    {{-- ==========================================
         DATA SANKSI DAN MODE EDIT
         ========================================== --}}

    <div
        id="ccdSanctionData"
        data-payload="{{ json_encode($daftarSanksi, $jsonFlags) }}"
        hidden
    ></div>

    <div
        id="ccdSavedRecommendation"
        data-payload="{{ json_encode([
            'hasil_penanganan' => $pengaduan->hasil_penanganan,
            'tingkat_sanksi' => $pengaduan->tingkat_sanksi,
            'bentuk_sanksi' => $pengaduan->bentuk_sanksi,
            'rekomendasi_akhir' => $rekomendasiAkhir,
            'dokumen_tersedia' => $dokumenRekomendasiTersedia,
            'ada_referensi_dokumen' => $adaReferensiDokumen,
            'dokumen_ids' => $daftarDokumenRekomendasi->pluck('id')->values()->all(),
        ], $jsonFlags) }}"
        hidden
    ></div>

    {{-- ==========================================
         JAVASCRIPT NONAKTIF
         ========================================== --}}

    <dialog id="ccdDocumentDeleteDialog" class="ccd-document-delete-dialog" aria-labelledby="ccdDocumentDeleteTitle" aria-describedby="ccdDocumentDeleteMessage">
        <h2 id="ccdDocumentDeleteTitle">Hapus Dokumen Pendukung?</h2>
        <p id="ccdDocumentDeleteMessage">Dokumen akan dihapus dari daftar setelah perubahan disimpan.</p>
        <p id="ccdDocumentDeleteName"></p>
        <div class="ccd-form-actions">
            <button type="button" class="ccd-button-outline" data-cancel-document-delete>Batal</button>
            <button type="button" class="ccd-button-primary" data-confirm-document-delete>Hapus Dokumen</button>
        </div>
    </dialog>

    <noscript>
        <div class="ccd-alert ccd-alert-error">
            Aktifkan JavaScript untuk menggunakan fitur
            navigasi halaman, unduh PDF, edit catatan,
            pemilihan sanksi, dan pengelolaan dokumen.
        </div>
    </noscript>

</div>

@endsection
