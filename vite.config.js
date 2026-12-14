
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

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

                // Beranda CampusCare
                'resources/css/beranda.css',
                'resources/js/beranda.js',

                // Login
                'resources/css/login.css',
                'resources/js/login.js',

                // Register
                'resources/css/register.css',
                'resources/js/register.js',

                // Pengaduan
                'resources/css/pengaduan.css',
                'resources/js/pengaduan.js',

                // Pemeriksaan Awal DASS-21
                'resources/css/dass21.css',
                'resources/js/dass21.js',

                // Halaman Konfirmasi Pemeriksaan Awal
                'resources/css/hasil-dass.css',
                'resources/js/hasil-dass.js',

                // Tracking
                'resources/css/tracking.css',

                // Dashboard utama
                'resources/css/dashboard.css',
                'resources/js/dashboard.js',

                // Detail Pengaduan
                'resources/js/detailPengaduan.js',

                // Tambah Anggota Tim Konseling
                'resources/css/penanganan/tambahKonsultasi.css',
                'resources/js/penanganan/anggotaTimKonseling.js',

                // Edit Anggota Tim Konseling
                'resources/js/penanganan/editAnggotaTim.js',

                // Edit Akun
                'resources/css/editAkun.css',
                'resources/js/editAkun.js',

                // Tambah Akun Petugas
                'resources/css/tambahAkun.css',
                'resources/js/tambahAkun.js',

                // Manajemen Akun
                'resources/js/manajemenAkun.js',

                // Statistik Laporan
                'resources/css/statistik-laporan.css',
                'resources/js/statistik-laporan.js',

                // Dashboard Divisi Riset
                'resources/css/divisiRiset/divisiRiset.css',
                'resources/js/divisiRiset/divisiRiset.js',
            ],

            refresh: true,

            fonts: [
                bunny('Instrument Sans', {
                    weights: [400, 500, 600],
                }),
            ],
        }),

        tailwindcss(),
    ],

    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
