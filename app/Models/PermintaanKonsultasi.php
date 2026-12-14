<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PermintaanKonsultasi extends Model
{
    // ==========================================
    // 1. NAMA TABEL
    // ==========================================

    protected $table = 'permintaan_konsultasi';

    // ==========================================
    // 2. STATUS PERMINTAAN AKTIF
    // ==========================================

    public const STATUS_AKTIF = [
        'menunggu_konfirmasi',
        'dijadwalkan',
    ];

    // ==========================================
    // 3. KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'user_id',
        'pengaduan_id',
        'hasil_dass21_id',

        // Jadwal konsultasi lama
        'jadwal_konsultasi_id',

        // Jadwal konsultasi rutin baru
        'pola_jadwal_konsultasi_id',
        'tanggal_konsultasi',
        'tim_konseling_pelaksana_id',
        'jam_mulai_konsultasi',
        'jam_selesai_konsultasi',
        'lokasi_konsultasi',

        // Informasi permintaan
        'keperluan',
        'status',
        'catatan_admin',
        'diproses_oleh',
        'waktu_diproses',
    ];

    // ==========================================
    // 4. CASTING ATRIBUT
    // ==========================================

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'pengaduan_id' => 'integer',
            'hasil_dass21_id' => 'integer',

            'jadwal_konsultasi_id' => 'integer',

            'pola_jadwal_konsultasi_id' => 'integer',

            'tanggal_konsultasi' => 'date',

            'tim_konseling_pelaksana_id' => 'integer',

            'diproses_oleh' => 'integer',

            'waktu_diproses' => 'datetime',
        ];
    }

    // ==========================================
    // 5. RELASI PELAPOR
    // ==========================================

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    // ==========================================
    // 6. RELASI JADWAL KONSULTASI LAMA
    // ==========================================

    public function jadwalKonsultasi(): BelongsTo
    {
        return $this->belongsTo(
            JadwalKonsultasi::class,
            'jadwal_konsultasi_id'
        )->withTrashed();
    }

    // ==========================================
    // 7. RELASI POLA JADWAL RUTIN
    // ==========================================

    public function polaJadwalKonsultasi(): BelongsTo
    {
        return $this->belongsTo(
            PolaJadwalKonsultasi::class,
            'pola_jadwal_konsultasi_id'
        )->withTrashed();
    }

    // ==========================================
    // 8. RELASI ANGGOTA PELAKSANA
    // ==========================================

    public function timKonselingPelaksana(): BelongsTo
    {
        return $this->belongsTo(
            TimKonseling::class,
            'tim_konseling_pelaksana_id'
        )->withTrashed();
    }

    // ==========================================
    // 9. RELASI ADMIN PEMROSES
    // ==========================================

    public function adminPemroses(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'diproses_oleh'
        );
    }

    // ==========================================
    // 10. RELASI HASIL KONSULTASI
    // ==========================================

    public function hasilDass21(): BelongsTo
    {
        return $this->belongsTo(HasilDass21::class, 'hasil_dass21_id');
    }

    public function hasilKonsultasi(): HasOne
    {
        return $this->hasOne(
            HasilKonsultasi::class,
            'permintaan_konsultasi_id'
        );
    }

    // ==========================================
    // 11. SCOPE PERMINTAAN AKTIF
    // ==========================================

    public function scopeAktif(
        Builder $query
    ): Builder {
        return $query->whereIn(
            'status',
            self::STATUS_AKTIF
        );
    }

    // ==========================================
    // 12. SCOPE MENUNGGU KONFIRMASI
    // ==========================================

    public function scopeMenungguKonfirmasi(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'menunggu_konfirmasi'
        );
    }

    // ==========================================
    // 13. SCOPE DIJADWALKAN
    // ==========================================

    public function scopeDijadwalkan(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'dijadwalkan'
        );
    }

    // ==========================================
    // 14. SCOPE SELESAI
    // ==========================================

    public function scopeSelesai(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'selesai'
        );
    }

    // ==========================================
    // 15. SCOPE DIBATALKAN
    // ==========================================

    public function scopeDibatalkan(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            'dibatalkan'
        );
    }

    // ==========================================
    // 16. SCOPE PEMESANAN JADWAL RUTIN
    // ==========================================

    public function scopeJadwalRutin(
        Builder $query
    ): Builder {
        return $query->whereNotNull(
            'pola_jadwal_konsultasi_id'
        );
    }

    // ==========================================
    // 17. SCOPE PEMESANAN JADWAL LAMA
    // ==========================================

    public function scopeJadwalLama(
        Builder $query
    ): Builder {
        return $query
            ->whereNotNull('jadwal_konsultasi_id')
            ->whereNull('pola_jadwal_konsultasi_id');
    }

    // ==========================================
    // 18. SCOPE TANGGAL KONSULTASI RUTIN
    // ==========================================

    public function scopePadaTanggal(
        Builder $query,
        string $tanggal
    ): Builder {
        return $query->whereDate(
            'tanggal_konsultasi',
            $tanggal
        );
    }

    // ==========================================
    // 19. SCOPE BERDASARKAN POLA DAN TANGGAL
    // ==========================================

    public function scopePadaPolaDanTanggal(
        Builder $query,
        int $polaJadwalId,
        string $tanggal
    ): Builder {
        return $query
            ->where(
                'pola_jadwal_konsultasi_id',
                $polaJadwalId
            )
            ->whereDate(
                'tanggal_konsultasi',
                $tanggal
            );
    }

    // ==========================================
    // 20. CEK STATUS PERMINTAAN
    // ==========================================

    public function getMasihAktifAttribute(): bool
    {
        return in_array(
            $this->status,
            self::STATUS_AKTIF,
            true
        );
    }

    // ==========================================
    // 21. CEK JENIS JADWAL
    // ==========================================

    public function getMenggunakanJadwalRutinAttribute(): bool
    {
        return $this->pola_jadwal_konsultasi_id !== null;
    }

    // ==========================================
    // 22. TANGGAL PELAKSANAAN KONSULTASI
    // ==========================================

    public function getTanggalPelaksanaanAttribute(): ?string
    {
        if ($this->pola_jadwal_konsultasi_id !== null) {
            return $this->tanggal_konsultasi
                ?->format('Y-m-d');
        }

        return $this->jadwalKonsultasi
            ?->tanggal
            ?->format('Y-m-d');
    }

    // ==========================================
    // 23. JAM MULAI PELAKSANAAN
    // ==========================================

    public function getJamMulaiPelaksanaanAttribute(): ?string
    {
        if ($this->pola_jadwal_konsultasi_id !== null) {
            return $this->jam_mulai_konsultasi;
        }

        return $this->jadwalKonsultasi
            ?->jam_mulai;
    }

    // ==========================================
    // 24. JAM SELESAI PELAKSANAAN
    // ==========================================

    public function getJamSelesaiPelaksanaanAttribute(): ?string
    {
        if ($this->pola_jadwal_konsultasi_id !== null) {
            return $this->jam_selesai_konsultasi;
        }

        return $this->jadwalKonsultasi
            ?->jam_selesai;
    }

    // ==========================================
    // 25. LOKASI PELAKSANAAN
    // ==========================================

    public function getLokasiPelaksanaanAttribute(): ?string
    {
        if ($this->pola_jadwal_konsultasi_id !== null) {
            return $this->lokasi_konsultasi;
        }

        return $this->jadwalKonsultasi
            ?->lokasi;
    }

    // ==========================================
    // 26. ANGGOTA PELAKSANA KONSULTASI
    // ==========================================

    public function getAnggotaPelaksanaAttribute(): ?TimKonseling
    {
        if ($this->pola_jadwal_konsultasi_id !== null) {
            return $this->timKonselingPelaksana;
        }

        return $this->jadwalKonsultasi
            ?->timKonseling;
    }

    // ==========================================
    // 27. CEK HASIL KONSULTASI TERSIMPAN
    // ==========================================

    public function getMemilikiHasilAttribute(): bool
    {
        if ($this->relationLoaded('hasilKonsultasi')) {
            return $this->hasilKonsultasi !== null;
        }

        return $this->hasilKonsultasi()->exists();
    }

    // ==========================================
    // 28. RELASI PENGADUAN
    // ==========================================

    public function pengaduan(): BelongsTo
    {
        return $this->belongsTo(
            Pengaduan::class,
            'pengaduan_id'
        );
    }
}
