<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — ThesisCheck</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/thesischeck.css') }}?v=1">
</head>
<body>
<div class="login-bg">
  <div class="login-card">
    <div class="login-brand">
      <div class="row">
        <span class="logo" style="width:44px;height:44px;border-radius:10px;font-size:18px">TC</span>
        <div>
          <div class="brand-name" style="font-size:20px;line-height:1">ThesisCheck</div>
          <div class="small" style="opacity:.8;margin-top:3px">Universitas Sumatera Utara</div>
        </div>
      </div>
      <div>
        <h1 style="font-size:26px;line-height:1.25;margin:0 0 12px">Monitoring Bimbingan &amp; Progress Skripsi</h1>
        <p style="font-size:14px;line-height:1.6;opacity:.85;margin:0">Satu kanal terpusat untuk Check-In bimbingan, validasi dosen, dan pemantauan progress skripsi.</p>
      </div>
      <div class="xs" style="opacity:.6">Program Studi Teknologi Informasi &middot; Akses berbasis peran (RBAC)</div>
    </div>

    <form class="login-form" method="POST" action="{{ url('/login') }}">
      @csrf
      <h2 style="font-size:22px;margin:0 0 4px;color:#111827">Masuk ke akun</h2>
      <p class="muted" style="font-size:13px;margin:0 0 26px">Peran Anda ditentukan otomatis sesuai akun.</p>

      @if (session('ok'))
        <div class="alert alert-ok" role="status">{{ session('ok') }}</div>
      @endif
      @if ($errors->any())
        <div class="alert alert-err" role="alert">{{ $errors->first() }}</div>
      @endif

      <label class="lbl" for="login">Email kampus / NIM</label>
      <input class="inp" id="login" name="login" type="text" value="{{ old('login') }}" placeholder="nama@usu.ac.id" autocomplete="username" required autofocus style="margin-bottom:18px">

      <label class="lbl" for="password">Kata sandi</label>
      <input class="inp" id="password" name="password" type="password" placeholder="••••••••" autocomplete="current-password" required style="margin-bottom:12px">

      <div class="between" style="margin-bottom:20px">
        <label class="check"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <a href="{{ route('password.request') }}" class="small semibold">Lupa kata sandi?</a>
      </div>

      <button type="submit" class="btn btn-gold" style="height:46px;width:100%;font-size:15px">Masuk</button>

      <p class="small" style="text-align:center;margin:18px 0 0">Belum punya akun? <a href="{{ route('register') }}" class="semibold">Daftar dengan email kampus</a></p>

      @if (session('belum_verifikasi'))
        <div class="alert alert-warn" style="margin:16px 0 0;display:block">
          <input type="hidden" form="form-kirim-ulang" name="login" value="{{ session('belum_verifikasi') }}">
          <button type="submit" form="form-kirim-ulang" class="btn btn-sm">Kirim ulang tautan verifikasi</button>
        </div>
      @else
        <details style="margin-top:12px;text-align:center">
          <summary class="xs muted" style="cursor:pointer">Belum menerima email verifikasi?</summary>
          <div class="row" style="gap:6px;margin-top:8px;justify-content:center">
            <input class="inp sm" form="form-kirim-ulang" name="login" placeholder="Email kampus / NIM" style="width:220px" aria-label="Email kampus atau NIM untuk kirim ulang verifikasi">
            <button type="submit" form="form-kirim-ulang" class="btn btn-sm">Kirim ulang</button>
          </div>
        </details>
      @endif
    </form>
    <form id="form-kirim-ulang" method="POST" action="{{ route('verifikasi.kirimUlang') }}" style="display:none">@csrf</form>
  </div>
</div>
</body>
</html>
