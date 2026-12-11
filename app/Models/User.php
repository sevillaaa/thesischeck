<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const MAHASISWA = 'mahasiswa';
    public const DOSEN = 'dosen';
    public const KOORDINATOR = 'koordinator';

    protected $fillable = ['role', 'nama', 'email', 'password', 'nim', 'nip', 'prodi'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'email_verified_at' => 'datetime'];
    }

    // ---- relasi ----
    public function mahasiswa(): HasOne
    {
        return $this->hasOne(Mahasiswa::class, 'user_id');
    }

    /** Baris pembimbing di mana user ini adalah dosen. */
    public function bimbingan(): HasMany
    {
        return $this->hasMany(Pembimbing::class, 'dosen_id');
    }

    // ---- helper ----
    public function sudahVerifikasi(): bool
    {
        return $this->email_verified_at !== null;
    }

    /** Peran dari domain email kampus: 'mahasiswa', 'dosen', atau null (bukan email kampus). */
    public static function peranDariEmail(string $email): ?string
    {
        $domain = mb_strtolower(substr(strrchr($email, '@') ?: '', 1));
        return match ($domain) {
            mb_strtolower(config('thesischeck.domain_mahasiswa')) => self::MAHASISWA,
            mb_strtolower(config('thesischeck.domain_dosen')) => self::DOSEN,
            default => null,
        };
    }

    public function isMahasiswa(): bool { return $this->role === self::MAHASISWA; }
    public function isDosen(): bool { return $this->role === self::DOSEN; }
    public function isKoordinator(): bool { return $this->role === self::KOORDINATOR; }


    /** Peran dosen ini (P1/P2) terhadap mahasiswa tertentu, atau null. */
    public function peranTerhadap(int $mahasiswaId): ?string
    {
        return Pembimbing::where('dosen_id', $this->id)
            ->where('mahasiswa_id', $mahasiswaId)
            ->value('peran');
    }

    /** "Dr. Niskarto Zendrato" -> "Dr. Niskarto Z." */
    public function getNamaSingkatAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->nama));
        if (count($parts) <= 2) {
            return $this->nama;
        }
        $last = array_pop($parts);
        return implode(' ', $parts) . ' ' . mb_substr($last, 0, 1) . '.';
    }

    public function getInisialAttribute(): string
    {
        $parts = array_values(array_filter(preg_split('/\s+/', preg_replace('/^(Dr|Prof|Ir)\.?\s+/i', '', $this->nama))));
        $ini = mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);
        return mb_strtoupper($ini);
    }
}
