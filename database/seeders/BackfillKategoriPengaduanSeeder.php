<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BackfillKategoriPengaduanSeeder extends Seeder
{
    public function run(): void
    {
        $jumlahDiproses = 0;
        $jumlahDitambahkan = 0;

        DB::transaction(function () use (
            &$jumlahDiproses,
            &$jumlahDitambahkan
        ) {
            // Mengambil seluruh master kategori,
            // termasuk kategori historis nonaktif.
            $masterKategori = DB::table('kategori_pengaduan')
                ->pluck('id', 'kode_kategori');

            if ($masterKategori->isEmpty()) {
                throw new RuntimeException(
                    'Master kategori pengaduan masih kosong.'
                );
            }

            // Mengambil data laporan historis.
            DB::table('pengaduans')
                ->select(
                    'id',
                    'jenis_kekerasan',
                    'created_at'
                )
                ->chunkById(500, function ($pengaduans) use (
                    $masterKategori,
                    &$jumlahDiproses,
                    &$jumlahDitambahkan
                ) {
                    foreach ($pengaduans as $pengaduan) {

                        $jumlahDiproses++;

                        $kodeKategori = trim(
                            (string) $pengaduan->jenis_kekerasan
                        );

                        // Memastikan kategori lama memiliki
                        // pasangan pada master kategori.
                        if (
                            $kodeKategori === '' ||
                            !$masterKategori->has($kodeKategori)
                        ) {
                            throw new RuntimeException(
                                "Kategori tidak ditemukan pada laporan ID "
                                . $pengaduan->id
                                . ": "
                                . $kodeKategori
                            );
                        }

                        // Tidak menimpa kategori yang sudah tersimpan.
                        $sudahAda = DB::table('pengaduan_kategori_awal')
                            ->where('pengaduan_id', $pengaduan->id)
                            ->exists();

                        if ($sudahAda) {
                            continue;
                        }

                        // Menyimpan relasi kategori historis.
                        DB::table('pengaduan_kategori_awal')->insert([
                            'pengaduan_id' => $pengaduan->id,
                            'kategori_id' => $masterKategori->get(
                                $kodeKategori
                            ),
                            'keterangan_lainnya' => null,
                            'created_at' => $pengaduan->created_at
                                ?? now(),
                            'updated_at' => now(),
                        ]);

                        $jumlahDitambahkan++;
                    }
                });
        });

        $this->command->info(
            'Backfill kategori pengaduan berhasil.'
        );

        $this->command->info(
            'Jumlah laporan diperiksa: ' . $jumlahDiproses
        );

        $this->command->info(
            'Jumlah relasi ditambahkan: ' . $jumlahDitambahkan
        );
    }
}
