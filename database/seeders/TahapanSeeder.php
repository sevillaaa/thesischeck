<?php

namespace Database\Seeders;

use App\Models\Tahapan;
use Illuminate\Database\Seeder;

/** Referensi tahapan skripsi (Spesifikasi §6). */
class TahapanSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Exum', 'Bab 1–3', 'Sempro', 'Bab 4–5', 'Semhas', 'Sidang'] as $i => $nama) {
            Tahapan::updateOrCreate(['id' => $i + 1], ['nama' => $nama, 'urutan' => $i + 1]);
        }
    }
}
