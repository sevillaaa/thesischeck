<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    /** Login dengan email kampus atau NIM. Peran ditentukan otomatis dari akun. */
    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['login' => 'Email / NIM', 'password' => 'Kata sandi']);

        $login = trim($data['login']);
        $user = User::where('email', mb_strtolower($login))->orWhere('nim', $login)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Email/NIM atau kata sandi salah.']);
        }

        if (! $user->sudahVerifikasi()) {
            return back()->withInput($request->only('login'))->with('belum_verifikasi', $user->email)
                ->withErrors(['login' => 'Email ' . $user->email . ' belum diverifikasi. Klik tautan verifikasi di email Anda, atau kirim ulang tautan di bawah.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(self::beranda($user));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }

    public static function beranda(User $user): string
    {
        return match ($user->role) {
            User::MAHASISWA => route('mahasiswa.dashboard'),
            User::DOSEN => route('dosen.dashboard'),
            default => route('koordinator.dashboard'),
        };
    }
}
