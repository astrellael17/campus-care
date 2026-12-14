<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilKonsultasi extends Model
{
    // ==========================================
    // 1. NAMA TABEL
    // ==========================================

    protected $table = 'hasil_konsultasi';

    // ==========================================
    // 2. KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'permintaan_konsultasi_id',
        'hasil_konsultasi',
        'tindak_lanjut',
        'catatan_tambahan',
        'alasan_pembatalan',
        'dicatat_oleh',
    ];

    // ==========================================
    // 3. CASTING ATRIBUT
    // ==========================================

    protected function casts(): array
    {
        return [
            'permintaan_konsultasi_id' => 'integer',
            'dicatat_oleh' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    // ==========================================
    // 4. RELASI DENGAN PERMINTAAN KONSULTASI
    // ==========================================

    public function permintaanKonsultasi(): BelongsTo
    {
        return $this->belongsTo(
            PermintaanKonsultasi::class,
            'permintaan_konsultasi_id'
        );
    }

    // ==========================================
    // 5. RELASI DENGAN PETUGAS PENCATAT
    // ==========================================

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'dicatat_oleh'
        );
    }
}
