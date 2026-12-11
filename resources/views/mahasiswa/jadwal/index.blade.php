@extends('layouts.app')
@section('title', 'Jadwal Bimbingan')
@php use App\Support\Status; @endphp

@section('content')
<div class="between mb20">
  <div>
    <h1>Jadwal Bimbingan</h1>
    <p class="muted" style="margin:0">Catatan jadwal yang disepakati dengan dosen. Pengingat dikirim via email.</p>
  </div>
  <a href="{{ route('mahasiswa.jadwal.create') }}" class="btn btn-gold">@include('partials.icon', ['n' => 'plus']) Jadwalkan</a>
</div>

@forelse ($mendatang as $j)
  <div class="card pad accent-left mb16 between" style="align-items:flex-start">
    <div class="row" style="align-items:flex-start;gap:16px">
      <div class="date-box"><div class="d">{{ $j->tanggal->format('d') }}</div><div class="m">{{ $j->tanggal->translatedFormat('M') }}</div></div>
      <div>
        <span class="badge b-amber">Berikutnya</span>
        <div class="bold" style="font-size:16px;margin:6px 0 2px">{{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }} WIB</div>
        <div class="small muted">{{ $j->metodeLabel() }} &middot; {{ $j->dosen->nama }}@if ($j->tahap) &middot; Bimbingan {{ $j->tahap->nama }}@endif
          @if ($j->metode === 'tatap_muka' && $j->lokasi_atau_link) &middot; {{ $j->lokasi_atau_link }} @endif</div>
        @if ($j->linkUrl())
          <a href="{{ $j->linkUrl() }}" target="_blank" rel="noopener" class="small semibold">@include('partials.icon', ['n' => 'link', 's' => 13]) {{ preg_replace('#^https?://#', '', $j->lokasi_atau_link) }}</a>
        @endif
        @if ($j->catatan)<div class="small" style="margin-top:6px">Yang akan dibahas: {{ $j->catatan }}</div>@endif
        @if ($j->lampiran->isNotEmpty())<div style="margin-top:4px">@include('partials.lampiran', ['items' => $j->lampiran])</div>@endif
        @if ($j->reminder_email)<div class="small muted2" style="margin-top:4px">@include('partials.icon', ['n' => 'mail', 's' => 12]) Pengingat email aktif (H-1 &amp; hari-H)</div>@endif
        @if ($j->bersedia_menunggu)<div class="small c-blue" style="margin-top:4px">Anda bersedia menunggu giliran (jadwal berdekatan dengan bimbingan lain dosen ini).</div>@endif
        @if ($j->minta_ubah_at)
          <div class="alert alert-warn" style="margin:10px 0 0">
            <span><b>{{ $j->dosen->nama }} meminta jadwal ini diubah</b> ({{ $j->minta_ubah_at->translatedFormat('d M Y H:i') }})@if ($j->minta_ubah_alasan): {{ $j->minta_ubah_alasan }}@endif.<br>
            Sepakati waktu baru dengan dosen (mis. via WhatsApp), lalu klik <b>Ubah</b>.</span>
          </div>
        @endif
      </div>
    </div>
    <div class="row">
      <a class="btn {{ $j->minta_ubah_at ? 'btn-primary' : '' }}" href="{{ route('mahasiswa.jadwal.edit', $j) }}">Ubah</a>
      <form method="POST" action="{{ route('mahasiswa.jadwal.batal', $j) }}" onsubmit="return confirm('Batalkan jadwal ini? Dosen akan diberi tahu lewat email.')">
        @csrf @method('PATCH')
        <button class="btn btn-danger">Batalkan</button>
      </form>
    </div>
  </div>
@empty
  <div class="card pad mb16 muted">Belum ada jadwal mendatang. Klik <b>Jadwalkan</b> setelah menyepakati waktu dengan dosen.</div>
@endforelse

@if ($terlewat->isNotEmpty())
<div class="card top-amber" style="overflow:hidden;margin-top:24px">
  <div class="card-h">
    <div>
      <div class="card-t">Perlu konfirmasi</div>
      <div class="small muted">Waktu jadwal ini sudah lewat. Apakah bimbingannya terlaksana?</div>
    </div>
    <span class="badge b-amber">{{ $terlewat->count() }}</span>
  </div>
  @foreach ($terlewat as $j)
    <div class="list-item">
      <div class="row" style="gap:16px">
        <div class="date-box past"><div class="d">{{ $j->tanggal->format('d') }}</div><div class="m">{{ $j->tanggal->translatedFormat('M') }}</div></div>
        <div>
          <div class="semibold">{{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }} WIB</div>
          <div class="small muted">{{ $j->metodeLabel() }} &middot; {{ $j->dosen->nama }}@if ($j->tahap) &middot; {{ $j->tahap->nama }}@endif</div>
        </div>
      </div>
      <div class="row">
        <form method="POST" action="{{ route('mahasiswa.jadwal.batal', $j) }}" onsubmit="return confirm('Catat jadwal ini sebagai TIDAK terlaksana? Dosen akan diberi tahu lewat email.')">
          @csrf @method('PATCH')
          <button class="btn btn-sm btn-danger">Tidak terlaksana</button>
        </form>
        <a class="btn btn-sm" href="{{ route('mahasiswa.jadwal.create', ['ulang' => $j->id]) }}">@include('partials.icon', ['n' => 'calendar', 's' => 13]) Jadwalkan ulang</a>
        <a class="btn btn-sm btn-primary" href="{{ route('mahasiswa.checkin.create', ['jadwal' => $j->id]) }}">@include('partials.icon', ['n' => 'check', 's' => 13]) Sudah terlaksana, isi Check-In</a>
      </div>
    </div>
  @endforeach
  <div class="card-b small muted2" style="border-top:1px solid #EEF1EE">Pilih <b>Jadwalkan ulang</b> hanya setelah waktu pengganti disepakati dengan dosen (mis. via WhatsApp).</div>
</div>
@endif

<div class="card" style="overflow:hidden;margin-top:24px">
  <div class="card-h"><span class="card-t">Riwayat jadwal</span></div>
  @forelse ($riwayat as $j)
    <div class="list-item">
      <div class="row" style="gap:16px">
        <div class="date-box past"><div class="d">{{ $j->tanggal->format('d') }}</div><div class="m">{{ $j->tanggal->translatedFormat('M') }}</div></div>
        <div>
          <div class="semibold">{{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }}</div>
          <div class="small muted">{{ $j->metodeLabel() }} &middot; {{ $j->dosen->nama }}@if ($j->tahap) &middot; {{ $j->tahap->nama }}@endif</div>
          @if ($j->lampiran->isNotEmpty())<div>@include('partials.lampiran', ['items' => $j->lampiran])</div>@endif
        </div>
      </div>
      @php $st = $j->status === 'berikutnya' ? 'lewat' : $j->status; @endphp
      <span class="badge {{ $st === 'lewat' ? 'b-gray' : Status::badge($st) }}">{{ ['selesai' => 'Selesai', 'batal' => 'Batal', 'lewat' => 'Terlewat'][$st] }}</span>
    </div>
  @empty
    <div class="card-b muted">Belum ada riwayat.</div>
  @endforelse
</div>
@endsection
