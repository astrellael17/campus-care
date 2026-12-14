@extends('dashboard.layout')

@section('title', 'Edit Akun Pengguna - CampusCare')

@push('styles')
    @vite([
        'resources/css/editAkun.css',
        'resources/js/editAkun.js',
    ])
@endpush

@section('content')

@php
    // ==========================================
    // 1. KONFIGURASI ROLE CAMPUSCARE
    // ==========================================

    $namaRole = [
        'pengguna' => 'Pengguna',
        'admin' => 'Administrator',
        'divisi_penanganan' => 'Divisi Penanganan',
        'divisi_riset' => 'Divisi Riset',
    ];


    // ==========================================
    // 2. PILIHAN ROLE SESUAI HAK AKSES
    // ==========================================

    abort_unless(
        auth()->user()?->is_active
        && auth()->user()?->role?->name === 'admin',
        403
    );

    $roleDiizinkan = array_keys($namaRole);

    abort_unless(
        in_array($user->role?->name, $roleDiizinkan, true),
        403
    );

    $roles = $roles
        ->whereIn('name', $roleDiizinkan)
        ->values();


    // ==========================================
    // 3. STATUS CIVITAS
    // ==========================================

    $namaCivitas = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'tenaga_kependidikan' => 'Tenaga Kependidikan',
    ];

    $roleSekarang = $user->role?->name ?? '';

    $labelRole = $namaRole[$roleSekarang]
        ?? 'Role Tidak Tersedia';

    $labelCivitas = $namaCivitas[$user->status_civitas]
        ?? 'Belum diinput';

    $namaPengguna = trim($user->name ?? '');

    $inisial = mb_strtoupper(
        mb_substr(
            $namaPengguna !== '' ? $namaPengguna : '?',
            0,
            1
        )
    );


    // ==========================================
    // 4. PERLINDUNGAN ROLE AKUN SENDIRI
    // ==========================================

    $akunSendiri =
        (int) auth()->id() === (int) $user->id;

@endphp


