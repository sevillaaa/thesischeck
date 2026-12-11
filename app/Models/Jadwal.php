<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Jadwal extends Model
{
    protected $table = 'jadwal';

    protected $fillable = [
        'mahasiswa_id', 'dosen_id', 'tahap_id', 'tanggal', 'jam', 'metode', 'lokasi_atau_link',
        'catatan', 'status', 'reminder_email', 'reminder_h1_at', 'reminder_h0_at',
        'minta_ubah_at', 'minta_ubah_alasan', 'bersedia_menunggu',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'reminder_email' => 'boolean',
            'reminder_h1_at' => 'datetime',
            'reminder_h0_at' => 'datetime',
            'minta_ubah_at' => 'datetime',
            'bersedia_menunggu' => 'boolean',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function tahap(): BelongsTo
    {
        return $this->belongsTo(Tahapan::class, 'tahap_id');
    }

    public function lampiran(): HasMany
    {
        return $this->hasMany(Lampiran::class, 'jadwal_id');
    }

    public function jamPendek(): string
    {
        return substr((string) $this->jam, 0, 5);
    }

    public function waktu(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . $this->jamPendek());
    }

    public function metodeLabel(): string
    {
        return $this->metode === 'daring' ? 'Daring' : 'Tatap muka';
    }

    public function linkUrl(): ?string
    {
        if ($this->metode !== 'daring' || ! $this->lokasi_atau_link) {
            return null;
        }
        return str_starts_with($this->lokasi_atau_link, 'http') ? $this->lokasi_atau_link : 'https://' . $this->lokasi_atau_link;
    }

    /** Jadwal yang waktunya belum tiba (tanggal & jam). */
    public function scopeBerikutnya($q)
    {
        return $q->where('status', 'berikutnya')
            ->where(function ($w) {
                $w->whereDate('tanggal', '>', today())
                  ->orWhere(fn ($h) => $h->whereDate('tanggal', today())->where('jam', '>=', now()->format('H:i:s')));
            })
            ->orderBy('tanggal')->orderBy('jam');
    }

    /** Jadwal yang waktunya sudah lewat tapi belum dikonfirmasi (masih "berikutnya"). */
    public function scopeTerlewat($q)
    {
        return $q->where('status', 'berikutnya')
            ->where(function ($w) {
                $w->whereDate('tanggal', '<', today())
                  ->orWhere(fn ($h) => $h->whereDate('tanggal', today())->where('jam', '<', now()->format('H:i:s')));
            });
    }

    public function sudahLewat(): bool
    {
        return $this->waktu()->isPast();
    }

    /**
     * Jadwal lain milik dosen yang sama di tanggal itu yang jaraknya kurang dari
     * satu sesi bimbingan (default 60 menit) dari jam yang diberikan.
     */
    public static function cariBentrok(int $dosenId, string $tanggal, string $jam, array $kecuali = []): Collection
    {
        $durasi = (int) config('thesischeck.durasi_bimbingan_menit', 60);
        $waktu = Carbon::parse($tanggal . ' ' . substr($jam, 0, 5));

        return static::with('mahasiswa')
            ->where('dosen_id', $dosenId)
            ->where('status', 'berikutnya')
            ->whereDate('tanggal', $waktu->toDateString())
            ->whereNotIn('id', array_filter($kecuali))
            ->get()
            ->filter(fn (Jadwal $j) => abs($j->waktu()->diffInMinutes($waktu, false)) < $durasi)
            ->values();
    }
}
