@extends('layouts.app')
@section('title', 'Riwayat Bimbingan')
@php use App\Support\Status; @endphp

@section('content')
<h1>Riwayat Bimbingan</h1>
<p class="sub">Arsip lengkap seluruh Check-In Anda &middot; {{ $total }} entri tercatat.</p>

<div class="chips mb20">
  <a class="chip {{ $tahapId ? '' : 'on' }}" href="{{ route('mahasiswa.riwayat') }}">Semua</a>
  @foreach ($tahapan as $t)
    <a class="chip {{ $tahapId == $t->id ? 'on' : '' }}" href="{{ route('mahasiswa.riwayat', ['tahap' => $t->id]) }}">{{ $t->nama }}</a>
  @endforeach
</div>

<div class="card" style="overflow:hidden">
  <div class="tbl-wrap">
    <table class="tbl" style="min-width:960px">
      <thead><tr><th>Tanggal</th><th>Tahap</th><th>Dengan</th><th>Yang dibahas</th><th>Catatan revisi dosen</th><th>Lampiran</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($items as $c)
        <tr>
          <td class="top" style="white-space:nowrap"><a href="{{ route('checkin.show', $c) }}" class="semibold">{{ $c->tanggal->translatedFormat('d M Y') }}</a></td>
          <td class="top" style="white-space:nowrap">{{ $c->tahap->nama }}</td>
          <td class="top"><span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2' }}</span><div class="xs muted mt8">{{ $c->dosen->nama }}</div></td>
          <td class="top" style="max-width:220px">{{ $c->yang_dibahas }}</td>
          <td class="top pre" style="max-width:300px;color:#4B5563">{{ $c->catatan_revisi ?: '—' }}</td>
          <td class="top">@include('partials.lampiran', ['items' => $c->lampiran])</td>
          <td class="top">
            <span class="badge {{ Status::badge($c->status) }}">{{ Status::checkInLabel($c->status) }}</span>
            @if ($c->status !== 'disetujui')
              <div class="mt8"><a href="{{ route('mahasiswa.checkin.edit', $c) }}" class="small semibold">Ubah</a></div>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="muted">Belum ada Check-In untuk filter ini.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
