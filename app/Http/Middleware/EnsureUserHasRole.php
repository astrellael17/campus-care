<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    // ==========================================
    // VALIDASI HAK AKSES BERDASARKAN ROLE
    // ==========================================

    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        // Ambil pengguna yang sedang login.

        $user = $request->user();


        // Pengguna wajib login.

        if (!$user) {
            abort(
                401,
                'Silakan login terlebih dahulu.'
            );
        }


        // Pastikan akun pengguna masih aktif.

        if (!$user->is_active) {
            abort(
                403,
                'Akun Anda tidak aktif. Silakan hubungi Administrator.'
            );
        }


        // Ambil nama role dari database.

        $userRole = $user->role?->name;


        // Jika role tidak tersedia, akses ditolak.

        if (!$userRole) {
            abort(
                403,
                'Akun Anda belum memiliki role.'
            );
        }


        // Periksa apakah role pengguna diizinkan
        // berdasarkan konfigurasi routes/web.php.

        if (!in_array($userRole, $roles, true)) {
            abort(
                403,
                'Anda tidak memiliki izin untuk mengakses halaman ini.'
            );
        }


        // Jika diizinkan, lanjutkan ke halaman tujuan.

        return $next($request);
    }
}
