<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KategoriPengaduanSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            ['kekerasan_fisik', 'Kekerasan Fisik', true, 1],
            ['kekerasan_psikis', 'Kekerasan Psikis', true, 2],
            ['perundungan', 'Perundungan', true, 3],
            ['kekerasan_seksual', 'Kekerasan Seksual', true, 4],
            ['diskriminasi_intoleransi', 'Diskriminasi dan Intoleransi', true, 5],
            ['kebijakan_mengandung_kekerasan', 'Kebijakan Mengandung Kekerasan', true, 6],
            ['lainnya', 'Lainnya', true, 7],
            ['permasalahan_kesehatan_mental', 'Permasalahan Kesehatan Mental', false, 8],
        ];

        $now = now();
        $rows = [];

        foreach ($kategori as [$kode, $nama, $aktif, $urutan]) {
            $rows[] = [
                'kode_kategori' => $kode,
                'nama_kategori' => $nama,
                'is_active' => $aktif,
                'urutan' => $urutan,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('kategori_pengaduan')->upsert(
            $rows,
            ['kode_kategori'],
            ['nama_kategori', 'is_active', 'urutan', 'updated_at']
        );
    }
}
