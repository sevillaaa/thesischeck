<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\Tahapan;
use App\Models\TindakLanjut;
use App\Models\User;
use App\Services\Monitoring;
use App\Support\Status;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $semua = Monitoring::mahasiswa();
        $f = $request->only(['dosen', 'status', 'tahap']);

        // Deteksi dini: semua yang tidak berstatus aktif, urut hari terlama
        $deteksi = Monitoring::filter($semua->where('status_hitung', '!=', Status::AKTIF), $f)
            ->sortByDesc('hari')->values();

        return view('koordinator.dashboard', [
            'kpi' => Monitoring::kpi($semua),
            'perluKonfirmasi' => TindakLanjut::with('mahasiswa')->perluKonfirmasiKehadiran()->orderBy('tanggal_panggilan')->get(),
            'tenggatLewat' => $semua->filter(fn ($m) => $m->tindakLanjutTenggatLewat()->isNotEmpty())->values(),
            'deteksi' => $deteksi,
            'beban' => Monitoring::bebanDosen(),
            'dosenList' => User::where('role', 'dosen')->orderBy('nama')->get(),
            'tahapan' => Tahapan::urut(),
            'f' => $f,
        ]);
    }
}
