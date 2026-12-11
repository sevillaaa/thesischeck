@extends('layouts.app')
@section('title', 'Mahasiswa')
@php use App\Support\Status; @endphp

@section('content')
<div class="between mb20">
  <div>
    <h1>Mahasiswa</h1>
    <p class="muted" style="margin:0">{{ $kpi['total'] }} mahasiswa &middot;
      @if ($impor) daftar pembimbing terakhir diimpor {{ $impor->created_at->translatedFormat('d M Y') }} ({{ $impor->nama_file }}) @else daftar pembimbing dari data awal @endif
    </p>
  </div>
  <a class="btn btn-dark" href="{{ route('koordinator.impor.form') }}">@include('partials.icon', ['n' => 'upload', 's' => 14]) Impor daftar pembimbing</a>
</div>

<div class="chips mb16">
  @php $base = array_filter($f, fn ($v, $k) => $k !== 'status' && $v, ARRAY_FILTER_USE_BOTH); @endphp
  <a class="chip {{ empty($f['status']) ? 'on' : '' }}" href="{{ route('koordinator.mahasiswa.index', $base) }}">Semua ({{ $kpi['total'] }})</a>
  <a class="chip {{ ($f['status'] ?? '') === 'aktif' ? 'on' : '' }}" href="{{ route('koordinator.mahasiswa.index', $base + ['status' => 'aktif']) }}">Aktif ({{ $kpi['aktif'] }})</a>
  <a class="chip {{ ($f['status'] ?? '') === 'perlu_perhatian' ? 'on' : '' }}" href="{{ route('koordinator.mahasiswa.index', $base + ['status' => 'perlu_perhatian']) }}">Perlu perhatian ({{ $kpi['perhatian'] }})</a>
  <a class="chip {{ ($f['status'] ?? '') === 'macet' ? 'on' : '' }}" href="{{ route('koordinator.mahasiswa.index', $base + ['status' => 'macet']) }}">Macet ({{ $kpi['macet'] }})</a>
  <a class="chip {{ ($f['status'] ?? '') === 'dalam_intervensi' ? 'on' : '' }}" href="{{ route('koordinator.mahasiswa.index', $base + ['status' => 'dalam_intervensi']) }}">Dalam intervensi ({{ $kpi['intervensi'] }})</a>
</div>

<form method="GET" class="row mb20">
  @if (!empty($f['status']))<input type="hidden" name="status" value="{{ $f['status'] }}">@endif
  <input class="inp sm" type="search" name="q" value="{{ $f['q'] ?? '' }}" placeholder="Cari nama / NIM" style="width:220px" aria-label="Cari mahasiswa">
  <select class="sel sm" name="dosen" aria-label="Filter dosen">
    <option value="">Semua dosen</option>
    @foreach ($dosenList as $d)<option value="{{ $d->id }}" @selected(($f['dosen'] ?? '') == $d->id)>{{ $d->nama_singkat }}</option>@endforeach
  </select>
  <select class="sel sm" name="tahap" aria-label="Filter tahap">
    <option value="">Semua tahap</option>
    @foreach ($tahapan as $t)<option value="{{ $t->id }}" @selected(($f['tahap'] ?? '') == $t->id)>{{ $t->nama }}</option>@endforeach
  </select>
  <button class="btn btn-sm">Terapkan</button>
  @if (array_filter($f))<a href="{{ route('koordinator.mahasiswa.index') }}" class="small">Reset</a>@endif
</form>

<div class="card" style="overflow:hidden">
  <div class="tbl-wrap">
    <table class="tbl" style="min-width:1040px">
      <thead><tr><th>Mahasiswa</th><th>Pembimbing 1 / 2</th><th>Tahap</th><th>Check-In terakhir</th><th>Status</th><th>Exum (hasil sistem kampus)</th><th></th></tr></thead>
      <tbody>
      @forelse ($list as $m)
        <tr>
          <td><a href="{{ route('koordinator.mahasiswa.show', $m->user_id) }}" class="semibold">{{ $m->user->nama }}</a><div class="xs muted">{{ $m->user->nim }} &middot; {{ $m->user->email }}</div></td>
          <td class="small">{{ $m->dosen('P1')?->nama_singkat ?? '—' }}<div class="muted">{{ $m->dosen('P2')?->nama_singkat ?? '—' }}</div></td>
          <td>{{ $m->tahap->nama }}</td>
          <td>{{ $m->latestCheckIn ? Status::hariLabel($m->hari) : 'Belum ada' }}</td>
          <td><span class="badge {{ Status::badge($m->status_hitung) }}">{{ Status::label($m->status_hitung) }}</span>
            @if ($m->tindakLanjutTenggatLewat()->isNotEmpty())<div style="margin-top:4px"><span class="badge b-red" title="Tenggat tindak lanjut sudah lewat dan mahasiswa belum Check-In">Tenggat lewat</span></div>@endif</td>
          <td>
            <form method="POST" action="{{ route('koordinator.mahasiswa.exum', $m->user_id) }}">
              @csrf @method('PATCH')
              <select class="sel sm" name="status_exum" onchange="this.form.submit()" aria-label="Status Exum {{ $m->user->nama }}">
                @foreach (['belum' => 'Belum diajukan', 'diajukan' => 'Diajukan', 'disetujui' => 'Disetujui'] as $k => $v)
                  <option value="{{ $k }}" @selected($m->status_exum === $k)>{{ $v }}</option>
                @endforeach
              </select>
              <noscript><button class="btn btn-sm">Simpan</button></noscript>
            </form>
          </td>
          <td><a class="btn btn-sm {{ in_array($m->status_hitung, ['macet', 'perlu_perhatian']) ? 'btn-dark' : '' }}" href="{{ route('koordinator.tindaklanjut.create', $m->user_id) }}">Tindak lanjut</a></td>
        </tr>
      @empty
        <tr><td colspan="7" class="muted">Tidak ada mahasiswa untuk filter ini.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
