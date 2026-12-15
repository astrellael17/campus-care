@extends('dashboard.layout')

@section('title', 'Edit Anggota Tim Konseling')

@push('styles')
    @vite('resources/css/editKonsultasi.css')
@endpush

@section('content')

    @php
        // ==========================================
        // 1. IDENTITAS ANGGOTA TIM
        // ==========================================

        $namaAnggota = $anggota->nama_lengkap;

        $inisialAnggota = collect(preg_split('/\s+/', trim($namaAnggota)))
            ->filter()
            ->take(2)
            ->map(function ($kata) {
                return mb_strtoupper(mb_substr($kata, 0, 1));
            })
            ->implode('');

        $labelPeran = match ($anggota->peran) {
            'psikolog' => 'Psikolog',
            'pendamping' => 'Pendamping',
            default => ucfirst($anggota->peran),
        };

        $statusAnggota = (bool) $anggota->is_active;

        $tanggalTerdaftar = $anggota->created_at ? $anggota->created_at->translatedFormat('d F Y') : '-';

        // ==========================================
        // 2. DATA FORMULIR
        // ==========================================

        $nilaiNama = old('nama_lengkap', $anggota->nama_lengkap);

        $nilaiPeran = old('peran', $anggota->peran);

        $nilaiKualifikasi = old('kualifikasi', $anggota->kualifikasi);

        $nilaiSpesialisasi = old('spesialisasi', $anggota->spesialisasi);

        $nilaiEmail = old('email', $anggota->email);

        $nilaiTelepon = old('nomor_telepon', $anggota->nomor_telepon);

        $nilaiCatatan = old('catatan', $anggota->catatan);

        // ==========================================
        // 3. REFERENSI FOTO ANGGOTA
        // ==========================================

        $pathFotoAnggota = $anggota->foto_path ?? null;

        $urlFotoAnggota = $pathFotoAnggota
            ? \Illuminate\Support\Facades\Storage::disk('b2_photos')
                ->temporaryUrl($pathFotoAnggota, now()->addMinutes(30))
            : null;

        $hapusFotoLama = (string) old('hapus_foto', '0') === '1';

        $tampilkanFotoAwal = $urlFotoAnggota && !$hapusFotoLama;

        // ==========================================
        // 4. LABEL PRATINJAU
        // ==========================================

        $labelPeranPratinjau = match ($nilaiPeran) {
            'psikolog' => 'Psikolog',
            'pendamping' => 'Pendamping',
            default => ucfirst((string) $nilaiPeran),
        };
    @endphp


    {{-- ==========================================
     5. BREADCRUMB
     ========================================== --}}

    <nav class="mk-edit-breadcrumb" aria-label="Navigasi halaman">
        <a href="{{ route('dashboard.index') }}">
            Dashboard
        </a>

        <span aria-hidden="true">/</span>

        <a href="{{ route('dashboard.konsultasi.index', ['tab' => 'tim']) }}">
            Manajemen Konsultasi
        </a>

        <span aria-hidden="true">/</span>

        <span aria-current="page">
            Edit Anggota Tim
        </span>
    </nav>


    {{-- ==========================================
     6. HEADER HALAMAN EDIT
     REVISI STRUKTUR BANNER
     ========================================== --}}

    <section class="mk-edit-page-hero">

        <div class="mk-edit-page-hero-content">

            <div class="mk-edit-page-title-group">

                <div class="mk-edit-page-title-text">

                    <h1>
                        Edit Anggota Tim Pendamping
                    </h1>

                    <p>
                        Perbarui informasi anggota tim Pendamping
                        sesuai data yang telah dikonfirmasi.
                    </p>

                </div>

            </div>

            <a href="{{ route('dashboard.konsultasi.index', ['tab' => 'tim']) }}" class="mk-edit-back-link">
                <span aria-hidden="true">←</span>
                Kembali
            </a>

        </div>

    </section>


    {{-- ==========================================
     7. NOTIFIKASI VALIDASI
     DIPERTAHANKAN
     ========================================== --}}

    @if ($errors->any())

        <div class="mk-alert mk-alert-error" role="alert">

            <div>

                <strong>
                    Data belum dapat disimpan.
                </strong>

                <p>
                    Periksa kembali informasi berikut:
                </p>

                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>

            </div>

        </div>

    @endif


    {{-- ==========================================
     8. LAYOUT HALAMAN EDIT
     ========================================== --}}

    <div class="mk-edit-page-grid">


        {{-- ======================================
         KOLOM UTAMA - FORM EDIT
         ====================================== --}}

        <section class="mk-edit-main-card">

            <div class="mk-edit-card-heading">

                <div class="mk-edit-card-heading-title">

                    <span class="mk-edit-card-icon" aria-hidden="true">
                        ♙
                    </span>

                    <h2>
                        Informasi Anggota
                    </h2>

                </div>

                <p>
                    Kolom bertanda
                    <span class="mk-edit-required">*</span>
                    wajib diisi.
                </p>

            </div>


            {{-- ==================================
             FORM EDIT ANGGOTA
             ================================== --}}
            <form id="mkEditAnggotaForm" method="POST"
                action="{{ route('dashboard.konsultasi.tim.update', $anggota->id) }}" class="mk-edit-member-form"
                enctype="multipart/form-data">

                @csrf
                @method('PUT')

                {{-- PENANDA PENGHAPUSAN FOTO --}}

                <input type="hidden" id="mkHapusFoto" name="hapus_foto" value="{{ $hapusFotoLama ? '1' : '0' }}">


                <div class="mk-edit-form-body">

                    {{-- ==================================
                     LAYOUT FOTO DAN INPUT
                     ================================== --}}

                    <div class="mk-edit-member-layout">


                        {{-- ==============================
                         FOTO ANGGOTA - KIRI
                         ============================== --}}

                        <div class="mk-edit-photo-column">

                            <div class="mk-edit-photo-heading">
                                Foto Anggota
                            </div>

                            <div class="mk-edit-photo-container">

                                <div class="mk-edit-photo-preview" id="mkEditPhotoPreview"
                                    aria-label="Pratinjau foto anggota">

                                    <img id="mkEditPhotoImage" src="{{ $urlFotoAnggota ?: '' }}"
                                        alt="Foto {{ $namaAnggota }}" @if (!$tampilkanFotoAwal) hidden @endif>

                                    <span id="mkEditPhotoInitial" class="mk-edit-photo-initial"
                                        @if ($tampilkanFotoAwal) hidden @endif>
                                        {{ $inisialAnggota }}
                                    </span>

                                </div>

                            </div>


                            {{-- PILIH FOTO BARU --}}

                            <input type="file" id="mkFotoAnggota" name="foto"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png" class="mk-edit-photo-file-input"
                                aria-describedby="mkPhotoHelp">

                            <div class="mk-edit-photo-actions">

                                <button type="button" class="mk-edit-change-photo-button" id="mkUbahFotoButton">
                                    Ubah Foto
                                </button>

                                <button type="button" class="mk-edit-remove-photo-button" id="mkHapusFotoButton">
                                    Hapus Foto
                                </button>

                            </div>

                            <p id="mkPhotoHelp" class="mk-edit-photo-help">
                                Format JPG, JPEG, atau PNG.
                                Maksimal 5 MB.
                            </p>

                            <p id="mkPhotoFileName" class="mk-edit-photo-file-name" aria-live="polite"></p>

                            <p id="mkPhotoError" class="mk-edit-photo-error" role="alert" hidden></p>

                            @error('foto')
                                <small class="mk-edit-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                            @error('hapus_foto')
                                <small class="mk-edit-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>


                        {{-- ==============================
                         AREA INPUT - KANAN FOTO
                         ============================== --}}

                        <div class="mk-edit-fields-column">

                            <div class="mk-edit-form-grid">


                                {{-- NAMA LENGKAP --}}

                                <div class="mk-edit-form-field">

                                    <label for="mkNamaLengkap">
                                        Nama Lengkap

                                        <span class="mk-edit-required">
                                            *
                                        </span>
                                    </label>

                                    <input type="text" id="mkNamaLengkap" name="nama_lengkap"
                                        value="{{ $nilaiNama }}" maxlength="150" autocomplete="name" required>

                                    @error('nama_lengkap')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>


                                {{-- PERAN --}}

                                <div class="mk-edit-form-field">

                                    <label for="mkPeran">
                                        Peran

                                        <span class="mk-edit-required">
                                            *
                                        </span>
                                    </label>

                                    <select id="mkPeran" name="peran" required>

                                        <option value="psikolog" @selected($nilaiPeran === 'psikolog')>
                                            Psikolog
                                        </option>

                                        <option value="pendamping" @selected($nilaiPeran === 'pendamping')>
                                            Pendamping
                                        </option>

                                    </select>

                                    @error('peran')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>


                                {{-- KUALIFIKASI --}}

                                <div class="mk-edit-form-field">

                                    <label for="mkKualifikasi">
                                        Kualifikasi
                                    </label>

                                    <input type="text" id="mkKualifikasi" name="kualifikasi"
                                        value="{{ $nilaiKualifikasi }}" maxlength="150" placeholder="Contoh: S1 Psikologi">

                                    @error('kualifikasi')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>


                                {{-- BIDANG LAYANAN --}}

                                <div class="mk-edit-form-field">

                                    <label for="mkBidangLayanan">
                                        Bidang Layanan
                                    </label>

                                    <input type="text" id="mkBidangLayanan" name="spesialisasi"
                                        value="{{ $nilaiSpesialisasi }}" maxlength="150"
                                        placeholder="Contoh: Konseling Individu">

                                    @error('spesialisasi')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>


                                {{-- EMAIL --}}

                                <div class="mk-edit-form-field">

                                    <label for="mkEmail">
                                        Email
                                    </label>

                                    <input type="email" id="mkEmail" name="email" value="{{ $nilaiEmail }}"
                                        maxlength="150" autocomplete="email" placeholder="nama@email.com">

                                    @error('email')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>


                                {{-- NOMOR TELEPON --}}

                                <div class="mk-edit-form-field">

                                    <label for="mkNomorTelepon">
                                        Nomor Telepon
                                    </label>

                                    <input type="tel" id="mkNomorTelepon" name="nomor_telepon"
                                        value="{{ $nilaiTelepon }}" maxlength="25" autocomplete="tel"
                                        placeholder="08xxxxxxxxxx">

                                    @error('nomor_telepon')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>


                                {{-- CATATAN ADMINISTRATIF --}}

                                <div class="mk-edit-form-field mk-edit-form-full">

                                    <label for="mkCatatan">
                                        Catatan Administratif
                                    </label>

                                    <textarea id="mkCatatan" name="catatan" rows="4" maxlength="2000"
                                        placeholder="Catatan administratif anggota tim">{{ $nilaiCatatan }}</textarea>

                                    @error('catatan')
                                        <small class="mk-edit-field-error">
                                            {{ $message }}
                                        </small>
                                    @enderror

                                </div>

                            </div>


                            {{-- INFORMASI PENGEDITAN --}}

                            <div class="mk-edit-info-note">

                                <span aria-hidden="true">ⓘ</span>

                                <p>
                                    Pastikan perubahan data telah
                                    dikonfirmasi dengan anggota tim
                                    sebelum disimpan.
                                </p>

                            </div>

                        </div>

                    </div>

                </div>


                {{-- ==================================
                 TOMBOL AKSI FORM
                 ================================== --}}

                <div class="mk-edit-form-footer">

                    <a href="{{ route('dashboard.konsultasi.index', ['tab' => 'tim']) }}" class="mk-edit-cancel-button">
                        Batal
                    </a>

                    <button type="submit" class="mk-edit-save-button">
                        <span aria-hidden="true">▣</span>
                        Simpan Perubahan
                    </button>

                </div>

            </form>

        </section>


        {{-- ======================================
         KOLOM KANAN - PRATINJAU DATA
         ====================================== --}}

        <aside class="mk-edit-profile-column">


            {{-- ==================================
             PRATINJAU DATA ANGGOTA
             ================================== --}}

            <section class="mk-edit-profile-card">

                <div class="mk-edit-profile-heading">

                    <h2>
                        Pratinjau Data Anggota
                    </h2>

                </div>


                {{-- FOTO PRATINJAU --}}

                <div class="mk-edit-profile-avatar-wrapper">

                    <div class="mk-edit-profile-avatar" id="mkPreviewAvatar" aria-label="Pratinjau identitas anggota">

                        <img id="mkPreviewAvatarImage" src="{{ $urlFotoAnggota ?: '' }}" alt="Foto anggota"
                            @if (!$tampilkanFotoAwal) hidden @endif>

                        <span id="mkPreviewAvatarInitial" @if ($tampilkanFotoAwal) hidden @endif>
                            {{ $inisialAnggota }}
                        </span>

                    </div>

                </div>


                {{-- NAMA DAN PERAN --}}

                <div class="mk-edit-profile-identity">

                    <h3 id="mkPreviewNama">
                        {{ $nilaiNama }}
                    </h3>

                    <span class="mk-edit-profile-role" id="mkPreviewPeran">
                        {{ $labelPeranPratinjau }}
                    </span>

                </div>


                {{-- DETAIL PRATINJAU --}}

                <dl class="mk-edit-profile-details">

                    <div>

                        <dt>
                            Kualifikasi
                        </dt>

                        <dd id="mkPreviewKualifikasi">
                            {{ $nilaiKualifikasi ?: 'Belum diisi' }}
                        </dd>

                    </div>

                    <div>

                        <dt>
                            Bidang Layanan
                        </dt>

                        <dd id="mkPreviewBidang">
                            {{ $nilaiSpesialisasi ?: 'Belum diisi' }}
                        </dd>

                    </div>

                    <div>

                        <dt>
                            Email
                        </dt>

                        <dd id="mkPreviewEmail">
                            {{ $nilaiEmail ?: 'Belum diisi' }}
                        </dd>

                    </div>

                    <div>

                        <dt>
                            Nomor Telepon
                        </dt>

                        <dd id="mkPreviewTelepon">
                            {{ $nilaiTelepon ?: 'Belum diisi' }}
                        </dd>

                    </div>

                    <div>

                        <dt>
                            Catatan Administratif
                        </dt>

                        <dd id="mkPreviewCatatan" class="mk-edit-preview-note">
                            {{ $nilaiCatatan ?: 'Belum diisi' }}
                        </dd>

                    </div>

                </dl>

            </section>


            {{-- ==================================
             STATUS KEANGGOTAAN
             TETAP DIPERTAHANKAN
             ================================== --}}

            <section class="mk-edit-status-card">

                <div class="mk-edit-status-heading">

                    <h2>
                        Status Keanggotaan
                    </h2>

                </div>

                <div class="mk-edit-membership-status {{ $statusAnggota ? 'is-active' : 'is-inactive' }}">

                    <span aria-hidden="true">
                        {{ $statusAnggota ? '●' : '○' }}
                    </span>

                    <strong>
                        {{ $statusAnggota ? 'Aktif' : 'Tidak Aktif' }}
                    </strong>

                </div>

                <div class="mk-edit-registered-date">

                    <span>
                        Terdaftar sejak
                    </span>

                    <strong>
                        {{ $tanggalTerdaftar }}
                    </strong>

                </div>

                <p class="mk-edit-status-help">
                    Pengaktifan dan penonaktifan anggota
                    dilakukan melalui halaman Data Tim Konseling.
                </p>

            </section>

        </aside>

    </div>

    @push('scripts')
        @vite('resources/js/penanganan/editAnggotaTim.js')
    @endpush

@endsection
