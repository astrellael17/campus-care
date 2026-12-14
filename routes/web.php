<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\BerandaController;
use App\Http\Controllers\NotificationController;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;

use App\Http\Controllers\PengaduanController;
use App\Http\Controllers\Dass21Controller;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\KonsultasiController;

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ManajemenAkunController;

use App\Http\Controllers\Internal\ManajemenKonsultasiController;
use App\Http\Controllers\Internal\DataPengaduanController;
use App\Http\Controllers\Internal\MonitoringPenangananController;
use App\Http\Controllers\Internal\StatistikLaporanController;

use App\Models\TimKonseling;
use App\Models\Role;
use App\Models\User;


// ==========================================
// 1. BERANDA PUBLIK CAMPUSCARE
// ==========================================

Route::get(
    '/',
    [BerandaController::class, 'index']
)->name('home');


// ==========================================
// 2. REGISTER PENGGUNA
// ==========================================

Route::get(
    '/register',
    [RegisterController::class, 'create']
)
->middleware('guest')
->name('register');

Route::post(
    '/register',
    [RegisterController::class, 'store']
)
->middleware('guest')
->name('register.store');


// ==========================================
// 3. LOGIN PENGGUNA
// ==========================================

Route::get(
    '/login',
    [LoginController::class, 'create']
)
->middleware('guest')
->name('login');

Route::post(
    '/login',
    [LoginController::class, 'store']
)
->middleware('guest')
->name('login.store');


// ==========================================
// 4. LOGOUT PENGGUNA
// ==========================================

Route::post(
    '/logout',
    [LoginController::class, 'destroy']
)
->middleware('auth')
->name('logout');


// ==========================================
// 5. FITUR KHUSUS PENGGUNA
// ==========================================

Route::middleware([
    'auth',
    'role:pengguna'
])->group(function () {

    // ======================================
    // A. FORMULIR PENGADUAN
    // ======================================

    Route::get(
        '/pengaduan',
        function () {
            return view('pelapor.pengaduan.index');
        }
    )->name('pengaduan.index');

    Route::post(
        '/pengaduan',
        [PengaduanController::class, 'store']
    )->name('pengaduan.store');


    // ======================================
    // B. PEMERIKSAAN AWAL
    // ======================================

    Route::get(
        '/dass21',
        [Dass21Controller::class, 'index']
    )->name('dass21.index');

    Route::post(
        '/dass21',
        [Dass21Controller::class, 'store']
    )->name('dass21.store');


    // ======================================
    // C. HASIL PEMERIKSAAN
    // ======================================

    Route::get(
        '/hasil-dass',
        [Dass21Controller::class, 'hasilSaya']
    )->name('dass21.hasil-saya');


    // ======================================
    // D. DETAIL HASIL PEMERIKSAAN
    // ======================================

    Route::get(
        '/dass21/hasil/{hasil}',
        [Dass21Controller::class, 'hasil']
    )
    ->whereNumber('hasil')
    ->name('dass21.hasil');

    // Pilihan pendampingan setelah Pemeriksaan Awal.
    // Route hasil existing hanya menampilkan konfirmasi, bukan skor.
    Route::post(
        '/dass21/hasil/{hasil}/pendampingan',
        [Dass21Controller::class, 'simpanKebutuhanPendampingan']
    )
    ->whereNumber('hasil')
    ->name('dass21.pendampingan.store');


    // ======================================
    // E. TRACKING PENGADUAN
    // ======================================

    Route::get(
        '/tracking',
        [TrackingController::class, 'index']
    )->name('tracking.index');


    // ======================================
    // E1. BUKA NOTIFIKASI PENGADUAN
    // ======================================

    Route::post(
        '/notifikasi/{notification}/buka',
        [NotificationController::class, 'open']
    )
    ->whereUuid('notification')
    ->name('notifikasi.open');


    // ======================================
    // POLLING NOTIFIKASI PENGGUNA
    // ======================================

    Route::get(
        '/notifikasi/data',
        [NotificationController::class, 'poll']
    )->name('notifikasi.poll');


    // ======================================
    // F. KONSULTASI PENGGUNA
    // ======================================

    Route::get(
        '/konsultasi',
        [KonsultasiController::class, 'index']
    )->name('konsultasi.index');

    Route::post(
        '/konsultasi',
        [KonsultasiController::class, 'store']
    )->name('konsultasi.store');

});


// ==========================================
// 6. DASHBOARD MULTI-ROLE CAMPUSCARE
// ==========================================

