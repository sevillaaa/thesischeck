@extends('layouts.app')
@section('title', 'Impor Daftar Pembimbing')
@section('main-class', 'narrow')

@section('content')
<a href="{{ route('koordinator.mahasiswa.index') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali ke daftar mahasiswa</a>
<h1>Impor Daftar Pembimbing</h1>
<p class="sub">Penugasan Pembimbing 1 &amp; 2 dilakukan di luar ThesisCheck. Unggah daftar hasilnya di sini. Pasangan pembimbing langsung terpasang untuk mahasiswa dan dosen yang sudah registrasi; sisanya terpasang otomatis begitu mereka registrasi dan memverifikasi email.</p>

<div class="card pad mb20 between">
  <div>
    <div class="small muted">Daftar acuan saat ini</div>
    @if ($aktif)
      <div class="semibold">{{ $jumlahDaftar }} mahasiswa &middot; impor terakhir: @include('partials.icon', ['n' => 'clip', 's' => 13]) {{ $aktif->nama_file }}</div>
      <div class="xs muted2">Diimpor {{ $aktif->created_at->translatedFormat('d M Y H:i') }} oleh {{ $aktif->koordinator->nama }}</div>
    @else
      <div class="semibold">Belum pernah impor</div>
    @endif
  </div>
  <a class="btn btn-sm" href="{{ route('koordinator.impor.template') }}">@include('partials.icon', ['n' => 'download', 's' => 13]) Unduh template CSV</a>
</div>

