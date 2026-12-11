<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class DosenTidakTersedia extends Model
{
    protected $table = 'dosen_tidak_tersedia';

    protected $fillable = ['dosen_id', 'tanggal', 'jam_mulai', 'jam_selesai', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }

    public function dosen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dosen_id');
    }

    public function mulai(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . substr((string) $this->jam_mulai, 0, 5));
    }

    public function selesai(): Carbon
    {
        return Carbon::parse($this->tanggal->format('Y-m-d') . ' ' . substr((string) $this->jam_selesai, 0, 5));
    }

    /** "09:00–12:00" */
    public function label(): string
    {
        return substr((string) $this->jam_mulai, 0, 5) . '–' . substr((string) $this->jam_selesai, 0, 5);
    }

    /** Apakah sesi bimbingan [mulai, mulai + durasi) menimpa waktu tidak tersedia ini. */
    public function menimpaSesi(Carbon $mulaiSesi): bool
    {
        $selesaiSesi = $mulaiSesi->copy()->addMinutes((int) config('thesischeck.durasi_bimbingan_menit', 60));
        return $this->mulai()->lt($selesaiSesi) && $this->selesai()->gt($mulaiSesi);
    }

    /** Waktu tidak tersedia dosen yang menimpa sesi bimbingan pada tanggal & jam ini. */
    public static function menimpa(int $dosenId, string $tanggal, string $jam): Collection
    {
        $mulaiSesi = Carbon::parse($tanggal . ' ' . substr($jam, 0, 5));

        return static::where('dosen_id', $dosenId)
            ->whereDate('tanggal', $mulaiSesi->toDateString())
            ->get()
            ->filter(fn (self $b) => $b->menimpaSesi($mulaiSesi))
            ->values();
    }

    public function scopeMendatang($q)
    {
        return $q->whereDate('tanggal', '>=', today())->orderBy('tanggal')->orderBy('jam_mulai');
    }
}
