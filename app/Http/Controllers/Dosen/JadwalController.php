<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\DosenTidakTersedia;
use App\Models\Jadwal;
use App\Services\PermintaanUbah;
use Illuminate\Http\Request;

/**
 * Jadwal bimbingan untuk dosen. Jadwal dicatat, diubah, dan dikonfirmasi oleh mahasiswa;
 * dosen dapat melihat jadwal bentrok dan meminta mahasiswa mengubah jadwal.
 */
class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $base = Jadwal::with(['mahasiswa', 'tahap', 'lampiran'])->where('dosen_id', $request->user()->id);
        $mendatang = (clone $base)->berikutnya()->get();

        // Tandai jadwal yang jaraknya kurang dari satu sesi dengan jadwal lain
        $durasi = (int) config('thesischeck.durasi_bimbingan_menit', 60);
        foreach ($mendatang as $j) {
            $dekat = $mendatang->filter(fn ($o) => $o->id !== $j->id
                && $o->tanggal->isSameDay($j->tanggal)
                && abs($o->waktu()->diffInMinutes($j->waktu(), false)) < $durasi);

            // Berdekatan tapi salah satu mahasiswa sudah bersedia menunggu giliran -> bukan bentrok
            [$antre, $bentrok] = $dekat->partition(fn ($o) => $o->bersedia_menunggu || $j->bersedia_menunggu);
            $j->setAttribute('bentrok_dengan', $bentrok->values());
            $j->setAttribute('antre_dengan', $antre->values());
        }

        return view('dosen.jadwal', [
            'mendatang' => $mendatang,
            'jumlahBentrok' => $mendatang->filter(fn ($j) => $j->bentrok_dengan->isNotEmpty())->count(),
            'terlewat' => (clone $base)->terlewat()->orderByDesc('tanggal')->orderByDesc('jam')->get(),
            'riwayat' => (clone $base)->where('status', '!=', 'berikutnya')
                ->orderByDesc('tanggal')->orderByDesc('jam')->limit(30)->get(),
            'tidakTersedia' => DosenTidakTersedia::where('dosen_id', $request->user()->id)->mendatang()->get(),
        ]);
    }

    /** Kirim permintaan ke mahasiswa agar mengubah jadwal. Jadwal tidak diubah oleh dosen. */
    public function mintaUbah(Request $request, Jadwal $jadwal)
    {
        abort_unless((int) $jadwal->dosen_id === (int) $request->user()->id, 403);
        abort_unless($jadwal->status === 'berikutnya' && ! $jadwal->sudahLewat(), 403, 'Hanya jadwal mendatang yang dapat diminta diubah.');

        $data = $request->validate(['alasan' => ['nullable', 'string', 'max:500']], [], ['alasan' => 'Alasan']);
        PermintaanUbah::kirim($jadwal->load('mahasiswa'), $request->user(), $data['alasan'] ?? null);
        $m = $jadwal->mahasiswa;

        return back()->with('ok', 'Permintaan ubah jadwal dikirim ke ' . $m->nama . '.');
    }
}
