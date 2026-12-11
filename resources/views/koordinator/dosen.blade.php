@extends('layouts.app')
@section('title', 'Dosen Pembimbing')
@php use App\Support\Status; @endphp

@section('content')
<h1>Dosen Pembimbing</h1>
<p class="sub">Daftar dosen beserta mahasiswa bimbingannya, sesuai daftar pembimbing yang diimpor.</p>

<form method="GET" class="row mb20">
  <input class="inp sm" type="search" name="q" value="{{ $q }}" placeholder="Cari dosen, atau nama / NIM mahasiswa" style="width:300px" aria-label="Cari dosen atau mahasiswa">
  <button class="btn btn-sm">Cari</button>
  @if ($q !== '')<a href="{{ route('koordinator.dosen.index') }}" class="small">Reset</a>@endif
</form>

@forelse ($daftar as $b)
  <div class="card mb16" style="overflow:hidden">
    <div class="card-h" style="align-items:flex-start">
      <div class="row" style="gap:14px;align-items:flex-start;flex:1 1 320px">
        <div class="avatar" style="width:44px;height:44px;font-size:15px">{{ $b->dosen->inisial }}</div>
        <div>
          <div class="display bold" style="font-size:16px">{{ $b->dosen->nama }}</div>
          <div class="xs muted">NIP {{ $b->dosen->nip ?? '—' }} &middot; {{ $b->dosen->email }}</div>
          <div class="chips" style="margin-top:8px">
            @foreach ([Status::MACET, Status::PERLU_PERHATIAN, Status::DALAM_INTERVENSI, Status::AKTIF] as $st)
              @if (($b->rekap[$st] ?? 0) > 0)
                <span class="badge {{ Status::badge($st) }}">{{ $b->rekap[$st] }} {{ Status::label($st) }}</span>
              @endif
            @endforeach
            @if ($b->menunggu > 0)
              <span class="badge b-gray" title="Check-In mahasiswa yang belum divalidasi dosen ini">{{ $b->menunggu }} Check-In menunggu validasi &middot; terlama {{ $b->menungguTerlama === 0 ? 'hari ini' : $b->menungguTerlama . ' hari' }}</span>
            @endif
          </div>
        </div>
      </div>

      <div style="text-align:right;min-width:160px">
        <div class="kpi-l">Mahasiswa bimbingan</div>
        <div class="kpi-v" style="font-size:24px">{{ $b->total }}</div>
        <div class="xs muted2">P1: {{ $b->p1 }} &middot; P2: {{ $b->p2 }}</div>
      </div>
    </div>

    <details @if ($q !== '' || $daftar->count() === 1) open @endif>
      <summary class="card-b semibold small" style="cursor:pointer;color:#00703C">Mahasiswa bimbingan ({{ $b->mahasiswa->count() }})</summary>
      @if ($b->mahasiswa->isEmpty())
        <div class="card-b muted small" style="padding-top:0">Belum ada mahasiswa bimbingan.</div>
      @else
        <div class="tbl-wrap">
          <table class="tbl" style="min-width:820px">
            <thead><tr><th>Mahasiswa</th><th>Peran</th><th>Pembimbing lain</th><th>Tahap</th><th>Check-In terakhir</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @foreach ($b->mahasiswa as $x)
              @php $m = $x->m; $lain = $m->dosen($x->peran === 'P1' ? 'P2' : 'P1'); @endphp
              <tr>
                <td><a href="{{ route('koordinator.mahasiswa.show', $m->user_id) }}" class="semibold">{{ $m->user->nama }}</a><div class="xs muted">{{ $m->user->nim }}</div></td>
                <td><span class="badge {{ $x->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $x->peran }}</span></td>
                <td class="small">{{ $lain?->nama_singkat ?? '—' }}</td>
                <td>{{ $m->tahap->nama }}</td>
                <td>{{ $m->latestCheckIn ? Status::hariLabel($m->hari) : 'Belum ada' }}</td>
                <td>
                  <span class="badge {{ Status::badge($m->status_hitung) }}">{{ Status::label($m->status_hitung) }}</span>
                  @if ($m->tindakLanjutTenggatLewat()->isNotEmpty())<div style="margin-top:4px"><span class="badge b-red">Tenggat lewat</span></div>@endif
                </td>
                <td><a class="btn btn-sm {{ in_array($m->status_hitung, ['macet', 'perlu_perhatian']) ? 'btn-dark' : '' }}" href="{{ route('koordinator.tindaklanjut.create', $m->user_id) }}">Tindak lanjut</a></td>
              </tr>
            @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </details>
  </div>
@empty
  <div class="card pad muted">Tidak ada dosen{{ $q !== '' ? ' atau mahasiswa yang cocok dengan “' . $q . '”' : '' }}.</div>
@endforelse
@endsection
