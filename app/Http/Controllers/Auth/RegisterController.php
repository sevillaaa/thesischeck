<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Mahasiswa;
use App\Models\User;
use App\Services\Notifier;
use App\Services\PenugasanPembimbing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as AturanSandi;
use Illuminate\Validation\ValidationException;

/**
 * Registrasi mandiri dengan email kampus.
 * - @students.usu.ac.id -> mahasiswa (wajib NIM)
 * - @usu.ac.id          -> dosen (wajib NIP)
 * Koordinator tidak bisa registrasi sendiri (dibuat dengan `php artisan thesischeck:buat-koordinator`).
 * Akun baru wajib memverifikasi email sebelum bisa masuk.
 */
class RegisterController extends Controller
{
    public function form()
    {
        return view('auth.register', [
            'domainMahasiswa' => config('thesischeck.domain_mahasiswa'),
            'domainDosen' => config('thesischeck.domain_dosen'),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', AturanSandi::min(8)],
        ], [
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk, atau gunakan "Kirim ulang verifikasi" bila belum menerima tautan verifikasi.',
        ], ['nama' => 'Nama lengkap', 'email' => 'Email kampus', 'password' => 'Kata sandi']);

        $peran = User::peranDariEmail($request->input('email'));
        if (! $peran) {
            throw ValidationException::withMessages(['email' => 'Gunakan email kampus: @' . config('thesischeck.domain_mahasiswa')
                . ' untuk mahasiswa atau @' . config('thesischeck.domain_dosen') . ' untuk dosen.']);
        }

        $nomor = $peran === User::MAHASISWA ? 'nim' : 'nip';
        $request->validate([
            'nomor_induk' => ['required', 'regex:/^\d{6,20}$/', Rule::unique('users', $nomor)],
        ], [
            'nomor_induk.regex' => ($peran === User::MAHASISWA ? 'NIM' : 'NIP') . ' hanya berisi angka (6–20 digit).',
            'nomor_induk.unique' => ($peran === User::MAHASISWA ? 'NIM' : 'NIP') . ' ini sudah terdaftar.',
        ], ['nomor_induk' => $peran === User::MAHASISWA ? 'NIM' : 'NIP']);

        $u = User::create([
            'role' => $peran,
            'nama' => trim($request->input('nama')),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            $nomor => $request->input('nomor_induk'),
        ]);

        if ($u->isMahasiswa()) {
            Mahasiswa::create(['user_id' => $u->id, 'tahap_id' => 1, 'status_exum' => 'belum']);
        }

        self::kirimVerifikasi($u);

        return redirect()->route('login')->with('ok', 'Pendaftaran berhasil. Kami mengirim tautan verifikasi ke ' . $u->email . '. Klik tautan itu (berlaku 60 menit) sebelum masuk.');
    }

    public static function kirimVerifikasi(User $u): void
    {
        $url = URL::temporarySignedRoute('verifikasi.email', now()->addMinutes(60), [
            'id' => $u->id,
            'hash' => sha1($u->email),
        ]);

        Notifier::kirim($u->email, 'Verifikasi email akun ThesisCheck', [
            'Halo ' . $u->nama . ',',
            'Terima kasih telah mendaftar di ThesisCheck sebagai ' . ($u->isMahasiswa() ? 'mahasiswa' : 'dosen pembimbing') . '.',
            'Klik tombol di bawah untuk memverifikasi email kampus Anda. Tautan berlaku 60 menit.',
            'Jika Anda tidak merasa mendaftar, abaikan email ini.',
        ], 'verifikasi_email', aksi: ['label' => 'Verifikasi email', 'url' => $url]);
    }

    /** Tautan dari email (bertanda tangan & berbatas waktu, middleware "signed"). */
    public function verifikasi(int $id, string $hash)
    {
        $u = User::findOrFail($id);
        abort_unless(hash_equals(sha1($u->email), $hash), 403, 'Tautan verifikasi tidak valid.');

        if (! $u->sudahVerifikasi()) {
            $u->forceFill(['email_verified_at' => now()])->save();
            // Pasang pasangan pembimbing dari daftar impor yang menunggu akun ini
            PenugasanPembimbing::setelahVerifikasi($u);
        }

        return redirect()->route('login')->with('ok', 'Email berhasil diverifikasi. Silakan masuk.');
    }

    public function kirimUlang(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string']], [], ['login' => 'Email kampus / NIM']);
        $login = trim($data['login']);

        $u = User::where('email', mb_strtolower($login))->orWhere('nim', $login)->orWhere('nip', $login)->first();
        if ($u && ! $u->sudahVerifikasi()) {
            self::kirimVerifikasi($u);
        }

        // Pesan sama untuk semua kasus agar daftar akun tidak bisa ditebak
        return redirect()->route('login')->with('ok', 'Jika akun terdaftar dan belum diverifikasi, tautan verifikasi baru sudah dikirim ke email kampus.');
    }
}
