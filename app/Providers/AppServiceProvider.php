<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Zona waktu WIB & format tanggal bahasa Indonesia ("Kamis, 27 Nov 2026")
        $tz = config('thesischeck.timezone', 'Asia/Jakarta');
        config(['app.timezone' => $tz]);
        date_default_timezone_set($tz);
        Carbon::setLocale('id');
        app()->setLocale('id'); // pesan validasi: lang/id/validation.php
    }
}
