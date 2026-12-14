import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Aset utama CampusCare
                'resources/css/app.css',
                'resources/js/app.js',

                // Navbar global
                'resources/css/navbar.css',
                'resources/js/navbar.js',

                // Login
                'resources/css/login.css',
                'resources/js/login.js',

                // Register
                'resources/css/register.css',

                // Pengaduan
                'resources/css/pengaduan.css',
                'resources/js/pengaduan.js',

                // Tracking
                'resources/css/tracking.css',

                // Dashboard utama
                'resources/css/dashboard.css',
                'resources/js/dashboard.js',

                // Edit Akun
                'resources/css/editAkun.css',
                'resources/js/editAkun.js',

                // Tambah Akun Petugas
                'resources/css/tambahAkun.css',
                'resources/js/tambahAkun.js',

                // Manajemen Akun
                'resources/js/manajemenAkun.js',

                // Dashboard Super Admin
                'resources/js/SuperAdmin/dashboardSuperAdmin.js',
            ],

            refresh: true,
        }),
    ],
});
