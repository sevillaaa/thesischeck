<?php

use Illuminate\Support\Facades\Schedule;

// Cron ThesisCheck (jalankan `php artisan schedule:work` di Laragon,
// atau Task Scheduler Windows yang memanggil `php artisan schedule:run` tiap menit).
Schedule::command('thesischeck:refresh-status')->dailyAt('00:30')->timezone('Asia/Jakarta');

// Cek pengingat tiap jam, 06:00–21:00 WIB
Schedule::command('thesischeck:kirim-pengingat')
    ->hourly()
    ->between('6:00', '21:00')
    ->timezone('Asia/Jakarta');
