<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\User;

/** Dosen meminta mahasiswa mengubah jadwal (jadwal tidak diubah oleh dosen). */
class PermintaanUbah
{
    public static function kirim(Jadwal $jadwal, User $dosen, ?string $alasan): void
    {
        $jadwal->update(['minta_ubah_at' => now(), 'minta_ubah_alasan' => $alasan]);
        $m = $jadwal->mahasiswa;

        Notifier::kirim($m->email, 'Permintaan ubah jadwal bimbingan', [
            'Halo ' . $m->nama . ',',
            $dosen->nama . ' meminta Anda mengubah jadwal bimbingan ' . $jadwal->tanggal->translatedFormat('l, d M Y') . ' pukul ' . $jadwal->jamPendek() . ' WIB.',
            $alasan ? 'Alasan: ' . $alasan : '',
            'Silakan sepakati waktu baru dengan dosen (mis. via WhatsApp), lalu ubah jadwal tersebut di ThesisCheck.',
        ], 'minta_ubah_jadwal', aksi: ['label' => 'Ubah jadwal', 'url' => route('mahasiswa.jadwal.edit', $jadwal)]);
    }
}
