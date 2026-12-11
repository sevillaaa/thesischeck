<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar — ThesisCheck</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/thesischeck.css') }}?v=1">
</head>
<body>
<div class="login-bg">
  <div class="card" style="width:100%;max-width:480px;padding:40px 36px;border-radius:18px;box-shadow:0 10px 40px rgba(1,74,43,.12)">
    <div class="row mb24">
      <span class="logo" style="width:40px;height:40px;border-radius:10px">TC</span>
      <span class="brand-name" style="color:#014A2B">ThesisCheck</span>
    </div>
    <h2 style="font-size:22px;margin:0 0 4px;color:#111827">Daftar akun</h2>
    <p class="muted" style="font-size:13px;margin:0 0 20px">Gunakan email kampus. Peran ditentukan dari email:
      <b>{{ '@' . $domainMahasiswa }}</b> untuk mahasiswa, <b>{{ '@' . $domainDosen }}</b> untuk dosen pembimbing.</p>

    @if ($errors->any())
      <div class="alert alert-err" role="alert">
        <ul style="margin:0;padding-left:18px">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
      </div>
    @endif

    <form method="POST" action="{{ url('/daftar') }}" id="form-daftar">
      @csrf
      <div class="field">
        <label class="lbl" for="nama">Nama lengkap (beserta gelar untuk dosen) *</label>
        <input class="inp" id="nama" name="nama" value="{{ old('nama') }}" autocomplete="name" required>
      </div>
      <div class="field">
        <label class="lbl" for="email">Email kampus *</label>
        <input class="inp" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required placeholder="{{ 'nama@' . $domainMahasiswa }}">
        <div class="hint" id="peran-info">&nbsp;</div>
      </div>
      <div class="field">
        <label class="lbl" for="nomor_induk" id="lbl-nomor">NIM / NIP *</label>
        <input class="inp" id="nomor_induk" name="nomor_induk" value="{{ old('nomor_induk') }}" inputmode="numeric" required>
      </div>
      <div class="grid g2">
        <div class="field"><label class="lbl" for="password">Kata sandi *</label><input class="inp" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="field"><label class="lbl" for="password_confirmation">Ulangi kata sandi *</label><input class="inp" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required></div>
      </div>
      <p class="hint" style="margin:-8px 0 18px">Minimal 8 karakter. Setelah mendaftar, buka email kampus dan klik tautan verifikasi sebelum masuk.</p>
      <button type="submit" class="btn btn-gold" style="height:46px;width:100%;font-size:15px">Daftar</button>
    </form>

    <p class="small" style="text-align:center;margin:20px 0 0">Sudah punya akun? <a href="{{ route('login') }}" class="semibold">Masuk</a></p>
  </div>
</div>
<script>
(function () {
  var dm = @json('@' . $domainMahasiswa), dd = @json('@' . $domainDosen);
  var email = document.getElementById('email'), lbl = document.getElementById('lbl-nomor'), info = document.getElementById('peran-info');
  function sync() {
    var v = email.value.trim().toLowerCase();
    if (v.endsWith(dm)) { lbl.textContent = 'NIM *'; info.textContent = 'Terdaftar sebagai mahasiswa.'; }
    else if (v.endsWith(dd)) { lbl.textContent = 'NIP *'; info.textContent = 'Terdaftar sebagai dosen pembimbing.'; }
    else { lbl.textContent = 'NIM / NIP *'; info.innerHTML = '&nbsp;'; }
  }
  email.addEventListener('input', sync); sync();
})();
</script>
</body>
</html>
