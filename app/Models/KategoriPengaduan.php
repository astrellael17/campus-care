<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class KategoriPengaduan extends Model
{
    protected $table = 'kategori_pengaduan';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'is_active',
        'urutan',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'urutan' => 'integer',
    ];

    // ==========================================
    // KONSTANTA KATEGORI
    // ==========================================

    public const KATEGORI_LAINNYA = 'lainnya';

    public const KATEGORI_KESEHATAN_MENTAL =
        'permasalahan_kesehatan_mental';

    // ==========================================
    // QUERY SCOPE
    // ==========================================

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where(
            $this->qualifyColumn('is_active'),
            true
        );
    }

    public function scopeTerurut(Builder $query): Builder
    {
        return $query
            ->orderBy($this->qualifyColumn('urutan'))
            ->orderBy($this->qualifyColumn('id'));
    }

    // ==========================================
    // RELASI KATEGORI AWAL PENGADUAN
    // ==========================================

    public function pengaduanAwal(): BelongsToMany
    {
        return $this->belongsToMany(
            Pengaduan::class,
            'pengaduan_kategori_awal',
            'kategori_id',
            'pengaduan_id'
        )
            ->withPivot([
                'id',
                'keterangan_lainnya',
            ])
            ->withTimestamps();
    }

    // ==========================================
    // RELASI KATEGORI RESMI PENGADUAN
    // ==========================================

    public function pengaduanResmi(): BelongsToMany
    {
        return $this->belongsToMany(
            Pengaduan::class,
            'pengaduan_kategori_resmi',
            'kategori_id',
            'pengaduan_id'
        )
            ->withPivot([
                'id',
                'keterangan_lainnya',
                'ditetapkan_oleh',
                'ditetapkan_pada',
            ])
            ->withTimestamps();
    }

    // ==========================================
    // IDENTIFIKASI KATEGORI LAINNYA
    // ==========================================

    public function isLainnya(): bool
    {
        return $this->kode_kategori === self::KATEGORI_LAINNYA;
    }
}
