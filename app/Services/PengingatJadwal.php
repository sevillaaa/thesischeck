<?php

namespace App\Services;

use App\Models\Jadwal;

/**
 * Pengingat email jadwal bimbingan (H-1 dan hari-H) ke mahasiswa & dosen.
 * Dipakai oleh command terjadwal dan langsung saat jadwal disimpan.
 */
class PengingatJadwal
{
    /**
     * Kirim satu pengingat. $jenis: 'h1' (H-1) atau 'h0' (hari-H).
     * Tidak mengirim dua kali, dan tidak mengirim hari-H bila jamnya sudah lewat.
     */
    public static function kirim(Jadwal $j, string $jenis): bool
    {
        $kolom = 'reminder_' . $jenis . '_at';

        if (! $j->reminder_email || $j->status !== 'berikutnya' || $j->{$kolom} !== null) {
            return false;
        }
        if ($jenis === 'h0' && $j->waktu()->isPast()) {
            return false;
        }

        $j->loadMissing(['mahasiswa', 'dosen', 'tahap']);
        $kapan = $jenis === 'h1' ? 'besok' : 'hari ini';
        $tempat = $j->metode === 'daring'
            ? 'Daring via Google Meet: ' . ($j->linkUrl() ?? '-')
            : 'Tatap muka' . ($j->lokasi_atau_link ? ' di ' . $j->lokasi_atau_link : '');

        $ok = Notifier::kirim(
            [$j->mahasiswa->email, $j->dosen->email],
            'Pengingat bimbingan ' . $kapan . ' pukul ' . $j->jamPendek() . ' — ' . $j->mahasiswa->nama,
            [
                'Pengingat: bimbingan skripsi dijadwalkan ' . $kapan . '.',
                'Mahasiswa: ' . $j->mahasiswa->nama . ' (NIM ' . $j->mahasiswa->nim . ')' . "\n"
                    . 'Dosen: ' . $j->dosen->nama . "\n"
                    . 'Waktu: ' . $j->tanggal->translatedFormat('l, d M Y') . ' pukul ' . $j->jamPendek() . ' WIB' . "\n"
                    . $tempat . ($j->tahap ? "\nTahap: " . $j->tahap->nama : ''),
                $j->catatan ? 'Yang akan dibahas: ' . $j->catatan : '',
            ],
            'pengingat_' . $jenis,
            aksi: $j->linkUrl() ? ['label' => 'Buka Google Meet', 'url' => $j->linkUrl()] : null,
        );

        if ($ok) {
            $j->update([$kolom => now()]);
        }

        return $ok;
    }

    /**
     * Dipanggil setelah jadwal dibuat/diubah: jadwal hari ini -> pengingat hari-H langsung,
     * jadwal besok -> pengingat H-1 langsung. Jadwal yang lebih jauh ditangani command terjadwal.
     */
    public static function kirimSegeraBilaPerlu(Jadwal $j): void
    {
        // Muat ulang dari DB supaya kolom default (mis. status = 'berikutnya') ikut terbaca
        $j = $j->fresh();
        if (! $j) {
            return;
        }

        if ($j->tanggal->isToday()) {
            self::kirim($j, 'h0');
        } elseif ($j->tanggal->isTomorrow()) {
            self::kirim($j, 'h1');
        }
    }
}
