@extends('layouts.app')
@section('title', 'Detail Check-In')
@section('main-class', 'narrow')
@php use App\Support\Status; $u = auth()->user(); @endphp

@section('content')
@php
  $back = match ($u->role) {
    'mahasiswa' => [route('mahasiswa.riwayat'), 'Kembali ke riwayat'],
    'dosen' => [route('dosen.mahasiswa.show', $c->mahasiswa_id), 'Kembali ke detail mahasiswa'],
    default => [url()->previous(), 'Kembali'],
  };
@endphp
<a href="{{ $back[0] }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) {{ $back[1] }}</a>

<div class="between mb20">
  <div>
    <h1>Check-In {{ $c->tanggal->translatedFormat('d M Y') }}</h1>
    <p class="muted" style="margin:0">{{ $c->mahasiswa->nama }} &middot; NIM {{ $c->mahasiswa->nim }} &middot; {{ $c->tahap->nama }}</p>
  </div>
  <span class="badge {{ Status::badge($c->status) }}" style="font-size:12px;padding:5px 12px">{{ Status::checkInLabel($c->status) }}</span>
</div>

<div class="card pad mb20">
  <div class="grid g3 mb16">
    <div><div class="pemb-lbl">Dengan</div><div class="pemb-name">{{ $c->dosen->nama }}</div><span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2' }}</span></div>
    <div><div class="pemb-lbl">Dicatat</div><div class="pemb-name">{{ $c->created_at->translatedFormat('d M Y, H:i') }}</div></div>
    <div><div class="pemb-lbl">Disetujui</div><div class="pemb-name">{{ $c->disetujui_at ? $c->disetujui_at->translatedFormat('d M Y, H:i') : '—' }}</div></div>
  </div>
  <div class="field"><div class="lbl">Yang dibahas</div><div class="quote pre">{{ $c->yang_dibahas }}</div></div>
  <div class="field"><div class="lbl">Catatan / revisi dari dosen</div><div class="quote pre">{{ $c->catatan_revisi ?: '—' }}</div></div>
  <div><div class="lbl">Lampiran</div>
    @if ($c->lampiran->isEmpty()) <span class="muted">Tidak ada lampiran.</span>
    @else
      @foreach ($c->lampiran as $l)
        <div class="row small" style="margin-bottom:4px"><a href="{{ route('lampiran.unduh', $l) }}" class="semibold">@include('partials.icon', ['n' => 'clip', 's' => 13]) {{ $l->nama_file }}</a><span class="muted2">{{ $l->ukuranLabel() }}</span></div>
      @endforeach
    @endif
  </div>
</div>

@if ($c->status === 'perlu_perbaikan')
  <div class="alert alert-warn"><span><b>Permintaan perbaikan catatan:</b><br><span class="pre">{{ $c->catatan_perbaikan }}</span>
    @if ($c->tenggat_perbaikan)<br><span class="small">Tenggat: {{ $c->tenggat_perbaikan->translatedFormat('d M Y') }}</span>@endif</span></div>
@endif

<div class="actions">
  @if ($bisaUbah)
    <a class="btn btn-primary" href="{{ route('mahasiswa.checkin.edit', $c) }}">Ubah catatan</a>
  @endif
  @if ($bisaValidasi)
    <a class="btn btn-rev" href="{{ route('dosen.checkin.perbaikan', $c) }}">Perbaikan catatan</a>
    <form method="POST" action="{{ route('dosen.checkin.setujui', $c) }}">@csrf
      <button class="btn btn-primary">@include('partials.icon', ['n' => 'check', 's' => 14]) Setujui</button>
    </form>
  @endif
</div>
@endsection
