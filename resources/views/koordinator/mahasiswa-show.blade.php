@extends('layouts.app')
@section('title', $mhs->user->nama)
@php use App\Support\Status; $tenggatLewat = $mhs->tindakLanjutTenggatLewat(); @endphp

@section('content')
<a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('koordinator.mahasiswa.index') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali</a>

{{-- Identitas --}}
<div class="card pad mb20 between" style="align-items:flex-start">
  <div class="row" style="gap:16px;align-items:flex-start;flex:1 1 380px">
    <div class="avatar">{{ $mhs->user->inisial }}</div>
    <div>
      <div class="row" style="gap:8px">
        <span class="display bold" style="font-size:20px">{{ $mhs->user->nama }}</span>
        <span class="badge {{ Status::badge($status) }}">{{ Status::label($status) }}</span>
        @if ($tenggatLewat->isNotEmpty())<span class="badge b-red">Tenggat lewat</span>@endif
      </div>
      <div class="small muted">NIM {{ $mhs->user->nim }} &middot; {{ $mhs->user->email }}</div>
      <div class="small" style="margin-top:4px">{{ $mhs->judul ?: 'Judul belum diisi' }}</div>
      <div class="small muted2" style="margin-top:4px">
        P1: {{ $mhs->dosen('P1')?->nama ?? '—' }} &middot; P2: {{ $mhs->dosen('P2')?->nama ?? '—' }}
      </div>
    </div>
  </div>
  <div class="stack" style="align-items:flex-end">
    <a class="btn {{ in_array($status, ['macet', 'perlu_perhatian']) ? 'btn-dark' : '' }}" href="{{ route('koordinator.tindaklanjut.create', $mhs->user_id) }}">Catat tindak lanjut</a>
    <form method="POST" action="{{ route('koordinator.mahasiswa.exum', $mhs->user_id) }}" class="row" style="gap:6px">
      @csrf @method('PATCH')
      <label class="xs muted" for="exum">Exum</label>
      <select class="sel sm" id="exum" name="status_exum" onchange="this.form.submit()">
        @foreach (['belum' => 'Belum diajukan', 'diajukan' => 'Diajukan', 'disetujui' => 'Disetujui'] as $k => $v)
          <option value="{{ $k }}" @selected($mhs->status_exum === $k)>{{ $v }}</option>
        @endforeach
      </select>
      <noscript><button class="btn btn-sm">Simpan</button></noscript>
    </form>
  </div>
</div>

{{-- Ringkasan --}}
<div class="grid g4 mb20">
  <div class="card pad"><div class="kpi-l">Tahap</div><div class="kpi-v" style="font-size:20px">{{ $mhs->tahap->nama }}</div><div class="xs muted2">{{ $mhs->tahap->urutan }} dari {{ $tahapan->count() }}</div></div>
  <div class="card pad"><div class="kpi-l">Check-In terakhir</div><div class="kpi-v {{ $hari > 30 ? 'c-red' : ($hari >= 14 ? 'c-amber' : '') }}" style="font-size:20px">{{ $mhs->latestCheckIn ? Status::hariLabel($hari) : 'Belum ada' }}</div><div class="xs muted2">{{ $mhs->latestCheckIn?->tanggal->translatedFormat('d M Y') }}</div></div>
  <div class="card pad"><div class="kpi-l">Total Check-In</div><div class="kpi-v" style="font-size:20px">{{ $jumlah['total'] }}</div><div class="xs muted2">{{ $jumlah['disetujui'] }} disetujui &middot; {{ $jumlah['menunggu'] }} menunggu &middot; {{ $jumlah['perbaikan'] }} perbaikan</div></div>
  <div class="card pad"><div class="kpi-l">Status Exum</div><div style="margin-top:6px"><span class="badge {{ Status::exumBadge($mhs->status_exum) }}">{{ Status::exumLabel($mhs->status_exum) }}</span></div><div class="xs muted2" style="margin-top:6px">Hasil verifikasi sistem kampus</div></div>
</div>

<div class="card pad mb20">
  <div class="semibold mb16" style="font-size:13px">Progress skripsi</div>
  @include('partials.tracker', ['mhs' => $mhs, 'tahapan' => $tahapan])
</div>

