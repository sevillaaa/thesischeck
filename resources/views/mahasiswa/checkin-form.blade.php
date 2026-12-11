@extends('layouts.app')
@section('title', $c->exists ? 'Ubah Check-In' : 'Check-In Bimbingan')
@section('main-class', 'narrow')

@section('content')
<a href="{{ route('mahasiswa.dashboard') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali ke dashboard</a>
<h1>{{ $c->exists ? 'Ubah Catatan Check-In' : 'Check-In Bimbingan' }}</h1>
<p class="sub">Catat sesi bimbingan yang baru saja dilakukan sebagai logbook digital. Dosen akan memvalidasi entri ini.</p>

@if (!empty($dariJadwal))
  <div class="alert alert-info">@include('partials.icon', ['n' => 'info'])<span>Check-In untuk jadwal <b>{{ $dariJadwal->tanggal->translatedFormat('l, d M Y') }} pukul {{ $dariJadwal->jamPendek() }}</b> dengan {{ $dariJadwal->dosen->nama }}. Setelah dikirim, jadwal itu tercatat <b>terlaksana</b>.</span></div>
@endif

@if ($c->exists && $c->status === 'perlu_perbaikan')
  <div class="alert alert-warn"><span><b>Permintaan perbaikan dari {{ $c->dosen->nama }}:</b><br><span class="pre">{{ $c->catatan_perbaikan }}</span>
    @if ($c->tenggat_perbaikan)<br><span class="small">Tenggat: {{ $c->tenggat_perbaikan->translatedFormat('d M Y') }}</span>@endif</span></div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ $c->exists ? route('mahasiswa.checkin.update', $c) : route('mahasiswa.checkin.store') }}" class="card pad">
  @csrf
  @if ($c->exists) @method('PUT') @endif

  <div class="grid g2">
    <div class="field">
      <label class="lbl" for="tanggal">Tanggal bimbingan *</label>
      <input class="inp" type="date" id="tanggal" name="tanggal" max="{{ today()->format('Y-m-d') }}" value="{{ old('tanggal', $c->tanggal?->format('Y-m-d')) }}" required>
    </div>
    <div class="field">
      <label class="lbl" for="tahap_id">Tahap *</label>
      <select class="inp" id="tahap_id" name="tahap_id" required>
        @foreach ($tahapan as $t)
          <option value="{{ $t->id }}" @selected(old('tahap_id', $c->tahap_id) == $t->id)>{{ $t->nama }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="field">
    <label class="lbl" for="peran">Bimbingan dengan *</label>
    <select class="inp" id="peran" name="peran" required>
      @foreach ($mhs->pembimbing->sortBy('peran') as $p)
        <option value="{{ $p->peran }}" @selected(old('peran', $c->peran) === $p->peran)>{{ $p->peran === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2' }} — {{ $p->dosen->nama }}</option>
      @endforeach
    </select>
    <div class="hint">Entri divalidasi oleh pembimbing yang dipilih. Kenaikan tahap hanya disahkan Pembimbing 1.</div>
  </div>

  <div class="field">
    <label class="lbl" for="yang_dibahas">Ringkasan yang dibahas saat bimbingan *</label>
    <textarea class="inp" id="yang_dibahas" name="yang_dibahas" required placeholder="Contoh: Konsultasi bab 1 & kerangka bab 2">{{ old('yang_dibahas', $c->yang_dibahas) }}</textarea>
  </div>

  <div class="field">
    <label class="lbl" for="catatan_revisi">Catatan / revisi dari dosen</label>
    <textarea class="inp" id="catatan_revisi" name="catatan_revisi" placeholder="Tulis poin revisi, misal: 1) Perbaiki latar belakang 2) ...">{{ old('catatan_revisi', $c->catatan_revisi) }}</textarea>
  </div>

  <div class="field">
    <span class="lbl">Lampiran draf yang dibahas</span>
    @if ($c->exists && $c->lampiran->isNotEmpty())
      <div class="stack mb8">
        @foreach ($c->lampiran as $l)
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
      <div class="semibold small" style="margin-top:6px">Pilih file (boleh lebih dari satu)</div>
      <div class="xs muted2">PDF atau DOCX, maks. 10 MB per file</div>
      <input type="file" name="lampiran[]" accept=".pdf,.docx" multiple>
    </label>
  </div>

  @unless ($c->exists)
    <div class="section-t">Jadwalkan bimbingan berikutnya <span class="muted small" style="font-weight:400">(opsional)</span></div>
    <p class="small muted" style="margin:0 0 14px">Isi tanggal hasil kesepakatan dengan dosen (via WhatsApp) agar sistem mengirim pengingat email.</p>
    <div class="grid g2">
      <div class="field"><label class="lbl" for="jadwal_tanggal">Tanggal</label><input class="inp" type="date" id="jadwal_tanggal" name="jadwal_tanggal" min="{{ today()->format('Y-m-d') }}" value="{{ old('jadwal_tanggal') }}"></div>
      <div class="field"><label class="lbl" for="jadwal_jam">Jam</label><input class="inp" type="time" id="jadwal_jam" name="jadwal_jam" value="{{ old('jadwal_jam') }}"></div>
      <div class="field"><label class="lbl" for="jadwal_metode">Metode</label>
        <select class="inp" id="jadwal_metode" name="jadwal_metode">
          <option value="tatap_muka" @selected(old('jadwal_metode') !== 'daring')>Tatap muka</option>
          <option value="daring" @selected(old('jadwal_metode') === 'daring')>Daring (Google Meet)</option>
        </select></div>
      <div class="field"><label class="lbl" for="jadwal_lokasi">Lokasi / link Meet</label><input class="inp" id="jadwal_lokasi" name="jadwal_lokasi" value="{{ old('jadwal_lokasi') }}" placeholder="Ruang dosen / meet.google.com/..."></div>
    </div>
  @if (session('bentrok'))
    <div class="alert alert-warn" role="alert">
      <span>
        <b>Jadwal berdekatan dengan bimbingan lain.</b> Dosen ini sudah memiliki jadwal bimbingan pukul <b>{{ implode(', ', session('bentrok')) }} WIB</b> di tanggal tersebut (satu sesi dihitung &plusmn;1 jam).
        Pilih jam lain, atau centang di bawah bila waktu ini memang sudah disepakati dengan dosen.<br><span class="small">Lampiran Check-In perlu dipilih ulang.</span>
        <label class="check" style="margin-top:10px"><input type="checkbox" name="konfirmasi_bentrok" value="1"> Waktu ini sudah disepakati dengan dosen &mdash; saya bersedia menunggu giliran</label>
      </span>
    </div>
  @endif
    <label class="check field"><input type="checkbox" name="jadwal_reminder" value="1" @checked(old('jadwal_reminder', true))> Kirim pengingat email ke saya &amp; dosen (H-1 dan hari-H)</label>
  @endunless

  <div class="actions">
    <a href="{{ route('mahasiswa.dashboard') }}" class="btn">Batal</a>
    <button type="submit" class="btn btn-primary">{{ $c->exists ? 'Simpan & kirim ulang' : 'Kirim Check-In' }}</button>
  </div>
</form>

@if ($c->exists)
  @foreach ($c->lampiran as $l)
    <form id="hapus-lampiran-{{ $l->id }}" method="POST" action="{{ route('mahasiswa.lampiran.hapus', $l) }}" onsubmit="return confirm('Hapus lampiran ini?')">@csrf @method('DELETE')</form>
  @endforeach
@endif
@endsection
