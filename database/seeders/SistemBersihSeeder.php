<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Sistem bersih (tanpa data uji): hanya tabel referensi tahapan.
 * Pakai: php artisan migrate:fresh --seeder=SistemBersihSeeder
 * Lalu buat akun koordinator: php artisan thesischeck:buat-koordinator
 */
class SistemBersihSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(TahapanSeeder::class);
    }
}
