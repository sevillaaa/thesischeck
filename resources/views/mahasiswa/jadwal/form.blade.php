@extends('layouts.app')
@section('title', $j->exists ? 'Ubah Jadwal' : 'Jadwalkan Bimbingan')
@section('main-class', 'narrow')

@section('content')
<a href="{{ route('mahasiswa.jadwal.index') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali ke jadwal</a>
<h1>{{ $j->exists ? 'Ubah Jadwal Bimbingan' : 'Jadwalkan Bimbingan' }}</h1>
<p class="sub">Waktu disepakati dengan dosen via WhatsApp, lalu dicatat di sini agar pengingat email terkirim.</p>

@if (!empty($lama))
  <div class="alert alert-warn"><span>Jadwal pengganti untuk bimbingan <b>{{ $lama->tanggal->translatedFormat('l, d M Y') }} pukul {{ $lama->jamPendek() }}</b> dengan {{ $lama->dosen->nama }} yang tidak terlaksana. Pastikan waktu baru sudah disepakati dengan dosen. Setelah disimpan, jadwal lama tercatat <b>tidak terlaksana</b>.</span></div>
@endif

@if ($tidakTersedia->isNotEmpty())
  <div class="alert alert-info">
    @include('partials.icon', ['n' => 'info'])
    <span><b>Waktu dosen tidak tersedia:</b>
      <ul style="margin:4px 0 0;padding-left:18px">
        @foreach ($tidakTersedia as $b)
          <li>{{ $b->dosen->nama }} &mdash; {{ $b->tanggal->translatedFormat('D, d M Y') }}, {{ $b->label() }} WIB</li>
        @endforeach
      </ul>
    </span>
  </div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $j->exists ? route('mahasiswa.jadwal.update', $j) : route('mahasiswa.jadwal.store') }}" class="card pad">
  @csrf
  @if ($j->exists) @method('PUT') @endif
  @if (!empty($lama))<input type="hidden" name="ganti_dari" value="{{ $lama->id }}">@endif

  <div class="grid g2">
    <div class="field">
      <label class="lbl" for="peran">Dosen pembimbing *</label>
      <select class="inp" id="peran" name="peran" required>
        @foreach ($mhs->pembimbing->sortBy('peran') as $p)
          <option value="{{ $p->peran }}" @selected(old('peran', $peran) === $p->peran)>{{ $p->peran }} — {{ $p->dosen->nama }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label class="lbl" for="tahap_id">Tahap yang dibahas</label>
      <select class="inp" id="tahap_id" name="tahap_id">
        <option value="">—</option>
        @foreach ($tahapan as $t)
          <option value="{{ $t->id }}" @selected(old('tahap_id', $j->tahap_id) == $t->id)>{{ $t->nama }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label class="lbl" for="tanggal">Tanggal *</label>
      <input class="inp" type="date" id="tanggal" name="tanggal" min="{{ today()->format('Y-m-d') }}" value="{{ old('tanggal', $j->tanggal?->format('Y-m-d')) }}" required>
    </div>
    <div class="field">
      <label class="lbl" for="jam">Jam (WIB) *</label>
      <input class="inp" type="time" id="jam" name="jam" value="{{ old('jam', $j->jam ? $j->jamPendek() : '') }}" required>
    </div>
  </div>

  @if (session('bentrok'))
    <div class="alert alert-warn" role="alert">
      <span>
        <b>Jadwal berdekatan dengan bimbingan lain.</b> Dosen ini sudah memiliki jadwal bimbingan pukul <b>{{ implode(', ', session('bentrok')) }} WIB</b> di tanggal tersebut (satu sesi dihitung &plusmn;1 jam).
        Pilih jam lain, atau centang di bawah bila waktu ini memang sudah disepakati dengan dosen.<br><span class="small">Lampiran (jika ada) perlu dipilih ulang.</span>
        <label class="check" style="margin-top:10px"><input type="checkbox" name="konfirmasi_bentrok" value="1"> Waktu ini sudah disepakati dengan dosen &mdash; saya bersedia menunggu giliran</label>
      </span>
    </div>
  @endif

  <div class="field">
    <span class="lbl">Metode *</span>
    <div class="seg">
      <label><input type="radio" name="metode" value="tatap_muka" @checked(old('metode', $j->metode) === 'tatap_muka')> Tatap muka</label>
      <label><input type="radio" name="metode" value="daring" @checked(old('metode', $j->metode) === 'daring')> Daring (Google Meet)</label>
    </div>
  </div>

  <div class="field">
    <label class="lbl" for="lokasi_atau_link" id="lbl-lokasi">Lokasi</label>
    <input class="inp" id="lokasi_atau_link" name="lokasi_atau_link" value="{{ old('lokasi_atau_link', $j->lokasi_atau_link) }}" placeholder="Ruang dosen">
  </div>

  <div class="field">
    <label class="lbl" for="catatan">Yang akan dibahas</label>
    <textarea class="inp" id="catatan" name="catatan" placeholder="Contoh: revisi latar belakang & kerangka Bab 2">{{ old('catatan', $j->catatan) }}</textarea>
  </div>

  <div class="field">
    <span class="lbl">Lampiran untuk dibahas</span>
    @if ($j->exists && $j->lampiran->isNotEmpty())
      <div class="stack mb8">
        @foreach ($j->lampiran as $l)
          <div class="row small">
            <a href="{{ route('lampiran.unduh', $l) }}" class="semibold">@include('partials.icon', ['n' => 'clip', 's' => 13]) {{ $l->nama_file }}</a>
            <span class="muted2">{{ $l->ukuranLabel() }}</span>
            <button class="btn-link" style="color:#B91C1C" form="hapus-lampiran-{{ $l->id }}">Hapus</button>
          </div>
        @endforeach
      </div>
    @endif
    <label class="drop" style="display:block;cursor:pointer">
      @include('partials.icon', ['n' => 'upload', 's' => 22])
      <div class="semibold small" style="margin-top:6px">Pilih file</div>
      <div class="xs muted2">PDF atau DOCX, maks. 10 MB per file</div>
      <input type="file" name="lampiran[]" accept=".pdf,.docx" multiple>
    </label>
  </div>

  <label class="check field"><input type="hidden" name="reminder_email" value="0"><input type="checkbox" name="reminder_email" value="1" @checked(old('reminder_email', $j->reminder_email))> Kirim pengingat email ke saya &amp; dosen (H-1 dan hari-H)</label>

  <div class="actions">
    <a href="{{ route('mahasiswa.jadwal.index') }}" class="btn">Batal</a>
    <button type="submit" class="btn btn-primary">{{ !empty($lama) ? 'Simpan jadwal pengganti' : 'Simpan jadwal' }}</button>
  </div>
</form>

@if ($j->exists)
  @foreach ($j->lampiran as $l)
    <form id="hapus-lampiran-{{ $l->id }}" method="POST" action="{{ route('mahasiswa.lampiran.hapus', $l) }}" onsubmit="return confirm('Hapus lampiran ini?')">@csrf @method('DELETE')</form>
  @endforeach
@endif
@endsection

@push('scripts')
<script>
(function () {
  var lbl = document.getElementById('lbl-lokasi'), inp = document.getElementById('lokasi_atau_link');
  function sync() {
    var daring = document.querySelector('input[name=metode][value=daring]').checked;
    lbl.textContent = daring ? 'Link Google Meet *' : 'Lokasi';
    inp.placeholder = daring ? 'https://meet.google.com/abc-defg-hij' : 'Ruang dosen';
  }
  document.querySelectorAll('input[name=metode]').forEach(function (r) { r.addEventListener('change', sync); });
  sync();
})();
</script>
@endpush
