<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;


    // ==========================================
    // KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'name',
        'email',
        'password',
        'role_id',
        'status_civitas',
        'identity_number',
        'is_active',
    ];


    // ==========================================
    // KOLOM YANG DISEMBUNYIKAN
    // ==========================================

    protected $hidden = [
        'password',
        'remember_token',
    ];


    // ==========================================
    // CASTING ATRIBUT
    // ==========================================

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }


    // ==========================================
    // RELASI USER DENGAN ROLE
    // ==========================================

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }


    // ==========================================
    // RELASI USER DENGAN PENGADUAN
    // ==========================================

    public function pengaduans(): HasMany
    {
        return $this->hasMany(Pengaduan::class);
    }
}
