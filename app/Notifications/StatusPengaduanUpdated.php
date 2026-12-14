<?php

namespace App\Notifications;

use App\Models\Pengaduan;
use App\Models\RiwayatPengaduan;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StatusPengaduanUpdated extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Pengaduan $pengaduan,
        private readonly RiwayatPengaduan $riwayat
    ) {
    }

    /**
     * Notifikasi hanya disimpan ke database.
     * Tidak menggunakan email atau queue.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Data notifikasi perubahan status pengaduan.
     */
    public function toDatabase(object $notifiable): array
    {
        $nomorLaporan = $this->pengaduan->nomor_laporan;

        $statusKode = $this->riwayat->kode_status;

        $statusTerbaru = $this->riwayat->judul_status;

        $waktuPerubahan = $this->riwayat->waktu_status;

        return [
            'pengaduan_id' => $this->pengaduan->id,

            'nomor_laporan' => $nomorLaporan,

            'status_kode' => $statusKode,

            'status' => $statusTerbaru,

            'judul' => 'Pembaruan Status Pengaduan',

            'pesan' => 'Status pengaduan ' .
                $nomorLaporan .
                ' telah diperbarui menjadi ' .
                $statusTerbaru .
                '. Silakan lihat perkembangan laporan Anda melalui Tracking CampusCare.',

            'waktu_status' => $waktuPerubahan
                ? $waktuPerubahan->toIso8601String()
                : now()->toIso8601String(),
        ];
    }
}
