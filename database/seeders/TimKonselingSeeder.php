<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TimKonseling;

class TimKonselingSeeder extends Seeder
{
    public function run(): void
    {
        // =====================================
        // DATA TIM KONSELING CAMPUSCARE
        // =====================================
        //
        // Nama mengikuti daftar resmi yang
        // diberikan pengguna.
        //
        // Peran sementara: pendamping.
        // Admin dapat mengubah menjadi psikolog
        // setelah kualifikasi profesi diverifikasi.
        //
        // Status awal tidak aktif sampai
        // ketersediaan layanan dikonfirmasi.
        // =====================================

        $anggotaTim = [
            [
                'nama_lengkap' =>
                    'Nurul Adiningtyas, S.Psi., M.Psi., Psi.',

                'kualifikasi' =>
                    'S.Psi., M.Psi., Psi.',
            ],
            [
                'nama_lengkap' =>
                    'Maurisa Ziniro Septia, S.Psi., M.Psi.',

                'kualifikasi' =>
                    'S.Psi., M.Psi.',
            ],
            [
                'nama_lengkap' =>
                    'Saskia Cheril Meikah',

                'kualifikasi' => null,
            ],
            [
                'nama_lengkap' =>
                    'Rindu Canaya Thabitha Frastya',

                'kualifikasi' => null,
            ],
            [
                'nama_lengkap' =>
                    'Salsa Maulidya Safitri',

                'kualifikasi' => null,
            ],
            [
                'nama_lengkap' =>
                    'Kartika Febriani Busomi',

                'kualifikasi' => null,
            ],
        ];

        // =====================================
        // SIMPAN DATA
        // =====================================

        foreach ($anggotaTim as $anggota) {

            TimKonseling::firstOrCreate(
                [
                    'nama_lengkap' =>
                        $anggota['nama_lengkap'],
                ],
                [
                    'peran' => 'pendamping',

                    'kualifikasi' =>
                        $anggota['kualifikasi'],

                    'spesialisasi' => null,

                    'email' => null,

                    'nomor_telepon' => null,

                    'is_active' => false,

                    'catatan' =>
                        'Anggota Divisi Penanganan, '
                        . 'Perlindungan, dan Pemulihan '
                        . 'Korban. Kualifikasi dan '
                        . 'ketersediaan layanan '
                        . 'perlu dikonfirmasi.',
                ]
            );
        }
    }
}
