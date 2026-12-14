<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | CampusCare</title>

    <!-- Bootstrap -->
    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@4.3.1/dist/css/bootstrap.min.css"
    >

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap"
        rel="stylesheet"
    >

    <!-- CampusCare CSS -->
    @vite('resources/css/login.css')
</head>

<body>

    <!-- ==============================================
         LOGIN PAGE
         ============================================== -->

    <div class="page-wrapper">

        <div class="login-shell">

            <div class="login-container">

                <!-- ======================================
                     LEFT SECTION
                     ====================================== -->

                <div class="login-left">

                    <!-- BRAND -->

                    <header class="login-header">
                        <div class="brand" style="cursor: default;">

                            <img
                                src="{{ asset('images/logo_campuscare.png') }}"
                                alt="Logo CampusCare"
                                class="brand-logo"
                            >

                            <span class="brand-text" aria-hidden="true">
                                <span class="brand-campus">Campus</span><span class="brand-care">Care</span>
                            </span>

                        </div>

                    </header>


                    <!-- LOGIN CONTENT -->

                    <main class="login-content">

                        <!-- WELCOME -->

                        <div class="welcome-label">
                            Selamat datang kembali
                        </div>

                        <h1 class="login-title">
                            Senang melihatmu<br>
                            <span>kembali.</span>
                        </h1>

                        <p class="login-description">
                            Masuk untuk melanjutkan cerita dan
                            memantau bantuanmu di CampusCare.
                        </p>


                        <!-- ==================================
                             SESSION STATUS
                             ================================== -->

                        @if (session('status'))

                            <div
                                class="alert alert-success"
                                role="status"
                            >
                                {{ session('status') }}
                            </div>

                        @endif


                        <!-- ==================================
                             GENERAL AUTH ERRORS
                             ================================== -->

                        @if ($errors->has('auth'))

                            <div
                                class="alert alert-danger"
                                role="alert"
                            >
                                {{ $errors->first('auth') }}
                            </div>

                        @endif


                        <!-- ==================================
                             LOGIN FORM
                             ================================== -->

                            <form
                                method="POST"
                                action="{{ route('login.store') }}"
                                id="loginForm"
                                novalidate
                            >

                            @csrf


                            <!-- EMAIL -->

                            <div class="form-group">

                                <label for="email">
                                    Email
                                </label>

                                <div class="input-wrapper">

                                    <span
                                        class="input-icon"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            width="19"
                                            height="19"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <rect
                                                x="3"
                                                y="5"
                                                width="18"
                                                height="14"
                                                rx="2"
                                            />

                                            <path d="m3 7 9 6 9-6" />
                                        </svg>
                                    </span>

                                    <input
                                        type="email"
                                        id="email"
                                        name="email"
                                        class="login-input"
                                        placeholder="nama@email.com"
                                        value="{{ old('email') }}"
                                        autocomplete="email"
                                        maxlength="255"
                                        aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                        @error('email')
                                            aria-describedby="email-error"
                                        @enderror
                                        required
                                        autofocus
                                    >

                                </div>

                                @error('email')

                                    <div
                                        class="login-error"
                                        id="email-error"
                                        role="alert"
                                    >
                                        {{ $message }}
                                    </div>

                                @enderror

                            </div>


                            <!-- PASSWORD -->

                            <div class="form-group">

                                <label for="password">
                                    Kata sandi
                                </label>

                                <div class="input-wrapper">

                                    <span
                                        class="input-icon"
                                        aria-hidden="true"
                                    >
                                        <svg
                                            xmlns="http://www.w3.org/2000/svg"
                                            width="19"
                                            height="19"
                                            viewBox="0 0 24 24"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="1.8"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        >
                                            <rect
                                                x="4"
                                                y="10"
                                                width="16"
                                                height="11"
                                                rx="2"
                                            />

                                            <path d="M8 10V7a4 4 0 0 1 8 0v3" />

                                            <circle
                                                cx="12"
                                                cy="15.5"
                                                r="1"
                                            />
                                        </svg>
                                    </span>

                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        class="login-input"
                                        placeholder="Masukkan kata sandi"
                                        autocomplete="current-password"
                                        aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                        @error('password')
                                            aria-describedby="password-error"
                                        @enderror
                                        required
                                    >

                                    <button
                                        type="button"
                                        class="toggle-password"
                                        id="togglePassword"
                                        aria-label="Tampilkan kata sandi"
                                        aria-pressed="false"
                                    >
                                        Lihat
                                    </button>

                                </div>

                                @error('password')

                                    <div
                                        class="login-error"
                                        id="password-error"
                                        role="alert"
                                    >
                                        {{ $message }}
                                    </div>

                                @enderror

                            </div>


                            <!-- SUBMIT LOGIN -->

                            <button
                                type="submit"
                                class="btn-login"
                                id="loginSubmit"
                            >
                                Masuk ke CampusCare

                                <span aria-hidden="true">
                                    →
                                </span>
                            </button>

                        </form>


                        <!-- REGISTER LINK -->

                        <div class="register-text">

                            Belum punya akun?

                            <a href="{{ route('register') }}">
                                Daftar sekarang
                            </a>

                        </div>


                        <!-- BACK TO HOME -->

                        <div class="back-container">

                            <a
                                href="{{ url('/') }}"
                                class="back-home"
                            >
                                ← Kembali ke beranda
                            </a>

                        </div>

                    </main>


                    <!-- FOOTER -->

                    <footer class="login-footer">

                        &copy; {{ date('Y') }} CampusCare.
                        Semua hak dilindungi.

                    </footer>

                </div>


                <!-- ======================================
                     RIGHT SECTION
                     ====================================== -->

                <aside class="login-right">

                    <div class="image-container">

                        <!-- BACKGROUND IMAGE -->

                        <img
                            src="{{ asset('images/login_bg.png') }}"
                            alt="Lingkungan kampus dengan buku"
                            class="login-image"
                        >


                        <!-- MESSAGE CARD -->

                        <div class="message-card">

                            <div
                                class="message-icon"
                                aria-hidden="true"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    width="27"
                                    height="27"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                >
                                    <path
                                        d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8c2.2 2.2 8.9 8.5 8.9 8.5s6.7-6.3 8.8-8.5a5.5 5.5 0 0 0 0-7.8Z"
                                        transform="translate(0 3) scale(1 .84)"
                                    />
                                </svg>
                            </div>

                            <h2 class="message-title">
                                Ruang aman<br>
                                dimulai <span>dari sini.</span>
                            </h2>

                            <p class="message-description">
                                Satu langkah kecil hari ini bisa
                                membantumu merasa lebih didengar,
                                lebih tenang, dan lebih kuat.
                            </p>

                            <div
                                class="message-line"
                                aria-hidden="true"
                            ></div>

                        </div>

                    </div>

                </aside>

            </div>

        </div>

    </div>


    <!-- ==============================================
         POP-UP REGISTRASI BERHASIL
         ============================================== -->

    @if (session('registration_success'))

        <div
            id="registrationSuccessOverlay"
            class="registration-success-overlay"
        >

            <div
                class="registration-success-popup"
                role="status"
                aria-live="polite"
            >

                <div class="registration-success-icon">

                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="34"
                        height="34"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="12" r="10"/>
                        <path d="m8 12 3 3 5-6"/>
                    </svg>

                </div>

                <h2>
                    Registrasi Berhasil!
                </h2>

                <p>
                    {{ session('registration_success') }}
                </p>

            </div>

        </div>

    @endif


    <!-- CAMPUSCARE JAVASCRIPT -->

    @vite('resources/js/login.js')

</body>
</html>
