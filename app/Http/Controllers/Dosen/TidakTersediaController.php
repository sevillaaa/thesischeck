<?php

namespace App\Http\Controllers\Dosen;

use App\Http\Controllers\Controller;
use App\Models\DosenTidakTersedia;
use App\Models\Jadwal;
use App\Services\PermintaanUbah;
use Illuminate\Http\Request;

/**
 * Dosen mencatat waktu tidak tersedia (agenda sekali). Mahasiswa tidak bisa membuat
 * jadwal di waktu itu; jadwal yang sudah ada dan tertimpa otomatis diminta diubah.
 */
class TidakTersediaController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai.',
        ], ['tanggal' => 'Tanggal', 'jam_mulai' => 'Jam mulai', 'jam_selesai' => 'Jam selesai', 'keterangan' => 'Keterangan']);

        $dosen = $request->user();
        $blok = DosenTidakTersedia::create($data + ['dosen_id' => $dosen->id]);

        // Jadwal mahasiswa yang sudah tercatat dan tertimpa -> minta diubah
        $terdampak = Jadwal::with('mahasiswa')
            ->where('dosen_id', $dosen->id)
            ->where('status', 'berikutnya')
            ->whereDate('tanggal', $blok->tanggal)
            ->get()
            ->filter(fn (Jadwal $j) => ! $j->sudahLewat() && $blok->menimpaSesi($j->waktu()));

        foreach ($terdampak as $j) {
            PermintaanUbah::kirim($j, $dosen, 'Dosen ada agenda lain pukul ' . $blok->label() . ' WIB.');
        }

        $pesan = 'Waktu tidak tersedia ' . $blok->tanggal->translatedFormat('d M Y') . ' pukul ' . $blok->label() . ' dicatat.';
        if ($terdampak->isNotEmpty()) {
            $pesan .= ' ' . $terdampak->count() . ' jadwal mahasiswa tertimpa dan sudah dikirimi permintaan ubah jadwal: '
                . $terdampak->map(fn ($j) => $j->mahasiswa->nama)->implode(', ') . '.';
        }

        return back()->with('ok', $pesan);
    }

    public function destroy(Request $request, DosenTidakTersedia $tidakTersedia)
    {
        abort_unless((int) $tidakTersedia->dosen_id === (int) $request->user()->id, 403);
        $tidakTersedia->delete();

        return back()->with('ok', 'Waktu tidak tersedia dihapus.');
    }
}
