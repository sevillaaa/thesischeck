# ThesisCheck — Laravel 12 (Laragon + DBeaver)

Sistem monitoring bimbingan skripsi berbasis Check-In, Prodi Teknologi Informasi USU.
Paket ini berisi **kode aplikasi** yang ditimpakan ke proyek Laravel 12 baru.

> Path di panduan ini memakai `D:\laragon`. Kalau Laragon-mu terpasang di `C:\laragon`, ganti saja huruf drive-nya.

---

## A. Instalasi pertama (sekali saja)

### 1. Siapkan proyek Laravel di Laragon

1. Pastikan PHP Laragon ≥ 8.2: klik kanan Laragon → *PHP* → pilih versi 8.2/8.3. Cek di terminal: `php -v`.
2. Cek batas upload (lampiran maks. 10 MB): klik kanan Laragon → *PHP* → *php.ini*. Pastikan `upload_max_filesize` dan `post_max_size` minimal `12M` (Laragon biasanya sudah `2G`, jadi tidak perlu diubah). Kalau diubah, *Reload* Apache.
3. Buka terminal di `D:\laragon\www`, jalankan:
   ```
   composer create-project laravel/laravel:^12.0 thesischeck
   ```
   Peringatan `could not find driver (Connection: sqlite ...)` di akhir proses boleh diabaikan — proyek ini memakai MySQL.
4. Ekstrak zip ini **ke `D:\laragon\www`** (zip berisi folder `thesischeck/`, jadi isinya menyatu dengan proyek tadi) dan pilih *Replace/Timpa* untuk semua file.

### 2. Buat database di DBeaver

1. Koneksi baru → MySQL → host `localhost`, port `3306`, user `root`, password kosong (default Laragon). Pastikan MySQL Laragon sudah *Start*.
2. Buka SQL Editor, jalankan:
   ```sql
   CREATE DATABASE thesischeck CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

### 3. Pasang Mailpit (penangkap email untuk uji lokal)

Mailpit menangkap semua email dari ThesisCheck dan menampilkannya di browser seperti inbox, tanpa benar-benar mengirim ke internet. Email fiktif di data uji (mis. `andi.pratama@students.usu.ac.id`) tetap bisa dipakai.

1. Unduh `mailpit-windows-amd64.zip` dari **github.com/axllent/mailpit/releases/latest**.
2. Buat folder `D:\laragon\bin\mailpit`, lalu taruh `mailpit.exe` di sana.
3. (Disarankan) Supaya Mailpit ikut menyala setiap Laragon *Start All*: klik kanan Laragon → *Laragon* → *Procfile*, tambahkan baris berikut, simpan, lalu *Stop* dan *Start All*:
   ```
   Mailpit : autorun mailpit.exe --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025 PWD=D:\laragon\bin\mailpit
   ```
   Kalau Windows menampilkan peringatan SmartScreen atau Firewall, pilih *Run anyway* / *Allow* (jaringan Private).

> Jangan klik dua kali `mailpit.exe` — program ini berjalan di terminal. Jalankan lewat Procfile di atas atau perintah di bagian B.

### 4. Atur `.env`

Buka `D:\laragon\www\thesischeck\.env`, ganti bagian DB (hapus tanda `#`) dan sesuaikan baris lain:

```
APP_NAME=ThesisCheck
APP_URL=http://thesischeck.test
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=thesischeck
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database

# Email lewat Mailpit (uji lokal)
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=127.0.0.1
MAIL_PORT=1025
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="thesischeck@usu.ac.id"
MAIL_FROM_NAME="ThesisCheck USU"
```

Opsional: hapus atau beri `#` pada baris `PHP_CLI_SERVER_WORKERS=4` supaya `php artisan serve` tidak menampilkan peringatan (peringatan itu aman diabaikan).

Setelah mengubah `.env`, jalankan `php artisan config:clear`.

### 5. Migrasi + data uji

```
cd D:\laragon\www\thesischeck
php artisan migrate:fresh --seed
```

Refresh di DBeaver → tabel `users`, `mahasiswa`, `tahapan`, `pembimbing`, `daftar_pembimbing`, `check_in`, `jadwal`, `lampiran`, `tindak_lanjut`, `dosen_tidak_tersedia`, `email_log`, `impor_pembimbing` sudah terbuat dan terisi.

**Atau mulai dari sistem bersih (tanpa data uji)** — misalnya untuk demo alur dari awal:
```
php artisan migrate:fresh --seeder=SistemBersihSeeder
php artisan thesischeck:buat-koordinator
```
Perintah kedua menanyakan nama, email, dan kata sandi koordinator. Setelah itu koordinator masuk, mengimpor daftar pembimbing, lalu mahasiswa dan dosen **registrasi sendiri** (bagian C).

