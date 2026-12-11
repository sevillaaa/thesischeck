<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Mahasiswa menyatakan bersedia menunggu giliran saat jadwalnya berdekatan dengan bimbingan lain
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->boolean('bersedia_menunggu')->default(false)->after('reminder_email');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->dropColumn('bersedia_menunggu');
        });
    }
};
