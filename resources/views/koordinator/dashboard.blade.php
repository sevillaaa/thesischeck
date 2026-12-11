@extends('layouts.app')
@section('title', 'Dashboard Koordinator')
@php use App\Support\Status; @endphp

@section('content')
<div class="mb20">
  <h1>Monitoring Bimbingan Prodi</h1>
  <p class="muted" style="margin:0">Program Studi Teknologi Informasi &middot; data per {{ now()->translatedFormat('d M Y') }}</p>
</div>

<div class="grid g5 mb24">
  <div class="card pad"><div class="kpi-l">Total mahasiswa</div><div class="kpi-v">{{ $kpi['total'] }}</div></div>
  <div class="card pad"><div class="kpi-l">Aktif</div><div class="kpi-v c-green">{{ $kpi['aktif'] }}</div></div>
  <div class="card pad top-amber"><div class="kpi-l">Perlu perhatian</div><div class="kpi-v c-amber">{{ $kpi['perhatian'] }}</div></div>
  <div class="card pad top-red"><div class="kpi-l">Macet (&gt;{{ config('thesischeck.batas_macet') }} hari)</div><div class="kpi-v c-red">{{ $kpi['macet'] }}</div></div>
  <div class="card pad top-blue"><div class="kpi-l">Dalam intervensi</div><div class="kpi-v c-blue">{{ $kpi['intervensi'] }}</div></div>
</div>

@if ($perluKonfirmasi->isNotEmpty())
  <div class="alert alert-warn" role="alert">
    <span><b>{{ $perluKonfirmasi->count() }} panggilan perlu dikonfirmasi kehadirannya:</b>
      @foreach ($perluKonfirmasi as $t)
        <a href="{{ route('koordinator.tindaklanjut.create', $t->mahasiswa_id) }}" class="semibold">{{ $t->mahasiswa->nama }}</a> ({{ $t->tanggal_panggilan->translatedFormat('d M H:i') }})@if (! $loop->last), @endif
      @endforeach
      . Buka halamannya, lalu pilih <b>Hadir</b> atau <b>Tidak hadir</b>.</span>
  </div>
@endif

@if ($tenggatLewat->isNotEmpty())
  <div class="alert alert-err" role="alert">
    <span><b>{{ $tenggatLewat->count() }} tindak lanjut melewati tenggat</b> tanpa Check-In dari mahasiswa:
      @foreach ($tenggatLewat as $m)
        <a href="{{ route('koordinator.tindaklanjut.create', $m->user_id) }}" class="semibold">{{ $m->user->nama }}</a>@if (! $loop->last), @endif
      @endforeach
      . Pertimbangkan tindakan berikutnya, misalnya memanggil mahasiswa.</span>
  </div>
@endif

<div class="card mb24" style="overflow:hidden">
  <form method="GET" class="card-h">
    <span class="card-t">Deteksi Dini — Mahasiswa Macet / Terancam</span>
    <div class="row" style="gap:8px">
      <select class="sel sm" name="dosen" aria-label="Filter dosen pembimbing" onchange="this.form.submit()">
        <option value="">Semua dosen</option>
        @foreach ($dosenList as $d)<option value="{{ $d->id }}" @selected(($f['dosen'] ?? '') == $d->id)>{{ $d->nama_singkat }}</option>@endforeach
      </select>
      <select class="sel sm" name="status" aria-label="Filter status" onchange="this.form.submit()">
        <option value="">Semua status</option>
        <option value="macet" @selected(($f['status'] ?? '') === 'macet')>Macet (&gt;30 hari)</option>
        <option value="perlu_perhatian" @selected(($f['status'] ?? '') === 'perlu_perhatian')>Perlu perhatian (14–30 hari)</option>
        <option value="dalam_intervensi" @selected(($f['status'] ?? '') === 'dalam_intervensi')>Dalam intervensi</option>
      </select>
      <select class="sel sm" name="tahap" aria-label="Filter tahap" onchange="this.form.submit()">
        <option value="">Semua tahap</option>
        @foreach ($tahapan as $t)<option value="{{ $t->id }}" @selected(($f['tahap'] ?? '') == $t->id)>{{ $t->nama }}</option>@endforeach
      </select>
      <noscript><button class="btn btn-sm">Terapkan</button></noscript>
    </div>
  </form>
  <div class="tbl-wrap">
    <table class="tbl" style="min-width:900px">
      <thead><tr><th>Mahasiswa</th><th>Pembimbing 1</th><th>Tahap</th><th>Tanpa bimbingan</th><th>Status</th><th>Tindakan</th></tr></thead>
      <tbody>
      @forelse ($deteksi as $m)
        <tr>
          <td><a href="{{ route('koordinator.mahasiswa.show', $m->user_id) }}" class="semibold">{{ $m->user->nama }}</a><div class="xs muted">{{ $m->user->nim }}</div></td>
          <td>{{ $m->dosen('P1')?->nama_singkat ?? '—' }}</td>
          <td>{{ $m->tahap->nama }}</td>
          <td class="bold {{ $m->hari > (int) config('thesischeck.batas_macet') ? 'c-red' : 'c-amber' }}">{{ $m->hari }} hari</td>
          <td><span class="badge {{ Status::badge($m->status_hitung) }}">{{ Status::label($m->status_hitung) }}</span>
            @if ($m->tindakLanjutTenggatLewat()->isNotEmpty())<div style="margin-top:4px"><span class="badge b-red" title="Tenggat tindak lanjut sudah lewat dan mahasiswa belum Check-In">Tenggat lewat</span></div>@endif</td>
          <td>
            @if ($m->status_hitung === 'dalam_intervensi')
              <a class="btn btn-sm" href="{{ route('koordinator.tindaklanjut.create', $m->user_id) }}">Lihat catatan</a>
            @else
              <a class="btn btn-sm btn-dark" href="{{ route('koordinator.tindaklanjut.create', $m->user_id) }}">Catat tindak lanjut</a>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="muted">Tidak ada mahasiswa yang terdeteksi untuk filter ini.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="card" style="overflow:hidden">
  <div class="card-h"><div><div class="card-t">Beban Bimbingan Dosen</div><div class="small muted">Beban dihitung dari peran sebagai Pembimbing 1 dan Pembimbing 2.</div></div>
    <a class="small semibold" href="{{ route('koordinator.dosen.index') }}">Lihat mahasiswa bimbingan &rarr;</a></div>
  @include('koordinator._tabel-beban', ['beban' => $beban])
</div>
@endsection