> Saat memasang pembaruan (zip berisi migration baru), pakai `php artisan migrate` — **bukan** `migrate:fresh` — supaya data yang sudah ada tidak terhapus. `migrate:fresh --seed` menghapus semua data dan mengembalikan data uji.

---

## B. Setiap kali membuka proyek lagi

1. **Laragon** → klik **Start All** (Apache + MySQL, dan Mailpit kalau sudah dipasang di Procfile).
2. **Mailpit** — *lewati kalau sudah lewat Procfile.* Buka terminal pertama:
   ```
   D:\laragon\bin\mailpit\mailpit.exe --listen 127.0.0.1:8025 --smtp 127.0.0.1:1025
   ```
   Inbox: **http://localhost:8025**
3. **Website** — pilih salah satu:
   - Buka **http://thesischeck.test** (lewat Apache Laragon), atau
   - Terminal kedua:
     ```
     cd D:\laragon\www\thesischeck
     php artisan serve
     ```
     lalu buka **http://127.0.0.1:8000**.
4. **Pengingat otomatis** (opsional, hanya saat menguji pengingat terjadwal) — terminal ketiga:
   ```
   cd D:\laragon\www\thesischeck
   php artisan schedule:work
   ```

Biarkan jendela terminal tetap terbuka selama bekerja; kalau ditutup, prosesnya ikut berhenti.

**Perlu diketahui**
- Email di Mailpit **hilang** setiap kali Mailpit ditutup. Ini normal; catatan semua email tetap tersimpan di tabel `email_log`.
- Kalau Mailpit lupa dinyalakan, website tetap jalan tetapi email gagal terkirim (status `gagal` di `email_log`, error *Connection refused*). Nyalakan Mailpit lalu ulangi aksinya.
- Cek apakah Mailpit sedang berjalan: `tasklist | findstr /i mailpit`.

---

## C. Akun & registrasi

**Registrasi** (tombol *Daftar dengan email kampus* di halaman masuk):
- Email `@students.usu.ac.id` → akun **mahasiswa** (isi NIM).
- Email `@usu.ac.id` → akun **dosen pembimbing** (isi NIP).
- Koordinator tidak bisa registrasi sendiri; akunnya dibuat dengan `php artisan thesischeck:buat-koordinator`.
- Setelah daftar, buka email (Mailpit saat uji) dan klik **Verifikasi email** (berlaku 60 menit). Akun yang belum diverifikasi tidak bisa masuk; tautan bisa dikirim ulang dari halaman masuk.
- Begitu terverifikasi, pasangan pembimbing dari daftar impor yang menyebut NIM/email orang itu **langsung terpasang**.

**Lupa kata sandi**: pilih *Lupa kata sandi?* di halaman masuk; tautan atur ulang (60 menit) dikirim ke email kampus.

### Akun uji (password semua: `password`, semuanya sudah terverifikasi)

| Peran | Login |
|---|---|
| Mahasiswa | `andi.pratama@students.usu.ac.id` atau NIM `231402099` |
| Mahasiswa lain | siti.rahma, budi.santoso, fajar.nugroho, rizky.hadi, dewi.lestari, putri.anjani `@students.usu.ac.id` |
| Dosen | `niskarto@usu.ac.id`, `maya.sari@usu.ac.id`, `ahmad.r@usu.ac.id` |
| Koordinator | `koordinator.ti@usu.ac.id` |

Status yang diharapkan setelah seed: Andi/Siti/Budi **Aktif**, Fajar **Perlu perhatian**, Rizky & Dewi **Macet**, Putri **Dalam intervensi** (tindak lanjutnya diberi tenggat kemarin, jadi tampil **Tenggat lewat** di dashboard koordinator).
Tanggal data uji relatif terhadap hari ini; jalankan ulang `migrate:fresh --seed` kapan pun untuk menyegarkan skenario.


---

## D. Tugas terjadwal (pengingat & status)

Windows tidak punya cron. Pilih salah satu:
- Saat demo: `php artisan schedule:work` di terminal terpisah (lihat bagian B).
- Permanen: Task Scheduler Windows → tiap 1 menit jalankan `php D:\laragon\www\thesischeck\artisan schedule:run`.

Jadwal (lihat `routes/console.php`):
- `thesischeck:refresh-status` — 00:30 WIB, mengisi kolom `mahasiswa.status_cache`.
- `thesischeck:kirim-pengingat` — tiap jam 06:00–21:00 WIB. Setiap jadwal hanya mendapat **1×** pengingat H-1 dan **1×** pengingat hari-H (dicatat di `reminder_h1_at` / `reminder_h0_at`). Jadwal untuk hari ini atau besok langsung dikirimi pengingat saat disimpan.

