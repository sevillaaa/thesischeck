<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends Model
{
    protected $table = 'tindak_lanjut';

    /** Jenis yang bisa dipilih koordinator. */
    public const JENIS = [
        'kirim_peringatan' => 'Kirim peringatan',
        'panggil_mahasiswa' => 'Panggil mahasiswa',
    ];

    /** Label untuk riwayat; "eskalasi" tidak dipakai lagi tapi tetap bisa tampil di data lama. */
    private const LABEL = self::JENIS + ['eskalasi' => 'Eskalasi'];

    protected $fillable = [
        'mahasiswa_id', 'koordinator_id', 'jenis', 'catatan', 'tanggal_panggilan',
        'tempat', 'tenggat', 'penerima_email', 'status', 'selesai_at', 'selesai_keterangan',
        'kehadiran', 'catatan_hasil', 'lanjutan_dari_id',
    ];

    protected function casts(): array
    {
        return ['tanggal_panggilan' => 'datetime', 'tenggat' => 'date', 'selesai_at' => 'datetime'];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    public function jenisLabel(): string
    {
        return self::LABEL[$this->jenis] ?? $this->jenis;
    }

    /**
     * Masih aktif, tenggatnya sudah lewat, dan mahasiswa belum Check-In sejak tindak lanjut dibuat.
     * $checkInTerakhir: Check-In terbaru mahasiswa (boleh null).
     */
    public function tenggatLewat(?CheckIn $checkInTerakhir): bool
    {
        if ($this->status !== 'aktif' || ! $this->tenggat || ! $this->tenggat->lt(today())) {
            return false;
        }
        return ! $checkInTerakhir
            || $checkInTerakhir->tanggal->copy()->startOfDay()->lt($this->created_at->copy()->startOfDay());
    }

    public function isPanggilan(): bool
    {
        return $this->jenis === 'panggil_mahasiswa';
    }

    /** Panggilan yang waktunya sudah lewat tapi kehadirannya belum dikonfirmasi koordinator. */
    public function perluKonfirmasiKehadiran(): bool
    {
        return $this->isPanggilan() && $this->status === 'aktif' && $this->kehadiran === null
            && $this->tanggal_panggilan && $this->tanggal_panggilan->isPast();
    }

    public function kehadiranLabel(): ?string
    {
        return ['hadir' => 'Hadir', 'tidak_hadir' => 'Tidak hadir'][$this->kehadiran] ?? null;
    }

    public function scopePerluKonfirmasiKehadiran($q)
    {
        return $q->where('jenis', 'panggil_mahasiswa')->where('status', 'aktif')
            ->whereNull('kehadiran')->where('tanggal_panggilan', '<', now());
    }
}
