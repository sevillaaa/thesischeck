@extends('layouts.app')
@section('title', 'Dashboard Mahasiswa')
@php use App\Support\Status; @endphp

@section('content')
<div class="between mb20" style="align-items:flex-start">
  <div>
    <h1>Halo, {{ $u->nama }}</h1>
    <p class="muted" style="margin:0 0 14px">NIM {{ $u->nim }} &middot; {{ $u->prodi }}</p>
    <div class="row" style="gap:32px">
      @foreach (['P1' => 'Pembimbing 1', 'P2' => 'Pembimbing 2'] as $p => $lbl)
        <div><div class="pemb-lbl">{{ $lbl }}</div><div class="pemb-name">{{ $mhs->dosen($p)?->nama ?? 'Belum ditetapkan' }}</div></div>
      @endforeach
    </div>
  </div>
  <a href="{{ route('mahasiswa.checkin.create') }}" class="btn btn-gold">@include('partials.icon', ['n' => 'plus']) Check-In Bimbingan</a>
</div>

@if ($mhs->pembimbing->isEmpty())
  <div class="alert alert-info" role="status">@include('partials.icon', ['n' => 'info'])<span><b>Pembimbing Anda belum terpasang.</b> Pembimbing dipasang otomatis dari daftar yang diimpor Koordinator Skripsi berdasarkan NIM Anda ({{ $u->nim }}). Check-In dan jadwal bisa dipakai setelah pembimbing terpasang.</span></div>
@endif
@if ($mintaUbah > 0)
  <div class="alert alert-warn" role="alert"><span>Dosen meminta <b>{{ $mintaUbah }}</b> jadwal bimbingan Anda diubah. <a href="{{ route('mahasiswa.jadwal.index') }}" class="semibold">Lihat jadwal &rarr;</a></span></div>
@endif
@if ($terlewat > 0)
  <div class="alert alert-warn" role="alert"><span>Ada <b>{{ $terlewat }}</b> jadwal bimbingan yang waktunya sudah lewat dan perlu dikonfirmasi. <a href="{{ route('mahasiswa.jadwal.index') }}" class="semibold">Konfirmasi sekarang &rarr;</a></span></div>
@endif

@foreach ($mhs->tindakLanjutAktif->filter(fn ($t) => $t->isPanggilan() && ! $t->kehadiran && $t->tanggal_panggilan?->isFuture()) as $t)
  <div class="alert alert-err" role="alert"><span><b>Panggilan Koordinator Skripsi:</b> Anda diminta menghadap pada <b>{{ $t->tanggal_panggilan->translatedFormat('l, d M Y H:i') }} WIB</b> di {{ $t->tempat }}. Ketidakhadiran akan dicatat dan diberitahukan ke Pembimbing 1.</span></div>
@endforeach
@foreach ($mhs->tindakLanjutAktif->filter(fn ($t) => $t->tenggat && $t->tenggat->gte(today())) as $t)
  <div class="alert alert-warn" role="alert"><span>Koordinator Skripsi meminta Anda melakukan <b>Check-In bimbingan paling lambat {{ $t->tenggat->translatedFormat('l, d M Y') }}</b>.
    <a href="{{ route('mahasiswa.checkin.create') }}" class="semibold">Check-In sekarang &rarr;</a></span></div>
@endforeach
@foreach ($perbaikan as $p)
  <div class="alert alert-warn" role="alert">
    <span>
      <b>{{ $p->dosen->nama }}</b> meminta perbaikan catatan Check-In {{ $p->tanggal->translatedFormat('d M Y') }}:
      “{{ \Illuminate\Support\Str::limit($p->catatan_perbaikan, 160) }}”
      @if ($p->tenggat_perbaikan) (tenggat {{ $p->tenggat_perbaikan->translatedFormat('d M Y') }}) @endif
      &middot; <a href="{{ route('mahasiswa.checkin.edit', $p) }}" class="semibold">Perbaiki sekarang &rarr;</a>
    </span>
  </div>
@endforeach

<div class="card pad mb20">
  <div class="semibold mb16" style="font-size:13px;color:#374151">Progress Skripsi</div>
  @include('partials.tracker', ['mhs' => $mhs, 'tahapan' => $tahapan])
</div>

<div class="grid g3 mb20">
  <div class="card pad">
    <div class="kpi-l mb8">Status Exum</div>
    <span class="badge {{ Status::exumBadge($mhs->status_exum) }}">{{ Status::exumLabel($mhs->status_exum) }}</span>
    <div class="xs muted2 mt8">Diverifikasi kepala lab (sistem kampus)</div>
  </div>
  <div class="card pad">
    <div class="kpi-l mb8">Tahap saat ini</div>
    <div class="display bold" style="font-size:20px">{{ $mhs->tahap->nama }}</div>
    <div class="xs muted2 mt8">{{ $mhs->tahap->urutan }} dari {{ $tahapan->count() }} tahap</div>
  </div>
  <div class="card pad">
    @php $st = $mhs->hitungStatus(); @endphp
    <div class="kpi-l mb8">Terakhir Check-In <span class="badge {{ Status::badge($st) }}" style="margin-left:6px">{{ Status::label($st) }}</span></div>
    @if ($mhs->latestCheckIn)
      <div class="display bold" style="font-size:20px">{{ Status::hariLabel($mhs->hariSejakCheckIn()) }}</div>
      <div class="xs muted2 mt8">{{ $mhs->latestCheckIn->tanggal->translatedFormat('d M Y') }}</div>
    @else
      <div class="display bold" style="font-size:20px">Belum ada</div>
      <div class="xs muted2 mt8">Lakukan Check-In setelah bimbingan pertama</div>
    @endif
  </div>
</div>

@if ($jadwal)
  @include('partials.jadwal-card', ['j' => $jadwal, 'aksi' => '<a class="btn" href="' . route('mahasiswa.jadwal.edit', $jadwal) . '">Ubah jadwal</a>'])
@else
  <div class="card pad accent-left mb20 between">
    <div class="row"><div class="icon-box">@include('partials.icon', ['n' => 'calendar', 's' => 22])</div>
      <div><div class="small muted">Jadwal bimbingan berikutnya</div><div class="bold">Belum ada jadwal tercatat</div><div class="small muted">Catat jadwal yang disepakati via WhatsApp agar pengingat email terkirim.</div></div>
    </div>
    <a class="btn" href="{{ route('mahasiswa.jadwal.create') }}">Catat jadwal</a>
  </div>
@endif

<div class="card" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Riwayat Check-In</span><a href="{{ route('mahasiswa.riwayat') }}" class="semibold" style="font-size:13px">Lihat semua &rarr;</a></div>
  <div class="tbl-wrap">
    <table class="tbl" style="min-width:720px">
      <thead><tr><th>Tanggal</th><th>Tahap</th><th>Dengan</th><th>Catatan revisi</th><th>Lampiran</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($riwayat as $c)
        <tr>
          <td><a href="{{ route('checkin.show', $c) }}">{{ $c->tanggal->translatedFormat('d M Y') }}</a></td>
          <td>{{ $c->tahap->nama }}</td>
          <td><span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran }}</span></td>
          <td style="max-width:300px;color:#4B5563">{{ \Illuminate\Support\Str::limit($c->catatan_revisi ?: '—', 90) }}</td>
          <td>@include('partials.lampiran', ['items' => $c->lampiran])</td>
          <td><span class="badge {{ Status::badge($c->status) }}">{{ Status::checkInLabel($c->status) }}</span></td>
        </tr>
      @empty
        <tr><td colspan="6" class="muted">Belum ada Check-In.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
