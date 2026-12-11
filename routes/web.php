<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LupaPasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\CheckInDetailController;
use App\Http\Controllers\Dosen;
use App\Http\Controllers\Koordinator;
use App\Http\Controllers\LampiranController;
use App\Http\Controllers\Mahasiswa;
use App\Http\Controllers\ProfilController;
use Illuminate\Support\Facades\Route;

// ---------- Autentikasi ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:10,1');

    // Registrasi mandiri (email kampus) + verifikasi email
    Route::get('/daftar', [RegisterController::class, 'form'])->name('register');
    Route::post('/daftar', [RegisterController::class, 'store'])->middleware('throttle:5,1');
    Route::post('/verifikasi-email/kirim-ulang', [RegisterController::class, 'kirimUlang'])->middleware('throttle:3,1')->name('verifikasi.kirimUlang');

    // Lupa kata sandi -> tautan atur ulang dikirim ke email kampus
    Route::get('/lupa-kata-sandi', [LupaPasswordController::class, 'form'])->name('password.request');
    Route::post('/lupa-kata-sandi', [LupaPasswordController::class, 'kirim'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/atur-ulang-kata-sandi/{token}', [LupaPasswordController::class, 'formReset'])->name('password.reset');
    Route::post('/atur-ulang-kata-sandi', [LupaPasswordController::class, 'reset'])->middleware('throttle:10,1')->name('password.update');
});

