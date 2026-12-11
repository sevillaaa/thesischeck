@extends('layouts.app')
@section('title', 'Perbaikan Catatan')
@section('main-class', 'narrow')

@section('content')
<a href="{{ route('dosen.dashboard') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali ke dashboard</a>
<h1>Minta Perbaikan Catatan</h1>
<p class="sub">Kembalikan Check-In ini agar mahasiswa membetulkan catatannya. Ini bukan revisi skripsi.</p>

<div class="card pad mb20">
  <div class="lbl">Catatan Check-In yang ditulis mahasiswa</div>
  <div class="row small muted mb8" style="gap:8px">
    <b style="color:#1F2937">{{ $c->mahasiswa->nama }}</b>
    <span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2' }}</span>
    <span>{{ $c->tahap->nama }} &middot; {{ $c->tanggal->translatedFormat('d M Y') }}</span>
  </div>
  <div class="quote">
    <div class="pre"><b>Yang dibahas:</b> {{ $c->yang_dibahas }}</div>
    <div class="pre" style="margin-top:8px"><b>Catatan revisi dosen (dicatat mahasiswa):</b> {{ $c->catatan_revisi ?: '—' }}</div>
    @if ($c->lampiran->isNotEmpty())<div style="margin-top:8px">@include('partials.lampiran', ['items' => $c->lampiran])</div>@endif
  </div>
</div>

<form method="POST" action="{{ route('dosen.checkin.perbaikan.kirim', $c) }}" class="card pad">
  @csrf
  <div class="field">
    <label class="lbl" for="catatan_perbaikan">Apa yang perlu dibetulkan dari catatan ini? *</label>
    <textarea class="inp" id="catatan_perbaikan" name="catatan_perbaikan" required placeholder="Contoh: poin revisi nomor 2 belum dicatat, tanggal bimbingan seharusnya 17 Nov.">{{ old('catatan_perbaikan') }}</textarea>
  </div>
  <div class="field" style="max-width:260px">
    <label class="lbl" for="tenggat_perbaikan">Tenggat perbaikan (opsional)</label>
    <input class="inp" type="date" id="tenggat_perbaikan" name="tenggat_perbaikan" min="{{ today()->format('Y-m-d') }}" value="{{ old('tenggat_perbaikan') }}">
  </div>
  <div class="alert alert-info" style="margin-bottom:8px">@include('partials.icon', ['n' => 'info']) <span>Entri akan berstatus <b>Perlu perbaikan</b> dan mahasiswa menerima notifikasi email berisi catatan ini.</span></div>
  <div class="actions">
    <a href="{{ route('dosen.dashboard') }}" class="btn">Batal</a>
    <button class="btn btn-dark">Kirim permintaan perbaikan</button>
  </div>
</form>
@endsection