{{-- Jadwal --}}
<div class="card mb20" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Jadwal bimbingan</span><span class="small muted">{{ $mendatang->count() }} mendatang &middot; {{ $terlewat->count() }} belum dikonfirmasi</span></div>
  @forelse ($mendatang->concat($terlewat) as $j)
    @php $lewat = $j->sudahLewat(); @endphp
    <div class="list-item">
      <div class="row" style="gap:14px">
        <div class="date-box {{ $lewat ? 'past' : '' }}"><div class="d">{{ $j->tanggal->format('d') }}</div><div class="m">{{ $j->tanggal->translatedFormat('M') }}</div></div>
        <div>
          <div class="semibold">{{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }} WIB</div>
          <div class="small muted">{{ $j->metodeLabel() }} &middot; {{ $j->dosen->nama }}@if ($j->tahap) &middot; {{ $j->tahap->nama }}@endif</div>
        </div>
      </div>
      <div class="row" style="gap:6px">
        @if ($lewat)<span class="badge b-gray">Belum dikonfirmasi mahasiswa</span>@else<span class="badge b-amber">Berikutnya</span>@endif
        @if ($j->minta_ubah_at)<span class="badge b-amber">Diminta ubah</span>@endif
      </div>
    </div>
  @empty
    <div class="card-b muted small">Tidak ada jadwal mendatang.</div>
  @endforelse
</div>

{{-- Riwayat Check-In --}}
<div class="card mb20" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Riwayat Check-In</span><span class="small muted">{{ $jumlah['total'] }} entri</span></div>
  <div class="tbl-wrap">
    <table class="tbl" style="min-width:820px">
      <thead><tr><th>Tanggal</th><th>Tahap</th><th>Dengan</th><th>Yang dibahas</th><th>Lampiran</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($checkIns as $c)
        <tr>
          <td style="white-space:nowrap"><a href="{{ route('checkin.show', $c) }}" class="semibold">{{ $c->tanggal->translatedFormat('d M Y') }}</a></td>
          <td style="white-space:nowrap">{{ $c->tahap->nama }}</td>
          <td><span class="badge {{ $c->peran === 'P1' ? 'rolep1' : 'rolep2' }}">{{ $c->peran }}</span> <span class="small muted">{{ $c->dosen->nama_singkat }}</span></td>
          <td class="small" style="max-width:300px">{{ \Illuminate\Support\Str::limit($c->yang_dibahas, 90) }}</td>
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

{{-- Tindak lanjut --}}
<div class="card" style="overflow:hidden">
  <div class="card-h">
    <span class="card-t">Riwayat tindak lanjut</span>
    <a class="small semibold" href="{{ route('koordinator.tindaklanjut.create', $mhs->user_id) }}">Kelola tindak lanjut &rarr;</a>
  </div>
  @forelse ($tindakLanjut as $t)
    <div class="list-item" style="align-items:flex-start">
      <div style="flex:1 1 320px">
        <div class="row" style="gap:8px">
          <span class="semibold">{{ $t->created_at->translatedFormat('d M Y') }}</span>
          <span class="badge b-gray">{{ $t->jenisLabel() }}</span>
          <span class="badge {{ $t->status === 'aktif' ? 'b-blue' : 'b-green' }}">{{ $t->status === 'aktif' ? 'Aktif' : 'Selesai' }}</span>
          @if ($t->kehadiran)<span class="badge {{ $t->kehadiran === 'hadir' ? 'b-green' : 'b-red' }}">{{ $t->kehadiranLabel() }}</span>@endif
          @if ($t->perluKonfirmasiKehadiran())<span class="badge b-amber">Perlu konfirmasi kehadiran</span>@endif
          @if ($t->tenggatLewat($mhs->latestCheckIn))<span class="badge b-red">Tenggat lewat</span>@endif
        </div>
        <div class="small" style="margin-top:4px;color:#4B5563">{{ \Illuminate\Support\Str::limit($t->catatan, 160) }}</div>
        @if ($t->catatan_hasil)<div class="xs muted" style="margin-top:3px">{{ $t->kehadiran === 'hadir' ? 'Hasil' : 'Catatan' }}: {{ \Illuminate\Support\Str::limit($t->catatan_hasil, 160) }}</div>@endif
        <div class="xs muted2" style="margin-top:3px">
          @if ($t->tanggal_panggilan) Panggilan {{ $t->tanggal_panggilan->translatedFormat('d M Y H:i') }} &middot; @endif
          @if ($t->tenggat) Tenggat {{ $t->tenggat->translatedFormat('d M Y') }} &middot; @endif
          oleh {{ $t->koordinator->nama }}
        </div>
      </div>
    </div>
  @empty
    <div class="card-b muted small">Belum ada tindak lanjut.</div>
  @endforelse
</div>
@endsection