// Tautan verifikasi dari email: bisa dibuka tanpa login (mis. dari HP)
Route::get('/verifikasi-email/{id}/{hash}', [RegisterController::class, 'verifikasi'])
    ->middleware(['signed', 'throttle:10,1'])->name('verifikasi.email');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/', fn () => redirect(LoginController::beranda(auth()->user())))->name('home');

    // Bersama (otorisasi dicek di controller)
    Route::get('/lampiran/{lampiran}', [LampiranController::class, 'unduh'])->name('lampiran.unduh');
    Route::get('/check-in/{checkIn}', [CheckInDetailController::class, 'show'])->name('checkin.show');
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // ---------- Mahasiswa ----------
    Route::prefix('mahasiswa')->name('mahasiswa.')->middleware('role:mahasiswa')->group(function () {
        Route::get('/', [Mahasiswa\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/check-in/baru', [Mahasiswa\CheckInController::class, 'create'])->name('checkin.create');
        Route::post('/check-in', [Mahasiswa\CheckInController::class, 'store'])->name('checkin.store');
        Route::get('/check-in/{checkIn}/ubah', [Mahasiswa\CheckInController::class, 'edit'])->name('checkin.edit');
        Route::put('/check-in/{checkIn}', [Mahasiswa\CheckInController::class, 'update'])->name('checkin.update');
        Route::get('/riwayat', [Mahasiswa\RiwayatController::class, 'index'])->name('riwayat');

        Route::get('/jadwal', [Mahasiswa\JadwalController::class, 'index'])->name('jadwal.index');
        Route::get('/jadwal/baru', [Mahasiswa\JadwalController::class, 'create'])->name('jadwal.create');
        Route::post('/jadwal', [Mahasiswa\JadwalController::class, 'store'])->name('jadwal.store');
        Route::get('/jadwal/{jadwal}/ubah', [Mahasiswa\JadwalController::class, 'edit'])->name('jadwal.edit');
        Route::put('/jadwal/{jadwal}', [Mahasiswa\JadwalController::class, 'update'])->name('jadwal.update');
        Route::patch('/jadwal/{jadwal}/batal', [Mahasiswa\JadwalController::class, 'batal'])->name('jadwal.batal');

        Route::delete('/lampiran/{lampiran}', [LampiranController::class, 'hapus'])->name('lampiran.hapus');
    });

    // ---------- Dosen Pembimbing ----------
    Route::prefix('dosen')->name('dosen.')->middleware('role:dosen')->group(function () {
        Route::get('/', [Dosen\DashboardController::class, 'index'])->name('dashboard');
        Route::post('/check-in/{checkIn}/setujui', [Dosen\ValidasiController::class, 'setujui'])->name('checkin.setujui');
        Route::get('/check-in/{checkIn}/perbaikan', [Dosen\ValidasiController::class, 'perbaikan'])->name('checkin.perbaikan');
        Route::post('/check-in/{checkIn}/perbaikan', [Dosen\ValidasiController::class, 'kirimPerbaikan'])->name('checkin.perbaikan.kirim');

        Route::get('/mahasiswa', [Dosen\MahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::get('/mahasiswa/{mahasiswa}', [Dosen\MahasiswaController::class, 'show'])->name('mahasiswa.show');
        Route::post('/mahasiswa/{mahasiswa}/naikkan-tahap', [Dosen\MahasiswaController::class, 'naikkanTahap'])->name('mahasiswa.naikkan');

        Route::get('/jadwal', [Dosen\JadwalController::class, 'index'])->name('jadwal.index');
        Route::post('/jadwal/{jadwal}/minta-ubah', [Dosen\JadwalController::class, 'mintaUbah'])->name('jadwal.mintaUbah');
        Route::post('/tidak-tersedia', [Dosen\TidakTersediaController::class, 'store'])->name('tidaktersedia.store');
        Route::delete('/tidak-tersedia/{tidakTersedia}', [Dosen\TidakTersediaController::class, 'destroy'])->name('tidaktersedia.destroy');
    });

    // ---------- Koordinator Skripsi ----------
    Route::prefix('koordinator')->name('koordinator.')->middleware('role:koordinator')->group(function () {
        Route::get('/', [Koordinator\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/mahasiswa', [Koordinator\MahasiswaController::class, 'index'])->name('mahasiswa.index');
        Route::get('/mahasiswa/{mahasiswa}', [Koordinator\MahasiswaController::class, 'show'])->name('mahasiswa.show');
        Route::patch('/mahasiswa/{mahasiswa}/exum', [Koordinator\MahasiswaController::class, 'exum'])->name('mahasiswa.exum');

        Route::get('/mahasiswa/{mahasiswa}/tindak-lanjut', [Koordinator\TindakLanjutController::class, 'create'])->name('tindaklanjut.create');
        Route::post('/mahasiswa/{mahasiswa}/tindak-lanjut', [Koordinator\TindakLanjutController::class, 'store'])->name('tindaklanjut.store');
        Route::patch('/tindak-lanjut/{tindakLanjut}/selesai', [Koordinator\TindakLanjutController::class, 'selesai'])->name('tindaklanjut.selesai');
        Route::patch('/tindak-lanjut/{tindakLanjut}/hadir', [Koordinator\TindakLanjutController::class, 'hadir'])->name('tindaklanjut.hadir');
        Route::patch('/tindak-lanjut/{tindakLanjut}/tidak-hadir', [Koordinator\TindakLanjutController::class, 'tidakHadir'])->name('tindaklanjut.tidakHadir');

        Route::get('/dosen', [Koordinator\DosenController::class, 'index'])->name('dosen.index');

        Route::get('/impor-pembimbing', [Koordinator\ImporController::class, 'form'])->name('impor.form');
        Route::get('/impor-pembimbing/template', [Koordinator\ImporController::class, 'template'])->name('impor.template');
        Route::post('/impor-pembimbing/pratinjau', [Koordinator\ImporController::class, 'pratinjau'])->name('impor.pratinjau');
        Route::post('/impor-pembimbing/terapkan', [Koordinator\ImporController::class, 'terapkan'])->name('impor.terapkan');

        Route::get('/laporan', [Koordinator\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/{jenis}/{format}', [Koordinator\LaporanController::class, 'ekspor'])
            ->whereIn('jenis', ['status', 'deteksi-dini', 'beban-dosen', 'tahapan'])
            ->whereIn('format', ['pdf', 'excel'])
            ->name('laporan.ekspor');
    });
});
