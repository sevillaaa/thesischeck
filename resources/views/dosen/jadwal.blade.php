@extends('layouts.app')
@section('title', 'Jadwal Bimbingan')
@php use App\Support\Status; @endphp

@section('content')
<h1>Jadwal Bimbingan</h1>
<p class="sub">Jadwal yang dicatat mahasiswa bimbingan Anda. Pengingat email dikirim H-1 dan hari-H.</p>

@if ($jumlahBentrok > 0)
  <div class="alert alert-err" role="alert"><span><b>{{ $jumlahBentrok }} jadwal bentrok</b> (jaraknya kurang dari 1 jam dengan jadwal lain). Gunakan <b>Minta ubah jadwal</b> agar mahasiswa menjadwalkan ulang setelah menyepakati waktu baru dengan Anda.</span></div>
@endif

{{-- Mendatang: hanya informasi, tidak ada tombol aksi --}}
<div class="card mb24" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Mendatang</span><span class="badge b-amber">{{ $mendatang->count() }}</span></div>
  @forelse ($mendatang as $j)
    <div class="list-item" style="align-items:flex-start">
      <div class="row" style="gap:16px;align-items:flex-start">
        <div class="date-box"><div class="d">{{ $j->tanggal->format('d') }}</div><div class="m">{{ $j->tanggal->translatedFormat('M') }}</div></div>
        <div>
          <div class="semibold"><a href="{{ route('dosen.mahasiswa.show', $j->mahasiswa_id) }}" style="color:inherit">{{ $j->mahasiswa->nama }}</a> &middot; {{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }} WIB</div>
          <div class="small muted">{{ $j->metodeLabel() }}@if ($j->tahap) &middot; {{ $j->tahap->nama }}@endif @if ($j->metode === 'tatap_muka' && $j->lokasi_atau_link) &middot; {{ $j->lokasi_atau_link }} @endif</div>
          @if ($j->linkUrl())<a href="{{ $j->linkUrl() }}" target="_blank" rel="noopener" class="small semibold">@include('partials.icon', ['n' => 'link', 's' => 13]) {{ preg_replace('#^https?://#', '', $j->lokasi_atau_link) }}</a>@endif
          @if ($j->catatan)<div class="small" style="margin-top:4px">Yang akan dibahas: {{ $j->catatan }}</div>@endif
          @if ($j->lampiran->isNotEmpty())<div>@include('partials.lampiran', ['items' => $j->lampiran])</div>@endif
          @if ($j->bentrok_dengan->isNotEmpty())
            <div class="small c-red semibold" style="margin-top:6px">Bentrok dengan: {{ $j->bentrok_dengan->map(fn ($o) => $o->mahasiswa->nama . ' (' . $o->jamPendek() . ')')->implode(', ') }}</div>
          @endif
          @if ($j->antre_dengan->isNotEmpty())
            <div class="small c-blue semibold" style="margin-top:6px">
              Berurutan dengan: {{ $j->antre_dengan->map(fn ($o) => $o->mahasiswa->nama . ' (' . $o->jamPendek() . ')')->implode(', ') }} &middot;
              {{ $j->antre_dengan->concat([$j])->filter(fn ($x) => $x->bersedia_menunggu)->map(fn ($x) => $x->mahasiswa->nama)->unique()->implode(', ') }} bersedia menunggu giliran
            </div>
          @endif
          @if ($j->minta_ubah_at)
            <div class="small muted2" style="margin-top:4px">Permintaan ubah dikirim {{ $j->minta_ubah_at->translatedFormat('d M Y H:i') }} &mdash; menunggu mahasiswa mengubah jadwal.</div>
          @endif
        </div>
      </div>
      <div class="stack" style="align-items:flex-end">
        @if ($j->bentrok_dengan->isNotEmpty())<span class="badge b-red">Bentrok</span>@endif
        @if ($j->bentrok_dengan->isEmpty() && $j->antre_dengan->isNotEmpty())<span class="badge b-blue">Menunggu giliran</span>@endif
        @if ($j->minta_ubah_at)<span class="badge b-amber">Diminta ubah</span>@endif
        <button type="button" class="btn btn-sm {{ $j->bentrok_dengan->isNotEmpty() ? 'btn-dark' : '' }}"
          data-url="{{ route('dosen.jadwal.mintaUbah', $j) }}"
          data-info="{{ $j->mahasiswa->nama }} · {{ $j->tanggal->translatedFormat('l, d M Y') }} · {{ $j->jamPendek() }} WIB"
          data-alasan="{{ $j->bentrok_dengan->isNotEmpty() ? 'Jadwal ini bentrok dengan bimbingan mahasiswa lain di jam yang sama.' : '' }}"
          onclick="bukaMintaUbah(this)">{{ $j->minta_ubah_at ? 'Kirim ulang permintaan' : 'Minta ubah jadwal' }}</button>
      </div>
    </div>
  @empty
    <div class="card-b muted">Tidak ada jadwal mendatang.</div>
  @endforelse
</div>

