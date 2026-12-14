<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HasilDass21 extends Model
{
    // ==========================================
    // NAMA TABEL
    // ==========================================

    protected $table = 'hasil_dass21';

    // ==========================================
    // KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'user_id',
        'sumber_pemeriksaan',
        'pengaduan_id',
        'jawaban',
        'skor_depresi',
        'skor_kecemasan',
        'skor_stres',
        'kategori_depresi',
        'kategori_kecemasan',
        'kategori_stres',
    ];

    // ==========================================
    // CASTING ATRIBUT
    // ==========================================

    protected $casts = [
        'jawaban' => 'array',
        'skor_depresi' => 'integer',
        'skor_kecemasan' => 'integer',
        'skor_stres' => 'integer',
        'pengaduan_id' => 'integer',
    ];

    // ==========================================
    // RELASI DENGAN PENGGUNA
    // ==========================================

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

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
    // RELASI DENGAN PERMINTAAN KONSULTASI
    // ==========================================

    public function permintaanKonsultasi(): HasMany
    {
        return $this->hasMany(
            PermintaanKonsultasi::class,
            'hasil_dass21_id'
        );
    }
}
