<?php

namespace App\Models;

use App\Support\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mahasiswa extends Model
{
    protected $table = 'mahasiswa';
    protected $primaryKey = 'user_id';
    public $incrementing = false;

    protected $fillable = ['user_id', 'judul', 'tahap_id', 'status_exum', 'status_cache'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tahap(): BelongsTo
    {
        return $this->belongsTo(Tahapan::class, 'tahap_id');
    }

    public function pembimbing(): HasMany
    {
        return $this->hasMany(Pembimbing::class, 'mahasiswa_id', 'user_id');
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class, 'mahasiswa_id', 'user_id');
    }

    public function latestCheckIn(): HasOne
    {
        return $this->hasOne(CheckIn::class, 'mahasiswa_id', 'user_id')->latestOfMany(['tanggal', 'id']);
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(Jadwal::class, 'mahasiswa_id', 'user_id');
    }

    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjut::class, 'mahasiswa_id', 'user_id');
    }

    public function tindakLanjutAktif(): HasMany
    {
        return $this->tindakLanjut()->where('status', 'aktif');
    }

    // ---- helper ----

    /** Relasi yang perlu di-eager-load agar status & tabel tidak N+1. */
    public static function eagerUmum(): array
    {
        return ['user', 'tahap', 'pembimbing.dosen', 'latestCheckIn', 'tindakLanjutAktif'];
    }

    public function dosen(string $peran): ?User
    {
        return $this->pembimbing->firstWhere('peran', $peran)?->dosen;
    }

    public function hariSejakCheckIn(): int
    {
        $acuan = $this->latestCheckIn?->tanggal ?? $this->created_at ?? now();
        return max(0, (int) $acuan->copy()->startOfDay()->diffInDays(today()));
    }

    /** Status rule-based (§4): override intervensi, lalu hitungan hari. */
    public function hitungStatus(): string
    {
        return Status::hitung($this->hariSejakCheckIn(), $this->tindakLanjutAktif->isNotEmpty());
    }

    public function progressPersen(): int
    {
        return (int) round(($this->tahap->urutan / Tahapan::TOTAL) * 100);
    }

    /** Tindak lanjut aktif yang tenggatnya sudah lewat tanpa Check-In (relasi harus sudah dimuat). */
    public function tindakLanjutTenggatLewat()
    {
        return $this->tindakLanjutAktif->filter(fn ($t) => $t->tenggatLewat($this->latestCheckIn))->values();
    }
}
