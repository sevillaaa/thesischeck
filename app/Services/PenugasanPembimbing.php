<?php

namespace App\Services;

use App\Models\DaftarPembimbing;
use App\Models\Pembimbing;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Memasang pasangan P1/P2 dari daftar pembimbing (hasil impor) ke akun yang sudah
 * registrasi & terverifikasi. Dipanggil saat impor diterapkan dan saat seseorang
 * memverifikasi email, sehingga urutan (impor dulu atau registrasi dulu) tidak berpengaruh.
 */
class PenugasanPembimbing
{
    public const LENGKAP = 'lengkap';        // mahasiswa, P1, P2 sudah terdaftar
    public const SEBAGIAN = 'sebagian';      // mahasiswa terdaftar, salah satu dosen belum
    public const MENUNGGU = 'menunggu';      // mahasiswa belum terdaftar

    /** Akun terverifikasi berdasarkan email (dosen) — huruf besar/kecil diabaikan. */
    private static function dosen(string $email): ?User
    {
        return User::where('role', User::DOSEN)->whereNotNull('email_verified_at')
            ->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->first();
    }

    private static function mahasiswa(string $nim): ?User
    {
        return User::where('role', User::MAHASISWA)->whereNotNull('email_verified_at')
            ->where('nim', $nim)->first();
    }

    /** Terapkan satu baris daftar. Mengembalikan salah satu konstanta status di atas. */
    public static function terapkan(DaftarPembimbing $d): string
    {
        $mhs = self::mahasiswa($d->nim);
        if (! $mhs) {
            return self::MENUNGGU;
        }

        $lengkap = true;
        foreach (['P1' => $d->email_p1, 'P2' => $d->email_p2] as $peran => $email) {
            $dosen = self::dosen($email);
            if ($dosen) {
                Pembimbing::updateOrCreate(['mahasiswa_id' => $mhs->id, 'peran' => $peran], ['dosen_id' => $dosen->id]);
            } else {
                // Dosen di daftar belum registrasi: pasangan lama untuk peran ini tidak berlaku lagi
                Pembimbing::where('mahasiswa_id', $mhs->id)->where('peran', $peran)->delete();
                $lengkap = false;
            }
        }

        return $lengkap ? self::LENGKAP : self::SEBAGIAN;
    }

    /** Dipanggil setelah seorang pengguna memverifikasi email. */
    public static function setelahVerifikasi(User $u): void
    {
        $baris = match (true) {
            $u->isMahasiswa() => DaftarPembimbing::where('nim', $u->nim)->get(),
            $u->isDosen() => DaftarPembimbing::whereRaw('LOWER(email_p1) = ?', [mb_strtolower($u->email)])
                ->orWhereRaw('LOWER(email_p2) = ?', [mb_strtolower($u->email)])->get(),
            default => collect(),
        };
        $baris->each(fn ($d) => self::terapkan($d));
    }

    /**
     * Status tiap baris daftar tanpa mengubah data (untuk pratinjau & halaman impor).
     * @return array{mahasiswa: bool, p1: bool, p2: bool}
     */
    public static function cekTerdaftar(string $nim, string $emailP1, string $emailP2): array
    {
        return [
            'mahasiswa' => (bool) self::mahasiswa($nim),
            'p1' => (bool) self::dosen($emailP1),
            'p2' => (bool) self::dosen($emailP2),
        ];
    }

    /** Baris daftar yang mahasiswa atau salah satu dosennya belum registrasi. */
    public static function belumLengkap(): Collection
    {
        // Muat sekali supaya tidak query per baris
        $nim = User::where('role', User::MAHASISWA)->whereNotNull('email_verified_at')->pluck('nim')->filter()->flip();
        $email = User::where('role', User::DOSEN)->whereNotNull('email_verified_at')->pluck('email')
            ->map(fn ($e) => mb_strtolower($e))->flip();

        return DaftarPembimbing::orderBy('nama')->get()
            ->map(function ($d) use ($nim, $email) {
                $d->terdaftar = [
                    'mahasiswa' => $nim->has($d->nim),
                    'p1' => $email->has(mb_strtolower($d->email_p1)),
                    'p2' => $email->has(mb_strtolower($d->email_p2)),
                ];
                return $d;
            })
            ->filter(fn ($d) => in_array(false, $d->terdaftar, true))
            ->values();
    }
}
