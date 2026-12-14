@php

    /*
    |--------------------------------------------------------------------------
    | URL NAVIGASI
    |--------------------------------------------------------------------------
    */

    $ccUrlBeranda = route('home');

    $ccUrlPengaduan = route('pengaduan.index');

    $ccUrlKonsultasi = route('konsultasi.index');

    $ccUrlTracking = route('tracking.index');


    /*
    |--------------------------------------------------------------------------
    | MENU AKTIF
    |--------------------------------------------------------------------------
    */

    $ccMenuBeranda = request()->routeIs('home');

    $ccMenuPengaduan = request()->routeIs(
        'pengaduan.*'
    );

    $ccMenuKonsultasi = request()->routeIs(
        'konsultasi.*'
    );

    $ccMenuTracking = request()->routeIs(
        'tracking.*'
    );


    /*
    |--------------------------------------------------------------------------
    | INFORMASI DAN HAK AKSES PENGGUNA
    |--------------------------------------------------------------------------
    */

    $ccUser = auth()->user();

    $ccRole = $ccUser
        ? data_get($ccUser, 'role')
        : null;

    $ccRoleName = is_string($ccRole)
        ? $ccRole
        : data_get($ccRole, 'name');


    // Notifikasi hanya ditampilkan untuk akun Pengguna
    // yang sudah login dan berstatus aktif.

    $ccIsPengguna = $ccUser
        && $ccUser->is_active
        && strtolower((string) $ccRoleName) === 'pengguna';

    // Hak akses menu mengikuti ketentuan KonsultasiController.
    // Riwayat lama tetap memberikan akses meskipun tanpa pengaduan.
    $ccBolehAksesPendampingan = false;

    if ($ccIsPengguna) {
        $ccUserId = (int) $ccUser->id;

        $ccBolehAksesPendampingan = \App\Models\PermintaanKonsultasi::query()
            ->where('user_id', $ccUserId)
            ->exists()
            || \App\Models\Pengaduan::query()
                ->where('user_id', $ccUserId)
                ->where('hubungan_dengan_korban', 'korban')
                ->where('membutuhkan_pendampingan', true)
                ->whereHas('hasilDass21', function ($query) use ($ccUserId) {
                    $query->where('user_id', $ccUserId);
                })
                ->exists();
    }


    /*
    |--------------------------------------------------------------------------
    | DATA NOTIFIKASI PENGGUNA
    |--------------------------------------------------------------------------
    |
    | Menggunakan Laravel Database Notifications.
    | Jika relasi atau tabel belum tersedia,
    | navbar tetap bisa ditampilkan.
    |
    */

    $ccNotifications = collect();

    $ccUnreadCount = 0;

    if (
        $ccIsPengguna &&
        method_exists($ccUser, 'notifications') &&
        method_exists($ccUser, 'unreadNotifications') &&
        \Illuminate\Support\Facades\Schema::hasTable(
            'notifications'
        )
    ) {

        $ccNotifications = $ccUser
            ->notifications()
            ->latest()
            ->limit(20)
            ->get();

        $ccUnreadCount = $ccUser
            ->unreadNotifications()
            ->count();

    }

@endphp


{{-- ============================================================
     1. NAVBAR UTAMA
     ============================================================ --}}

