<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lampiran extends Model
{
    protected $table = 'lampiran';
    public $timestamps = false;

    protected $fillable = ['check_in_id', 'jadwal_id', 'nama_file', 'path', 'ukuran', 'mime', 'uploaded_at'];

    protected function casts(): array
    {
        return ['uploaded_at' => 'datetime'];
    }

    public function checkIn(): BelongsTo
    {
        return $this->belongsTo(CheckIn::class, 'check_in_id');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(Jadwal::class, 'jadwal_id');
    }

    public function mahasiswaId(): ?int
    {
        return $this->checkIn?->mahasiswa_id ?? $this->jadwal?->mahasiswa_id;
    }

    public function ukuranLabel(): string
    {
        $b = $this->ukuran;
        if ($b >= 1048576) {
            return number_format($b / 1048576, 1, ',', '.') . ' MB';
        }
        return max(1, (int) round($b / 1024)) . ' KB';
    }
}