@if (! $pratinjau)
<form method="POST" action="{{ route('koordinator.impor.pratinjau') }}" enctype="multipart/form-data" class="card pad mb20">
  @csrf
  <span class="lbl">Unggah daftar baru</span>
  <label class="drop" style="display:block;cursor:pointer">
    @include('partials.icon', ['n' => 'upload', 's' => 22])
    <div class="semibold small" style="margin-top:6px">Pilih file CSV</div>
    <div class="xs muted2">Kolom: <b>NIM, Nama, Email Pembimbing 1, Email Pembimbing 2</b>. Email pembimbing memakai email kampus dosen (&#64;{{ config('thesischeck.domain_dosen') }}).<br>Dari Excel: File → Save As → CSV UTF-8.</div>
    <input type="file" name="file" accept=".csv,text/csv" required>
  </label>
  <div class="actions" style="margin-top:16px"><button class="btn btn-primary">Baca &amp; pratinjau</button></div>
</form>

<div class="card" style="overflow:hidden">
  <div class="card-h">
    <div><div class="card-t">Menunggu registrasi</div><div class="small muted">Baris daftar yang mahasiswa atau dosennya belum registrasi / belum verifikasi email. Pasangan pembimbingnya terpasang otomatis setelah mereka registrasi.</div></div>
    <span class="badge {{ $menunggu->isEmpty() ? 'b-green' : 'b-amber' }}">{{ $menunggu->count() }}</span>
  </div>
  @if ($menunggu->isEmpty())
    <div class="card-b muted small">Semua mahasiswa dan dosen di daftar sudah terdaftar.</div>
  @else
    <div class="tbl-wrap" style="max-height:360px;overflow:auto">
      <table class="tbl" style="min-width:640px">
        <thead><tr><th>Mahasiswa</th><th>Pembimbing 1</th><th>Pembimbing 2</th></tr></thead>
        <tbody>
        @foreach ($menunggu as $d)
          <tr>
            <td><span class="semibold">{{ $d->nama }}</span><div class="xs muted">{{ $d->nim }}</div>
              @unless ($d->terdaftar['mahasiswa'])<span class="badge b-amber" style="margin-top:4px">Belum registrasi</span>@endunless</td>
            <td class="small">{{ $d->email_p1 }} @unless ($d->terdaftar['p1'])<div><span class="badge b-amber" style="margin-top:4px">Belum registrasi</span></div>@endunless</td>
            <td class="small">{{ $d->email_p2 }} @unless ($d->terdaftar['p2'])<div><span class="badge b-amber" style="margin-top:4px">Belum registrasi</span></div>@endunless</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  @endif
</div>
@else
<div class="card" style="overflow:hidden">
  <div class="card-h">
    <div><div class="card-t">Pratinjau hasil</div><div class="small muted">@include('partials.icon', ['n' => 'clip', 's' => 12]) {{ $pratinjau['nama_file'] }}</div></div>
    <div class="row" style="gap:6px">
      <span class="badge b-gray">{{ count($pratinjau['rows']) }} baris</span>
      <span class="badge b-blue">{{ $pratinjau['jumlah_baru'] }} baru</span>
      <span class="badge b-amber">{{ $pratinjau['jumlah_berubah'] }} berubah</span>
      <span class="badge b-gray">{{ $pratinjau['jumlah_menunggu'] }} menunggu registrasi</span>
      <span class="badge {{ $pratinjau['error'] ? 'b-red' : 'b-green' }}">{{ $pratinjau['error'] }} error</span>
    </div>
  </div>
  <div class="tbl-wrap" style="max-height:460px;overflow:auto">
    <table class="tbl" style="min-width:860px">
      <thead><tr><th>Baris</th><th>NIM</th><th>Nama</th><th>Pembimbing 1</th><th>Pembimbing 2</th><th>Keterangan</th></tr></thead>
      <tbody>
      @foreach ($pratinjau['rows'] as $r)
        <tr @if ($r['errors']) style="background:#FEF2F2" @endif>
          <td class="muted">{{ $r['no'] }}</td>
          <td>{{ $r['nim'] }}</td>
          <td>{{ $r['nama'] }}</td>
          <td class="small">{{ $r['p1_nama'] ?? $r['p1'] }}@if ($r['p1_nama'])<div class="xs muted2">{{ $r['p1'] }}</div>@endif</td>
          <td class="small">{{ $r['p2_nama'] ?? $r['p2'] }}@if ($r['p2_nama'])<div class="xs muted2">{{ $r['p2'] }}</div>@endif</td>
          <td class="small">
            @if ($r['errors'])
              <span class="c-red">{{ implode('; ', $r['errors']) }}</span>
            @else
              @if ($r['baru'])<span class="badge b-blue">Baru di daftar</span>
              @elseif (! empty($r['perubahan']))<span class="badge b-amber">Berubah</span>
                @foreach ($r['perubahan'] as $ubah)<div class="xs" style="margin-top:3px">{{ $ubah }}</div>@endforeach
              @else<span class="badge b-gray">Tidak ada perubahan</span>@endif
              <div style="margin-top:4px">
                @if (! in_array(false, $r['terdaftar'], true))
                  <span class="badge b-green">Langsung terpasang</span>
                @else
                  @unless ($r['terdaftar']['mahasiswa'])<span class="badge b-amber">Mahasiswa belum registrasi</span>@endunless
                  @unless ($r['terdaftar']['p1'])<span class="badge b-amber">P1 belum registrasi</span>@endunless
                  @unless ($r['terdaftar']['p2'])<span class="badge b-amber">P2 belum registrasi</span>@endunless
                @endif
              </div>
            @endif
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <div class="card-b">
    <div class="alert alert-info">@include('partials.icon', ['n' => 'info'])<span>Periksa kolom <b>Keterangan</b> sebelum menerapkan, terutama baris berlabel <b>Berubah</b>. Setelah diterapkan, Check-In, persetujuan, kenaikan tahap, dan beban bimbingan dosen mengikuti pasangan pembimbing di daftar ini. Riwayat bimbingan sebelumnya tidak berubah. Impor tidak membuat akun: mahasiswa dan dosen tetap registrasi sendiri dengan email kampus.<br>
      <span class="small">Ada yang salah setelah diterapkan? Betulkan barisnya di file, lalu impor ulang. File boleh berisi baris yang dibetulkan saja; baris lain di daftar tidak ikut berubah.</span></span></div>
    <form method="POST" action="{{ route('koordinator.impor.terapkan') }}" class="actions">
      @csrf
      <button class="btn" name="batal" value="1">Batal</button>
      <button class="btn btn-primary" @disabled($pratinjau['error'] > 0)>Terapkan daftar ini</button>
    </form>
    @if ($pratinjau['error'] > 0)<div class="small c-red" style="text-align:right">Perbaiki baris yang error di file, lalu unggah ulang.</div>@endif
  </div>
</div>
@endif
@endsection
