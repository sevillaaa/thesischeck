<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Konfirmasi kehadiran mahasiswa pada panggilan koordinator + catatan hasil
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tindak_lanjut', function (Blueprint $table) {
            $table->enum('kehadiran', ['hadir', 'tidak_hadir'])->nullable()->after('tempat');
            $table->text('catatan_hasil')->nullable()->after('kehadiran');
            $table->foreignId('lanjutan_dari_id')->nullable()->after('catatan_hasil')
                ->constrained('tindak_lanjut')->nullOnDelete(); // panggilan ulang dari panggilan sebelumnya
        });
    }

    public function down(): void
    {
        Schema::table('tindak_lanjut', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lanjutan_dari_id');
            $table->dropColumn(['kehadiran', 'catatan_hasil']);
        });
    }
};
