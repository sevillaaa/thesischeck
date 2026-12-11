<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/** Koordinator tidak bisa registrasi sendiri; akunnya dibuat lewat perintah ini. */
class BuatKoordinator extends Command
{
    protected $signature = 'thesischeck:buat-koordinator';
    protected $description = 'Buat akun Koordinator Skripsi (sudah terverifikasi)';

    public function handle(): int
    {
        $nama = $this->ask('Nama koordinator', 'Koordinator Skripsi TI');
        $email = mb_strtolower(trim((string) $this->ask('Email kampus koordinator', 'koordinator.ti@' . config('thesischeck.domain_dosen'))));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Email tidak valid.');
            return self::FAILURE;
        }
        if (User::where('email', $email)->exists()) {
            $this->error('Email ini sudah terdaftar.');
            return self::FAILURE;
        }

        $password = (string) $this->secret('Kata sandi (min. 8 karakter)');
        if (mb_strlen($password) < 8 || $password !== (string) $this->secret('Ulangi kata sandi')) {
            $this->error('Kata sandi kurang dari 8 karakter atau tidak sama.');
            return self::FAILURE;
        }

        $u = User::create(['role' => User::KOORDINATOR, 'nama' => $nama, 'email' => $email, 'password' => $password]);
        $u->forceFill(['email_verified_at' => now()])->save();

        $this->info("Akun koordinator {$email} berhasil dibuat. Silakan masuk.");
        return self::SUCCESS;
    }
}
