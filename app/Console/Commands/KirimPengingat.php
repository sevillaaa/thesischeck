<?php

namespace App\Console\Commands;

use App\Models\Jadwal;
use App\Services\PengingatJadwal;
use Illuminate\Console\Command;

/**
 * Pengingat email jadwal bimbingan: H-1 dan hari-H, ke mahasiswa & dosen.
 * Dijalankan tiap jam (06:00–21:00) oleh scheduler (routes/console.php).
 */
class KirimPengingat extends Command
{
    protected $signature = 'thesischeck:kirim-pengingat';
    protected $description = 'Kirim email pengingat jadwal bimbingan (H-1 dan hari-H)';

    public function handle(): int
    {
        $terkirim = 0;

        foreach ([['h1', today()->addDay()], ['h0', today()]] as [$jenis, $tanggal]) {
            $list = Jadwal::with(['mahasiswa', 'dosen', 'tahap'])
                ->where('status', 'berikutnya')
                ->where('reminder_email', true)
                ->whereDate('tanggal', $tanggal)
                ->whereNull('reminder_' . $jenis . '_at')
                ->get();

            foreach ($list as $j) {
                if (PengingatJadwal::kirim($j, $jenis)) {
                    $terkirim++;
                }
            }
        }

        $this->info("Pengingat terkirim: {$terkirim}");
        return self::SUCCESS;
    }
}