{{-- Waktu tidak tersedia (agenda sekali) --}}
<div class="card mb24" style="overflow:hidden" id="tidak-tersedia">
  <div class="card-h">
    <div>
      <div class="card-t">Waktu tidak tersedia</div>
      <div class="small muted">Catat agenda lain (rapat, dinas luar, dll.). Mahasiswa tidak bisa mencatat jadwal bimbingan di waktu ini; keterangan hanya terlihat oleh Anda.</div>
    </div>
  </div>
  <form method="POST" action="{{ route('dosen.tidaktersedia.store') }}" class="card-b" style="border-bottom:1px solid #EEF1EE">
    @csrf
    <div class="grid g4" style="align-items:end">
      <div><label class="lbl" for="tt-tanggal">Tanggal *</label><input class="inp" type="date" id="tt-tanggal" name="tanggal" min="{{ today()->format('Y-m-d') }}" value="{{ old('tanggal') }}" required></div>
      <div><label class="lbl" for="tt-mulai">Jam mulai *</label><input class="inp" type="time" id="tt-mulai" name="jam_mulai" value="{{ old('jam_mulai') }}" required></div>
      <div><label class="lbl" for="tt-selesai">Jam selesai *</label><input class="inp" type="time" id="tt-selesai" name="jam_selesai" value="{{ old('jam_selesai') }}" required></div>
      <div><label class="lbl" for="tt-ket">Keterangan</label><input class="inp" id="tt-ket" name="keterangan" value="{{ old('keterangan') }}" maxlength="255" placeholder="Rapat fakultas"></div>
    </div>
    <div class="actions"><button class="btn btn-dark">Simpan waktu tidak tersedia</button></div>
    <div class="small muted2">Jadwal mahasiswa yang sudah tercatat di waktu ini akan otomatis dikirimi permintaan ubah jadwal.</div>
  </form>
  @forelse ($tidakTersedia as $b)
    <div class="list-item">
      <div>
        <div class="semibold">{{ $b->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $b->label() }} WIB</div>
        <div class="small muted">{{ $b->keterangan ?: 'Tanpa keterangan' }}</div>
      </div>
      <form method="POST" action="{{ route('dosen.tidaktersedia.destroy', $b) }}" onsubmit="return confirm('Hapus waktu tidak tersedia ini?')">
        @csrf @method('DELETE')
        <button class="btn btn-sm btn-danger">Hapus</button>
      </form>
    </div>
  @empty
    <div class="card-b muted small">Belum ada waktu tidak tersedia yang dicatat.</div>
  @endforelse
</div>

{{-- Terlewat: hanya informasi. Konfirmasi dilakukan mahasiswa. --}}
@if ($terlewat->isNotEmpty())
<div class="card mb24 top-amber" style="overflow:hidden">
  <div class="card-h">
    <div>
      <div class="card-t">Menunggu konfirmasi mahasiswa</div>
      <div class="small muted">Waktu jadwal sudah lewat. Mahasiswa akan mengonfirmasi: terlaksana (isi Check-In), tidak terlaksana, atau dijadwalkan ulang.</div>
    </div>
    <span class="badge b-amber">{{ $terlewat->count() }}</span>
  </div>
  @foreach ($terlewat as $j)
    <div class="list-item">
      <div class="row" style="gap:16px">
        <div class="date-box past"><div class="d">{{ $j->tanggal->format('d') }}</div><div class="m">{{ $j->tanggal->translatedFormat('M') }}</div></div>
        <div>
          <div class="semibold"><a href="{{ route('dosen.mahasiswa.show', $j->mahasiswa_id) }}" style="color:inherit">{{ $j->mahasiswa->nama }}</a> &middot; {{ $j->tanggal->translatedFormat('l, d M Y') }} &middot; {{ $j->jamPendek() }} WIB</div>
          <div class="small muted">{{ $j->metodeLabel() }}@if ($j->tahap) &middot; {{ $j->tahap->nama }}@endif</div>
        </div>
      </div>
      <span class="badge b-gray">Belum dikonfirmasi</span>
    </div>
  @endforeach
</div>
@endif

<div class="card" style="overflow:hidden">
  <div class="card-h"><span class="card-t">Riwayat jadwal</span></div>
  <div class="tbl-wrap">
    <table class="tbl" style="min-width:640px">
      <thead><tr><th>Tanggal</th><th>Mahasiswa</th><th>Metode</th><th>Tahap</th><th>Status</th></tr></thead>
      <tbody>
      @forelse ($riwayat as $j)
        <tr>
          <td>{{ $j->tanggal->translatedFormat('d M Y') }}, {{ $j->jamPendek() }}</td>
          <td>{{ $j->mahasiswa->nama }}</td>
          <td>{{ $j->metodeLabel() }}</td>
          <td>{{ $j->tahap?->nama ?? '—' }}</td>
          <td><span class="badge {{ Status::badge($j->status) }}">{{ $j->status === 'selesai' ? 'Terlaksana' : 'Tidak terlaksana / batal' }}</span></td>
        </tr>
      @empty
        <tr><td colspan="5" class="muted">Belum ada riwayat.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>

<dialog id="dlg-ubah" aria-labelledby="dlg-ubah-t">
  <form method="POST" id="form-ubah" class="dlg-b">
    @csrf
    <h2 id="dlg-ubah-t" style="font-size:18px;margin:0 0 6px">Minta ubah jadwal?</h2>
    <p class="muted" id="dlg-ubah-info" style="font-size:14px;margin:0 0 14px"></p>
    <label class="lbl" for="alasan">Alasan (dikirim ke mahasiswa lewat email)</label>
    <textarea class="inp" id="alasan" name="alasan" maxlength="500" placeholder="Contoh: saya ada rapat di jam tersebut"></textarea>
    <p class="small muted2" style="margin:8px 0 0">Jadwal tidak berubah sampai mahasiswa mengubahnya setelah menyepakati waktu baru dengan Anda.</p>
    <div class="actions">
      <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
      <button class="btn btn-dark">Kirim permintaan</button>
    </div>
  </form>
</dialog>
@endsection

@push('scripts')
<script>
function bukaMintaUbah(btn) {
  document.getElementById('form-ubah').action = btn.dataset.url;
  document.getElementById('dlg-ubah-info').textContent = btn.dataset.info;
  document.getElementById('alasan').value = btn.dataset.alasan || '';
  document.getElementById('dlg-ubah').showModal();
}
</script>
@endpush
