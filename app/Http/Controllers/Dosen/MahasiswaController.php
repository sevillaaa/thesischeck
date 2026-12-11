<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Tahapan;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;

class MahasiswaController extends Controller
{
    public function index(Request $request)
    {
        $bimbingan = DashboardController::bimbingan($request->user()->id);
        $peran = $request->query('peran');
        $status = $request->query('status');
        if (in_array($peran, ['P1', 'P2'], true)) {
            $bimbingan = $bimbingan->where('peran', $peran)->values();
        }
        if ($status) {
            $bimbingan = $bimbingan->where('status', $status)->values();
        }

        return view('dosen.mahasiswa-index', compact('bimbingan', 'peran', 'status'));
    }

    private function peran(Request $request, User $mahasiswa): string
    {
        $peran = Pembimbing::where('dosen_id', $request->user()->id)->where('mahasiswa_id', $mahasiswa->id)->value('peran');
        abort_unless($peran, 403, 'Mahasiswa ini bukan bimbingan Anda.');
        return $peran;
    }

    public function show(Request $request, User $mahasiswa)
    {
        $peran = $this->peran($request, $mahasiswa);
        $mhs = Mahasiswa::with(Mahasiswa::eagerUmum())->findOrFail($mahasiswa->id);

        return view('dosen.mahasiswa-show', [
            'mhs' => $mhs,
            'peran' => $peran,
            'tahapan' => Tahapan::urut(),
            'pending' => CheckIn::with(['tahap', 'lampiran'])->where('mahasiswa_id', $mahasiswa->id)
                ->where('dosen_id', $request->user()->id)->where('status', 'menunggu')->orderBy('tanggal')->get(),
            'riwayat' => CheckIn::with(['tahap', 'lampiran', 'dosen'])->where('mahasiswa_id', $mahasiswa->id)
                ->orderByDesc('tanggal')->orderByDesc('id')->get(),
            'jadwal' => Jadwal::with(['dosen', 'tahap'])->where('mahasiswa_id', $mahasiswa->id)->berikutnya()->get(),
        ]);
    }

    /** Hanya Pembimbing 1 yang boleh menaikkan tahap (Spesifikasi §5). */
    public function naikkanTahap(Request $request, User $mahasiswa)
    {
        $peran = $this->peran($request, $mahasiswa);
        abort_unless($peran === 'P1', 403, 'Kenaikan tahap hanya dapat dilakukan oleh Pembimbing 1.');

        $mhs = Mahasiswa::with(['tahap', 'pembimbing.dosen'])->findOrFail($mahasiswa->id);
        $berikut = $mhs->tahap->berikutnya();
        if (! $berikut) {
            return back()->with('err', 'Mahasiswa sudah berada di tahap terakhir (Sidang).');
        }
        if ($mhs->tahap->urutan == 1 && $mhs->status_exum !== 'disetujui') {
            return back()->with('err', 'Status Exum belum Disetujui oleh sistem kampus, tahap belum bisa dinaikkan.');
        }

        $lama = $mhs->tahap->nama;
        $mhs->update(['tahap_id' => $berikut->id]);

        Notifier::kirim($mahasiswa->email, 'Tahap skripsi naik ke ' . $berikut->nama, [
            'Selamat, ' . $mahasiswa->nama . '!',
            $request->user()->nama . ' (Pembimbing 1) telah mengesahkan kenaikan tahap skripsi Anda dari ' . $lama . ' ke ' . $berikut->nama . '.',
        ], 'naik_tahap', cc: array_filter([$mhs->dosen('P2')?->email]));

        return back()->with('ok', $mahasiswa->nama . ' naik ke tahap ' . $berikut->nama . '.');
    }
}