<header class="cc-navbar" id="campuscareNavbar">

    <div class="cc-navbar-container">

        {{-- ====================================================
             2. LOGO CAMPUSCARE
             ==================================================== --}}

        <a
            href="{{ $ccUrlBeranda }}"
            class="cc-navbar-brand"
            aria-label="CampusCare - Beranda"
        >

            <img
                src="{{ asset('images/logo_campuscare.png') }}"
                alt="Logo CampusCare"
                class="cc-navbar-logo"
                width="42"
                height="42"
            >

            <span class="cc-navbar-brand-name">
                CampusCare
            </span>

        </a>


        {{-- ====================================================
             3. MENU NAVIGASI DESKTOP DAN MOBILE
             ==================================================== --}}

        <nav
            class="cc-navbar-menu"
            id="ccNavbarMenu"
            aria-label="Navigasi utama CampusCare"
        >

            {{-- BERANDA --}}

            <a
                href="{{ $ccUrlBeranda }}"
                class="cc-navbar-link {{ $ccMenuBeranda ? 'active' : '' }}"
                @if ($ccMenuBeranda)
                    aria-current="page"
                @endif
            >
                Beranda
            </a>


            {{-- PENGADUAN --}}

            <a
                href="{{ $ccUrlPengaduan }}"
                class="cc-navbar-link {{ $ccMenuPengaduan ? 'active' : '' }}"
                @if ($ccMenuPengaduan)
                    aria-current="page"
                @endif
            >
                Pengaduan
            </a>


            {{-- PENDAMPINGAN PSIKOLOGIS --}}

            @if ($ccBolehAksesPendampingan)
                <a
                    href="{{ $ccUrlKonsultasi }}"
                    class="cc-navbar-link {{ $ccMenuKonsultasi ? 'active' : '' }}"
                    @if ($ccMenuKonsultasi)
                        aria-current="page"
                    @endif
                >
                    Pendampingan
                </a>
            @endif


            {{-- TRACKING --}}

            <a
                href="{{ $ccUrlTracking }}"
                class="cc-navbar-link {{ $ccMenuTracking ? 'active' : '' }}"
                @if ($ccMenuTracking)
                    aria-current="page"
                @endif
            >
                Tracking
            </a>

        </nav>


        {{-- ====================================================
             4. AREA AKUN DAN NOTIFIKASI
             ==================================================== --}}

        <div class="cc-navbar-actions">

            @guest

                {{-- ============================================
                     PENGUNJUNG BELUM LOGIN
                     ============================================ --}}

                <a
                    href="{{ route('login') }}"
                    class="cc-navbar-login"
                >
                    Masuk
                </a>

                @if (Route::has('register'))

                    <a
                        href="{{ route('register') }}"
                        class="cc-navbar-register"
                    >
                        Daftar
                    </a>

                @endif

            @else

                {{-- ============================================
                     5. NOTIFIKASI KHUSUS PENGGUNA
                     ============================================ --}}

                @if ($ccIsPengguna)

                    <div
                        class="cc-notification-wrapper"
                        id="notificationWrapper"
                        data-poll-url="{{ route('notifikasi.poll') }}"
                        data-csrf-token="{{ csrf_token() }}"
                    >

                        {{-- TOMBOL LONCENG --}}

                        <button
                            type="button"
                            class="cc-notification-button"
                            id="notificationBell"
                            aria-label="Buka notifikasi"
                            aria-controls="notificationDropdown"
                            aria-expanded="false"
                            aria-haspopup="true"
                        >

                            <svg
                                width="22"
                                height="22"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >

                                <path
                                    d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"
                                />

                                <path d="M10 21h4"/>

                            </svg>


                            {{-- JUMLAH NOTIFIKASI BELUM DIBACA --}}

                            <span
                                class="cc-notification-count"
                                id="notificationCount"
                                @if ($ccUnreadCount === 0)
                                    hidden
                                @endif
                            >

                                {{ $ccUnreadCount > 99
                                    ? '99+'
                                    : $ccUnreadCount }}

                            </span>

                        </button>


                        {{-- ====================================
                             6. DROPDOWN NOTIFIKASI
                             ==================================== --}}

                        <div
                            class="cc-notification-dropdown"
                            id="notificationDropdown"
                            hidden
                        >

                            {{-- HEADER NOTIFIKASI --}}

                            <div
                                class="cc-notification-dropdown-header"
                            >

                                <h3>
                                    Notifikasi
                                </h3>

                                <span
                                    class="cc-unread-label"
                                    id="notificationUnreadLabel"
                                >

                                    {{ $ccUnreadCount }}
                                    belum dibaca

                                </span>

                            </div>


                            {{-- =================================
                                 7. DAFTAR NOTIFIKASI
                                 ================================= --}}

                            <div
                                class="cc-notification-list"
                                id="notificationList"
                            >

                                @forelse ($ccNotifications as $ccItem)

                                    @php

                                        $ccData = $ccItem->data ?? [];

                                        /*
                                         * Mengambil judul dan pesan
                                         * dari data notifikasi.
                                         */

                                        $ccTitle =
                                            $ccData['judul']
                                            ?? $ccData['title']
                                            ?? 'Pembaruan Pengaduan';

                                        $ccMessage =
                                            $ccData['pesan']
                                            ?? $ccData['message']
                                            ?? 'Terdapat informasi terbaru mengenai pengaduan Anda.';


                                        /*
                                         * Status baca notifikasi.
                                         */

                                        $ccIsUnread =
                                            is_null($ccItem->read_at);

                                    @endphp


                                    {{-- ITEM NOTIFIKASI --}}

                                    <form
                                        method="POST"
                                        action="{{ route(
                                            'notifikasi.open',
                                            ['notification' => $ccItem->id]
                                        ) }}"
                                        class="cc-notification-item-form"
                                    >

                                        @csrf

                                        <button
                                            type="submit"
                                            class="cc-notification-item {{ $ccIsUnread ? 'unread' : 'read' }}"
                                            data-notification-id="{{ $ccItem->id }}"
                                            data-notification-read="{{ $ccIsUnread ? 'false' : 'true' }}"
                                            aria-label="Buka notifikasi: {{ $ccTitle }}"
                                        >

                                            {{-- IKON NOTIFIKASI --}}

                                            <div
                                                class="cc-notification-item-icon"
                                                aria-hidden="true"
                                            >

                                                <svg
                                                    width="19"
                                                    height="19"
                                                    viewBox="0 0 24 24"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    stroke-width="1.8"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                >

                                                    <path
                                                        d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"
                                                    />

                                                    <path d="M10 21h4"/>

                                                </svg>

                                            </div>


                                            {{-- ISI NOTIFIKASI --}}

                                            <div
                                                class="cc-notification-item-content"
                                            >

                                                <h4>
                                                    {{ $ccTitle }}
                                                </h4>

                                                <p>
                                                    {{ $ccMessage }}
                                                </p>

                                                <time
                                                    datetime="{{ $ccItem->created_at?->toIso8601String() }}"
                                                >

                                                    {{ $ccItem->created_at
                                                        ? $ccItem->created_at
                                                            ->copy()
                                                            ->timezone('Asia/Jakarta')
                                                            ->translatedFormat('d M Y, H:i')
                                                        : '-'
                                                    }}

                                                    WIB

                                                </time>

                                            </div>


                                            {{-- PENANDA BELUM DIBACA --}}

                                            @if ($ccIsUnread)

                                                <span
                                                    class="cc-notification-unread-dot"
                                                    aria-label="Belum dibaca"
                                                ></span>

                                            @endif

                                        </button>

                                    </form>

                                @empty

                                    {{-- BELUM ADA NOTIFIKASI --}}

                                    <div
                                        class="cc-notification-empty"
                                        id="notificationEmpty"
                                    >

                                        <div
                                            class="cc-notification-empty-icon"
                                            aria-hidden="true"
                                        >

                                            <svg
                                                width="23"
                                                height="23"
                                                viewBox="0 0 24 24"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            >

                                                <path
                                                    d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"
                                                />

                                                <path d="M10 21h4"/>

                                            </svg>

                                        </div>

                                        <strong>
                                            Belum Ada Notifikasi
                                        </strong>

                                        <p>
                                            Pembaruan status pengaduan
                                            akan ditampilkan di sini.
                                        </p>

                                    </div>

                                @endforelse

                            </div>

                            {{-- FOOTER DROPDOWN DIHAPUS
                                 Sesuai revisi:
                                 Tidak ada tombol Lihat Tracking Pengaduan.
                            --}}

                        </div>

                    </div>

                @endif


                {{-- ============================================
                     8. TOMBOL LOGOUT
                     ============================================ --}}

                <form
                    method="POST"
                    action="{{ route('logout') }}"
                    class="cc-navbar-logout-form"
                >

                    @csrf

                    <button
                        type="submit"
                        class="cc-navbar-logout"
                    >

                        Keluar

                        <span aria-hidden="true">
                            →
                        </span>

                    </button>

                </form>

            @endguest

        </div>


        {{-- ====================================================
             9. TOMBOL HAMBURGER MOBILE
             ==================================================== --}}

        <button
            type="button"
            class="cc-navbar-toggle"
            id="ccNavbarToggle"
            aria-label="Buka menu navigasi"
            aria-controls="ccNavbarMenu"
            aria-expanded="false"
        >

            <span></span>
            <span></span>
            <span></span>

        </button>

    </div>

</header>


{{-- ============================================================
     10. WADAH TOAST NOTIFIKASI
     ============================================================ --}}

@if ($ccIsPengguna)

    <div
        class="cc-toast-container"
        id="notificationToastContainer"
        role="region"
        aria-label="Pemberitahuan CampusCare"
        aria-live="polite"
        aria-atomic="false"
        data-toast-duration="5000"
    ></div>

@endif
