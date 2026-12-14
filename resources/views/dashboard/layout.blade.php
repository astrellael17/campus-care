<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        @yield('title', 'Dashboard CampusCare')
    </title>

    <!-- =====================================
         FAVICON CAMPUSCARE
         ===================================== -->

    <link rel="icon" type="image/png"
        href="{{ asset('images/logo_campuscare.png') }}">

    <!-- =====================================
         FONT DM SANS
         ===================================== -->

    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap">

    <!-- =====================================
         CSS DAN JAVASCRIPT DASHBOARD
         ===================================== -->

    @vite(['resources/css/dashboard.css', 'resources/js/dashboard.js'])

    {{-- Aset khusus masing-masing halaman. --}}

    @stack('styles')

    {{-- JavaScript utama CampusCare. --}}

    @vite('resources/js/app.js')

    <!-- =====================================
         PENYESUAIAN KHUSUS LOGO CAMPUSCARE
         ===================================== -->

    <style>
        header.dashboard-navbar .dashboard-brand {
            cursor: default;
        }

        header.dashboard-navbar .dashboard-brand > .dashboard-logo {
            object-fit: contain;
            object-position: center;
            transform: scale(1.40);
            transform-origin: center;
            flex-shrink: 0;
            cursor: default;
        }

        header.dashboard-navbar .dashboard-brand > span {
            cursor: default;
        }
    </style>

</head>

