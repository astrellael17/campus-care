<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    // ==========================================
    // KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'name',
        'display_name',
        'description',
    ];


    // ==========================================
    // RELASI ROLE DENGAN USER
    // ==========================================

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
