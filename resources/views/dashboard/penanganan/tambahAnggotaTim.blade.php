@extends('dashboard.layout')

@section('title', 'Tambah Anggota Tim Konseling')

@push('styles')
    @vite('resources/css/penanganan/tambahKonsultasi.css')
@endpush

@section('content')

<div
    id="tambahAnggotaTimPage"
    class="ta-page"
    data-role="{{ auth()->user()?->role?->name }}"
>

    {{-- ==========================================
         POPUP BERHASIL SIMPAN
         ========================================== --}}

    @if (session('success') && session('success_redirect'))
        <div
            id="taSaveSuccessToast"
            class="ta-toast-stack"
            data-redirect-url="{{ session('success_redirect') }}"
            role="status"
            aria-live="polite"
            aria-atomic="true"
        >
            <div class="ta-toast ta-toast-success">

                <div class="ta-toast-icon" aria-hidden="true">
                    ✓
                </div>

                <div class="ta-toast-content">
                    <strong>Berhasil Disimpan!</strong>

                    <p>{{ session('success') }}</p>

                    <small>
                        Otomatis kembali ke Data Tim Konseling
                        dalam 5 detik.
                    </small>
                </div>

            </div>
        </div>
    @endif

    {{-- ==========================================
         BREADCRUMB
         ========================================== --}}

    <nav class="ta-breadcrumb" aria-label="Navigasi halaman">

        <a href="{{ route('dashboard.index') }}">
            Dashboard
        </a>

        <span aria-hidden="true">/</span>

        <a href="{{ route('dashboard.konsultasi.index', ['tab' => 'tim']) }}">
            Manajemen Konsultasi
        </a>

        <span aria-hidden="true">/</span>

        <span aria-current="page">
            Tambah Anggota Tim
        </span>

    </nav>

    {{-- ==========================================
         BANNER
         ========================================== --}}

    <section class="ta-hero" aria-labelledby="taPageTitle">

        <div class="ta-hero-content">

            <div class="ta-hero-text">

                <h1 id="taPageTitle">
                    Tambah Anggota Tim Pendamping
                </h1>

                <p>
                    Tambahkan data anggota tim konseling
                    sesuai informasi yang telah dikonfirmasi.
                </p>

            </div>

            <a
                href="{{ route('dashboard.konsultasi.index', ['tab' => 'tim']) }}"
                class="ta-back-button"
            >
                <span aria-hidden="true">←</span>
                Kembali
            </a>

        </div>

    </section>

    {{-- ==========================================
         PESAN KESALAHAN
         ========================================== --}}

    @if ($errors->any())

        <div class="ta-alert ta-alert-error" role="alert">

            <strong>Data anggota belum dapat disimpan.</strong>

            <p>Periksa kembali informasi berikut:</p>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>

        </div>

    @endif

    {{-- ==========================================
         FORM INFORMASI ANGGOTA
         ========================================== --}}

    <section class="ta-card" aria-labelledby="taFormTitle">

        <div class="ta-card-header">

            <h2 id="taFormTitle">
                Informasi Anggota
            </h2>

            <p>
                Kolom bertanda
                <span class="ta-required">*</span>
                wajib diisi.
            </p>

        </div>

        <form
            id="taTambahAnggotaForm"
            method="POST"
            action="{{ route('dashboard.konsultasi.tim.store') }}"
            enctype="multipart/form-data"
            class="ta-form"
            data-team-member-form
        >
            @csrf

            <div class="ta-form-body">

                <div class="ta-main-grid">

                    {{-- FOTO ANGGOTA --}}

                    <div class="ta-photo-column">

                        <label
                            for="taFoto"
                            class="ta-photo-title"
                        >
                            Foto Anggota
                        </label>

                        <div class="ta-upload-area">

                            <div
                                class="ta-upload-empty"
                                data-photo-empty
                            >

                                <svg
                                    width="65"
                                    height="65"
                                    viewBox="0 0 64 64"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="9"
                                        y="10"
                                        width="40"
                                        height="35"
                                        rx="6"
                                        stroke="currentColor"
                                        stroke-width="3"
                                    />

                                    <circle
                                        cx="22"
                                        cy="22"
                                        r="4"
                                        fill="currentColor"
                                    />

                                    <path
                                        d="M12 39L23 29L31 36L38 30L47 39"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />

                                    <circle
                                        cx="46"
                                        cy="46"
                                        r="12"
                                        fill="#FFF8FB"
                                        stroke="currentColor"
                                        stroke-width="3"
                                    />

                                    <path
                                        d="M46 40V52M40 46H52"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                    />
                                </svg>

                                <strong>Unggah Foto</strong>

                                <span>
                                    Pilih foto dari perangkat Anda
                                </span>

                            </div>

                            <img
                                class="ta-photo-preview"
                                data-photo-preview
                                src=""
                                alt="Pratinjau foto anggota"
                                hidden
                            />

                            <input
                                type="file"
                                name="foto"
                                id="taFoto"
                                class="ta-file-input"
                                accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                aria-describedby="taFotoHint taFotoError"
                                @error('foto')
                                    aria-invalid="true"
                                @enderror
                            />

                            <label
                                for="taFoto"
                                class="ta-photo-button"
                            >
                                <span aria-hidden="true">♙</span>

                                <span data-photo-button-text>
                                    Pilih Foto
                                </span>
                            </label>

                        </div>

                        <p class="ta-photo-hint" id="taFotoHint">
                            Format: JPG, JPEG, PNG | Maks. 5 MB
                        </p>

                        <small
                            class="ta-field-error"
                            id="taFotoError"
                            data-photo-error
                            role="alert"
                        >@error('foto'){{ $message }}@enderror</small>

                    </div>

                    {{-- DATA ANGGOTA --}}

                    <div class="ta-form-grid">

                        {{-- NAMA LENGKAP --}}

                        <div class="ta-field">

                            <label for="taNamaLengkap">
                                Nama Lengkap
                                <span class="ta-required">*</span>
                            </label>

                            <input
                                type="text"
                                name="nama_lengkap"
                                id="taNamaLengkap"
                                maxlength="150"
                                value="{{ old('nama_lengkap') }}"
                                placeholder="Nama lengkap dan gelar"
                                autocomplete="name"
                                required
                                @error('nama_lengkap')
                                    aria-invalid="true"
                                @enderror
                            />

                            @error('nama_lengkap')
                                <small class="ta-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        {{-- PERAN --}}

                        <div class="ta-field">

                            <label for="taPeran">
                                Peran
                                <span class="ta-required">*</span>
                            </label>

                            <select
                                id="taPeran"
                                name="peran"
                                required
                                @error('peran')
                                    aria-invalid="true"
                                @enderror
                            >

                                <option value="">
                                    Pilih Peran
                                </option>

                                <option
                                    value="psikolog"
                                    @selected(old('peran') === 'psikolog')
                                >
                                    Psikolog
                                </option>

                                <option
                                    value="pendamping"
                                    @selected(old('peran') === 'pendamping')
                                >
                                    Pendamping
                                </option>

                            </select>

                            @error('peran')
                                <small class="ta-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        {{-- KUALIFIKASI --}}

                        <div class="ta-field">

                            <label for="taKualifikasi">
                                Kualifikasi
                            </label>

                            <input
                                type="text"
                                id="taKualifikasi"
                                name="kualifikasi"
                                maxlength="150"
                                value="{{ old('kualifikasi') }}"
                                placeholder="Contoh: Profesi Psikolog atau S1 Psikologi"
                                @error('kualifikasi')
                                    aria-invalid="true"
                                @enderror
                            />

                            @error('kualifikasi')
                                <small class="ta-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        {{-- BIDANG LAYANAN --}}

                        <div class="ta-field">

                            <label for="taSpesialisasi">
                                Bidang Layanan
                            </label>

                            <input
                                type="text"
                                id="taSpesialisasi"
                                name="spesialisasi"
                                maxlength="150"
                                value="{{ old('spesialisasi') }}"
                                placeholder="Contoh: Konseling dan pendampingan"
                                @error('spesialisasi')
                                    aria-invalid="true"
                                @enderror
                            />

                            @error('spesialisasi')
                                <small class="ta-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        {{-- EMAIL --}}

                        <div class="ta-field">

                            <label for="taEmail">
                                Email
                            </label>

                            <input
                                type="email"
                                id="taEmail"
                                name="email"
                                maxlength="150"
                                value="{{ old('email') }}"
                                placeholder="Email anggota tim"
                                autocomplete="email"
                                @error('email')
                                    aria-invalid="true"
                                @enderror
                            />

                            @error('email')
                                <small class="ta-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                        {{-- NOMOR TELEPON --}}

                        <div class="ta-field">

                            <label for="taNomorTelepon">
                                Nomor Telepon
                            </label>

                            <input
                                type="tel"
                                id="taNomorTelepon"
                                name="nomor_telepon"
                                maxlength="25"
                                value="{{ old('nomor_telepon') }}"
                                placeholder="Nomor kontak internal"
                                autocomplete="tel"
                                @error('nomor_telepon')
                                    aria-invalid="true"
                                @enderror
                            />

                            @error('nomor_telepon')
                                <small class="ta-field-error">
                                    {{ $message }}
                                </small>
                            @enderror

                        </div>

                    </div>

                </div>

                {{-- CATATAN ADMINISTRATIF --}}

                <div class="ta-field ta-notes-field">

                    <label for="taCatatan">
                        Catatan Administratif
                    </label>

                    <textarea
                        id="taCatatan"
                        name="catatan"
                        rows="3"
                        maxlength="2000"
                        placeholder="Keterangan administratif tambahan jika diperlukan"
                        @error('catatan')
                            aria-invalid="true"
                        @enderror
                    >{{ old('catatan') }}</textarea>

                    @error('catatan')
                        <small class="ta-field-error">
                            {{ $message }}
                        </small>
                    @enderror

                </div>

            </div>

            {{-- TOMBOL FORM --}}

            <div class="ta-form-footer">

                <a
                    href="{{ route('dashboard.konsultasi.index', ['tab' => 'tim']) }}"
                    class="ta-button ta-button-cancel"
                >
                    Batal
                </a>

                <button
                    type="submit"
                    class="ta-button ta-button-save"
                    data-team-member-save
                >
                    Simpan Anggota
                </button>

            </div>

        </form>

    </section>

</div>

{{-- ==========================================
     REDIRECT OTOMATIS SETELAH SUKSES
     ========================================== --}}

@if (session('success') && session('success_redirect'))
    <script>
        (function () {
            const redirectUrl = @json(session('success_redirect'));

            window.setTimeout(function () {
                window.location.replace(redirectUrl);
            }, 5000);
        })();
    </script>
@endif

@endsection
