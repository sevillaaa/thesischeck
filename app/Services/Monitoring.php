<?php

namespace App\Services;

use App\Models\Mahasiswa;
use App\Models\User;
use App\Support\Status;
use Illuminate\Support\Collection;

/**
 * Perhitungan bersama untuk dashboard koordinator & laporan.
 */
class Monitoring
{
    /** Semua mahasiswa + atribut sementara ->status dan ->hari. */
    public static function mahasiswa(): Collection
    {
        // Hanya akun yang sudah memverifikasi email
        return Mahasiswa::with(Mahasiswa::eagerUmum())
            ->whereHas('user', fn ($q) => $q->whereNotNull('email_verified_at'))
            ->get()
            ->each(function (Mahasiswa $m) {
                $m->setAttribute('hari', $m->hariSejakCheckIn());
                $m->setAttribute('status_hitung', $m->hitungStatus());
            })
            ->sortBy(fn ($m) => $m->user->nama)
            ->values();
    }

    /** Terapkan filter umum (q, dosen, status, tahap) dari query string. */
    public static function filter(Collection $list, array $f): Collection
    {
        if (! empty($f['q'])) {
            $q = mb_strtolower($f['q']);
            $list = $list->filter(fn ($m) => str_contains(mb_strtolower($m->user->nama), $q) || str_contains((string) $m->user->nim, $q));
        }
        if (! empty($f['dosen'])) {
            $list = $list->filter(fn ($m) => $m->pembimbing->contains('dosen_id', (int) $f['dosen']));
        }
        if (! empty($f['status'])) {
            $list = $list->where('status_hitung', $f['status']);
        }
        if (! empty($f['tahap'])) {
            $list = $list->where('tahap_id', (int) $f['tahap']);
        }
        return $list->values();
    }

    public static function kpi(Collection $list): array
    {
        return [
            'total' => $list->count(),
            'aktif' => $list->where('status_hitung', Status::AKTIF)->count(),
            'perhatian' => $list->where('status_hitung', Status::PERLU_PERHATIAN)->count(),
            'macet' => $list->where('status_hitung', Status::MACET)->count(),
            'intervensi' => $list->where('status_hitung', Status::DALAM_INTERVENSI)->count(),
        ];
    }

    /** Beban per dosen = jumlah mahasiswa bimbingan sebagai P1 dan P2 (dari daftar pembimbing yang diimpor). */
    public static function bebanDosen(): Collection
    {
        $list = User::where('role', User::DOSEN)->whereNotNull('email_verified_at')->with('bimbingan')->orderBy('nama')->get()
            ->map(function (User $d) {
                $p1 = $d->bimbingan->where('peran', 'P1')->count();
                $p2 = $d->bimbingan->where('peran', 'P2')->count();
                return (object) ['dosen' => $d, 'p1' => $p1, 'p2' => $p2, 'total' => $p1 + $p2];
            });

        // Panjang bar relatif terhadap dosen dengan bimbingan terbanyak (untuk melihat sebaran beban)
        $maks = max(1, (int) $list->max('total'));
        return $list->each(fn ($b) => $b->persen = (int) round($b->total / $maks * 100));
    }
}
