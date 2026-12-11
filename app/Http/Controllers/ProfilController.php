<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use Illuminate\Http\Request;

class ProfilController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->user();
        $data = ['u' => $u];

        if ($u->isMahasiswa()) {
            $data['mhs'] = Mahasiswa::with(['tahap', 'pembimbing.dosen'])->findOrFail($u->id);
        } elseif ($u->isDosen()) {
            $p = Pembimbing::where('dosen_id', $u->id)->get();
            $data['p1'] = $p->where('peran', 'P1')->count();
            $data['p2'] = $p->where('peran', 'P2')->count();
        }

        return view('shared.profil', $data);
    }

    /** Mahasiswa dapat memperbarui judul skripsi. Data identitas dikelola koordinator. */
    public function update(Request $request)
    {
        $u = $request->user();
        abort_unless($u->isMahasiswa(), 403);
        $data = $request->validate(['judul' => ['required', 'string', 'max:255']], [], ['judul' => 'Judul skripsi']);
        Mahasiswa::where('user_id', $u->id)->update(['judul' => $data['judul']]);

        return back()->with('ok', 'Judul skripsi diperbarui.');
    }
}
