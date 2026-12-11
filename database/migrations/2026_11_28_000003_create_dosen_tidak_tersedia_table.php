<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Waktu dosen tidak tersedia (agenda sekali, mis. rapat atau dinas luar)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen_tidak_tersedia', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('keterangan')->nullable(); // hanya terlihat oleh dosen
            $table->timestamps();
            $table->index(['dosen_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dosen_tidak_tersedia');
    }
};
