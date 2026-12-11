<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Permintaan ubah jadwal dari dosen (mis. karena bentrok)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->timestamp('minta_ubah_at')->nullable()->after('reminder_h0_at');
            $table->string('minta_ubah_alasan', 500)->nullable()->after('minta_ubah_at');
        });
    }

    public function down(): void
    {
        Schema::table('jadwal', function (Blueprint $table) {
            $table->dropColumn(['minta_ubah_at', 'minta_ubah_alasan']);
        });
    }
};
