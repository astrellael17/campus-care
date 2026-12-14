<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PolaJadwalKonsultasi extends Model
{
    use SoftDeletes;

    // ==========================================
    // 1. NAMA TABEL
    // ==========================================

    protected $table = 'pola_jadwal_konsultasi';

    // ==========================================
    // 2. KONSTANTA STATUS
    // ==========================================

    public const STATUS_TERSEDIA = 'tersedia';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUS_PEMESANAN_AKTIF = [
        'menunggu_konfirmasi',
        'dijadwalkan',
    ];

    // ==========================================
    // 3. KOLOM YANG BOLEH DIISI
    // ==========================================

    protected $fillable = [
        'tim_konseling_id',
        'mulai_berlaku',
        'jam_mulai',
        'jam_selesai',
        'metode',
        'lokasi',
        'kuota',
        'status',
        'catatan',
    ];

    // ==========================================
    // 4. CASTING ATRIBUT
    // ==========================================

    protected function casts(): array
    {
        return [
            'tim_konseling_id' => 'integer',
            'mulai_berlaku' => 'date',
            'kuota' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    // ==========================================
    // 5. RELASI ANGGOTA TIM KONSELING
    // ==========================================

    public function timKonseling(): BelongsTo
    {
        return $this->belongsTo(
            TimKonseling::class,
            'tim_konseling_id'
        )->withTrashed();
    }

    // ==========================================
    // 6. RELASI PERMINTAAN KONSULTASI
    // ==========================================

    public function permintaanKonsultasi(): HasMany
    {
        return $this->hasMany(
            PermintaanKonsultasi::class,
            'pola_jadwal_konsultasi_id'
        );
    }

    // ==========================================
    // 7. SCOPE POLA TERSEDIA
    // ==========================================

    public function scopeTersedia(
        Builder $query
    ): Builder {
        return $query->where(
            'status',
            self::STATUS_TERSEDIA
        );
    }

    // ==========================================
    // 8. SCOPE ANGGOTA TIM AKTIF
    // ==========================================

    public function scopeAnggotaAktif(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'timKonseling',
            function (Builder $anggota) {
                $anggota->where('is_active', true);
            }
        );
    }

    // ==========================================
    // 9. SCOPE JADWAL DAPAT DIPESAN
    // ==========================================

    public function scopeDapatDipesan(
        Builder $query
    ): Builder {
        return $query
            ->tersedia()
            ->anggotaAktif();
    }

    // ==========================================
    // 10. SCOPE BERLAKU PADA TANGGAL
    // ==========================================

    public function scopeBerlakuPada(
        Builder $query,
        string $tanggal
    ): Builder {
        return $query->whereDate(
            'mulai_berlaku',
            '<=',
            $tanggal
        );
    }

    // ==========================================
    // 11. CEK HARI KERJA SENIN-JUMAT
    // ==========================================

    public function isHariKerja(
        string $tanggal
    ): bool {
        try {
            $tanggalKonsultasi = Carbon::createFromFormat(
                '!Y-m-d',
                $tanggal,
                'Asia/Jakarta'
            );

            if (
                !$tanggalKonsultasi
                || $tanggalKonsultasi->format('Y-m-d') !== $tanggal
            ) {
                return false;
            }

            return true;

        } catch (\Throwable $exception) {
            return false;
        }
    }

    // ==========================================
    // 12. CEK KETERSEDIAAN TANGGAL
    // ==========================================

    public function tersediaPadaTanggal(
        string $tanggal
    ): bool {
        if (!$this->isHariKerja($tanggal)) {
            return false;
        }

        if ($this->status !== self::STATUS_TERSEDIA) {
            return false;
        }

        if ($this->trashed()) {
            return false;
        }

        $mulaiBerlaku = $this->mulai_berlaku
            ?->format('Y-m-d');

        if (
            !$mulaiBerlaku
            || $tanggal < $mulaiBerlaku
        ) {
            return false;
        }

        $hariIni = Carbon::now(
            'Asia/Jakarta'
        )->toDateString();

        if ($tanggal < $hariIni) {
            return false;
        }

        $anggota = $this->timKonseling;

        if (
            !$anggota
            || !$anggota->is_active
            || $anggota->trashed()
        ) {
            return false;
        }

        // Jika tanggalnya hari ini, pastikan
        // jam mulai belum terlewati.

        if ($tanggal === $hariIni) {

            $jamMulai = substr(
                (string) $this->jam_mulai,
                0,
                5
            );

            $jamSekarang = Carbon::now(
                'Asia/Jakarta'
            )->format('H:i');

            if ($jamMulai <= $jamSekarang) {
                return false;
            }
        }

        return true;
    }

    // ==========================================
    // 13. HITUNG PESERTA AKTIF PER TANGGAL
    // ==========================================

    public function jumlahPesertaPada(
        string $tanggal
    ): int {
        return $this->permintaanKonsultasi()
            ->whereDate(
                'tanggal_konsultasi',
                $tanggal
            )
            ->whereIn(
                'status',
                self::STATUS_PEMESANAN_AKTIF
            )
            ->count();
    }

    // ==========================================
    // 14. HITUNG SISA KUOTA PER TANGGAL
    // ==========================================

    public function sisaKuotaPada(
        string $tanggal
    ): int {
        return max(
            0,
            (int) $this->kuota
                - $this->jumlahPesertaPada($tanggal)
        );
    }

    // ==========================================
    // 15. CEK KUOTA TERSEDIA
    // ==========================================

    public function memilikiKuotaPada(
        string $tanggal
    ): bool {
        if (!$this->tersediaPadaTanggal($tanggal)) {
            return false;
        }

        return $this->sisaKuotaPada($tanggal) > 0;
    }

    // ==========================================
    // 16. CEK STATUS POLA
    // ==========================================

    public function getMasihTersediaAttribute(): bool
    {
        return $this->status === self::STATUS_TERSEDIA
            && !$this->trashed();
    }

    // ==========================================
    // 17. CEK STATUS ANGGOTA
    // ==========================================

    public function getAnggotaSedangAktifAttribute(): bool
    {
        $anggota = $this->timKonseling;

        return $anggota !== null
            && (bool) $anggota->is_active
            && !$anggota->trashed();
    }

    // ==========================================
    // 18. INFORMASI HARI JADWAL
    // ==========================================

   public function getHariJadwalAttribute(): string
    {
        return 'Senin–Minggu';
    }
    // ==========================================
    // 19. INFORMASI METODE KONSULTASI
    // ==========================================

    public function getLabelMetodeAttribute(): string
    {
        return 'Tatap Muka';
    }
}
