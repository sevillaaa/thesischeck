<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Referensi tahapan (Exum -> Sidang)
        Schema::create('tahapan', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedTinyInteger('urutan')->unique();
        });

        // Data skripsi mahasiswa
        Schema::create('mahasiswa', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('judul')->nullable();
            $table->foreignId('tahap_id')->constrained('tahapan');
            $table->enum('status_exum', ['belum', 'diajukan', 'disetujui'])->default('belum');
            $table->enum('status_cache', ['aktif', 'perlu_perhatian', 'macet', 'dalam_intervensi'])->nullable();
            $table->timestamps();
        });

        // Pemetaan pembimbing (2 baris per mahasiswa)
        Schema::create('pembimbing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('users')->cascadeOnDelete();
            $table->enum('peran', ['P1', 'P2']);
            $table->timestamps();
            $table->unique(['mahasiswa_id', 'peran']);
        });

        // Kuota bimbingan dosen
        Schema::create('kuota_dosen', function (Blueprint $table) {
            $table->foreignId('dosen_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('kuota')->default(10);
        });

        // Catatan Check-In bimbingan
        Schema::create('check_in', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('users');
            $table->enum('peran', ['P1', 'P2']);
            $table->foreignId('tahap_id')->constrained('tahapan');
            $table->date('tanggal');
            $table->text('yang_dibahas');
            $table->text('catatan_revisi')->nullable();
            $table->enum('status', ['menunggu', 'perlu_perbaikan', 'disetujui'])->default('menunggu');
            $table->text('catatan_perbaikan')->nullable();
            $table->date('tenggat_perbaikan')->nullable();
            $table->timestamp('disetujui_at')->nullable();
            $table->timestamps();
            $table->index(['mahasiswa_id', 'tanggal']);
        });

        // Jadwal bimbingan
        Schema::create('jadwal', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('dosen_id')->constrained('users');
            $table->foreignId('tahap_id')->nullable()->constrained('tahapan');
            $table->date('tanggal');
            $table->time('jam');
            $table->enum('metode', ['tatap_muka', 'daring']);
            $table->string('lokasi_atau_link')->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['berikutnya', 'selesai', 'batal'])->default('berikutnya');
            $table->boolean('reminder_email')->default(true);
            $table->timestamp('reminder_h1_at')->nullable();
            $table->timestamp('reminder_h0_at')->nullable();
            $table->timestamps();
        });

        // Lampiran (check_in maupun jadwal)
        Schema::create('lampiran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('check_in_id')->nullable()->constrained('check_in')->cascadeOnDelete();
            $table->foreignId('jadwal_id')->nullable()->constrained('jadwal')->cascadeOnDelete();
            $table->string('nama_file');
            $table->string('path');
            $table->unsignedInteger('ukuran');
            $table->string('mime', 150);
            $table->timestamp('uploaded_at')->useCurrent();
        });

        // Tindak lanjut koordinator
        Schema::create('tindak_lanjut', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mahasiswa_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('koordinator_id')->constrained('users');
            $table->enum('jenis', ['kirim_peringatan', 'panggil_mahasiswa', 'eskalasi']);
            $table->text('catatan');
            $table->dateTime('tanggal_panggilan')->nullable();
            $table->string('tempat')->nullable();
            $table->date('tenggat')->nullable();
            $table->string('penerima_email')->nullable();
            $table->enum('status', ['aktif', 'selesai'])->default('aktif');
            $table->timestamps();
        });

        // Log email terkirim
        Schema::create('email_log', function (Blueprint $table) {
            $table->id();
            $table->string('ke_email');
            $table->string('subjek');
            $table->string('konteks', 60);
            $table->string('status', 20);
            $table->text('error')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Riwayat impor daftar pembimbing
        Schema::create('impor_pembimbing', function (Blueprint $table) {
            $table->id();
            $table->foreignId('koordinator_id')->constrained('users');
            $table->string('nama_file');
            $table->unsignedInteger('jumlah_baris');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['impor_pembimbing', 'email_log', 'tindak_lanjut', 'lampiran', 'jadwal', 'check_in', 'kuota_dosen', 'pembimbing', 'mahasiswa', 'tahapan'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
