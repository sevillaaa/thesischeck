<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Services\Notifier;
use Illuminate\Http\Request;

class ValidasiController extends Controller
{
    private function milik(Request $request, CheckIn $checkIn): void
    {
        abort_unless((int) $checkIn->dosen_id === (int) $request->user()->id, 403, 'Check-In ini ditujukan ke pembimbing lain.');
    }

    /** One-click approve (P1 maupun P2). */
    public function setujui(Request $request, CheckIn $checkIn)
    {
        $this->milik($request, $checkIn);
        if ($checkIn->status !== 'menunggu') {
            return back()->with('err', 'Check-In ini tidak dalam status menunggu.');
        }
        $checkIn->update(['status' => 'disetujui', 'disetujui_at' => now()]);

        return back()->with('ok', 'Check-In ' . $checkIn->mahasiswa->nama . ' (' . $checkIn->tanggal->translatedFormat('d M Y') . ') disetujui.');
    }

    public function perbaikan(Request $request, CheckIn $checkIn)
    {
        $this->milik($request, $checkIn);
        abort_unless($checkIn->status === 'menunggu', 403, 'Hanya Check-In berstatus menunggu yang dapat diminta perbaikan.');

        return view('dosen.perbaikan', ['c' => $checkIn->load(['mahasiswa', 'tahap', 'lampiran'])]);
    }

    public function kirimPerbaikan(Request $request, CheckIn $checkIn)
    {
        $this->milik($request, $checkIn);
        abort_unless($checkIn->status === 'menunggu', 403);

        $data = $request->validate([
            'catatan_perbaikan' => ['required', 'string', 'max:3000'],
            'tenggat_perbaikan' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], ['catatan_perbaikan' => 'Catatan perbaikan', 'tenggat_perbaikan' => 'Tenggat']);

        $checkIn->update($data + ['status' => 'perlu_perbaikan']);

        $m = $checkIn->mahasiswa;
        Notifier::kirim($m->email, 'Perbaikan catatan Check-In ' . $checkIn->tanggal->translatedFormat('d M Y'), [
            'Halo ' . $m->nama . ',',
            $request->user()->nama . ' meminta Anda membetulkan catatan Check-In tanggal ' . $checkIn->tanggal->translatedFormat('d M Y') . ':',
            $data['catatan_perbaikan'],
            ! empty($data['tenggat_perbaikan']) ? 'Tenggat perbaikan: ' . \Carbon\Carbon::parse($data['tenggat_perbaikan'])->translatedFormat('d M Y') . '.' : '',
        ], 'perbaikan_catatan', aksi: ['label' => 'Perbaiki catatan', 'url' => route('mahasiswa.checkin.edit', $checkIn)]);

        return redirect()->route('dosen.dashboard')->with('ok', 'Permintaan perbaikan dikirim ke ' . $m->nama . '.');
    }
}
