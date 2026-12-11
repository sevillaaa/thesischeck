<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lupa kata sandi — ThesisCheck</title>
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
    <h2 style="font-size:22px;margin:0 0 4px;color:#111827">Lupa kata sandi</h2>
    <p class="muted" style="font-size:13px;margin:0 0 22px">Masukkan email kampus atau NIM. Kami akan mengirim tautan untuk mengatur ulang kata sandi ke email kampus Anda.</p>

    @if ($errors->any())
      <div class="alert alert-err" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
      @csrf
      <label class="lbl" for="login">Email kampus / NIM</label>
      <input class="inp" id="login" name="login" type="text" value="{{ old('login') }}" placeholder="nama@usu.ac.id" autocomplete="username" required autofocus style="margin-bottom:20px">
      <button type="submit" class="btn btn-gold" style="height:46px;width:100%;font-size:15px">Kirim tautan atur ulang</button>
    </form>

    <p class="small" style="text-align:center;margin:20px 0 0"><a href="{{ route('login') }}" class="semibold">&larr; Kembali ke halaman masuk</a></p>
  </div>
</div>
</body>
</html>
