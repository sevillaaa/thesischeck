<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daftar pembimbing hasil impor = acuan penugasan. Pasangan P1/P2 dipasang otomatis
// begitu mahasiswa & dosennya sudah registrasi dan memverifikasi email.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daftar_pembimbing', function (Blueprint $table) {
            $table->id();
            $table->string('nim', 20)->unique();
            $table->string('nama');
            $table->string('email_p1');
            $table->string('email_p2');
            $table->foreignId('impor_id')->nullable()->constrained('impor_pembimbing')->nullOnDelete();
            $table->timestamps();
            $table->index('email_p1');
            $table->index('email_p2');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daftar_pembimbing');
    }
};