Route::middleware([
    'auth',
    'role:admin,divisi_penanganan,divisi_riset'
])->group(function () {

    // ======================================
    // A. DASHBOARD UTAMA
    // ======================================

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard.index');


    // ======================================
    // B. REDIRECT DASHBOARD ADMIN
    // ======================================

    Route::get(
        '/admin/dashboard',
        function () {
            return redirect()->route(
                'dashboard.index'
            );
        }
    )->name('admin.dashboard');

});


// ==========================================
// 7A. AKSES BACA DATA DAN DETAIL PENGADUAN
// KHUSUS DIVISI PENANGANAN
// ==========================================

Route::middleware([
    'auth',
    'role:divisi_penanganan'
])->group(function () {

    // ======================================
    // A. DAFTAR DATA PENGADUAN
    // ======================================

    Route::get(
        '/dashboard/data-pengaduan',
        [DataPengaduanController::class, 'index']
    )->name('dashboard.data-pengaduan');


    // ======================================
    // B. DETAIL PENGADUAN
    // ======================================

    Route::get(
        '/dashboard/data-pengaduan/{pengaduan}',
        [DataPengaduanController::class, 'show']
    )
    ->whereNumber('pengaduan')
    ->name('dashboard.data-pengaduan.show');

});


// ==========================================
// 7B. TINDAKAN OPERASIONAL PENANGANAN
// KHUSUS DIVISI PENANGANAN
// ==========================================

Route::middleware([
    'auth',
    'role:divisi_penanganan'
])->group(function () {

    // ======================================
    // A. UPDATE STATUS PENGADUAN
    // ======================================

    Route::patch(
        '/dashboard/data-pengaduan/{pengaduan}/status',
        [DataPengaduanController::class, 'updateStatus']
    )
    ->whereNumber('pengaduan')
    ->name('dashboard.data-pengaduan.update-status');


    // ======================================
    // B. DOWNLOAD BUKTI PENGADUAN ASLI
    // ======================================

    Route::get(
        '/dashboard/data-pengaduan/{pengaduan}/bukti/{bukti}/download',
        [DataPengaduanController::class, 'downloadBukti']
    )
    ->whereNumber('pengaduan')
    ->whereNumber('bukti')
    ->name('dashboard.data-pengaduan.bukti.download');


    // ======================================
    // C. SIMPAN HASIL WAWANCARA / INVESTIGASI
    // ======================================

    Route::post(
        '/dashboard/data-pengaduan/{pengaduan}/catatan',
        [DataPengaduanController::class, 'storeCatatan']
    )
    ->whereNumber('pengaduan')
    ->name('dashboard.data-pengaduan.catatan.store');


    // ======================================
    // D. SIMPAN REKOMENDASI AKHIR
    // ======================================

    Route::post(
        '/dashboard/data-pengaduan/{pengaduan}/rekomendasi',
        [DataPengaduanController::class, 'storeRekomendasi']
    )
    ->whereNumber('pengaduan')
    ->name('dashboard.data-pengaduan.rekomendasi.store');


    // ======================================
    // E. UNDUH DOKUMEN PENDUKUNG REKOMENDASI
    // ======================================

    Route::get(
        '/dashboard/data-pengaduan/{pengaduan}/rekomendasi/dokumen/download',
        [DataPengaduanController::class, 'downloadDokumenRekomendasi']
    )
    ->whereNumber('pengaduan')
    ->name('dashboard.data-pengaduan.rekomendasi.dokumen.download');


    // ======================================
    // F. UNDUH DOKUMEN REKOMENDASI INDIVIDUAL
    // ======================================

    Route::get(
        '/dashboard/data-pengaduan/{pengaduan}/rekomendasi/dokumen/{dokumen}/download',
        [DataPengaduanController::class, 'downloadDokumenIndividual']
    )
    ->whereNumber('pengaduan')
    ->whereNumber('dokumen')
    ->name('dashboard.data-pengaduan.rekomendasi.dokumen.individual.download');


});


// ==========================================
// 8. MONITORING PENANGANAN
// KHUSUS DIVISI PENANGANAN
// ==========================================

Route::middleware([
    'auth',
    'role:divisi_penanganan'
])->group(function () {

    Route::get(
        '/dashboard/monitoring-penanganan',
        [MonitoringPenangananController::class, 'index']
    )->name('dashboard.monitoring-penanganan');

});


/*
|--------------------------------------------------------------------------
| 9. MANAJEMEN KONSULTASI CAMPUSCARE
|--------------------------------------------------------------------------
*/

// ==================================================
// 9A. MANAJEMEN TIM DAN JADWAL KONSULTASI
// KHUSUS DIVISI PENANGANAN
// ==================================================

