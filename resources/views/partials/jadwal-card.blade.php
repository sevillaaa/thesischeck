{{-- $j: Jadwal; $denganNama: tampilkan nama mahasiswa (untuk dosen); $peran opsional; $aksi: html tombol --}}
<div class="card pad accent-left mb20 between">
  <div class="row" style="gap:16px;align-items:center">
    <div class="icon-box">@include('partials.icon', ['n' => 'calendar', 's' => 22])</div>
    <div>
      <div class="small muted">Jadwal bimbingan berikutnya</div>
      <div class="bold" style="font-size:16px;margin:2px 0">
        @if (!empty($denganNama)){{ $j->mahasiswa->nama }} &middot; @endif
        {{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }} WIB
        @if (!empty($peran))<span class="badge {{ $peran === 'P1' ? 'rolep1' : 'rolep2' }}" style="margin-left:4px">{{ $peran }}</span>@endif
      </div>
      <div class="small muted">
        {{ $j->metode === 'daring' ? 'Daring via Google Meet' : 'Tatap muka' . ($j->lokasi_atau_link ? ' · ' . $j->lokasi_atau_link : '') }}
        @if ($j->tahap) &middot; {{ $j->tahap->nama }} @endif
        @if (empty($denganNama)) &middot; dengan {{ $j->dosen->nama }} @endif
      </div>
      @if ($j->linkUrl())
        <a href="{{ $j->linkUrl() }}" target="_blank" rel="noopener" class="semibold" style="font-size:13px;display:inline-flex;gap:4px;align-items:center;margin-top:3px">@include('partials.icon', ['n' => 'link', 's' => 13]){{ preg_replace('#^https?://#', '', $j->lokasi_atau_link) }}</a>
      @endif
      @if ($j->lampiran->isNotEmpty())
        <div style="margin-top:3px">@include('partials.lampiran', ['items' => $j->lampiran])</div>
      @endif
      @if ($j->reminder_email)
        <div class="small muted2" style="margin-top:4px;display:flex;gap:4px;align-items:center">@include('partials.icon', ['n' => 'mail', 's' => 12]) Pengingat email aktif (H-1 &amp; hari-H untuk mahasiswa &amp; dosen)</div>
      @endif
    </div>
  </div>
  {!! $aksi ?? '' !!}
</div>
