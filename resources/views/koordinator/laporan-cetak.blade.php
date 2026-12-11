<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>{{ $judul }} — ThesisCheck</title>
<style>
  @page { size: A4 landscape; margin: 14mm; }
  body { font-family: Arial, Helvetica, sans-serif; color: #111; font-size: 11pt; margin: 24px; }
  .kop { display: flex; align-items: center; gap: 12px; border-bottom: 3px solid #014A2B; padding-bottom: 10px; margin-bottom: 14px; }
  .logo { width: 40px; height: 40px; border-radius: 8px; background: #F6B400; color: #014A2B; font-weight: 700; display: flex; align-items: center; justify-content: center; }
  h1 { font-size: 16pt; margin: 0; color: #014A2B; }
  .meta { font-size: 10pt; color: #444; }
  table { width: 100%; border-collapse: collapse; margin-top: 10px; }
  th { background: #014A2B; color: #fff; text-align: left; font-size: 10pt; padding: 6px 8px; }
  td { border-bottom: 1px solid #ccc; padding: 6px 8px; font-size: 10pt; vertical-align: top; }
  tr:nth-child(even) td { background: #F4F6F4; }
  .bar { margin: 0 0 12px; }
  .bar button { padding: 8px 14px; border: 0; border-radius: 6px; background: #00703C; color: #fff; font-weight: 700; cursor: pointer; }
  @media print { .bar { display: none; } body { margin: 0; } th { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head>
<body>
<div class="bar"><button onclick="window.print()">Cetak / Simpan PDF</button></div>
<div class="kop">
  <div class="logo">TC</div>
  <div>
    <h1>{{ $judul }}</h1>
    <div class="meta">ThesisCheck &middot; Program Studi Teknologi Informasi, Universitas Sumatera Utara &middot; Dicetak {{ now()->translatedFormat('d M Y H:i') }} WIB</div>
  </div>
</div>
<div class="meta">{{ $ket }}</div>
<table>
  <thead><tr>@foreach ($header as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
  <tbody>
  @forelse ($rows as $r)
    <tr>@foreach ($r as $v)<td>{{ $v }}</td>@endforeach</tr>
  @empty
    <tr><td colspan="{{ count($header) }}">Tidak ada data.</td></tr>
  @endforelse
  </tbody>
</table>
<script>window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });</script>
</body>
</html>