Route::middleware([
    'auth',
    'role:divisi_penanganan'
])
->prefix('dashboard/konsultasi')
->name('dashboard.konsultasi.')
->group(function () {

    // ==========================================
    // A. HALAMAN UTAMA MANAJEMEN KONSULTASI
    // ==========================================

    Route::get(
        '/',
        [
            ManajemenKonsultasiController::class,
            'index'
        ]
    )->name('index');


    // ==========================================
    // B. HALAMAN TAMBAH ANGGOTA TIM
    // ==========================================

    Route::get(
        '/tim/tambah',
        function () {
            return view(
                'dashboard.penanganan.tambahAnggotaTim'
            );
        }
    )->name('tim.create');


    // ==========================================
    // C. SIMPAN ANGGOTA TIM BARU
    // ==========================================

    Route::post(
        '/tim',
        [
            ManajemenKonsultasiController::class,
            'storeTim'
        ]
    )->name('tim.store');


    // ==========================================
    // D. HALAMAN EDIT ANGGOTA TIM
    // ==========================================

    Route::get(
        '/tim/{timKonseling}/edit',
        function (TimKonseling $timKonseling) {
            return view(
                'dashboard.editAnggotaTim',
                [
                    'anggota' => $timKonseling,
                ]
            );
        }
    )
    ->whereNumber('timKonseling')
    ->name('tim.edit');


    // ==========================================
    // E. SIMPAN PERUBAHAN ANGGOTA TIM
    // ==========================================

    Route::put(
        '/tim/{timKonseling}',
        [
            ManajemenKonsultasiController::class,
            'updateTim'
        ]
    )
    ->whereNumber('timKonseling')
    ->name('tim.update');


    // ==========================================
    // F. HAPUS ANGGOTA TIM
    // ==========================================

    Route::delete(
        '/tim/{timKonseling}',
        [
            ManajemenKonsultasiController::class,
            'destroyTim'
        ]
    )
    ->whereNumber('timKonseling')
    ->name('tim.destroy');


    // ==========================================
    // G. AKTIFKAN / NONAKTIFKAN ANGGOTA
    // ==========================================

    Route::patch(
        '/tim/{timKonseling}/status',
        [
            ManajemenKonsultasiController::class,
            'toggleStatusTim'
        ]
    )
    ->whereNumber('timKonseling')
    ->name('tim.status');


    // ==========================================
    // H. HALAMAN TAMBAH JADWAL RUTIN
    // ==========================================

    Route::get(
        '/jadwal/tambah',
        [
            ManajemenKonsultasiController::class,
            'createJadwal'
        ]
    )->name('jadwal.create');


    // ==========================================
    // I. SIMPAN POLA JADWAL RUTIN BARU
    // ==========================================

    Route::post(
        '/jadwal',
        [
            ManajemenKonsultasiController::class,
            'storeJadwal'
        ]
    )->name('jadwal.store');


    // ==========================================
    // J. HALAMAN EDIT POLA JADWAL RUTIN
    // ==========================================

    Route::get(
        '/jadwal/{jadwalKonsultasi}/edit',
        [
            ManajemenKonsultasiController::class,
            'editJadwal'
        ]
    )
    ->whereNumber('jadwalKonsultasi')
    ->name('jadwal.edit');


    // ==========================================
    // K. SIMPAN PERUBAHAN POLA JADWAL RUTIN
    // ==========================================

    Route::put(
        '/jadwal/{jadwalKonsultasi}',
        [
            ManajemenKonsultasiController::class,
            'updateJadwal'
        ]
    )
    ->whereNumber('jadwalKonsultasi')
    ->name('jadwal.update');


    // ==========================================
    // L. HAPUS POLA JADWAL RUTIN
    // ==========================================

    Route::delete(
        '/jadwal/{jadwalKonsultasi}',
        [
            ManajemenKonsultasiController::class,
            'destroyJadwal'
        ]
    )
    ->whereNumber('jadwalKonsultasi')
    ->name('jadwal.destroy');


    // ==========================================
    // M. BATALKAN POLA JADWAL RUTIN
    // ==========================================

    Route::patch(
        '/jadwal/{jadwalKonsultasi}/batalkan',
        [
            ManajemenKonsultasiController::class,
            'batalkanJadwal'
        ]
    )
    ->whereNumber('jadwalKonsultasi')
    ->name('jadwal.batalkan');

});


// ==================================================
// 9B. PENGELOLAAN PERMINTAAN KONSULTASI
// KHUSUS DIVISI PENANGANAN
// ==================================================

