@extends('layouts.app')
@section('title', $mhs->user->nama)
@php use App\Support\Status; $st = $mhs->hitungStatus(); $berikut = $mhs->tahap->berikutnya(); @endphp

@section('content')
<a href="{{ route('dosen.mahasiswa.index') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali ke daftar mahasiswa</a>

<div class="card pad mb20 between">
  <div class="row" style="gap:16px">
    <div class="avatar">{{ $mhs->user->inisial }}</div>
    <div>
      <div class="row" style="gap:8px">
        <span class="display bold" style="font-size:20px">{{ $mhs->user->nama }}</span>
        <span class="badge {{ $peran === 'P1' ? 'rolep1' : 'rolep2' }}">Anda: {{ $peran === 'P1' ? 'Pembimbing 1' : 'Pembimbing 2' }}</span>
        <span class="badge {{ Status::badge($st) }}">{{ Status::label($st) }}</span>
      </div>
      <div class="small muted">NIM {{ $mhs->user->nim }} &middot; {{ $mhs->judul ?: 'Judul belum diisi' }}</div>
      <div class="small muted2">
        P1: {{ $mhs->dosen('P1')?->nama ?? '—' }} &middot; P2: {{ $mhs->dosen('P2')?->nama ?? '—' }} &middot;
        Exum: {{ Status::exumLabel($mhs->status_exum) }} &middot;
        Check-In terakhir: {{ $mhs->latestCheckIn ? Status::hariLabel($mhs->hariSejakCheckIn()) : 'belum ada' }}
      </div>
    </div>
  </div>
  @if ($jadwal->isNotEmpty())
    <div class="small" style="text-align:right">
      <div class="muted">Jadwal berikutnya</div>
      <div class="semibold">{{ $jadwal->first()->tanggal->translatedFormat('D, d M') }} &middot; {{ $jadwal->first()->jamPendek() }}</div>
      <a href="{{ route('dosen.jadwal.index') }}" class="small">Lihat jadwal</a>
    </div>
  @endif
</div>

<div class="card pad mb20">
  <div class="between mb16">
    <span class="semibold" style="font-size:13px">Progress skripsi</span>
    <span class="small muted">Tahap: <b>{{ $mhs->tahap->nama }}</b> &middot; {{ $mhs->tahap->urutan }} dari {{ $tahapan->count() }}</span>
  </div>
  @include('partials.tracker', ['mhs' => $mhs, 'tahapan' => $tahapan])

  @if ($peran === 'P1')
    <div class="between" style="margin-top:16px;padding-top:16px;border-top:1px solid #EEF1EE">
      <span class="small muted">Naikkan tahap hanya saat tahap ini benar-benar selesai.</span>
      <button type="button" class="btn btn-dark" @disabled(! $berikut) onclick="document.getElementById('dlg-naik').showModal()">@include('partials.icon', ['n' => 'up', 's' => 14]) Naikkan ke tahap berikutnya</button>
    </div>
  @else
    <div class="small muted2" style="margin-top:16px;padding-top:16px;border-top:1px solid #EEF1EE">Sebagai Pembimbing 2, Anda dapat menyetujui catatan Check-In. Kenaikan tahap dilakukan oleh Pembimbing 1.</div>
  @endif
</div>

@if ($pending->isNotEmpty())
<div class="card mb20" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Menunggu validasi Anda</span><span class="badge b-amber">{{ $pending->count() }}</span></div>
  @foreach ($pending as $c)
    <div class="list-item">
      <div><div class="semibold">Check-In {{ $c->tanggal->translatedFormat('d M Y') }} &middot; {{ $c->tahap->nama }}</div>
        <div class="small muted">{{ $c->yang_dibahas }}</div>
        <a href="{{ route('checkin.show', $c) }}" class="small">Lihat detail</a></div>
      <div class="row">
        <a class="btn btn-rev" href="{{ route('dosen.checkin.perbaikan', $c) }}">Perbaikan catatan</a>
        <form method="POST" action="{{ route('dosen.checkin.setujui', $c) }}">@csrf<button class="btn btn-primary">@include('partials.icon', ['n' => 'check', 's' => 14]) Setujui</button></form>
      </div>
    </div>
  @endforeach
</div>
@endif

<div class="card" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Riwayat Check-In</span><span class="small muted">{{ $riwayat->count() }} entri</span></div>
  @forelse ($riwayat as $c)
    <div class="list-item">
      <div style="flex:1 1 300px">
        <div class="row" style="gap:8px"><span class="semibold">{{ $c->tanggal->translatedFormat('d M Y') }}</span><span class="muted small">{{ $c->tahap->nama }}</span>
          <span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran }}</span></div>
        <div class="small muted">{{ $c->yang_dibahas }} @if ($c->jumlahPoinRevisi()) &middot; {{ $c->jumlahPoinRevisi() }} poin revisi @endif</div>
      </div>
      <div class="row"><span class="badge {{ Status::badge($c->status) }}">{{ Status::checkInLabel($c->status) }}</span><a class="small semibold" href="{{ route('checkin.show', $c) }}">Lihat detail &rarr;</a></div>
    </div>
  @empty
    <div class="card-b muted">Belum ada Check-In.</div>
  @endforelse
</div>

@if ($peran === 'P1' && $berikut)
<dialog id="dlg-naik" aria-labelledby="dlg-naik-t">
  <form method="POST" action="{{ route('dosen.mahasiswa.naikkan', $mhs->user_id) }}" class="dlg-b">
    @csrf
    <h2 id="dlg-naik-t" style="font-size:18px;margin:0 0 8px">Naikkan tahap?</h2>
    <p class="muted" style="font-size:14px;line-height:1.6;margin:0 0 6px">
      <b style="color:#1F2937">{{ $mhs->user->nama }}</b> akan dipindahkan dari <b style="color:#1F2937">{{ $mhs->tahap->nama }}</b> ke <b style="color:#1F2937">{{ $berikut->nama }}</b>.
    </p>
    <p class="small muted2" style="margin:0 0 18px">Mahasiswa dan Pembimbing 2 akan menerima notifikasi email.</p>
    <div class="actions">
      <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
      <button class="btn btn-dark">Ya, naikkan tahap</button>
    </div>
  </form>
</dialog>
@endif
@endsection
