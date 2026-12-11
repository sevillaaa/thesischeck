<?php

namespace App\Http\Controllers\Koordinator;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\ImporPembimbing;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Tahapan;
use App\Models\User;
use App\Services\Monitoring;
use Illuminate\Http\Request;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $semua = Monitoring::mahasiswa();
        $f = $request->only(['q', 'dosen', 'status', 'tahap']);

        return view('koordinator.mahasiswa', [
            'list' => Monitoring::filter($semua, $f),
            'kpi' => Monitoring::kpi($semua),
            'dosenList' => User::where('role', 'dosen')->orderBy('nama')->get(),
            'tahapan' => Tahapan::urut(),
            'impor' => ImporPembimbing::latest()->first(),
            'f' => $f,
        ]);
    }

    /** Detail satu mahasiswa: identitas, progress, Check-In, jadwal, dan tindak lanjut. */
    public function show(User $mahasiswa)
    {
        abort_unless($mahasiswa->isMahasiswa(), 404);
        $mhs = Mahasiswa::with(Mahasiswa::eagerUmum())->findOrFail($mahasiswa->id);

        $checkIns = CheckIn::with(['tahap', 'dosen', 'lampiran'])->where('mahasiswa_id', $mahasiswa->id)
            ->orderByDesc('tanggal')->orderByDesc('id')->get();
        $jadwal = Jadwal::with(['dosen', 'tahap'])->where('mahasiswa_id', $mahasiswa->id);

        return view('koordinator.mahasiswa-show', [
            'mhs' => $mhs,
            'status' => $mhs->hitungStatus(),
            'hari' => $mhs->hariSejakCheckIn(),
            'tahapan' => Tahapan::urut(),
            'checkIns' => $checkIns,
            'jumlah' => [
                'total' => $checkIns->count(),
                'disetujui' => $checkIns->where('status', 'disetujui')->count(),
                'menunggu' => $checkIns->where('status', 'menunggu')->count(),
                'perbaikan' => $checkIns->where('status', 'perlu_perbaikan')->count(),
            ],
            'mendatang' => (clone $jadwal)->berikutnya()->get(),
            'terlewat' => (clone $jadwal)->terlewat()->orderByDesc('tanggal')->get(),
            'tindakLanjut' => $mhs->tindakLanjut()->with('koordinator')->latest()->get(),
        ]);
    }

    /** Merekam hasil verifikasi Exum dari sistem kampus (bukan memverifikasi). */
    public function exum(Request $request, User $mahasiswa)
    {
        $data = $request->validate(['status_exum' => ['required', 'in:belum,diajukan,disetujui']]);
        Mahasiswa::where('user_id', $mahasiswa->id)->firstOrFail()->update($data);

        return back()->with('ok', 'Status Exum ' . $mahasiswa->nama . ' diperbarui.');
    }
}
