<?php

return [
    // Ambang status mahasiswa (hari sejak Check-In terakhir) — Spesifikasi §4
    'batas_perlu_perhatian' => env('TC_BATAS_PERHATIAN', 14),
    'batas_macet' => env('TC_BATAS_MACET', 30),

    // Lama satu sesi bimbingan (menit) untuk mendeteksi jadwal bentrok
    'durasi_bimbingan_menit' => env('TC_DURASI_BIMBINGAN', 60),

    // Lampiran: PDF/DOCX maks 10 MB
    'lampiran_mimes' => 'pdf,docx',
    'lampiran_max_kb' => 10240,

    // Registrasi: peran ditentukan dari domain email kampus
    'domain_mahasiswa' => env('TC_DOMAIN_MAHASISWA', 'students.usu.ac.id'),
    'domain_dosen' => env('TC_DOMAIN_DOSEN', 'usu.ac.id'),

    'timezone' => env('TC_TIMEZONE', 'Asia/Jakarta'),
];
