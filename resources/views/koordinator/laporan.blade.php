@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<h1>Laporan Rekap</h1>
<p class="sub">Rekap otomatis untuk pemantauan prodi dan keperluan akreditasi. Data dihitung saat diekspor ({{ $kpi['total'] }} mahasiswa).</p>

<div class="grid g2">
  @foreach ($jenis as $key => [$judul, $ket])
    <div class="card pad between" style="align-items:flex-start">
      <div style="flex:1 1 220px">
        <div class="card-t">{{ $judul }}</div>
        <div class="small muted" style="margin-top:4px">{{ $ket }}</div>
      </div>
      <div class="row" style="gap:8px">
        <a class="btn btn-sm" href="{{ route('koordinator.laporan.ekspor', [$key, 'pdf']) }}" target="_blank">@include('partials.icon', ['n' => 'download', 's' => 13]) PDF</a>
        <a class="btn btn-sm btn-outline-green" href="{{ route('koordinator.laporan.ekspor', [$key, 'excel']) }}">@include('partials.icon', ['n' => 'download', 's' => 13]) Excel</a>
      </div>
    </div>
  @endforeach
</div>
<p class="small muted2 mt16">PDF membuka halaman siap cetak — pilih <b>Save as PDF</b> pada dialog cetak browser. Excel diunduh sebagai CSV yang langsung terbuka di Microsoft Excel.</p>
@endsection
