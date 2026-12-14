<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use Illuminate\Http\Request;

class TrackingController extends Controller
{
    public function index(Request $request)
    {
        // 1. Validasi pengguna dan pilihan laporan.
        $user = $request->user();

        abort_unless(
            $user !== null && $user->is_active && $user->role?->name === 'pengguna',
            403,
            'Anda harus login sebagai pengguna aktif untuk melihat tracking pengaduan.'
        );

        $validated = $request->validate([
            'nomor_laporan' => ['nullable', 'string', 'max:40'],
        ]);

        $nomorLaporan = trim($validated['nomor_laporan'] ?? '');

        // 2. Daftar laporan hanya milik pengguna yang login.
        $daftarPengaduan = Pengaduan::query()
            ->where('user_id', $user->id)
            ->select(['id', 'nomor_laporan', 'status_laporan', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $pengaduan = null;
        $tidakDitemukan = false;

        // 3. Pilih laporan tertentu atau laporan terbaru secara otomatis.
        $laporanDipilih = $nomorLaporan !== ''
            ? $daftarPengaduan->firstWhere('nomor_laporan', $nomorLaporan)
            : $daftarPengaduan->first();

        if ($laporanDipilih) {
            $pengaduan = Pengaduan::query()
                ->where('user_id', $user->id)
                ->where('id', $laporanDipilih->id)
                ->with(['riwayat' => function ($query) {
                    $query->orderBy('waktu_status')->orderBy('id');
                }])
                ->first();
        }

        $tidakDitemukan = $nomorLaporan !== '' && $pengaduan === null;

        // 4. Delapan tahap existing: kode dan urutan tidak diubah.
        $tahapan = [
            ['urutan' => 0, 'kode' => 'laporan_masuk', 'judul' => 'Laporan Dikirim'],
            ['urutan' => 1, 'kode' => 'pemeriksaan_awal', 'judul' => 'Pemeriksaan Awal & Screening'],
            ['urutan' => 2, 'kode' => 'diterima_tim_penanganan', 'judul' => 'Diterima Tim Penanganan'],
            ['urutan' => 3, 'kode' => 'wawancara_awal_pelapor', 'judul' => 'Wawancara Awal Pelapor'],
            ['urutan' => 4, 'kode' => 'investigasi_lanjutan', 'judul' => 'Investigasi & Pemeriksaan'],
            ['urutan' => 5, 'kode' => 'evaluasi', 'judul' => 'Evaluasi Penanganan'],
            ['urutan' => 6, 'kode' => 'rekomendasi_akhir', 'judul' => 'Rekomendasi Akhir'],
            ['urutan' => 7, 'kode' => 'selesai', 'judul' => 'Penanganan Selesai'],
        ];

        $stepAktif = 0;
        if ($pengaduan) {
            $riwayatTerakhir = $pengaduan->riwayat->last();
            if ($riwayatTerakhir) {
                $stepAktif = (int) $riwayatTerakhir->urutan_step;
            }
            $stepAktif = max(0, min(7, $stepAktif));
        }

        // 5. Kirim data tracking ke view.
        return view('pelapor.tracking.index', [
            'pengaduan' => $pengaduan,
            'daftarPengaduan' => $daftarPengaduan,
            'nomorLaporan' => $nomorLaporan,
            'tidakDitemukan' => $tidakDitemukan,
            'tahapan' => $tahapan,
            'stepAktif' => $stepAktif,
        ]);
    }
}
