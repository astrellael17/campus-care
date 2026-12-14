<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DokumenRekomendasi extends Model
{
    use SoftDeletes;

    // ==========================================
    // KONFIGURASI TABEL
    // ==========================================

    protected $table = 'dokumen_rekomendasis';

    // ==========================================
    // MASS ASSIGNMENT
    // ==========================================

    protected $fillable = [
        'pengaduan_id',
        'nama_file',
        'path_file',
        'disk',
        'mime_type',
        'ukuran_file',
        'file_hash',
        'diunggah_oleh',
        'dihapus_oleh',
    ];

    // ==========================================
    // DATA CASTING
    // ==========================================

    protected $casts = [
        'pengaduan_id' => 'integer',
        'ukuran_file' => 'integer',
        'diunggah_oleh' => 'integer',
        'dihapus_oleh' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // ==========================================
    // RELASI DENGAN PENGADUAN
    // ==========================================

    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(
            Pengaduan::class,
            'pengaduan_id'
        );
    }

    // ==========================================
    // RELASI DENGAN PETUGAS PENGUNGGAH
    // ==========================================

    public function pengunggah(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diunggah_oleh'
        );
    }

    // ==========================================
    // RELASI DENGAN PETUGAS PENGHAPUS
    // ==========================================

    public function penghapus(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'dihapus_oleh'
        );
    }
}
