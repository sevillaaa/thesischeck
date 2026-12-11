@extends('layouts.app')
@section('title', 'Dashboard Dosen')
@php use App\Support\Status; @endphp

@section('content')
<h1>{{ $u->nama }}</h1>
<p class="sub">Ringkasan bimbingan Anda.</p>

<div class="grid g4" style="margin-bottom:12px">
  <div class="card pad"><div class="kpi-l">Total bimbingan</div><div class="kpi-v">{{ $kpi['total'] }}</div><div class="xs muted2">P1: {{ $kpi['p1'] }} &middot; P2: {{ $kpi['p2'] }}</div></div>
  <div class="card pad"><div class="kpi-l">Menunggu validasi</div><div class="kpi-v c-amber">{{ $pending->count() }}</div></div>
  <div class="card pad top-amber"><div class="kpi-l">Perlu perhatian</div><div class="kpi-v c-amber">{{ $kpi['perhatian'] }}</div></div>
  <div class="card pad top-red"><div class="kpi-l">Macet</div><div class="kpi-v c-red">{{ $kpi['macet'] }}</div></div>
</div>
<div class="small muted2 mb24">Perlu perhatian &amp; Macet dihitung dari status mahasiswa bimbingan Anda.</div>

@if ($jadwal)
  @php $pj = $bimbingan->firstWhere('mahasiswa_id', $jadwal->mahasiswa_id)?->peran; @endphp
  @include('partials.jadwal-card', ['j' => $jadwal, 'denganNama' => true, 'peran' => $pj, 'aksi' => '<a class="btn" href="' . route('dosen.jadwal.index') . '">Lihat semua jadwal</a>'])
@endif

<div class="alert alert-info">
  @include('partials.icon', ['n' => 'info', 's' => 16])
  <span>Setujui setiap Check-In untuk mengesahkan catatannya. <b>Kenaikan tahap</b> dilakukan terpisah dari halaman detail mahasiswa, dan hanya oleh <b>Pembimbing 1</b>.</span>
</div>

<div class="card mb24" style="overflow:hidden">
  <div class="card-h">
    <span class="card-t">Menunggu Validasi (One-Click Approval)</span>
    <span class="badge b-amber">{{ $pending->count() }} entri</span>
  </div>
  @forelse ($pending as $c)
    <div class="list-item">
      <div style="flex:1 1 320px">
        <div class="semibold row" style="gap:8px">
          <a href="{{ route('dosen.mahasiswa.show', $c->mahasiswa_id) }}" style="color:inherit">{{ $c->mahasiswa->nama }}</a>
          <span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2' }}</span>
          <span class="muted2" style="font-weight:400;font-size:13px">&middot; {{ $c->tahap->nama }} &middot; {{ $c->tanggal->translatedFormat('d M Y') }}</span>
        </div>
        <div style="font-size:13px;color:#4B5563;margin-top:3px">{{ $c->yang_dibahas }}</div>
        <div><a href="{{ route('checkin.show', $c) }}" class="small">Lihat detail</a> &nbsp; @include('partials.lampiran', ['items' => $c->lampiran])</div>
      </div>
      <div class="row">
        <a class="btn btn-rev" href="{{ route('dosen.checkin.perbaikan', $c) }}">Perbaikan catatan</a>
        <form method="POST" action="{{ route('dosen.checkin.setujui', $c) }}">@csrf
          <button class="btn btn-primary">@include('partials.icon', ['n' => 'check', 's' => 14]) Setujui</button>
        </form>
      </div>
    </div>
  @empty
    <div class="card-b muted">Tidak ada Check-In yang menunggu validasi.</div>
  @endforelse
</div>

<div class="card" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Daftar Mahasiswa Bimbingan</span><a class="small semibold" href="{{ route('dosen.mahasiswa.index') }}">Lihat semua &rarr;</a></div>
  @include('dosen._tabel-bimbingan', ['bimbingan' => $bimbingan])
</div>
@endsection
