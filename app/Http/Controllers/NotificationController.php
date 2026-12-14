<?php

namespace App\Http\Controllers;

use App\Models\Pengaduan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // ==========================================
    // 1. MEMBUKA NOTIFIKASI PENGADUAN
    // ==========================================

    public function open(
        Request $request,
        string $notification
    ): RedirectResponse {

        // ======================================
        // A. VALIDASI PENGGUNA
        // ======================================

        $user = $request->user();

        abort_unless(
            $user
                && $user->is_active
                && strtolower((string) $user->role?->name) === 'pengguna',
            403,
            'Anda tidak memiliki izin untuk membuka notifikasi ini.'
        );


        // ======================================
        // B. CARI NOTIFIKASI MILIK PENGGUNA
        // ======================================

        $notifikasi = $user
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();


        // ======================================
        // C. AMBIL DATA PENGADUAN
        // ======================================

        $data = $notifikasi->data ?? [];

        $pengaduanId = $data['pengaduan_id'] ?? null;

        abort_unless(
            filter_var(
                $pengaduanId,
                FILTER_VALIDATE_INT
            ) !== false
                && (int) $pengaduanId > 0,
            404,
            'Informasi pengaduan tidak ditemukan.'
        );


        // ======================================
        // D. PERIKSA KEPEMILIKAN PENGADUAN
        // ======================================

        $pengaduan = Pengaduan::query()
            ->whereKey((int) $pengaduanId)
            ->where('user_id', $user->id)
            ->firstOrFail();


        // ======================================
        // E. TANDAI NOTIFIKASI SUDAH DIBACA
        // ======================================

        if (is_null($notifikasi->read_at)) {
            $notifikasi->markAsRead();
        }


        // ======================================
        // F. REDIRECT KE TRACKING
        // ======================================

        return redirect()->route(
            'tracking.index',
            [
                'nomor_laporan' => $pengaduan->nomor_laporan,
            ]
        );
    }


    // ==========================================
    // 2. MENGAMBIL NOTIFIKASI TERBARU (POLLING)
    // ==========================================

    public function poll(Request $request): JsonResponse
    {
        // ======================================
        // A. VALIDASI PENGGUNA
        // ======================================

        $user = $request->user();

        abort_unless(
            $user
                && $user->is_active
                && strtolower((string) $user->role?->name) === 'pengguna',
            403,
            'Anda tidak memiliki izin untuk melihat notifikasi.'
        );


        // ======================================
        // B. AMBIL NOTIFIKASI TERBARU
        // ======================================

        // Hanya mengambil notifikasi milik
        // pengguna yang sedang login.
        //
        // Maksimal 20 notifikasi terbaru.

        $notifications = $user
            ->notifications()
            ->latest()
            ->limit(20)
            ->get();


        // ======================================
        // C. FORMAT DATA NOTIFIKASI
        // ======================================

        $daftarNotifikasi = $notifications
            ->map(function ($item) {

                $data = $item->data ?? [];

                $waktu = $item->created_at;

                return [

                    // ID notifikasi
                    'id' => $item->id,

                    // Judul notifikasi
                    'judul' =>
                        $data['judul']
                        ?? $data['title']
                        ?? 'Pembaruan Pengaduan',

                    // Isi pesan
                    'pesan' =>
                        $data['pesan']
                        ?? $data['message']
                        ?? 'Terdapat informasi terbaru mengenai pengaduan Anda.',

                    // ID pengaduan
                    'pengaduan_id' =>
                        $data['pengaduan_id'] ?? null,

                    // Nomor laporan
                    'nomor_laporan' =>
                        $data['nomor_laporan'] ?? null,

                    // Kode status terbaru
                    'status_kode' =>
                        $data['status_kode'] ?? null,

                    // Label status terbaru
                    'status' =>
                        $data['status'] ?? null,

                    // Status sudah dibaca atau belum
                    'sudah_dibaca' =>
                        !is_null($item->read_at),

                    // Waktu notifikasi dalam format ISO
                    'created_at' =>
                        $waktu?->toIso8601String(),

                    // Waktu notifikasi untuk ditampilkan
                    'waktu_tampil' => $waktu
                        ? $waktu->copy()
                            ->timezone('Asia/Jakarta')
                            ->translatedFormat('d M Y, H:i') . ' WIB'
                        : '-',

                    // URL untuk membuka notifikasi
                    // Endpoint ini tetap menggunakan POST.
                    'open_url' => route(
                        'notifikasi.open',
                        ['notification' => $item->id]
                    ),

                ];
            })
            ->values();


        // ======================================
        // D. HITUNG NOTIFIKASI BELUM DIBACA
        // ======================================

        $jumlahBelumDibaca = $user
            ->unreadNotifications()
            ->count();


        // ======================================
        // E. KIRIM RESPONS JSON
        // ======================================

        return response()->json([

            'success' => true,

            'unread_count' => $jumlahBelumDibaca,

            'notifications' => $daftarNotifikasi,

            'checked_at' => now()
                ->timezone('Asia/Jakarta')
                ->toIso8601String(),

        ]);
    }
}
