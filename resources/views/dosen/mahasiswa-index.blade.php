@extends('layouts.app')
@section('title', 'Mahasiswa Bimbingan')
@php use App\Support\Status; @endphp

@section('content')
<h1>Mahasiswa Bimbingan</h1>
<p class="sub">Seluruh mahasiswa di mana Anda menjadi Pembimbing 1 atau Pembimbing 2.</p>

<form method="GET" class="row mb20">
  <select class="sel sm" name="peran" aria-label="Filter peran" onchange="this.form.submit()">
    <option value="">Semua peran</option>
    <option value="P1" @selected($peran === 'P1')>Pembimbing 1</option>
    <option value="P2" @selected($peran === 'P2')>Pembimbing 2</option>
  </select>
  <select class="sel sm" name="status" aria-label="Filter status" onchange="this.form.submit()">
    <option value="">Semua status</option>
    @foreach (Status::LABEL as $k => $v)
      <option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>
    @endforeach
  </select>
  <noscript><button class="btn btn-sm">Terapkan</button></noscript>
</form>

<div class="card" style="overflow:hidden">
  @include('dosen._tabel-bimbingan', ['bimbingan' => $bimbingan])
</div>
@endsection
