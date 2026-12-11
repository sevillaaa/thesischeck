<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Jadwal;
use App\Models\Pembimbing;
use App\Support\Status;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Daftar baris pembimbing milik dosen + status terhitung tiap mahasiswa. */
    public static function bimbingan(int $dosenId)
    {
        return Pembimbing::with(['mhs.user', 'mhs.tahap', 'mhs.latestCheckIn', 'mhs.tindakLanjutAktif'])
            ->where('dosen_id', $dosenId)
            ->get()
            ->filter(fn ($p) => $p->mhs !== null)
            ->map(function ($p) {
                $p->status = $p->mhs->hitungStatus();
                $p->hari = $p->mhs->hariSejakCheckIn();
                return $p;
            })
            ->sortBy(fn ($p) => $p->peran . '|' . $p->mhs->user->nama)
            ->values();
    }

    public function index(Request $request)
    {
        $u = $request->user();
        $bimbingan = self::bimbingan($u->id);

        return view('dosen.dashboard', [
            'u' => $u,
            'bimbingan' => $bimbingan,
            'kpi' => [
                'total' => $bimbingan->count(),
                'p1' => $bimbingan->where('peran', 'P1')->count(),
                'p2' => $bimbingan->where('peran', 'P2')->count(),
                'perhatian' => $bimbingan->where('status', Status::PERLU_PERHATIAN)->count(),
                'macet' => $bimbingan->where('status', Status::MACET)->count(),
            ],
            'pending' => CheckIn::with(['mahasiswa', 'tahap', 'lampiran'])
                ->where('dosen_id', $u->id)->where('status', 'menunggu')
                ->orderBy('tanggal')->get(),
            'jadwal' => Jadwal::with(['mahasiswa', 'tahap', 'lampiran', 'dosen'])
                ->where('dosen_id', $u->id)->berikutnya()->first(),
        ]);
    }
}
