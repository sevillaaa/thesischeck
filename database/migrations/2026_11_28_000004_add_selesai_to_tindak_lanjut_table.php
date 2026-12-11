<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Kapan & bagaimana tindak lanjut selesai (manual oleh koordinator / otomatis karena Check-In)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tindak_lanjut', function (Blueprint $table) {
            $table->timestamp('selesai_at')->nullable()->after('status');
            $table->string('selesai_keterangan')->nullable()->after('selesai_at');
        });
    }

    public function down(): void
    {
        Schema::table('tindak_lanjut', function (Blueprint $table) {
            $table->dropColumn(['selesai_at', 'selesai_keterangan']);
        });
    }
};
