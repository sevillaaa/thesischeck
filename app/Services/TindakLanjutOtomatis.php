<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\TindakLanjut;

/**
 * Tindak lanjut koordinator yang punya tenggat otomatis selesai bila mahasiswa
 * Check-In (tanggal bimbingan) setelah tindak lanjut dibuat dan paling lambat pada tenggatnya.
 * Tindak lanjut tanpa tenggat tetap diselesaikan manual oleh koordinator.
 */
class TindakLanjutOtomatis
{
    /** @return int jumlah tindak lanjut yang diselesaikan */
    public static function setelahCheckIn(CheckIn $c): int
    {
        $tanggal = $c->tanggal->copy()->startOfDay();

        $list = TindakLanjut::where('mahasiswa_id', $c->mahasiswa_id)
            ->where('status', 'aktif')
            ->whereNotNull('tenggat')
            ->get()
            ->filter(fn (TindakLanjut $t) => $tanggal->gte($t->created_at->copy()->startOfDay())
                && $tanggal->lte($t->tenggat));

        foreach ($list as $t) {
            $t->update([
                'status' => 'selesai',
                'selesai_at' => now(),
                'selesai_keterangan' => 'Selesai otomatis: mahasiswa Check-In ' . $c->tanggal->translatedFormat('d M Y') . ' (sebelum tenggat).',
            ]);
        }

        return $list->count();
    }
}
