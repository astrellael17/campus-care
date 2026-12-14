<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TimKonseling;
use App\Models\JadwalKonsultasi;
use Illuminate\Support\Facades\DB;

class JadwalKonsultasiSeeder extends Seeder
{
    public function run(): void
    {
        // ==========================================
        // JADWAL SIMULASI CAMPUSCARE
        // TANGGAL: 2 NOVEMBER 2026
        // ==========================================

        $tanggal = '2026-11-02';

        $daftarJadwal = [
            [
                'nama' => 'Nurul Adiningtyas, S.Psi., M.Psi., Psi.',
                'mulai' => '10:00',
                'selesai' => '11:00',
            ],
            [
                'nama' => 'Maurisa Ziniro Septia, S.Psi., M.Psi.',
                'mulai' => '11:00',
                'selesai' => '12:00',
            ],
            [
                'nama' => 'Saskia Cheril Meikah',
                'mulai' => '13:00',
                'selesai' => '14:00',
            ],
            [
                'nama' => 'Rindu Canaya Thabitha Frastya',
                'mulai' => '14:00',
                'selesai' => '15:00',
            ],
            [
                'nama' => 'Salsa Maulidya Safitri',
                'mulai' => '15:00',
                'selesai' => '16:00',
            ],
            [
                'nama' => 'Kartika Febriani Busomi',
                'mulai' => '16:00',
                'selesai' => '17:00',
            ],
        ];

        DB::transaction(function () use (
            $daftarJadwal,
            $tanggal
        ) {

            foreach ($daftarJadwal as $data) {

                // ==================================
                // CARI ANGGOTA TIM BERDASARKAN NAMA
                // ==================================

                $anggota = TimKonseling::where(
                    'nama_lengkap',
                    $data['nama']
                )->first();

                if (!$anggota) {

                    $this->command->warn(
                        'Anggota tidak ditemukan: '
                        . $data['nama']
                    );

                    continue;
                }

                // ==================================
                // AKTIFKAN ANGGOTA UNTUK DATA DEMO
                // ==================================

                $anggota->update([
                    'is_active' => true,
                ]);

                // ==================================
                // SIMPAN JADWAL TANPA DUPLIKASI
                // ==================================

                JadwalKonsultasi::firstOrCreate(
                    [
                        'tim_konseling_id' => $anggota->id,
                        'tanggal' => $tanggal,
                        'jam_mulai' => $data['mulai'],
                    ],
                    [
                        'jam_selesai' => $data['selesai'],
                        'metode' => 'tatap_muka',
                        'lokasi' => 'Ruang Konseling CampusCare (Simulasi)',
                        'link_meeting' => null,
                        'kuota' => 1,
                        'status' => 'tersedia',
                        'catatan' =>
                            'DATA SIMULASI untuk pengujian '
                            . 'CampusCare. Jadwal belum '
                            . 'dikonfirmasi kepada anggota tim.',
                    ]
                );

                $this->command->info(
                    'Jadwal disiapkan: '
                    . $data['nama']
                    . ' | '
                    . $data['mulai']
                    . '-'
                    . $data['selesai']
                );
            }
        });

        $this->command->info(
            'Seeder jadwal konsultasi selesai.'
        );
    }
}
