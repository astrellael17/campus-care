@extends('dashboard.layout')

@section('title', 'Tambah Akun Petugas - CampusCare')

@push('styles')
    @vite([
        'resources/css/tambahAkun.css',
        'resources/js/tambahAkun.js',
    ])
@endpush

@section('content')

@php
    // Hak akses khusus Administrator aktif.
    abort_unless(
        auth()->user()?->is_active
        && auth()->user()?->role?->name === 'admin',
        403
    );

    $namaRoleAktif = 'Administrator';

    $namaRole = [
        'admin' => 'Administrator',
        'divisi_penanganan' => 'Divisi Penanganan',
        'divisi_riset' => 'Divisi Riset',
    ];

    $roleDiizinkan = array_keys($namaRole);

    $rolesPetugas = $rolesPetugas
        ->whereIn('name', $roleDiizinkan)
        ->values();
@endphp


<div class="tap-page" id="tambahAkunPage">

    {{-- =====================================================
         1. BREADCRUMB
         ===================================================== --}}

    <nav class="tap-breadcrumb" aria-label="Navigasi halaman">

        <a href="{{ route('dashboard.index') }}">
            Dashboard
        </a>

        <span>/</span>

        <a href="{{ route('admin.manajemen-akun.index') }}">
            Manajemen Akun
        </a>

        <span>/</span>

        <strong aria-current="page">
            Tambah Akun Petugas
        </strong>

    </nav>


    {{-- =====================================================
         2. HEADER HALAMAN
         ===================================================== --}}

    <section class="tap-hero">

        <a
            href="{{ route('admin.manajemen-akun.index') }}"
            class="tap-back"
        >

            <span aria-hidden="true">←</span>

            Kembali

        </a>

        <div class="tap-hero-heading">

            <div class="tap-hero-icon" aria-hidden="true">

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
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                    <circle cx="9" cy="7" r="4"/>
                    <path d="M19 8v6"/>
                    <path d="M16 11h6"/>
                </svg>

            </div>

            <div class="tap-hero-text">

                <span class="tap-eyebrow">

                    {{ mb_strtoupper($namaRoleAktif) }} CAMPUSCARE

                </span>

                <h1>
                    Tambah Akun Petugas
                </h1>

                <p>
                    Tambahkan akun baru untuk petugas internal
                    CampusCare sesuai peran dan kewenangannya.
                </p>

            </div>

        </div>

    </section>


    {{-- =====================================================
         3. NOTIFIKASI VALIDASI
         ===================================================== --}}

    @if ($errors->any())

        <div class="tap-alert" role="alert">

            <strong>
                Akun belum berhasil disimpan.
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


    {{-- =====================================================
         4. KARTU INFORMASI AKUN
         ===================================================== --}}

    <section class="tap-card">

        <div class="tap-card-header">

            <div class="tap-card-title">

                <span class="tap-card-icon" aria-hidden="true">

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
                    Informasi Akun Petugas
                </h2>

            </div>

            <span class="tap-required-info">

                Kolom bertanda <b>*</b> wajib diisi.

            </span>

        </div>


        {{-- ================================================
             5. FORM TAMBAH AKUN
             ================================================ --}}

        <form
            method="POST"
            action="{{ route('admin.manajemen-akun.store') }}"
            class="tap-form"
            id="tapFormTambahAkun"
        >

            @csrf

            <div class="tap-form-body">

                <div class="tap-grid">

                    {{-- ======================================
                         NAMA LENGKAP
                         ====================================== --}}

                    <div class="tap-field">

                        <label for="tapNama">

                            Nama Lengkap <span>*</span>

                        </label>

                        <input
                            type="text"
                            id="tapNama"
                            name="name"
                            value="{{ old('name') }}"
                            maxlength="255"
                            placeholder="Masukkan nama lengkap"
                            autocomplete="name"
                            required
                            @error('name')
                                aria-invalid="true"
                            @enderror
                        >

                        @error('name')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>


                    {{-- ======================================
                         EMAIL
                         ====================================== --}}

                    <div class="tap-field">

                        <label for="tapEmail">

                            Email <span>*</span>

                        </label>

                        <input
                            type="email"
                            id="tapEmail"
                            name="email"
                            value="{{ old('email') }}"
                            maxlength="255"
                            placeholder="contoh@campuscare.ac.id"
                            autocomplete="email"
                            required
                            @error('email')
                                aria-invalid="true"
                            @enderror
                        >

                        @error('email')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>


                    {{-- ======================================
                         NOMOR IDENTITAS
                         ====================================== --}}

                    <div class="tap-field">

                        <label for="tapIdentitas">

                            NIM / NIP / Nomor Identitas

                        </label>

                        <input
                            type="text"
                            id="tapIdentitas"
                            name="identity_number"
                            value="{{ old('identity_number') }}"
                            maxlength="50"
                            placeholder="Masukkan nomor identitas"
                            @error('identity_number')
                                aria-invalid="true"
                            @enderror
                        >

                        @error('identity_number')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>


                    {{-- ======================================
                         STATUS CIVITAS
                         ====================================== --}}

                    <div class="tap-field">

                        <label for="tapCivitas">

                            Status Civitas

                        </label>

                        <select
                            id="tapCivitas"
                            name="status_civitas"
                            @error('status_civitas')
                                aria-invalid="true"
                            @enderror
                        >

                            <option value="">
                                Pilih Status Civitas
                            </option>

                            <option
                                value="mahasiswa"
                                @selected(
                                    old('status_civitas') === 'mahasiswa'
                                )
                            >

                                Mahasiswa

                            </option>

                            <option
                                value="dosen"
                                @selected(
                                    old('status_civitas') === 'dosen'
                                )
                            >

                                Dosen

                            </option>

                            <option
                                value="tenaga_kependidikan"
                                @selected(
                                    old('status_civitas') === 'tenaga_kependidikan'
                                )
                            >

                                Tenaga Kependidikan

                            </option>

                        </select>

                        @error('status_civitas')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>


                    {{-- ======================================
                         ROLE PETUGAS
                         ====================================== --}}

                    <div class="tap-field tap-full">

                        <label for="tapRole">

                            Role Petugas <span>*</span>

                        </label>

                        <select
                            id="tapRole"
                            name="role_id"
                            required
                            @error('role_id')
                                aria-invalid="true"
                            @enderror
                        >

                            <option value="">
                                Pilih Role Petugas
                            </option>

                            @foreach ($rolesPetugas as $role)

                                <option
                                    value="{{ $role->id }}"
                                    @selected(
                                        (string) old('role_id')
                                            === (string) $role->id
                                    )
                                >

                                    {{ $namaRole[$role->name] }}

                                </option>

                            @endforeach

                        </select>

                        @error('role_id')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                        @if ($rolesPetugas->isEmpty())

                            <small class="tap-error">

                                Belum tersedia role petugas
                                yang dapat ditambahkan.

                            </small>

                        @endif

                    </div>


                    {{-- ======================================
                         PASSWORD
                         ====================================== --}}

                    <div class="tap-field">

                        <label for="tapPassword">

                            Password <span>*</span>

                        </label>

                        <div class="tap-password-wrap">

                            <input
                                type="password"
                                id="tapPassword"
                                name="password"
                                minlength="8"
                                placeholder="Minimal 8 karakter"
                                autocomplete="new-password"
                                required
                                @error('password')
                                    aria-invalid="true"
                                @enderror
                            >

                            <button
                                type="button"
                                class="tap-password-toggle"
                                data-toggle-password="tapPassword"
                                aria-label="Tampilkan password"
                                aria-controls="tapPassword"
                                aria-pressed="false"
                            >

                                <svg
                                    width="17"
                                    height="17"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                            </button>

                        </div>

                        @error('password')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>


                    {{-- ======================================
                         KONFIRMASI PASSWORD
                         ====================================== --}}

                    <div class="tap-field">

                        <label for="tapPasswordConfirm">

                            Konfirmasi Password <span>*</span>

                        </label>

                        <div class="tap-password-wrap">

                            <input
                                type="password"
                                id="tapPasswordConfirm"
                                name="password_confirmation"
                                minlength="8"
                                placeholder="Ulangi password"
                                autocomplete="new-password"
                                required
                                @error('password_confirmation')
                                    aria-invalid="true"
                                @enderror
                            >

                            <button
                                type="button"
                                class="tap-password-toggle"
                                data-toggle-password="tapPasswordConfirm"
                                aria-label="Tampilkan konfirmasi password"
                                aria-controls="tapPasswordConfirm"
                                aria-pressed="false"
                            >

                                <svg
                                    width="17"
                                    height="17"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                            </button>

                        </div>

                        @error('password_confirmation')

                            <small class="tap-error">
                                {{ $message }}
                            </small>

                        @enderror

                    </div>

                </div>

            </div>


            {{-- =================================================
                 6. FOOTER FORM
                 ================================================= --}}

            <div class="tap-form-footer">

                <a
                    href="{{ route('admin.manajemen-akun.index') }}"
                    class="tap-btn tap-btn-cancel"
                >

                    Batal

                </a>

                <button
                    type="submit"
                    class="tap-btn tap-btn-save"
                    id="tapSimpan"
                    @disabled($rolesPetugas->isEmpty())
                >

                    <svg
                        width="16"
                        height="16"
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
                        Simpan Akun
                    </span>

                </button>

            </div>

        </form>

    </section>

</div>

@endsection
