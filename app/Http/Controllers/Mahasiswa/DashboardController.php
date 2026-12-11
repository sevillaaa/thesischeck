<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Tahapan;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $mhs = Mahasiswa::with(Mahasiswa::eagerUmum())->findOrFail($u->id);

        return view('mahasiswa.dashboard', [
            'u' => $u,
            'mhs' => $mhs,
            'tahapan' => Tahapan::urut(),
            'jadwal' => Jadwal::with(['dosen', 'tahap', 'lampiran'])->where('mahasiswa_id', $u->id)->berikutnya()->first(),
            'riwayat' => CheckIn::with(['tahap', 'lampiran', 'dosen'])->where('mahasiswa_id', $u->id)
                ->orderByDesc('tanggal')->orderByDesc('id')->limit(5)->get(),
            'perbaikan' => CheckIn::where('mahasiswa_id', $u->id)->where('status', 'perlu_perbaikan')->with('dosen')->get(),
            'terlewat' => Jadwal::where('mahasiswa_id', $u->id)->terlewat()->count(),
            'mintaUbah' => Jadwal::where('mahasiswa_id', $u->id)->berikutnya()->whereNotNull('minta_ubah_at')->count(),
        ]);
    }
}