@php

    /*
    |--------------------------------------------------------------------------
    | 1. INFORMASI AKUN YANG SEDANG LOGIN
    |--------------------------------------------------------------------------
    */

    $layoutUser = auth()->user();

    $layoutRoleAktif = $layoutUser?->role?->name;

    /*
    |--------------------------------------------------------------------------
    | 2. NAMA TAMPILAN ROLE INTERNAL
    |--------------------------------------------------------------------------
    */

    $layoutNamaRole = [
        'divisi_riset' => 'Divisi Riset',
        'admin' => 'Administrator',
        'divisi_penanganan' => 'Divisi Penanganan',
    ];

    $layoutJudulRole = $layoutNamaRole[$layoutRoleAktif] ?? 'Petugas';

    /*
    |--------------------------------------------------------------------------
    | 3. CLASS BODY BERDASARKAN ROLE
    |--------------------------------------------------------------------------
    */

    $layoutBodyClass = match ($layoutRoleAktif) {
        'divisi_riset' => 'role-divisi-riset',

        'admin' => 'role-admin',

        'divisi_penanganan' => 'role-divisi-penanganan',

        default => '',
    };

    /*
    |--------------------------------------------------------------------------
    | 4. DAFTAR MODUL DASHBOARD CAMPUSCARE
    |--------------------------------------------------------------------------
    */

    $layoutDaftarModul = [
        'dashboard' => [
            'label' => 'Dashboard',

            'route' => 'dashboard.index',

            'active' => ['dashboard.index', 'admin.dashboard'],

            'enabled' => true,
        ],

        'data_pengaduan' => [
            'label' => 'Data Pengaduan',

            'route' => 'dashboard.data-pengaduan',

            'active' => [
                'dashboard.data-pengaduan',
                'dashboard.data-pengaduan.*'
            ],

            'enabled' => true,
        ],

        'monitoring' => [
            'label' => 'Monitoring Penanganan',

            'route' => 'dashboard.monitoring-penanganan',

            'active' => ['dashboard.monitoring-penanganan'],

            'enabled' => true,
        ],

        'konsultasi' => [
            'label' => 'Manajemen Pendampingan',

            'route' => 'dashboard.konsultasi.index',

            'active' => ['dashboard.konsultasi.*'],

            'enabled' => true,
        ],

        'statistik' => [
            'label' => 'Statistik Laporan',

            'route' => 'penanganan.statistik-laporan',

            'active' => ['penanganan.statistik-laporan'],

            'enabled' => true,
        ],

        'manajemen_akun' => [
            'label' => 'Manajemen Akun',

            'route' => 'admin.manajemen-akun.index',

            'active' => ['admin.manajemen-akun.*'],

            'enabled' => true,
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | 5. HAK AKSES MENU BERDASARKAN ROLE
    |--------------------------------------------------------------------------
    */

    $layoutHakAksesMenu = [

        // =====================================
        // A. DIVISI RISET
        // =====================================

        'divisi_riset' => [
            'dashboard',
            'statistik'
        ],

        // =====================================
        // B. ADMINISTRATOR
        // =====================================

        'admin' => [
            'dashboard',
            'manajemen_akun'
        ],

        // =====================================
        // C. DIVISI PENANGANAN
        // =====================================

        'divisi_penanganan' => [
            'dashboard',
            'data_pengaduan',
            'monitoring',
            'konsultasi',
            'statistik'
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | 6. SUSUN MENU SESUAI ROLE AKTIF
    |--------------------------------------------------------------------------
    */

    $layoutMenu = [];

    foreach ($layoutHakAksesMenu[$layoutRoleAktif] ?? [] as $layoutKodeModul) {
        if (isset($layoutDaftarModul[$layoutKodeModul])) {
            $layoutMenu[] = $layoutDaftarModul[$layoutKodeModul];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 7. INISIAL NAMA AKUN
    |--------------------------------------------------------------------------
    */

    $layoutInisial = mb_strtoupper(
        mb_substr(trim($layoutUser?->name ?? ''), 0, 1)
    );

    if ($layoutInisial === '') {
        $layoutInisial = 'P';
    }

@endphp

<body class="{{ $layoutBodyClass }}">

    <!-- =====================================
         8. TOP NAVBAR CAMPUSCARE
         ===================================== -->

    <header class="dashboard-navbar">

        <div class="navbar-brand-area">

            <!-- =====================================
                 TOGGLE SIDEBAR MOBILE
                 ===================================== -->

            <button
                type="button"
                id="sidebarToggle"
                class="sidebar-toggle"
                aria-label="Buka menu"
                aria-controls="dashboardSidebar"
                aria-expanded="false"
            >

                ☰

            </button>

            <!-- =====================================
                 LOGO CAMPUSCARE
                 BRANDING NON-INTERAKTIF
                 ===================================== -->

            <div class="dashboard-brand">

                <img
                    src="{{ asset('images/logo_campuscare.png') }}"
                    alt=""
                    class="dashboard-logo"
                    width="43"
                    height="43"
                >

                <span>

                    CampusCare<span class="brand-dot">.</span>

                </span>

            </div>

        </div>

        <!-- =====================================
             9. BAGIAN KANAN NAVBAR
             ===================================== -->

        <div class="navbar-right">

            <!-- =====================================
                 PROFIL AKUN
                 ===================================== -->

            <div class="navbar-role">

                <span class="role-avatar" aria-hidden="true">

                    {{ $layoutInisial }}

                </span>

                <div>

                    <strong>

                        {{ $layoutUser?->name ?? 'Petugas' }}

                    </strong>

                    <small>

                        {{ $layoutJudulRole }}

                    </small>

                </div>

            </div>

            <!-- =====================================
                 TOMBOL LOGOUT
                 ===================================== -->

            <form method="POST" action="{{ route('logout') }}">

                @csrf

                <button type="submit" class="logout-button">

                    Keluar

                </button>

            </form>

        </div>

    </header>

    <!-- =====================================
         10. KONTAINER UTAMA DASHBOARD
         ===================================== -->

    <div class="dashboard-container">

        <!-- =====================================
             11. SIDEBAR DASHBOARD
             ===================================== -->

        <aside class="dashboard-sidebar" id="dashboardSidebar">

            <!-- =====================================
                 JUDUL MENU SIDEBAR
                 ===================================== -->

            <div class="sidebar-label">

                MENU {{ mb_strtoupper($layoutJudulRole) }}

            </div>

            <!-- =====================================
                 NAVIGASI SESUAI HAK AKSES
                 ===================================== -->

            <nav class="sidebar-menu" aria-label="Navigasi petugas">

                @foreach ($layoutMenu as $layoutItem)

                    @php

                        /*
                        |--------------------------------------------------------------------------
                        | A. IDENTIFIKASI ROUTE MENU
                        |--------------------------------------------------------------------------
                        */

                        $layoutNamaRoute = $layoutItem['route'];

                        /*
                        |--------------------------------------------------------------------------
                        | B. PERIKSA KETERSEDIAAN ROUTE
                        |--------------------------------------------------------------------------
                        */

                        $layoutMenuEnabled =
                            $layoutItem['enabled'] === true &&
                            \Illuminate\Support\Facades\Route::has($layoutNamaRoute);

                        /*
                        |--------------------------------------------------------------------------
                        | C. TENTUKAN MENU AKTIF
                        |--------------------------------------------------------------------------
                        */

                        $layoutMenuAktif =
                            request()->routeIs(...$layoutItem['active']);

                        /*
                        |--------------------------------------------------------------------------
                        | D. URL MENU
                        |--------------------------------------------------------------------------
                        */

                        $layoutMenuHref =
                            $layoutMenuEnabled
                                ? route($layoutNamaRoute)
                                : null;

                    @endphp

                    @if ($layoutMenuEnabled)

                        <!-- =====================================
                             MENU YANG TERSEDIA
                             ===================================== -->

                        <a
                            href="{{ $layoutMenuHref }}"
                            class="sidebar-link {{ $layoutMenuAktif ? 'active' : '' }}"
                            @if ($layoutMenuAktif)
                                aria-current="page"
                            @endif
                        >

                            <span>

                                {{ $layoutItem['label'] }}

                            </span>

                        </a>

                    @else

                        <!-- =====================================
                             MENU BELUM TERSEDIA
                             ===================================== -->

                        <span
                            class="sidebar-link sidebar-disabled"
                            aria-disabled="true"
                            title="Akses modul belum diaktifkan"
                        >

                            <span>

                                {{ $layoutItem['label'] }}

                            </span>

                            <small>

                                Segera

                            </small>

                        </span>

                    @endif

                @endforeach

            </nav>

            <!-- =====================================
                 12. BAGIAN BAWAH SIDEBAR
                 ===================================== -->

            <div class="sidebar-bottom">

                <p>

                    Bersama menciptakan kampus
                    yang lebih aman dan sehat.

                </p>

                <div class="sidebar-small-line"></div>

            </div>

        </aside>

        <!-- =====================================
             13. KONTEN UTAMA DASHBOARD
             ===================================== -->

        <main class="dashboard-main">

            @yield('content')

        </main>

    </div>

    <!-- =====================================
         14. BACKDROP SIDEBAR MOBILE
         ===================================== -->

    <div id="sidebarBackdrop" class="sidebar-backdrop" hidden></div>

    {{-- JavaScript tambahan apabila diperlukan. --}}

    @stack('scripts')

</body>

</html>
