<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatKategoriPengaduan extends Model
{
    protected $table = 'riwayat_kategori_pengaduan';

    protected $fillable = [
        'pengaduan_id',
        'jenis_perubahan',
        'kategori_sebelum',
        'kategori_sesudah',
        'alasan_perubahan',
        'diubah_oleh',
        'nama_petugas',
        'diubah_pada',
    ];

    protected $casts = [
        'kategori_sebelum' => 'array',
        'kategori_sesudah' => 'array',
        'diubah_pada' => 'datetime',
    ];

    // ==========================================
    // RELASI DENGAN LAPORAN PENGADUAN
    // ==========================================

    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(
            Pengaduan::class,
            'pengaduan_id'
        );
    }

    // ==========================================
    // RELASI DENGAN PETUGAS PENANGANAN
    // ==========================================

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diubah_oleh'
        );
    }
}