Uji manual: `php artisan thesischeck:kirim-pengingat`, lalu lihat Mailpit (atau tabel `email_log`).

### Email sungguhan (produksi)
Ganti bagian `MAIL_` di `.env`, lalu `php artisan config:clear`:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.usu.ac.id
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...
MAIL_SCHEME=null
```
Untuk uji dengan Gmail: `MAIL_HOST=smtp.gmail.com`, port 587, dan App Password akun Google.

---

## E. Catatan desain

- **RBAC**: middleware `role:` (`app/Http/Middleware/EnsureRole.php`); tiap grup route dijaga per peran. Otorisasi data (P1/P2, pemilik Check-In/jadwal, lampiran) dicek di controller.
- **Akun & kata sandi**: mahasiswa dan dosen **registrasi sendiri** dengan email kampus (peran dari domain, `TC_DOMAIN_MAHASISWA` / `TC_DOMAIN_DOSEN`) dan wajib verifikasi email. Tidak ada menu ganti kata sandi; pengguna memakai **Lupa kata sandi** (tautan ke email kampus). Membuka tautan atur ulang juga menandai email terverifikasi.
- **Status** (§4) dihitung saat query di `App\Support\Status` + `Mahasiswa::hitungStatus()`; ambang 14/30 hari di `config/thesischeck.php`.
- **Dua pembimbing** (§5): P1 & P2 sama-sama bisa *Setujui*; hanya P1 yang bisa *Naikkan tahap* (modal konfirmasi).
- **Perbaikan catatan**: status Check-In `perlu_perbaikan`; mahasiswa mengubah catatan → kembali `menunggu`.
- **Jadwal**
  - Dicatat, diubah, dan dikonfirmasi oleh **mahasiswa**. Jadwal yang waktunya lewat masuk *Perlu konfirmasi*: *Sudah terlaksana* (isi Check-In), *Jadwalkan ulang*, atau *Tidak terlaksana*.
  - **Bentrok**: jadwal dengan dosen yang sama berjarak < 1 sesi (60 menit, `TC_DURASI_BIMBINGAN`) diperingatkan; mahasiswa boleh menyimpan dengan menyatakan *bersedia menunggu giliran* (label **Menunggu giliran** di sisi dosen, bukan **Bentrok**).
  - **Dosen**: hanya melihat jadwal, bisa **Minta ubah jadwal** (email ke mahasiswa), dan mencatat **Waktu tidak tersedia** (agenda sekali). Mahasiswa tidak bisa membuat jadwal di waktu itu; jadwal yang sudah tertimpa otomatis diminta diubah.
- **Tindak lanjut koordinator**: *Kirim peringatan* atau *Panggil mahasiswa* (tidak ada eskalasi). Status mahasiswa **Dalam intervensi** selama tindak lanjut aktif.
  - **Batas waktu Check-In**: mahasiswa Check-In sebelum tenggat → selesai otomatis; lewat tanpa Check-In → label **Tenggat lewat**.
  - **Panggilan**: setelah waktunya lewat, koordinator mengonfirmasi **Hadir** (catatan hasil, selesai) atau **Tidak hadir** (email otomatis ke mahasiswa + tembusan Pembimbing 1, lalu panggilan ulang).
- **Lampiran** disimpan privat di `storage/app/private/lampiran`, diunduh lewat route yang memeriksa hak akses.
- **Impor pembimbing**: CSV (Excel → *Save As → CSV UTF-8*), kolom `NIM, Nama, Email Pembimbing 1, Email Pembimbing 2`. Impor **tidak membuat akun**; daftar disimpan sebagai acuan (`daftar_pembimbing`). Pasangan P1/P2 langsung terpasang untuk yang sudah registrasi, sisanya otomatis saat mereka memverifikasi email. Pratinjau menampilkan baris baru, perubahan, status registrasi, dan error. Impor ulang hanya memperbarui baris yang ada di file. Halaman impor menampilkan daftar *Menunggu registrasi*.
- **Dosen pembimbing**: tidak ada kuota; menu Dosen Pembimbing menampilkan jumlah dan daftar mahasiswa bimbingan tiap dosen.
- **Laporan**: "Excel" = CSV yang terbuka di Excel; "PDF" = halaman cetak (Save as PDF).
- **Email** memakai mailer bawaan Laravel (pengganti PHPMailer); semua tercatat di `email_log`.