Route::middleware([
    'auth',
    'role:divisi_penanganan'
])
->prefix('dashboard/konsultasi')
->name('dashboard.konsultasi.')
->group(function () {

    // ==========================================
    // A. HALAMAN KELOLA STATUS KONSULTASI
    // ==========================================

    Route::get(
        '/permintaan/{permintaanKonsultasi}/kelola-status',
        [
            ManajemenKonsultasiController::class,
            'kelolaStatus'
        ]
    )
    ->whereNumber('permintaanKonsultasi')
    ->name('permintaan.kelola');


    // ==========================================
    // B. SIMPAN PERUBAHAN STATUS KONSULTASI
    // ==========================================
    //
    // Popup keberhasilan ditampilkan 3 detik
    // sebelum kembali ke Permintaan Konsultasi.
    // ==========================================

    Route::patch(
        '/permintaan/{permintaanKonsultasi}/status',
        [
            ManajemenKonsultasiController::class,
            'updatePermintaan'
        ]
    )
    ->whereNumber('permintaanKonsultasi')
    ->name('permintaan.status');


    // ==========================================
    // CATATAN PDF KONSULTASI
    // ==========================================

});


// ==========================================
// 10. MANAJEMEN AKUN CAMPUSCARE
// KHUSUS ADMINISTRATOR
// ==========================================

Route::middleware([
    'auth',
    'role:admin'
])
->prefix('dashboard/manajemen-akun')
->name('admin.manajemen-akun.')
->group(function () {

    // ======================================
    // A. HALAMAN UTAMA MANAJEMEN AKUN
    // ======================================

    Route::get(
        '/',
        [ManajemenAkunController::class, 'index']
    )->name('index');


    // ======================================
    // B. HALAMAN TAMBAH AKUN PETUGAS
    // ======================================

    Route::get(
        '/tambah',
        function () {

            $roleDiizinkan = [
                'admin',
                'divisi_penanganan',
            ];

            $rolesPetugas = Role::query()
                ->whereIn(
                    'name',
                    $roleDiizinkan
                )
                ->orderBy('name')
                ->get();

            return view(
                'dashboard.tambahAkun',
                [
                    'rolesPetugas' => $rolesPetugas,
                    'isSuperAdmin' => false, // Kompatibilitas view formulir lama; tidak memberi hak akses.
                ]
            );
        }
    )->name('create');


    // ======================================
    // C. SIMPAN AKUN BARU
    // ======================================

    Route::post(
        '/',
        [ManajemenAkunController::class, 'store']
    )->name('store');


    // ======================================
    // D. HALAMAN EDIT AKUN
    // ======================================

    Route::get(
        '/{user}/edit',
        function (User $user) {

            $user->load('role');

            $roleDiizinkan = [
                'pengguna',
                'admin',
                'divisi_penanganan',
            ];

            abort_unless(
                in_array(
                    $user->role?->name,
                    $roleDiizinkan,
                    true
                ),
                403,
                'Anda tidak memiliki izin untuk mengelola akun tersebut.'
            );

            $roles = Role::query()
                ->whereIn(
                    'name',
                    $roleDiizinkan
                )
                ->orderBy('name')
                ->get();

            return view(
                'dashboard.editAkun',
                [
                    'user' => $user,
                    'roles' => $roles,
                    'isSuperAdmin' => false, // Kompatibilitas view formulir lama; tidak memberi hak akses.
                ]
            );
        }
    )
    ->whereNumber('user')
    ->name('edit');


    // ======================================
    // E. DETAIL AKUN
    // ======================================

    Route::get(
        '/{user}',
        [ManajemenAkunController::class, 'show']
    )
    ->whereNumber('user')
    ->name('show');


    // ======================================
    // F. UPDATE DATA AKUN
    // ======================================

    Route::put(
        '/{user}',
        [ManajemenAkunController::class, 'update']
    )
    ->whereNumber('user')
    ->name('update');


    // ======================================
    // G. UBAH ROLE AKUN
    // ======================================

    Route::patch(
        '/{user}/role',
        [ManajemenAkunController::class, 'updateRole']
    )
    ->whereNumber('user')
    ->name('update-role');


    // ======================================
    // H. AKTIFKAN / NONAKTIFKAN AKUN
    // ======================================

    Route::patch(
        '/{user}/status',
        [ManajemenAkunController::class, 'toggleStatus']
    )
    ->whereNumber('user')
    ->name('toggle-status');

});


// ==========================================
// 11. STATISTIK LAPORAN
// DIVISI RISET + DIVISI PENANGANAN
// ==========================================

Route::middleware([
    'auth',
    'role:divisi_riset,divisi_penanganan'
])
->get(
    '/statistik-laporan',
    [StatistikLaporanController::class, 'index']
)
->name('penanganan.statistik-laporan');
