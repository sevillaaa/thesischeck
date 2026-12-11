<?php

namespace Database\Seeders;

use App\Models\CheckIn;
use App\Models\DaftarPembimbing;
use App\Models\Jadwal;
use App\Models\Lampiran;
use App\Models\Mahasiswa;
use App\Models\Pembimbing;
use App\Models\Tahapan;
use App\Models\TindakLanjut;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data uji sesuai Spesifikasi §8. Semua tanggal relatif terhadap hari ini
 * sehingga status (aktif / perlu perhatian / macet / intervensi) terhitung benar.
 * Password semua akun: "password".
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // --- Tahapan ---
        $this->call(TahapanSeeder::class);

        // --- Koordinator & dosen ---
        $koor = User::create(['role' => 'koordinator', 'nama' => 'Koordinator Skripsi TI', 'email' => 'koordinator.ti@usu.ac.id', 'password' => 'password', 'nip' => '198001012005011001']);

        $dosen = [];
        foreach ([
            'niskarto' => ['Dr. Niskarto Zendrato', 'niskarto@usu.ac.id', '197805122006041002'],
            'maya' => ['Dr. Maya Sari', 'maya.sari@usu.ac.id', '198203152008122001'],
            'ahmad' => ['Dr. Ahmad Ramadhan', 'ahmad.r@usu.ac.id', '198507202010121003'],
        ] as $key => [$nama, $email, $nip]) {
            $dosen[$key] = User::create(['role' => 'dosen', 'nama' => $nama, 'email' => $email, 'password' => 'password', 'nip' => $nip]);
        }

        // --- Mahasiswa (nama, nim, tahap, P1, P2, judul) ---
        $data = [
            'andi' => ['Andi Pratama', '231402099', 2, 'niskarto', 'maya', 'Sistem Monitoring Bimbingan Berbasis Check-In'],
            'siti' => ['Siti Rahma', '231402044', 3, 'niskarto', 'ahmad', 'Klasifikasi Citra Daun Padi Menggunakan CNN'],
            'budi' => ['Budi Santoso', '231402051', 4, 'maya', 'niskarto', 'Aplikasi Presensi Berbasis Pengenalan Wajah'],
            'fajar' => ['Fajar Nugroho', '231402077', 3, 'ahmad', 'maya', 'Analisis Sentimen Ulasan Aplikasi Transportasi Daring'],
            'rizky' => ['Rizky Hadi', '231402063', 2, 'niskarto', 'maya', 'Sistem Rekomendasi Wisata Sumatera Utara'],
            'dewi' => ['Dewi Lestari', '231402088', 4, 'maya', 'ahmad', 'Prediksi Kelulusan Mahasiswa dengan Random Forest'],
            'putri' => ['Putri Anjani', '231402102', 2, 'niskarto', 'maya', 'Chatbot Layanan Akademik Program Studi'],
        ];

        $m = [];
        foreach ($data as $key => [$nama, $nim, $tahapId, $p1, $p2, $judul]) {
            $email = strtolower(str_replace(' ', '.', $nama)) . '@students.usu.ac.id';
            $u = User::create(['role' => 'mahasiswa', 'nama' => $nama, 'email' => $email, 'password' => 'password', 'nim' => $nim]);
            Mahasiswa::create(['user_id' => $u->id, 'judul' => $judul, 'tahap_id' => $tahapId, 'status_exum' => 'disetujui']);
            Pembimbing::create(['mahasiswa_id' => $u->id, 'dosen_id' => $dosen[$p1]->id, 'peran' => 'P1']);
            Pembimbing::create(['mahasiswa_id' => $u->id, 'dosen_id' => $dosen[$p2]->id, 'peran' => 'P2']);
            // Daftar acuan (seolah hasil impor)
            DaftarPembimbing::create(['nim' => $nim, 'nama' => $nama, 'email_p1' => $dosen[$p1]->email, 'email_p2' => $dosen[$p2]->email]);
            $m[$key] = $u;
        }

        $ci = function (string $mhs, string $dsn, string $peran, int $tahapId, int $hariLalu, string $dibahas, ?string $revisi, string $status, array $files = []) use ($m, $dosen) {
            $tgl = today()->subDays($hariLalu);
            $c = CheckIn::create([
                'mahasiswa_id' => $m[$mhs]->id, 'dosen_id' => $dosen[$dsn]->id, 'peran' => $peran,
                'tahap_id' => $tahapId, 'tanggal' => $tgl, 'yang_dibahas' => $dibahas,
                'catatan_revisi' => $revisi, 'status' => $status,
                'disetujui_at' => $status === 'disetujui' ? $tgl->copy()->addDay() : null,
            ]);
            foreach ($files as $f) {
                $this->lampiranContoh($f, checkInId: $c->id);
            }
            return $c;
        };

        // Andi Pratama — aktif (5 hari)
        $ci('andi', 'niskarto', 'P1', 1, 33, 'Konsultasi ide judul awal.', 'Pertajam fokus masalah sebelum diajukan.', 'disetujui');
        $ci('andi', 'niskarto', 'P1', 1, 28, 'Pengajuan judul & ruang lingkup.', 'Judul dan ruang lingkup diterima.', 'disetujui', ['exum.pdf']);
        $ci('andi', 'maya', 'P2', 2, 22, 'Diskusi studi literatur & referensi.', "Perbanyak referensi jurnal 5 tahun terakhir (min. 15 sumber terindeks).\nGanti sumber blog dengan artikel ilmiah.", 'disetujui');
        $ci('andi', 'niskarto', 'P1', 2, 15, 'Draf awal bab 1.', 'Struktur bab sudah sesuai, lanjut metodologi.', 'disetujui', ['draf_bab1.pdf']);
        $ci('andi', 'niskarto', 'P1', 2, 5, 'Konsultasi bab 1 & kerangka bab 2.', "1) Perbaiki latar belakang agar fokus ke masalah. 2) Tambah rumusan masalah yang terukur. 3) Perjelas batasan penelitian. 4) Rapikan sitasi sesuai format IEEE.", 'menunggu', ['draf_bab1.pdf']);

        Jadwal::create(['mahasiswa_id' => $m['andi']->id, 'dosen_id' => $dosen['niskarto']->id, 'tahap_id' => 2, 'tanggal' => today()->subDays(15), 'jam' => '10:00', 'metode' => 'tatap_muka', 'lokasi_atau_link' => 'Ruang dosen', 'status' => 'selesai']);
        $j = Jadwal::create(['mahasiswa_id' => $m['andi']->id, 'dosen_id' => $dosen['niskarto']->id, 'tahap_id' => 2, 'tanggal' => today()->addDays(6), 'jam' => '10:00', 'metode' => 'daring', 'lokasi_atau_link' => 'https://meet.google.com/abc-defg-hij', 'catatan' => 'Revisi latar belakang & rumusan masalah, lanjut kerangka Bab 2.', 'status' => 'berikutnya', 'reminder_email' => true]);
        $this->lampiranContoh('draf_bab1.pdf', jadwalId: $j->id);

        // Siti Rahma — aktif (1 hari)
        $ci('siti', 'niskarto', 'P1', 1, 60, 'Pengajuan judul.', 'Judul diterima.', 'disetujui');
        $ci('siti', 'ahmad', 'P2', 2, 30, 'Review bab 1–3.', 'Lengkapi tinjauan pustaka.', 'disetujui');
        $ci('siti', 'niskarto', 'P1', 3, 1, 'Draf proposal siap untuk diperiksa.', 'Siapkan slide sempro maksimal 15 halaman.', 'menunggu', ['proposal_siti.pdf']);
        Jadwal::create(['mahasiswa_id' => $m['siti']->id, 'dosen_id' => $dosen['niskarto']->id, 'tahap_id' => 3, 'tanggal' => today()->addDays(3), 'jam' => '13:00', 'metode' => 'tatap_muka', 'lokasi_atau_link' => 'Ruang dosen Lt. 2 Fasilkom-TI', 'catatan' => 'Gladi presentasi seminar proposal.', 'status' => 'berikutnya', 'reminder_email' => true]);

        // Budi Santoso — aktif (2 hari), check-in ke Maya sebagai P1
        $ci('budi', 'maya', 'P1', 3, 45, 'Persiapan seminar proposal.', 'Proposal layak diseminarkan.', 'disetujui');
        $ci('budi', 'maya', 'P1', 4, 2, 'Hasil pengujian bab 4 diperbarui.', 'Tambahkan tabel perbandingan akurasi.', 'menunggu', ['bab4_budi.pdf']);

        // Fajar Nugroho — perlu perhatian (26 hari)
        $ci('fajar', 'ahmad', 'P1', 3, 26, 'Revisi proposal pasca-sempro.', 'Perbaiki metodologi pengumpulan data.', 'disetujui');

        // Rizky Hadi — macet (34 hari)
        $ci('rizky', 'niskarto', 'P1', 2, 34, 'Draf bab 2.', 'Tambahkan penelitian terdahulu.', 'disetujui');
        TindakLanjut::forceCreate(['mahasiswa_id' => $m['rizky']->id, 'koordinator_id' => $koor->id, 'jenis' => 'kirim_peringatan', 'catatan' => 'Email peringatan pertama dikirim, tembusan ke Dr. Niskarto.', 'penerima_email' => $m['rizky']->email . ', niskarto@usu.ac.id', 'status' => 'selesai', 'created_at' => now()->subDays(40), 'updated_at' => now()->subDays(36)]);

        // Dewi Lestari — macet (41 hari)
        $ci('dewi', 'maya', 'P1', 4, 41, 'Implementasi sistem bab 4.', 'Lengkapi pengujian black-box.', 'disetujui');

        // Putri Anjani — dalam intervensi (23 hari + tindak lanjut aktif)
        $ci('putri', 'niskarto', 'P1', 2, 23, 'Draf bab 3.', 'Perjelas diagram alir sistem.', 'disetujui');
        TindakLanjut::forceCreate(['mahasiswa_id' => $m['putri']->id, 'koordinator_id' => $koor->id, 'jenis' => 'kirim_peringatan', 'catatan' => 'Anda tercatat 21 hari tanpa Check-In bimbingan. Mohon segera menghubungi pembimbing.', 'penerima_email' => $m['putri']->email . ', niskarto@usu.ac.id', 'tenggat' => today()->subDay(), 'status' => 'aktif', 'created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)]);

        // Semua akun data uji sudah terverifikasi
        User::query()->update(['email_verified_at' => now()]);

        // Isi kolom cache status
        foreach (Mahasiswa::with(Mahasiswa::eagerUmum())->get() as $mhs) {
            $mhs->update(['status_cache' => $mhs->hitungStatus()]);
        }
    }

    /** Buat file PDF contoh di storage privat agar tautan lampiran bisa diunduh. */
    private function lampiranContoh(string $nama, ?int $checkInId = null, ?int $jadwalId = null): void
    {
        $path = 'lampiran/contoh/' . uniqid() . '-' . $nama;
        $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
            . "4 0 obj<</Length 60>>stream\nBT /F1 18 Tf 72 760 Td (Contoh lampiran ThesisCheck) Tj ET\nendstream endobj\n"
            . "5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";
        Storage::disk('local')->put($path, $pdf);

        Lampiran::create([
            'check_in_id' => $checkInId, 'jadwal_id' => $jadwalId, 'nama_file' => $nama,
            'path' => $path, 'ukuran' => strlen($pdf), 'mime' => 'application/pdf', 'uploaded_at' => now(),
        ]);
    }
}
