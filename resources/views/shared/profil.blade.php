@extends('layouts.app')
@section('title', 'Profil')
@section('main-class', 'narrow')
@php use App\Support\Status; @endphp

@section('content')
<h1>Profil</h1>
<p class="sub">Data akun diambil dari data kampus. Email kampus dipakai untuk semua notifikasi.</p>

<div class="card pad mb20">
  <div class="row mb16" style="gap:16px">
    <div class="avatar">{{ $u->inisial }}</div>
    <div>
      <div class="display bold" style="font-size:18px">{{ $u->nama }}</div>
      <div class="small muted">{{ ['mahasiswa' => 'Mahasiswa', 'dosen' => 'Dosen Pembimbing', 'koordinator' => 'Koordinator Skripsi'][$u->role] }} &middot; {{ $u->prodi }}</div>
    </div>
  </div>
  <div class="grid g2">
    <div><div class="pemb-lbl">Email kampus</div><div class="pemb-name">{{ $u->email }}</div></div>
    @if ($u->nim)<div><div class="pemb-lbl">NIM</div><div class="pemb-name">{{ $u->nim }}</div></div>@endif
    @if ($u->nip)<div><div class="pemb-lbl">NIP</div><div class="pemb-name">{{ $u->nip }}</div></div>@endif
    @isset($mhs)
      <div><div class="pemb-lbl">Pembimbing 1</div><div class="pemb-name">{{ $mhs->dosen('P1')?->nama ?? '—' }}</div></div>
      <div><div class="pemb-lbl">Pembimbing 2</div><div class="pemb-name">{{ $mhs->dosen('P2')?->nama ?? '—' }}</div></div>
      <div><div class="pemb-lbl">Tahap</div><div class="pemb-name">{{ $mhs->tahap->nama }}</div></div>
      <div><div class="pemb-lbl">Status Exum</div><span class="badge {{ Status::exumBadge($mhs->status_exum) }}">{{ Status::exumLabel($mhs->status_exum) }}</span></div>
    @endisset
    @isset($p1)
      <div><div class="pemb-lbl">Mahasiswa bimbingan</div><div class="pemb-name">{{ $p1 + $p2 }} <span class="small muted">(P1: {{ $p1 }} · P2: {{ $p2 }})</span></div></div>
    @endisset
  </div>
</div>

@isset($mhs)
<form method="POST" action="{{ route('profil.update') }}" class="card pad mb20">
  @csrf @method('PUT')
  <div class="card-t mb16">Judul skripsi</div>
  <div class="field">
    <label class="lbl" for="judul">Judul</label>
    <input class="inp" id="judul" name="judul" value="{{ old('judul', $mhs->judul) }}" required maxlength="255">
  </div>
  <div class="actions"><button class="btn btn-primary">Simpan judul</button></div>
</form>
@endisset

<div class="alert alert-info">
  @include('partials.icon', ['n' => 'info'])
  <span>Lupa kata sandi? Keluar, lalu pilih <b>Lupa kata sandi?</b> di halaman masuk. Tautan untuk mengatur ulang dikirim ke email kampus Anda ({{ $u->email }}).</span>
</div>
@endsection
