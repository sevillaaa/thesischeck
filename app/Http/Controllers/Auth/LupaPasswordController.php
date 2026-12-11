<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as AturanSandi;

/**
 * Lupa kata sandi: tautan atur ulang dikirim ke email kampus pengguna.
 * Memakai password broker bawaan Laravel (tabel password_reset_tokens).
 * Tautan berlaku 60 menit (config/auth.php -> passwords.users.expire).
 */
class LupaPasswordController extends Controller
{
    /** Pesan yang sama untuk akun ada maupun tidak, supaya daftar akun tidak bisa ditebak. */
    private const PESAN_TERKIRIM = 'Jika akun terdaftar, tautan untuk mengatur ulang kata sandi sudah dikirim ke email kampus. Periksa kotak masuk Anda (tautan berlaku 60 menit).';

    public function form()
    {
        return view('auth.lupa-password');
    }

    public function kirim(Request $request)
    {
        $data = $request->validate(['login' => ['required', 'string']], [], ['login' => 'Email kampus / NIM']);
        $login = trim($data['login']);

        $user = User::where('email', $login)->orWhere('nim', $login)->first();
        if ($user) {
            $status = Password::sendResetLink(['email' => $user->email], function (User $u, string $token) {
                $url = route('password.reset', ['token' => $token, 'email' => $u->email]);
                Notifier::kirim($u->email, 'Atur ulang kata sandi', [
                    'Halo ' . $u->nama . ',',
                    'Kami menerima permintaan untuk mengatur ulang kata sandi akun ThesisCheck Anda.',
                    'Tautan ini berlaku 60 menit. Jika Anda tidak merasa meminta, abaikan email ini — kata sandi Anda tidak berubah.',
                ], 'lupa_password', aksi: ['label' => 'Atur ulang kata sandi', 'url' => $url]);
            });

            if ($status === Password::RESET_THROTTLED) {
                return back()->withInput()->withErrors(['login' => 'Permintaan terlalu sering. Tunggu sebentar lalu coba lagi.']);
            }
        }

        return redirect()->route('login')->with('ok', self::PESAN_TERKIRIM);
    }

    public function formReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', AturanSandi::min(8)],
        ], [], ['password' => 'Kata sandi baru']);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)]);
                // Membuka tautan dari email kampus juga membuktikan kepemilikan email
                $baruVerifikasi = ! $user->sudahVerifikasi();
                if ($baruVerifikasi) {
                    $user->email_verified_at = now();
                }
                $user->save();
                if ($baruVerifikasi) {
                    \App\Services\PenugasanPembimbing::setelahVerifikasi($user);
                }
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('ok', 'Kata sandi berhasil diganti. Silakan masuk dengan kata sandi baru.');
        }

        $pesan = match ($status) {
            Password::INVALID_TOKEN => 'Tautan atur ulang tidak valid atau sudah kedaluwarsa. Minta tautan baru.',
            Password::INVALID_USER => 'Akun dengan email ini tidak ditemukan.',
            default => 'Kata sandi gagal diatur ulang. Coba minta tautan baru.',
        };

        return back()->withInput($request->only('email'))->withErrors(['password' => $pesan]);
    }
}
