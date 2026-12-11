<?php

namespace App\Http\Controllers\Mahasiswa;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Tahapan;
use Illuminate\Http\Request;

class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $tahapId = $request->integer('tahap') ?: null;

        $q = CheckIn::with(['tahap', 'lampiran', 'dosen'])->where('mahasiswa_id', $u->id);
        $total = (clone $q)->count();
        if ($tahapId) {
            $q->where('tahap_id', $tahapId);
        }

        return view('mahasiswa.riwayat', [
            'items' => $q->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'total' => $total,
            'tahapan' => Tahapan::urut(),
            'tahapId' => $tahapId,
        ]);
    }
}
