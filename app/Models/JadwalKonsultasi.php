<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class JadwalKonsultasi extends Model
{
    use SoftDeletes;

    // ==========================================
    // 1. NAMA TABEL
    // ==========================================

    protected $table = 'jadwal_konsultasi';

    // ==========================================
    // 2. KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'tim_konseling_id',
        'tanggal',
        'jam_mulai',
        'jam_selesai',
        'metode',
        'lokasi',
        'link_meeting',
        'kuota',
        'status',
        'catatan',
    ];

    // ==========================================
    // 3. CASTING ATRIBUT
    // ==========================================

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kuota' => 'integer',
            'tim_konseling_id' => 'integer',
        ];
    }

    // ==========================================
    // 4. RELASI TIM KONSELING
    // ==========================================

    public function timKonseling(): BelongsTo
    {
        return $this->belongsTo(
            TimKonseling::class,
            'tim_konseling_id'
        );
    }

    // ==========================================
    // 5. RELASI PERMINTAAN KONSULTASI
    // ==========================================

    public function permintaanKonsultasi(): HasMany
    {
        return $this->hasMany(
            PermintaanKonsultasi::class,
            'jadwal_konsultasi_id'
        );
    }

    // ==========================================
    // 6. SCOPE JADWAL MENDATANG
    // ==========================================

    public function scopeMendatang(
        Builder $query
    ): Builder {
        return $query->whereDate(
            'tanggal',
            '>=',
            today()
        );
    }

    // ==========================================
    // 7. SCOPE JADWAL TERSEDIA
    // ==========================================

    public function scopeTersedia(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'tersedia'
        );
    }

    // ==========================================
    // 8. SCOPE HARI KERJA
    // ==========================================

    public function scopeHariKerja(
        Builder $query
    ): Builder {
        // WEEKDAY() MySQL:
        // Senin = 0, Jumat = 4.
        //
        // Untuk database MySQL/MariaDB.
        // Tidak digunakan pada SQLite/PostgreSQL.

        return $query->whereRaw(
            'WEEKDAY(tanggal) BETWEEN 0 AND 4'
        );
    }

    // ==========================================
    // 9. JUMLAH PEMESANAN AKTIF
    // ==========================================

    public function getJumlahPesertaAktifAttribute(): int
    {
        return $this->permintaanKonsultasi()
            ->whereIn('status', [
                'menunggu_konfirmasi',
                'dijadwalkan',
            ])
            ->count();
    }

    // ==========================================
    // 10. SISA KUOTA
    // ==========================================

    public function getSisaKuotaAttribute(): int
    {
        return max(
            0,
            $this->kuota - $this->jumlah_peserta_aktif
        );
    }

    // ==========================================
    // 11. STATUS KETERSEDIAAN
    // ==========================================

    public function getMasihTersediaAttribute(): bool
    {
        return
            $this->status === 'tersedia'
            && $this->tanggal !== null
            && $this->tanggal->isTodayOrFuture()
            && $this->sisa_kuota > 0;
    }
}
