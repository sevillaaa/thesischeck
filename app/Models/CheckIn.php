<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CheckIn extends Model
{
    protected $table = 'check_in';

    protected $fillable = [
        'mahasiswa_id', 'dosen_id', 'peran', 'tahap_id', 'tanggal', 'yang_dibahas',
        'catatan_revisi', 'status', 'catatan_perbaikan', 'tenggat_perbaikan', 'disetujui_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tenggat_perbaikan' => 'date',
            'disetujui_at' => 'datetime',
        ];
    }

    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mahasiswa_id');
    }

    public function mhs(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class, 'mahasiswa_id', 'user_id');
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
        return $this->hasMany(Lampiran::class, 'check_in_id');
    }

    /** Siapa saja yang boleh melihat check-in ini. */
    public function bolehDilihat(User $u): bool
    {
        return $u->isKoordinator()
            || (int) $u->id === (int) $this->mahasiswa_id
            || ($u->isDosen() && $u->peranTerhadap($this->mahasiswa_id) !== null);
    }

    /** Jumlah poin revisi (baris/nomor) untuk ringkasan. */
    public function jumlahPoinRevisi(): int
    {
        $t = trim((string) $this->catatan_revisi);
        if ($t === '') {
            return 0;
        }
        $n = preg_match_all('/(^|\s)\d+\)/', $t);
        if ($n > 0) {
            return $n;
        }
        return count(array_filter(preg_split('/\r\n|\n|(?<=\.)\s+/', $t), fn ($s) => trim($s) !== ''));
    }
}
