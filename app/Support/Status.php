<?php

namespace App\Support;

/**
 * Aturan status mahasiswa (rule-based, bukan ML) — Spesifikasi §4.
 */
class Status
{
    public const AKTIF = 'aktif';
    public const PERLU_PERHATIAN = 'perlu_perhatian';
    public const MACET = 'macet';
    public const DALAM_INTERVENSI = 'dalam_intervensi';

    public const LABEL = [
        self::AKTIF => 'Aktif',
        self::PERLU_PERHATIAN => 'Perlu perhatian',
        self::MACET => 'Macet',
        self::DALAM_INTERVENSI => 'Dalam intervensi',
    ];

    public static function hitung(int $hari, bool $adaIntervensiAktif): string
    {
        if ($adaIntervensiAktif) {
            return self::DALAM_INTERVENSI;
        }
        $batasPerhatian = (int) config('thesischeck.batas_perlu_perhatian', 14);
        $batasMacet = (int) config('thesischeck.batas_macet', 30);

        if ($hari > $batasMacet) {
            return self::MACET;
        }
        if ($hari >= $batasPerhatian) {
            return self::PERLU_PERHATIAN;
        }
        return self::AKTIF;
    }

    public static function label(string $s): string
    {
        return self::LABEL[$s] ?? $s;
    }

    /** Kelas CSS badge. */
    public static function badge(string $s): string
    {
        return [
            self::AKTIF => 'b-green',
            self::PERLU_PERHATIAN => 'b-amber',
            self::MACET => 'b-red',
            self::DALAM_INTERVENSI => 'b-blue',
            'menunggu' => 'b-amber',
            'perlu_perbaikan' => 'b-red',
            'disetujui' => 'b-green',
            'berikutnya' => 'b-amber',
            'selesai' => 'b-green',
            'batal' => 'b-gray',
            'aktif_tl' => 'b-blue',
        ][$s] ?? 'b-gray';
    }

    public static function checkInLabel(string $s): string
    {
        return ['menunggu' => 'Menunggu', 'perlu_perbaikan' => 'Perlu perbaikan', 'disetujui' => 'Disetujui'][$s] ?? $s;
    }

    public static function exumLabel(string $s): string
    {
        return ['belum' => 'Belum diajukan', 'diajukan' => 'Diajukan', 'disetujui' => 'Disetujui'][$s] ?? $s;
    }

    public static function exumBadge(string $s): string
    {
        return ['belum' => 'b-gray', 'diajukan' => 'b-amber', 'disetujui' => 'b-green'][$s] ?? 'b-gray';
    }

    public static function hariLabel(int $hari): string
    {
        return $hari === 0 ? 'Hari ini' : $hari . ' hari lalu';
    }
}
