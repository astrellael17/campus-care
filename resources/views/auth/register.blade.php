<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | CampusCare</title>

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap@4.3.1/dist/css/bootstrap.min.css"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    @vite([
        'resources/css/login.css',
        'resources/css/register.css'
    ])
</head>

<body class="register-page">

    <div class="page-wrapper">
        <div class="login-shell">
            <div class="login-container">

                <!-- ======================================
                     LEFT SECTION
                     ====================================== -->

                <div class="login-left">

                    <!-- LOGO DAN NAMA CAMPUSCARE -->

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

                    <!-- REGISTER CONTENT -->

                    <main class="login-content">

                        <div class="welcome-label">
                            Bergabung dengan CampusCare
                        </div>

                        <h1 class="login-title">
                            Mulai dengan membuat<br>
                            <span>akun.</span>
                        </h1>

                        <!-- SESSION STATUS -->

                        @if (session('status'))
                            <div class="alert alert-success" role="status">
                                {{ session('status') }}
                            </div>
                        @endif

                        <!-- GENERAL AUTH ERRORS -->

                        @if ($errors->has('auth'))
                            <div class="alert alert-danger" role="alert">
                                {{ $errors->first('auth') }}
                            </div>
                        @endif

                        <!-- REGISTER FORM -->

                        <form
                            method="POST"
                            action="{{ route('register.store') }}"
                            id="registerForm"
                            novalidate
                        >
                            @csrf

                            <!-- NAMA LENGKAP -->

                            <div class="form-group">
                                <label for="name">Nama lengkap</label>

                                <div class="input-wrapper">
                                    <input
                                        type="text"
                                        id="name"
                                        name="name"
                                        class="login-input"
                                        placeholder="Nama kamu"
                                        value="{{ old('name') }}"
                                        autocomplete="name"
                                        maxlength="255"
                                        aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}"
                                        @error('name')
                                            aria-describedby="name-error"
                                        @enderror
                                        required
                                        autofocus
                                    >
                                </div>

                                @error('name')
                                    <div
                                        class="login-error"
                                        id="name-error"
                                        role="alert"
                                    >
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- STATUS CIVITAS -->

                            <div class="form-group">
                                <label for="status_civitas">Status civitas</label>

                                <div class="input-wrapper">
                                    <select
                                        id="status_civitas"
                                        name="status_civitas"
                                        class="login-input"
                                        aria-invalid="{{ $errors->has('status_civitas') ? 'true' : 'false' }}"
                                        @error('status_civitas')
                                            aria-describedby="status-error"
                                        @enderror
                                        required
                                    >
                                        <option
                                            value=""
                                            disabled
                                            @selected(!old('status_civitas'))
                                        >
                                            Pilih status
                                        </option>

                                        <option
                                            value="mahasiswa"
                                            @selected(old('status_civitas') === 'mahasiswa')
                                        >
                                            Mahasiswa
                                        </option>

                                        <option
                                            value="dosen"
                                            @selected(old('status_civitas') === 'dosen')
                                        >
                                            Dosen
                                        </option>

                                        <option
                                            value="tenaga_kependidikan"
                                            @selected(old('status_civitas') === 'tenaga_kependidikan')
                                        >
                                            Tenaga Kependidikan
                                        </option>
                                    </select>
                                </div>

                                @error('status_civitas')
                                    <div
                                        class="login-error"
                                        id="status-error"
                                        role="alert"
                                    >
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- NOMOR IDENTITAS -->

                            <div class="form-group">
                                <label for="identity_number">
                                    NIM / NIDN / Nomor identitas
                                </label>

                                <div class="input-wrapper">
                                    <input
                                        type="text"
                                        id="identity_number"
                                        name="identity_number"
                                        class="login-input"
                                        placeholder="Nomor identitas akademik"
                                        value="{{ old('identity_number') }}"
                                        maxlength="50"
                                        aria-invalid="{{ $errors->has('identity_number') ? 'true' : 'false' }}"
                                        @error('identity_number')
                                            aria-describedby="identity-error"
                                        @enderror
                                        required
                                    >
                                </div>

                                @error('identity_number')
                                    <div
                                        class="login-error"
                                        id="identity-error"
                                        role="alert"
                                    >
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- EMAIL -->

                            <div class="form-group">
                                <label for="email">Email</label>

                                <div class="input-wrapper">

                                    <span class="input-icon" aria-hidden="true">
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
                                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                                            <path d="m3 7 9 6 9-6"/>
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

                            <!-- KATA SANDI -->

                            <div class="form-group">
                                <label for="password">
                                    Kata sandi (minimal 10 karakter)
                                </label>

                                <div class="input-wrapper">

                                    <span class="input-icon" aria-hidden="true">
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
                                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                                            <circle cx="12" cy="15.5" r="1"/>
                                        </svg>
                                    </span>

                                    <input
                                        type="password"
                                        id="password"
                                        name="password"
                                        class="login-input"
                                        placeholder="Masukkan kata sandi"
                                        autocomplete="new-password"
                                        minlength="10"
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

                            <!-- KONFIRMASI KATA SANDI -->

                            <div class="form-group">
                                <label for="password_confirmation">
                                    Konfirmasi kata sandi
                                </label>

                                <div class="input-wrapper">

                                    <span class="input-icon" aria-hidden="true">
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
                                            <rect x="4" y="10" width="16" height="11" rx="2"/>
                                            <path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                                            <circle cx="12" cy="15.5" r="1"/>
                                        </svg>
                                    </span>

                                    <input
                                        type="password"
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        class="login-input"
                                        placeholder="Ulangi kata sandi"
                                        autocomplete="new-password"
                                        minlength="10"
                                        aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                                        @error('password_confirmation')
                                            aria-describedby="password-confirmation-error"
                                        @enderror
                                        required
                                    >

                                    <button
                                        type="button"
                                        id="togglePasswordConfirmation"
                                        class="toggle-password"
                                        aria-label="Tampilkan konfirmasi kata sandi"
                                        aria-pressed="false"
                                    >
                                        Lihat
                                    </button>
                                </div>

                                @error('password_confirmation')
                                    <div
                                        class="login-error"
                                        id="password-confirmation-error"
                                        role="alert"
                                    >
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>

                            <!-- SUBMIT -->

                            <button
                                type="submit"
                                class="btn-login"
                                id="registerSubmit"
                            >
                                Daftar ke CampusCare
                                <span aria-hidden="true">→</span>
                            </button>
                        </form>

                        <!-- LOGIN LINK -->

                        <div class="register-text">
                            Sudah punya akun?
                            <a href="{{ route('login') }}">
                                Masuk sekarang
                            </a>
                        </div>

                        <!-- BACK TO HOME -->

                        <div class="back-container">
                            <a href="{{ url('/') }}" class="back-home">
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

                        <img
                            src="{{ asset('images/login_bg.png') }}"
                            alt="Lingkungan kampus CampusCare"
                            class="login-image"
                        >

                        <div class="message-card">

                            <div class="message-icon" aria-hidden="true">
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

                            <div class="message-line" aria-hidden="true"></div>
                        </div>
                    </div>
                </aside>

            </div>
        </div>
    </div>

    @vite('resources/js/register.js')
</body>
</html>
