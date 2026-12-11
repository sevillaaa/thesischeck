<?php

namespace App\Console\Commands;

use App\Models\Mahasiswa;
use App\Support\Status;
use Illuminate\Console\Command;

/**
 * Menghitung ulang kolom cache mahasiswa.status_cache (Spesifikasi §4).
 * Tampilan aplikasi tetap menghitung status secara langsung saat query,
 * kolom cache ini untuk keperluan query/laporan cepat di DBeaver.
 */
class RefreshStatus extends Command
{
    protected $signature = 'thesischeck:refresh-status';
    protected $description = 'Hitung ulang status mahasiswa (aktif / perlu perhatian / macet / dalam intervensi)';

    public function handle(): int
    {
        $rekap = array_fill_keys(array_keys(Status::LABEL), 0);

        Mahasiswa::with(Mahasiswa::eagerUmum())->chunkById(200, function ($chunk) use (&$rekap) {
            foreach ($chunk as $m) {
                $s = $m->hitungStatus();
                $rekap[$s]++;
                if ($m->status_cache !== $s) {
                    $m->update(['status_cache' => $s]);
                }
            }
        }, 'user_id');

        foreach ($rekap as $s => $n) {
            $this->line(str_pad(Status::label($s), 20) . $n);
        }
        return self::SUCCESS;
    }
}
