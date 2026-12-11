<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Atur ulang kata sandi — ThesisCheck</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/thesischeck.css') }}?v=1">
</head>
<body>
<div class="login-bg">
  <div class="card" style="width:100%;max-width:440px;padding:40px 36px;border-radius:18px;box-shadow:0 10px 40px rgba(1,74,43,.12)">
    <div class="row mb24">
      <span class="logo" style="width:40px;height:40px;border-radius:10px">TC</span>
      <span class="brand-name" style="color:#014A2B">ThesisCheck</span>
    </div>
    <h2 style="font-size:22px;margin:0 0 4px;color:#111827">Atur ulang kata sandi</h2>
    <p class="muted" style="font-size:13px;margin:0 0 22px">Buat kata sandi baru untuk akun ThesisCheck Anda, minimal 8 karakter.</p>

    @if ($errors->any())
      <div class="alert alert-err" role="alert">
        {{ $errors->first() }}
        @if (str_contains($errors->first(), 'tautan')) <a href="{{ route('password.request') }}" class="semibold">Minta tautan baru</a> @endif
      </div>
    @endif

    <form method="POST" action="{{ route('password.update') }}">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <label class="lbl" for="email">Email kampus</label>
      <input class="inp" id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required readonly style="margin-bottom:18px;background:#F8FAF8">

      <label class="lbl" for="password">Kata sandi baru</label>
      <input class="inp" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required autofocus style="margin-bottom:18px">

      <label class="lbl" for="password_confirmation">Ulangi kata sandi baru</label>
      <input class="inp" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required style="margin-bottom:22px">

      <button type="submit" class="btn btn-gold" style="height:46px;width:100%;font-size:15px">Simpan kata sandi baru</button>
    </form>

    <p class="small" style="text-align:center;margin:20px 0 0"><a href="{{ route('login') }}" class="semibold">&larr; Kembali ke halaman masuk</a></p>
  </div>
</div>
</body>
</html>
