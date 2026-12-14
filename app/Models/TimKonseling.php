<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimKonseling extends Model
{
    use SoftDeletes;

    protected $table = 'tim_konseling';

    protected $fillable = [
        'nama_lengkap',
        'peran',
        'kualifikasi',
        'spesialisasi',
        'email',
        'nomor_telepon',
        'foto_path',
        'is_active',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function jadwalKonsultasi(): HasMany
    {
        return $this->hasMany(
            JadwalKonsultasi::class,
            'tim_konseling_id'
        );
    }
}
