<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    // =====================================
    // MENAMPILKAN HALAMAN LOGIN
    // =====================================

    public function create()
    {
        return view('auth.login');
    }

    // =====================================
    // PROSES LOGIN BERDASARKAN ROLE
    // =====================================

    public function store(Request $request)
    {
        // Validasi email dan kata sandi.

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            // VALIDASI EMAIL

            'email.required' =>
                'Alamat email wajib diisi.',

            'email.email' =>
                'Format alamat email tidak valid. Silakan periksa kembali.',

            // VALIDASI KATA SANDI

            'password.required' =>
                'Kata sandi wajib diisi.',

            'password.string' =>
                'Kata sandi harus berupa teks.',
        ]);

        // =====================================
        // 1. IDENTIFIKASI PENGGUNA
        // =====================================

        $email = mb_strtolower(
            trim($credentials['email'])
        );

        $throttleKey = 'login:' . sha1(
            $email . '|' . $request->ip()
        );

        // Key khusus untuk penguncian 60 detik.
        // Berbeda dari penghitung percobaan gagal.

        $lockoutKey = 'login-lockout:' . sha1(
            $email . '|' . $request->ip()
        );

        // =====================================
        // 2. PEMERIKSAAN STATUS PENGUNCIAN
        // =====================================

        if (RateLimiter::tooManyAttempts($lockoutKey, 1)) {

            $seconds = RateLimiter::availableIn($lockoutKey);

            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam '
                    . $seconds . ' detik.',
            ]);
        }

        // =====================================
        // 3. VALIDASI EMAIL
        // =====================================

        $userExists = User::where('email', $email)->exists();

        if (!$userExists) {

            if ($this->recordFailedAttempt($throttleKey, $lockoutKey)) {

                $seconds = RateLimiter::availableIn($lockoutKey);

                throw ValidationException::withMessages([
                    'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam '
                        . $seconds . ' detik.',
                ]);
            }

            throw ValidationException::withMessages([
                'email' => 'Alamat email yang dimasukkan tidak terdaftar.',
            ]);
        }

        // =====================================
        // 4. VALIDASI KATA SANDI
        // =====================================

        $credentials['email'] = $email;

        if (!Auth::attempt($credentials)) {

            if ($this->recordFailedAttempt($throttleKey, $lockoutKey)) {

                $seconds = RateLimiter::availableIn($lockoutKey);

                throw ValidationException::withMessages([
                    'email' => 'Terlalu banyak percobaan masuk. Silakan coba kembali dalam '
                        . $seconds . ' detik.',
                ]);
            }

            throw ValidationException::withMessages([
                'password' => 'Kata sandi yang dimasukkan tidak sesuai.',
            ]);
        }

        // =====================================
        // 5. LOGIN BERHASIL
        // =====================================

        // Bersihkan penghitung percobaan gagal
        // dan penguncian sebelumnya.

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($lockoutKey);

        // Membuat session baru setelah login.

        $request->session()->regenerate();

        // Mengambil pengguna yang sedang login.

        $user = Auth::user();

        // =====================================
        // 6. VALIDASI STATUS AKUN
        // =====================================

        if (!$user->is_active) {

            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => 'Akun Anda tidak aktif. Silakan hubungi Administrator untuk mendapatkan bantuan.',
            ]);
        }

        // =====================================
        // 7. PENGALIHAN BERDASARKAN ROLE
        // =====================================

        $role = $user->role?->name;

        // Pengguna CampusCare.

        if ($role === 'pengguna') {
            return redirect()->route('pengaduan.index');
        }

        // Administrator, Divisi Penanganan,
        // dan Divisi Riset.

        if (in_array($role, [
            'admin',
            'divisi_penanganan',
            'divisi_riset',
        ], true)) {
            return redirect()->route('dashboard.index');
        }

        // =====================================
        // 8. ROLE TIDAK DIKENALI
        // =====================================

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        throw ValidationException::withMessages([
            'email' => 'Role akun Anda tidak dikenali. Silakan hubungi Administrator.',
        ]);
    }

    // =====================================
    // 9. MENCATAT PERCOBAAN LOGIN GAGAL
    // =====================================

    private function recordFailedAttempt(
        string $throttleKey,
        string $lockoutKey
    ): bool {

        // Tambahkan satu percobaan gagal.
        // Periode penghitung: 60 detik.

        RateLimiter::hit($throttleKey, 60);

        // Jika mencapai lima percobaan gagal,
        // aktifkan penguncian baru selama 60 detik.

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {

            RateLimiter::hit($lockoutKey, 60);

            return true;
        }

        return false;
    }

    // =====================================
    // 10. LOGOUT PENGGUNA
    // =====================================

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
