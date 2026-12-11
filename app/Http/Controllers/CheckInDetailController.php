<?php

namespace App\Http\Controllers;

use App\Models\CheckIn;
use Illuminate\Http\Request;

class CheckInDetailController extends Controller
{
    public function show(Request $request, CheckIn $checkIn)
    {
        $u = $request->user();
        abort_unless($checkIn->bolehDilihat($u), 403);

        $checkIn->load(['mahasiswa', 'mhs', 'dosen', 'tahap', 'lampiran']);

        return view('shared.checkin-show', [
            'c' => $checkIn,
            'bisaValidasi' => $u->isDosen() && (int) $checkIn->dosen_id === (int) $u->id && $checkIn->status === 'menunggu',
            'bisaUbah' => (int) $u->id === (int) $checkIn->mahasiswa_id && $checkIn->status !== 'disetujui',
        ]);
    }
}