<div class="ea-page" id="eaPage">

    {{-- ==========================================
         1. BREADCRUMB
         ========================================== --}}

    <nav class="ea-breadcrumb" aria-label="Navigasi halaman">

        <a href="{{ route('dashboard.index') }}">
            Dashboard
        </a>

        <span>/</span>

        <a href="{{ route('admin.manajemen-akun.index') }}">
            Manajemen Akun
        </a>

        <span>/</span>

        <strong aria-current="page">
            Edit Akun Pengguna
        </strong>

    </nav>


    {{-- ==========================================
         2. HEADER HALAMAN
         ========================================== --}}

    <section class="ea-hero">

        <a
            href="{{ route('admin.manajemen-akun.index') }}"
            class="ea-back"
        >
            <span aria-hidden="true">←</span>
            Kembali
        </a>

        <div class="ea-hero-heading">

            <span class="ea-hero-icon" aria-hidden="true">

                <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                >
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M3 21v-2a6 6 0 0 1 6-6h2"/>
                    <path d="m16 17 4-4 2 2-4 4-3 1z"/>
                </svg>

            </span>

            <div class="ea-hero-text">

                <span class="ea-eyebrow">
                    MANAJEMEN AKUN
                </span>

                <h1>
                    Edit Akun Pengguna
                </h1>

                <p>
                    Lihat informasi lengkap pengguna dan
                    perbarui datanya sesuai kebutuhan.
                </p>

            </div>

        </div>

    </section>


    {{-- ==========================================
         3. NOTIFIKASI
         ========================================== --}}

    @if (session('success'))

        <div
            class="ea-alert ea-alert-success"
            role="status"
        >
            {{ session('success') }}
        </div>

    @endif


    @if ($errors->any())

        <div
            class="ea-alert ea-alert-error"
            role="alert"
        >

            <strong>
                Perubahan belum berhasil disimpan.
            </strong>

            <ul>

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- Notifikasi dinamis melalui JavaScript. --}}

    <div
        id="eaDynamicAlert"
        class="ea-alert"
        role="alert"
        aria-live="polite"
        hidden
    ></div>


    {{-- ==========================================
         4. LAYOUT UTAMA
         ========================================== --}}

    <div class="ea-layout">

        {{-- ======================================
             INFORMASI PENGGUNA
             ====================================== --}}

        <section class="ea-main-card">

            <div class="ea-card-header">

                <div class="ea-card-heading">

                    <span class="ea-small-icon" aria-hidden="true">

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
                            <path d="m14 5 5 5"/>
                            <path d="M4 20l4-.8L20 7a2.1 2.1 0 0 0-3-3L5 16z"/>
                        </svg>

                    </span>

                    <h2>
                        Informasi Pengguna
                    </h2>

                </div>

                <span class="ea-required-note">
                    Kolom bertanda
                    <b>*</b>
                    wajib diisi.
                </span>

            </div>


            {{-- ==================================
                 FORM EDIT DATA PENGGUNA

                 Endpoint data:
                 admin.manajemen-akun.update

                 Endpoint role:
                 admin.manajemen-akun.update-role
                 ================================== --}}

            <form
                id="eaFormEdit"
                method="POST"
                action="{{ route('admin.manajemen-akun.update', $user->id) }}"
                data-role-url="{{ route('admin.manajemen-akun.update-role', $user->id) }}"
                class="ea-form"
            >

                @csrf
                @method('PUT')

                <div class="ea-form-body">

                    <div class="ea-fields-grid">

                        {{-- NAMA LENGKAP --}}

                        <div class="ea-field">

                            <label for="eaNama">
                                Nama Lengkap
                                <span>*</span>
                            </label>

                            <input
                                type="text"
                                id="eaNama"
                                name="name"
                                value="{{ old('name', $user->name) }}"
                                maxlength="255"
                                autocomplete="name"
                                required
                                @error('name') aria-invalid="true" @enderror
                            >

                            @error('name')

                                <small class="ea-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>


                        {{-- EMAIL --}}

                        <div class="ea-field">

                            <label for="eaEmail">
                                Email
                                <span>*</span>
                            </label>

                            <input
                                type="email"
                                id="eaEmail"
                                name="email"
                                value="{{ old('email', $user->email) }}"
                                maxlength="255"
                                autocomplete="email"
                                required
                                @error('email') aria-invalid="true" @enderror
                            >

                            @error('email')

                                <small class="ea-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>


                        {{-- NOMOR IDENTITAS --}}

                        <div class="ea-field">

                            <label for="eaIdentitas">
                                NIM / NIP / Nomor Identitas
                            </label>

                            <input
                                type="text"
                                id="eaIdentitas"
                                name="identity_number"
                                value="{{ old('identity_number', $user->identity_number) }}"
                                maxlength="50"
                                placeholder="Masukkan nomor identitas"
                                @error('identity_number') aria-invalid="true" @enderror
                            >

                            @error('identity_number')

                                <small class="ea-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>


                        {{-- STATUS CIVITAS --}}

                        <div class="ea-field">

                            <label for="eaCivitas">
                                Status Civitas
                            </label>

                            <select
                                id="eaCivitas"
                                name="status_civitas"
                                @error('status_civitas') aria-invalid="true" @enderror
                            >

                                <option value="">
                                    Pilih Status Civitas
                                </option>

                                @foreach ($namaCivitas as $nilai => $label)

                                    <option
                                        value="{{ $nilai }}"
                                        @selected(
                                            old(
                                                'status_civitas',
                                                $user->status_civitas
                                            ) === $nilai
                                        )
                                    >
                                        {{ $label }}
                                    </option>

                                @endforeach

                            </select>

                            @error('status_civitas')

                                <small class="ea-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>


                        {{-- ==================================
                             ROLE PENGGUNA
                             ================================== --}}

                        <div class="ea-field ea-field-full">

                            <label for="eaRole">
                                Role Pengguna
                                <span>*</span>
                            </label>

                            <select
                                id="eaRole"
                                name="role_id"
                                data-original-role="{{ $user->role_id }}"
                                required
                                @if ($akunSendiri) disabled @endif
                                @error('role_id') aria-invalid="true" @enderror
                            >

                                <option value="">
                                    Pilih Role Pengguna
                                </option>

                                @foreach ($roles as $role)

                                    <option
                                        value="{{ $role->id }}"
                                        @selected(
                                            (string) old(
                                                'role_id',
                                                $user->role_id
                                            ) === (string) $role->id
                                        )
                                    >
                                        {{ $namaRole[$role->name] }}
                                    </option>

                                @endforeach

                            </select>


                            @if ($akunSendiri)

                                <small class="ea-field-help">
                                    Role akun yang sedang digunakan
                                    tidak dapat diubah sendiri.
                                </small>

                            @endif


                            @error('role_id')

                                <small class="ea-error">
                                    {{ $message }}
                                </small>

                            @enderror

                        </div>

                    </div>


                    {{-- ==================================
                         INFORMASI STATUS AKUN
                         ================================== --}}

                    <div class="ea-info-note">

                        <span aria-hidden="true">ⓘ</span>

                        <p>
                            Untuk mengaktifkan atau menonaktifkan akun,
                            gunakan menu perubahan status pada
                            halaman Manajemen Akun.
                        </p>

                    </div>

                </div>


                {{-- ==================================
                     TOMBOL AKSI
                     ================================== --}}

                <div class="ea-form-footer">

                    <a
                        href="{{ route('admin.manajemen-akun.index') }}"
                        class="ea-btn ea-btn-cancel"
                    >
                        Batal
                    </a>

                    <button
                        type="submit"
                        class="ea-btn ea-btn-save"
                        id="eaSimpan"
                    >

                        <svg
                            width="15"
                            height="15"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.8"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            aria-hidden="true"
                        >
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2Z"/>
                            <path d="M17 21v-8H7v8"/>
                            <path d="M7 3v5h8"/>
                        </svg>

                        <span>
                            Simpan Perubahan
                        </span>

                    </button>

                </div>

            </form>

        </section>


        {{-- ======================================
             PROFIL PENGGUNA
             ====================================== --}}

        <aside class="ea-profile-card">

            <div class="ea-card-header">

                <div class="ea-card-heading">

                    <span class="ea-small-icon" aria-hidden="true">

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
                            <circle cx="12" cy="8" r="4"/>
                            <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>
                        </svg>

                    </span>

                    <h2>
                        Profil Pengguna
                    </h2>

                </div>

            </div>


            <div class="ea-profile-body">

                {{-- AVATAR --}}

                <div class="ea-avatar">
                    {{ $inisial }}
                </div>


                {{-- IDENTITAS --}}

                <div class="ea-profile-identity">

                    <h3>
                        {{ $user->name }}
                    </h3>

                    <p>
                        {{ $user->email }}
                    </p>

                    <span class="ea-role-badge">
                        {{ $labelRole }}
                    </span>

                </div>


                {{-- DETAIL PROFIL --}}

                <dl class="ea-profile-details">

                    <div>

                        <dt>NIM / NIP</dt>

                        <dd>
                            {{ $user->identity_number ?: 'Belum diinput' }}
                        </dd>

                    </div>


                    <div>

                        <dt>Status Civitas</dt>

                        <dd>
                            {{ $labelCivitas }}
                        </dd>

                    </div>


                    <div>

                        <dt>Role Pengguna</dt>

                        <dd>
                            {{ $labelRole }}
                        </dd>

                    </div>


                    <div>

                        <dt>Terdaftar Sejak</dt>

                        <dd>
                            {{ $user->created_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}
                        </dd>

                    </div>


                    <div>

                        <dt>Terakhir Diperbarui</dt>

                        <dd>
                            {{ $user->updated_at?->locale('id')->translatedFormat('d F Y, H:i') ?? '-' }}
                        </dd>

                    </div>


                    <div>

                        <dt>Status Akun</dt>

                        <dd>

                            @if ($user->is_active)

                                <span class="ea-status ea-status-active">
                                    ● Aktif
                                </span>

                            @else

                                <span class="ea-status ea-status-inactive">
                                    ● Nonaktif
                                </span>

                            @endif

                        </dd>

                    </div>

                </dl>

            </div>

        </aside>

    </div>

</div>

@endsection
