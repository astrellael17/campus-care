<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPengaduan extends Model
{
    protected $table = 'riwayat_pengaduans';

    protected $fillable = [
        'pengaduan_id',
        'urutan_step',
        'kode_status',
        'judul_status',
        'deskripsi',
        'diproses_oleh',
        'waktu_status',
    ];

    protected function casts(): array
    {
        return [
            'urutan_step' => 'integer',
            'waktu_status' => 'datetime',
        ];
    }

    // Riwayat merupakan bagian dari satu pengaduan
    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(Pengaduan::class);
    }

    // Petugas yang mencatat perkembangan laporan
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }
}
