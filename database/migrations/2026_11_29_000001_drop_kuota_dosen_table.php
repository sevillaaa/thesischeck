<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kuota dosen tidak dikelola di ThesisCheck: penugasan pembimbing ditentukan di luar sistem lalu diimpor.
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('kuota_dosen');
    }

    public function down(): void
    {
        Schema::create('kuota_dosen', function (Blueprint $table) {
            $table->foreignId('dosen_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('kuota')->default(10);
        });
    }
};
