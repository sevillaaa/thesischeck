<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Services\Monitoring;
use App\Support\Status;
use Illuminate\Http\Request;

class DosenController extends Controller
{
    /** Daftar dosen + jumlah & daftar mahasiswa bimbingan masing-masing. */
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $semuaMhs = Monitoring::mahasiswa();

        // Check-In yang menunggu validasi per dosen (jumlah & yang paling lama)
        $menunggu = CheckIn::where('status', 'menunggu')->get(['dosen_id', 'created_at'])->groupBy('dosen_id');

        $urutStatus = [Status::MACET => 0, Status::PERLU_PERHATIAN => 1, Status::DALAM_INTERVENSI => 2, Status::AKTIF => 3];

        $daftar = Monitoring::bebanDosen()->map(function ($b) use ($semuaMhs, $menunggu, $urutStatus) {
            $id = (int) $b->dosen->id;

            $b->mahasiswa = $semuaMhs
                ->map(function ($m) use ($id) {
                    $p = $m->pembimbing->first(fn ($p) => (int) $p->dosen_id === $id);
                    return $p ? (object) ['m' => $m, 'peran' => $p->peran] : null;
                })
                ->filter()
                ->sortBy(fn ($x) => $x->peran . ($urutStatus[$x->m->status_hitung] ?? 9) . $x->m->user->nama)
                ->values();

            $b->rekap = $b->mahasiswa->countBy(fn ($x) => $x->m->status_hitung);

            $antre = $menunggu->get($id, collect());
            $b->menunggu = $antre->count();
            $b->menungguTerlama = $antre->isNotEmpty()
                ? (int) $antre->min('created_at')->copy()->startOfDay()->diffInDays(today())
                : null;

            return $b;
        });

        // Cari nama/NIP dosen, atau nama/NIM mahasiswa bimbingannya
        if ($q !== '') {
            $k = mb_strtolower($q);
            $cocok = fn ($s) => str_contains(mb_strtolower((string) $s), $k);
            $daftar = $daftar->filter(fn ($b) => $cocok($b->dosen->nama) || $cocok($b->dosen->nip)
                || $b->mahasiswa->contains(fn ($x) => $cocok($x->m->user->nama) || $cocok($x->m->user->nim)))->values();
        }

        return view('koordinator.dosen', ['daftar' => $daftar, 'q' => $q]);
    }
}
