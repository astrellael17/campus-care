@extends('dashboard.layout')

@section('title', 'Manajemen Akun - CampusCare')

@push('styles')
    @vite([
        'resources/css/manajemenAkun.css',
        'resources/js/manajemenAkun.js',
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
    ];


    // ==========================================
    // 2. IDENTIFIKASI HAK AKSES
    // ==========================================

    abort_unless(auth()->user()?->role?->name === 'admin', 403);

    $namaRoleAktif = 'Administrator';

    $roleDiizinkan = array_keys($namaRole);


    // ==========================================
    // 3. FILTER ROLE SESUAI KEWENANGAN
    // ==========================================

    $roles = $roles
        ->whereIn('name', $roleDiizinkan)
        ->values();


    // ==========================================
    // 4. JUMLAH AKUN YANG DITAMPILKAN
    // ==========================================

    $jumlahDitampilkan = $pengguna->count();

@endphp


<div class="ma-page" id="manajemenAkunPage">

    {{-- =====================================================
         1. HEADER MANAJEMEN AKUN
         ===================================================== --}}

    <section class="dashboard-hero ma-hero">

        <div class="hero-content ma-hero-content">

            <span class="hero-eyebrow">

                RUANG KENDALI {{ mb_strtoupper($namaRoleAktif) }}

            </span>

            <h1>
                Manajemen Akun Pengguna
            </h1>

            <p>
                Kelola data pengguna, peran, dan hak akses akun
                CampusCare secara terpusat dan terstruktur.
            </p>

        </div>

    </section>


    {{-- =====================================================
         2. INFORMASI HAK AKSES
         ===================================================== --}}

    <section class="dashboard-role-banner ma-role-banner">

        <div class="role-banner-text">

            <strong>
                Pengelolaan Pengguna CampusCare
            </strong>

            <p>
                Tambahkan akun petugas, perbarui informasi
                pengguna, serta atur role dan status akses
                sesuai kewenangan Administrator.
            </p>

        </div>

        <span class="role-banner-badge">

            {{ $namaRoleAktif }}

        </span>

    </section>


    {{-- =====================================================
         3. NOTIFIKASI
         ===================================================== --}}

    @if (session('success'))

        <div class="ma-alert ma-alert-success" role="status">

            <span class="ma-alert-symbol">
                ✓
            </span>

            <div class="ma-alert-content">

                <strong>
                    Berhasil
                </strong>

                <p>
                    {{ session('success') }}
                </p>

            </div>

            <button
                type="button"
                class="ma-alert-close"
                aria-label="Tutup notifikasi"
                data-ma-alert-close
            >
                &times;
            </button>

        </div>

    @endif


    @if (session('error'))

        <div class="ma-alert ma-alert-error" role="alert">

            <span class="ma-alert-symbol">
                !
            </span>

            <div class="ma-alert-content">

                <strong>
                    Terjadi Kesalahan
                </strong>

                <p>
                    {{ session('error') }}
                </p>

            </div>

            <button
                type="button"
                class="ma-alert-close"
                aria-label="Tutup notifikasi"
                data-ma-alert-close
            >
                &times;
            </button>

        </div>

    @endif


    @if ($errors->any())

        <div class="ma-alert ma-alert-error" role="alert">

            <span class="ma-alert-symbol">
                !
            </span>

            <div class="ma-alert-content">

                <strong>
                    Data belum berhasil disimpan
                </strong>

                <ul>

                    @foreach ($errors->all() as $error)

                        <li>
                            {{ $error }}
                        </li>

                    @endforeach

                </ul>

            </div>

            <button
                type="button"
                class="ma-alert-close"
                aria-label="Tutup notifikasi"
                data-ma-alert-close
            >
                &times;
            </button>

        </div>

    @endif


    {{-- =====================================================
         4. STATISTIK AKUN
         ===================================================== --}}

    <section class="stats-grid ma-stats-grid">

        {{-- TOTAL AKUN --}}

        <article class="stat-card ma-stat-card">

            <div class="stat-card-content">

                <span class="ma-stat-label">
                    Total Akun
                </span>

                <strong class="ma-stat-value">

                    {{ number_format($totalAkun, 0, ',', '.') }}

                </strong>

                <small class="ma-stat-description">

                    Akun sesuai kewenangan

                </small>

            </div>

        </article>


        {{-- TOTAL PENGGUNA --}}

        <article class="stat-card ma-stat-card">

            <div class="stat-card-content">

                <span class="ma-stat-label">
                    Total Pengguna
                </span>

                <strong class="ma-stat-value">

                    {{ number_format($totalPengguna, 0, ',', '.') }}

                </strong>

                <small class="ma-stat-description">
                    Akun pengguna layanan CampusCare
                </small>

            </div>

        </article>


        {{-- TOTAL PETUGAS --}}

        <article class="stat-card ma-stat-card">

            <div class="stat-card-content">

                <span class="ma-stat-label">
                    Total Petugas
                </span>

                <strong class="ma-stat-value">

                    {{ number_format($totalPetugas, 0, ',', '.') }}

                </strong>

                <small class="ma-stat-description">
                    Akun internal CampusCare
                </small>

            </div>

        </article>


        {{-- AKUN NONAKTIF --}}

        <article class="stat-card ma-stat-card">

            <div class="stat-card-content">

                <span class="ma-stat-label">
                    Akun Nonaktif
                </span>

                <strong class="ma-stat-value">

                    {{ number_format($totalNonaktif, 0, ',', '.') }}

                </strong>

                <small class="ma-stat-description">
                    Akun dengan akses dibatasi
                </small>

            </div>

        </article>

    </section>


    {{-- =====================================================
         5. DAFTAR PENGGUNA
         ===================================================== --}}

    <section class="ma-main-section">

        <article class="dashboard-panel ma-user-panel">

            {{-- HEADER PANEL --}}

            <div class="panel-heading ma-panel-heading">

                <div class="ma-panel-title">

                    <h2>
                        Daftar Pengguna
                    </h2>

                    <p>
                        Kelola akun yang terdaftar dalam sistem
                        CampusCare sesuai kewenangan Anda.
                    </p>

                </div>


                {{-- TAMBAH AKUN PETUGAS --}}

                <a
                    href="{{ route('admin.manajemen-akun.create') }}"
                    class="ma-btn ma-btn-primary ma-add-page-link"
                >

                    <span
                        class="ma-btn-plus"
                        aria-hidden="true"
                    >
                        +
                    </span>

                    <span>
                        Tambah Akun Petugas
                    </span>

                </a>

            </div>


            {{-- =================================================
                 6. PENCARIAN DAN FILTER
                 ================================================= --}}

            <form
                method="GET"
                action="{{ route('admin.manajemen-akun.index') }}"
                class="ma-filter-form"
                id="maFilterForm"
            >

                {{-- CARI PENGGUNA --}}

                <div class="ma-search-group">

                    <label
                        for="maSearch"
                        class="ma-field-label"
                    >
                        Cari Pengguna
                    </label>

                    <div class="ma-search-wrapper">

                        <span
                            class="ma-search-icon"
                            aria-hidden="true"
                        >

                            <svg
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.9"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            >
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-4-4"></path>
                            </svg>

                        </span>

                        <input
                            type="search"
                            name="search"
                            id="maSearch"
                            class="ma-input ma-search-input"
                            value="{{ $search ?? '' }}"
                            placeholder="Cari nama, email, atau NIM/NIP..."
                            autocomplete="off"
                        >

                    </div>

                </div>


                {{-- FILTER ROLE --}}

                <div class="ma-filter-group">

                    <label
                        for="maFilterRole"
                        class="ma-field-label"
                    >
                        Role Pengguna
                    </label>

                    <select
                        name="role_id"
                        id="maFilterRole"
                        class="ma-select"
                    >

                        <option value="">
                            Semua Role
                        </option>

                        @foreach ($roles as $role)

                            <option
                                value="{{ $role->id }}"
                                @selected(
                                    (string) ($roleId ?? '')
                                    === (string) $role->id
                                )
                            >
                                {{ $namaRole[$role->name] }}
                            </option>

                        @endforeach

                    </select>

                </div>


                {{-- FILTER STATUS --}}

                <div class="ma-filter-group">

                    <label
                        for="maFilterStatus"
                        class="ma-field-label"
                    >
                        Status Akun
                    </label>

                    <select
                        name="status"
                        id="maFilterStatus"
                        class="ma-select"
                    >

                        <option value="">
                            Semua Status
                        </option>

                        <option
                            value="aktif"
                            @selected(
                                ($status ?? '') === 'aktif'
                            )
                        >
                            Aktif
                        </option>

                        <option
                            value="nonaktif"
                            @selected(
                                ($status ?? '') === 'nonaktif'
                            )
                        >
                            Nonaktif
                        </option>

                    </select>

                </div>


                {{-- TOMBOL FILTER --}}

                <div class="ma-filter-actions">

                    <button
                        type="submit"
                        class="ma-btn ma-btn-filter"
                    >
                        Terapkan
                    </button>

                    <a
                        href="{{ route('admin.manajemen-akun.index') }}"
                        class="ma-btn ma-btn-reset"
                    >
                        Reset
                    </a>

                </div>

            </form>


            {{-- =================================================
                 7. INFORMASI HASIL PENCARIAN
                 ================================================= --}}

            <div class="ma-table-toolbar">

                <div class="ma-table-summary">

                    <strong>

                        {{ number_format($pengguna->total(), 0, ',', '.') }}

                    </strong>

                    <span>
                        akun ditemukan
                    </span>

                    @if (
                        ($search ?? '') !== ''
                        || ($roleId ?? '') !== ''
                        || ($status ?? '') !== ''
                    )

                        <span class="ma-filter-active">
                            Filter aktif
                        </span>

                    @endif

                </div>

                <span class="ma-table-page-info">

                    Menampilkan {{ $jumlahDitampilkan }}
                    akun pada halaman ini

                </span>

            </div>


            {{-- =================================================
                 8. TABEL PENGGUNA
                 ================================================= --}}

            <div class="table-responsive ma-table-responsive">

                <table class="dashboard-table ma-user-table">

                    <thead>

                        <tr>

                            <th scope="col">
                                Nama Pengguna
                            </th>

                            <th scope="col">
                                NIM / NIP
                            </th>

                            <th scope="col">
                                Role
                            </th>

                            <th scope="col">
                                Status
                            </th>

                            <th scope="col">
                                Tanggal Terdaftar
                            </th>

                            <th
                                scope="col"
                                class="ma-action-heading"
                            >
                                Aksi
                            </th>

                        </tr>

                    </thead>


                    <tbody>

                        @forelse ($pengguna as $user)

                            @php

                                $namaPengguna = trim(
                                    $user->name ?? ''
                                );

                                $inisialPengguna = mb_strtoupper(
                                    mb_substr(
                                        $namaPengguna !== ''
                                            ? $namaPengguna
                                            : '?',
                                        0,
                                        1
                                    )
                                );


                                $roleAkun =
                                    $user->role?->name ?? 'unknown';


                                $namaRolePengguna =
                                    $namaRole[$roleAkun]
                                    ?? 'Role Tidak Tersedia';


                                $roleClass =
                                    isset($namaRole[$roleAkun])

                                        ? str_replace(
                                            '_',
                                            '-',
                                            $roleAkun
                                        )

                                        : 'unknown';


                                $akunSendiri =
                                    (int) $user->id
                                    === (int) auth()->id();


                                $bolehKelolaAkun = in_array(
                                    $roleAkun,
                                    $roleDiizinkan,
                                    true
                                );

                            @endphp


                            <tr>

                                {{-- =========================
                                     NAMA PENGGUNA
                                     ========================= --}}

                                <td>

                                    <div class="ma-user-identity">

                                        <span class="ma-user-avatar">

                                            {{ $inisialPengguna }}

                                        </span>

                                        <div class="ma-user-info">

                                            <strong>

                                                {{ $user->name }}

                                            </strong>

                                            <small>

                                                {{ $user->email }}

                                            </small>

                                            @if ($akunSendiri)

                                                <span class="ma-self-label">
                                                    Akun Anda
                                                </span>

                                            @endif

                                        </div>

                                    </div>

                                </td>


                                {{-- =========================
                                     NOMOR IDENTITAS
                                     ========================= --}}

                                <td>

                                    <span class="ma-identity-number">

                                        {{ $user->identity_number ?: '—' }}

                                    </span>

                                </td>


                                {{-- =========================
                                     ROLE PENGGUNA
                                     ========================= --}}

                                <td>

                                    <span
                                        class="ma-role-badge ma-role-{{ $roleClass }}"
                                    >

                                        {{ $namaRolePengguna }}

                                    </span>

                                </td>


                                {{-- =========================
                                     STATUS AKUN
                                     ========================= --}}

                                <td>

                                    @if ($user->is_active)

                                        <span class="ma-status-badge ma-status-active">

                                            <span class="ma-status-dot"></span>

                                            Aktif

                                        </span>

                                    @else

                                        <span class="ma-status-badge ma-status-inactive">

                                            <span class="ma-status-dot"></span>

                                            Nonaktif

                                        </span>

                                    @endif

                                </td>


                                {{-- =========================
                                     TANGGAL TERDAFTAR
                                     ========================= --}}

                                <td>

                                    <span class="ma-date-text">

                                        {{ $user->created_at?->format('d/m/Y') ?? '—' }}

                                    </span>

                                </td>


                                {{-- =========================
                                     AKSI LANGSUNG
                                     ========================= --}}

                                <td class="ma-action-cell">

                                    <div class="ma-direct-actions">

                                        @if ($bolehKelolaAkun)

                                            {{-- EDIT AKUN --}}

                                            <a
                                                href="{{ route('admin.manajemen-akun.edit', $user->id) }}"
                                                class="ma-direct-btn ma-direct-edit"
                                                aria-label="Edit akun {{ $user->name }}"
                                            >

                                                <svg
                                                    width="15"
                                                    height="15"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.9"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    aria-hidden="true"
                                                >
                                                    <path d="M12 20h9"></path>
                                                    <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"></path>
                                                </svg>

                                                <span>
                                                    Edit Akun
                                                </span>

                                            </a>


                                            {{-- AKTIFKAN / NONAKTIFKAN --}}

                                            @unless ($akunSendiri)

                                                <button
                                                    type="button"
                                                    class="ma-direct-btn {{ $user->is_active ? 'ma-direct-deactivate' : 'ma-direct-activate' }}"
                                                    data-ma-status-button
                                                    data-user-name="{{ $user->name }}"
                                                    data-user-active="{{ $user->is_active ? '1' : '0' }}"
                                                    data-status-url="{{ route('admin.manajemen-akun.toggle-status', $user->id) }}"
                                                    aria-label="{{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $user->name }}"
                                                >

                                                    <svg
                                                        width="15"
                                                        height="15"
                                                        viewBox="0 0 24 24"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        stroke-width="1.9"
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        aria-hidden="true"
                                                    >

                                                        @if ($user->is_active)

                                                            <path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path>
                                                            <path d="M12 2v10"></path>

                                                        @else

                                                            <circle cx="12" cy="12" r="9"></circle>
                                                            <path d="m8 12 3 3 5-6"></path>

                                                        @endif

                                                    </svg>

                                                    <span>

                                                        {{ $user->is_active
                                                            ? 'Nonaktifkan Akun'
                                                            : 'Aktifkan Akun' }}

                                                    </span>

                                                </button>

                                            @else

                                                <span
                                                    class="ma-direct-self"
                                                    title="Akun yang sedang digunakan tidak dapat dinonaktifkan sendiri"
                                                >
                                                    Akun Anda
                                                </span>

                                            @endunless

                                        @else

                                            <span
                                                class="ma-direct-self"
                                                title="Anda tidak memiliki kewenangan untuk mengelola akun ini"
                                            >
                                                Akses Terbatas
                                            </span>

                                        @endif

                                    </div>

                                </td>

                            </tr>

                        @empty

                            <tr>

                                <td colspan="6">

                                    <div class="ma-empty-state">

                                        <div class="ma-empty-icon">

                                            <svg
                                                width="32"
                                                height="32"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                aria-hidden="true"
                                            >
                                                <circle cx="11" cy="11" r="7"></circle>
                                                <path d="m20 20-4-4"></path>
                                            </svg>

                                        </div>

                                        <strong>
                                            Tidak Ada Pengguna Ditemukan
                                        </strong>

                                        <p>
                                            Belum ada akun yang sesuai
                                            dengan pencarian atau filter
                                            yang dipilih.
                                        </p>

                                        <a
                                            href="{{ route('admin.manajemen-akun.index') }}"
                                            class="ma-btn ma-btn-reset"
                                        >
                                            Tampilkan Semua Akun
                                        </a>

                                    </div>

                                </td>

                            </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            {{-- =================================================
                 9. PAGINATION
                 ================================================= --}}

            @if ($pengguna->hasPages())
                @php
                    $pengguna->withQueryString();
                @endphp

                <nav class="ma-pagination ma-pagination-custom" aria-label="Navigasi halaman pengguna">
                    @if ($pengguna->onFirstPage())
                        <span class="ma-pagination-disabled" aria-disabled="true">
                            ← Sebelumnya
                        </span>
                    @else
                        <a class="ma-pagination-link" href="{{ $pengguna->previousPageUrl() }}" rel="prev">
                            ← Sebelumnya
                        </a>
                    @endif

                    <span class="ma-pagination-information" aria-live="polite">
                        Halaman {{ $pengguna->currentPage() }} dari {{ $pengguna->lastPage() }}
                    </span>

                    @if ($pengguna->hasMorePages())
                        <a class="ma-pagination-link" href="{{ $pengguna->nextPageUrl() }}" rel="next">
                            Selanjutnya →
                        </a>
                    @else
                        <span class="ma-pagination-disabled" aria-disabled="true">
                            Selanjutnya →
                        </span>
                    @endif
                </nav>
            @else
                <div class="ma-pagination ma-pagination-single">
                    <span class="ma-pagination-info">
                        Total <strong>{{ $pengguna->total() }}</strong> akun
                    </span>
                </div>
            @endif

        </article>

    </section>


    {{-- =====================================================
         10. MODAL KONFIRMASI STATUS AKUN
         ===================================================== --}}

    <div
        class="ma-confirm-overlay"
        id="maConfirmOverlay"
        hidden
    >

        <div
            class="ma-confirm-dialog"
            role="dialog"
            aria-modal="true"
            aria-labelledby="maConfirmTitle"
            aria-describedby="maConfirmDescription"
            tabindex="-1"
        >

            {{-- IKON KONFIRMASI --}}

            <div
                class="ma-confirm-icon"
                id="maConfirmIcon"
            >

                <svg
                    width="27"
                    height="27"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.7"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true"
                >
                    <path d="M12 9v4"></path>
                    <path d="M12 17h.01"></path>
                    <path d="M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"></path>
                </svg>

            </div>


            {{-- JUDUL KONFIRMASI --}}

            <h2 id="maConfirmTitle">

                Konfirmasi Status Akun

            </h2>


            {{-- DESKRIPSI --}}

            <p
                class="ma-confirm-description"
                id="maConfirmDescription"
            >

                Apakah Anda yakin ingin mengubah status akun?

            </p>


            {{-- IDENTITAS AKUN --}}

            <div class="ma-confirm-user">

                <span>
                    Akun Pengguna
                </span>

                <strong id="maConfirmUserName">
                    -
                </strong>

            </div>


            {{-- KETERANGAN PERUBAHAN STATUS --}}

            <p
                class="ma-confirm-note"
                id="maConfirmNote"
            >

                Perubahan status akan memengaruhi
                akses pengguna ke CampusCare.

            </p>


            {{-- FORM KONFIRMASI --}}

            <form
                method="POST"
                action=""
                id="maConfirmForm"
            >

                @csrf
                @method('PATCH')

                <div class="ma-confirm-footer">

                    <button
                        type="button"
                        class="ma-confirm-cancel"
                        id="maConfirmCancel"
                    >
                        Batal
                    </button>

                    <button
                        type="submit"
                        class="ma-confirm-submit"
                        id="maConfirmSubmit"
                    >
                        Konfirmasi
                    </button>

                </div>

            </form>

        </div>

    </div>

</div>

@endsection
