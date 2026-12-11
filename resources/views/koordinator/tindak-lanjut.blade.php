@extends('layouts.app')
@section('title', 'Tindak Lanjut — ' . $mhs->user->nama)
@section('main-class', 'narrow')
@php use App\Support\Status; use App\Models\TindakLanjut; $jenisLama = old('jenis', $ulang ? 'panggil_mahasiswa' : 'kirim_peringatan');
  $catatanAwal = $ulang
    ? 'Panggilan ulang. Anda tidak hadir pada panggilan ' . $ulang->tanggal_panggilan->translatedFormat('d M Y H:i') . ' WIB. Mohon hadir untuk menjelaskan kondisi bimbingan skripsi Anda.'
    : 'Anda tercatat ' . $hari . ' hari tanpa Check-In bimbingan. Mohon segera menghubungi pembimbing dan melanjutkan proses skripsi untuk menghindari keterlambatan kelulusan.'; @endphp

@section('content')
<a href="{{ route('koordinator.dashboard') }}" class="semibold row" style="gap:6px;margin-bottom:14px;font-size:13px">@include('partials.icon', ['n' => 'back', 's' => 14]) Kembali ke dashboard</a>
<h1>Catat Tindak Lanjut</h1>
<p class="sub">Pilih jenis tindakan — kolom di bawah menyesuaikan otomatis.</p>

<div class="card pad mb20 between">
  <div>
    <a href="{{ route('koordinator.mahasiswa.show', $mhs->user_id) }}" class="display bold" style="font-size:18px;color:inherit">{{ $mhs->user->nama }}</a>
    <div class="small muted">NIM {{ $mhs->user->nim }} &middot; Pembimbing 1: {{ $mhs->dosen('P1')?->nama ?? '—' }} &middot; {{ $mhs->tahap->nama }}</div>
  </div>
  <div style="text-align:right">
    <span class="badge {{ Status::badge($status) }}">{{ Status::label($status) }}</span>
    <div class="small muted" style="margin-top:4px">{{ $mhs->latestCheckIn ? $hari . ' hari tanpa Check-In' : 'Belum pernah Check-In' }}</div>
  </div>
</div>

@if ($ulang)
  <div class="alert alert-warn"><span><b>Panggilan ulang.</b> {{ $mhs->user->nama }} tidak hadir pada panggilan {{ $ulang->tanggal_panggilan->translatedFormat('l, d M Y H:i') }} WIB. Tentukan jadwal panggilan berikutnya. Setelah disimpan, panggilan sebelumnya ditutup dengan keterangan “dilanjutkan dengan panggilan ulang”.</span></div>
@endif

<form method="POST" action="{{ route('koordinator.tindaklanjut.store', $mhs->user_id) }}" class="card pad mb24" id="form-tl">
  @csrf
  @if ($ulang)<input type="hidden" name="ulang_dari" value="{{ $ulang->id }}">@endif
  <div class="field">
    <span class="lbl">Jenis tindakan</span>
    <div class="seg">
      @foreach (TindakLanjut::JENIS as $k => $v)
        <label><input type="radio" name="jenis" value="{{ $k }}" @checked($jenisLama === $k)> {{ $v }}</label>
      @endforeach
    </div>
  </div>

  @foreach ($penerima as $k => $p)
    <div class="alert alert-info jenis-box" data-jenis="{{ $k }}" style="display:none">
      @include('partials.icon', ['n' => 'mail', 's' => 16])
      <span>Email kampus dikirim ke <b>{{ implode(', ', $p['ke']) }}</b>@if ($p['cc']), tembusan {{ implode(', ', $p['cc']) }}@endif. Alamat diambil otomatis dari data akun.</span>
    </div>
  @endforeach


  <div class="field">
    <label class="lbl" for="catatan" id="lbl-catatan">Pesan peringatan</label>
    <textarea class="inp" id="catatan" name="catatan" required>{{ old('catatan', $catatanAwal) }}</textarea>
  </div>

  <div class="grid g2 jenis-box" data-jenis="panggil_mahasiswa" style="display:none">
    <div class="field"><label class="lbl" for="tanggal_panggilan">Tanggal &amp; jam panggilan *</label><input class="inp" type="datetime-local" id="tanggal_panggilan" name="tanggal_panggilan" value="{{ old('tanggal_panggilan') }}"></div>
    <div class="field"><label class="lbl" for="tempat">Tempat *</label><input class="inp" id="tempat" name="tempat" value="{{ old('tempat', $ulang?->tempat ?? 'Ruang Koordinator Skripsi') }}"></div>
  </div>

  <div class="field" style="max-width:280px">
    <label class="lbl" for="tenggat">Batas waktu Check-In untuk mahasiswa (opsional)</label>
    <input class="inp" type="date" id="tenggat" name="tenggat" min="{{ today()->format('Y-m-d') }}" value="{{ old('tenggat') }}">
  </div>
  <p class="hint" style="margin:-10px 0 18px">Jika mahasiswa Check-In paling lambat tanggal ini, tindak lanjut <b>selesai otomatis</b>. Jika lewat tanpa Check-In, ditandai <b>Tenggat lewat</b> di dashboard. Tanpa tanggal, tindak lanjut diselesaikan manual.</p>

  <input type="hidden" name="kirim_email" value="0">
  <label class="check field"><input type="checkbox" name="kirim_email" value="1" @checked(old('kirim_email', true))> Kirim notifikasi email ke pihak terkait (email kampus, otomatis dari data akun)</label>

  <div class="actions">
    <a href="{{ route('koordinator.dashboard') }}" class="btn">Batal</a>
    <button class="btn btn-dark">Simpan &amp; kirim</button>
  </div>
</form>

<div class="card" style="overflow:hidden">
  <div class="card-h"><div><div class="card-t">Riwayat tindak lanjut {{ $mhs->user->nama }}</div><div class="small muted">Tindakan yang masih <b>aktif</b> membuat status mahasiswa menjadi “Dalam intervensi”. Tindakan bertenggat selesai otomatis bila mahasiswa Check-In sebelum tenggat.</div></div></div>
  @forelse ($riwayat as $t)
    <div class="list-item" style="align-items:flex-start">
      <div style="flex:1 1 320px">
        <div class="row" style="gap:8px"><span class="semibold">{{ $t->created_at->translatedFormat('d M Y') }}</span><span class="badge b-gray">{{ $t->jenisLabel() }}</span>
          <span class="badge {{ $t->status === 'aktif' ? 'b-blue' : 'b-green' }}">{{ $t->status === 'aktif' ? 'Aktif' : 'Selesai' }}</span>
          @if ($t->isPanggilan() && isset($nomorPanggilan[$t->id]))<span class="badge b-gray">Panggilan ke-{{ $nomorPanggilan[$t->id] + 1 }}</span>@endif
          @if ($t->kehadiran)<span class="badge {{ $t->kehadiran === 'hadir' ? 'b-green' : 'b-red' }}">{{ $t->kehadiranLabel() }}</span>@endif
          @if ($t->perluKonfirmasiKehadiran())<span class="badge b-amber">Perlu konfirmasi kehadiran</span>@endif
          @if ($t->tenggatLewat($mhs->latestCheckIn))<span class="badge b-red">Tenggat lewat</span>@endif</div>
        <div class="small pre" style="margin-top:4px;color:#4B5563">{{ $t->catatan }}</div>
        <div class="xs muted2" style="margin-top:4px">
          @if ($t->tanggal_panggilan) Panggilan: {{ $t->tanggal_panggilan->translatedFormat('d M Y H:i') }} di {{ $t->tempat }} &middot; @endif
          @if ($t->tenggat) Tenggat {{ $t->tenggat->translatedFormat('d M Y') }} &middot; @endif
          {{ $t->penerima_email ? 'Email ke ' . $t->penerima_email : 'Tanpa email' }} &middot; oleh {{ $t->koordinator->nama }}
        </div>
        @if ($t->catatan_hasil)
          <div class="quote small pre" style="margin-top:6px;padding:8px 12px"><b>{{ $t->kehadiran === 'hadir' ? 'Hasil pertemuan' : 'Catatan' }}:</b> {{ $t->catatan_hasil }}</div>
        @endif
        @if ($t->status === 'selesai' && $t->selesai_keterangan)
          <div class="xs c-green" style="margin-top:4px">{{ $t->selesai_keterangan }}@if ($t->selesai_at) ({{ $t->selesai_at->translatedFormat('d M Y H:i') }})@endif</div>
        @endif
      </div>
      <div class="stack" style="align-items:flex-end">
        @if ($t->perluKonfirmasiKehadiran())
          <button type="button" class="btn btn-sm btn-primary" onclick="bukaKehadiran('dlg-hadir', '{{ route('koordinator.tindaklanjut.hadir', $t) }}')">@include('partials.icon', ['n' => 'check', 's' => 13]) Hadir</button>
          <button type="button" class="btn btn-sm btn-danger" onclick="bukaKehadiran('dlg-tidak-hadir', '{{ route('koordinator.tindaklanjut.tidakHadir', $t) }}')">Tidak hadir</button>
        @elseif ($t->status === 'aktif' && $t->kehadiran === 'tidak_hadir')
          <a class="btn btn-sm btn-dark" href="{{ route('koordinator.tindaklanjut.create', ['mahasiswa' => $mhs->user_id, 'ulang' => $t->id]) }}">Atur panggilan ulang</a>
        @endif
        @if ($t->status === 'aktif')
          <form method="POST" action="{{ route('koordinator.tindaklanjut.selesai', $t) }}" onsubmit="return confirm('Tandai tindak lanjut ini selesai? Status mahasiswa akan kembali dihitung dari hari sejak Check-In.')">
            @csrf @method('PATCH')
            <button class="btn btn-sm">Tandai selesai</button>
          </form>
        @endif
      </div>
    </div>
  @empty
    <div class="card-b muted">Belum ada tindak lanjut untuk mahasiswa ini.</div>
  @endforelse
</div>

<dialog id="dlg-hadir" aria-labelledby="dlg-hadir-t">
  <form method="POST" class="dlg-b">
    @csrf @method('PATCH')
    <h2 id="dlg-hadir-t" style="font-size:18px;margin:0 0 6px">Mahasiswa hadir</h2>
    <p class="muted small" style="margin:0 0 12px">Catat alasan mahasiswa dan kesepakatan yang dibuat. Tindak lanjut akan ditandai selesai.</p>
    <label class="lbl" for="hasil-hadir">Catatan hasil pertemuan *</label>
    <textarea class="inp" id="hasil-hadir" name="catatan_hasil" required maxlength="3000" placeholder="Contoh: Alasan sakit 3 minggu. Berkomitmen Check-In setiap minggu dengan P1."></textarea>
    <input type="hidden" name="kirim_email" value="0">
    <label class="check" style="margin-top:10px"><input type="checkbox" name="kirim_email" value="1" checked> Kirim catatan hasil ke mahasiswa &amp; tembusan Pembimbing 1</label>
    <div class="actions">
      <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
      <button class="btn btn-primary">Simpan</button>
    </div>
  </form>
</dialog>

<dialog id="dlg-tidak-hadir" aria-labelledby="dlg-th-t">
  <form method="POST" class="dlg-b">
    @csrf @method('PATCH')
    <h2 id="dlg-th-t" style="font-size:18px;margin:0 0 6px">Mahasiswa tidak hadir?</h2>
    <p class="muted small" style="margin:0 0 12px">Ketidakhadiran dicatat dan email pemberitahuan otomatis dikirim ke mahasiswa dengan tembusan ke Pembimbing 1. Setelah itu Anda diarahkan untuk mengatur panggilan ulang.</p>
    <label class="lbl" for="hasil-th">Catatan (opsional)</label>
    <textarea class="inp" id="hasil-th" name="catatan_hasil" maxlength="1000" placeholder="Contoh: tidak ada kabar, tidak bisa dihubungi via WhatsApp."></textarea>
    <div class="actions">
      <button type="button" class="btn" onclick="this.closest('dialog').close()">Batal</button>
      <button class="btn btn-danger">Catat tidak hadir</button>
    </div>
  </form>
</dialog>
@endsection

@push('scripts')
<script>
function bukaKehadiran(id, url) {
  var d = document.getElementById(id);
  d.querySelector('form').action = url;
  d.showModal();
}
(function () {
  var label = { kirim_peringatan: 'Pesan peringatan', panggil_mahasiswa: 'Catatan panggilan' };
  function sync() {
    var j = document.querySelector('input[name=jenis]:checked').value;
    document.querySelectorAll('.jenis-box').forEach(function (el) { el.style.display = el.dataset.jenis === j ? '' : 'none'; });
    document.getElementById('lbl-catatan').textContent = label[j] + ' *';
    document.getElementById('tanggal_panggilan').required = j === 'panggil_mahasiswa';
    document.getElementById('tempat').required = j === 'panggil_mahasiswa';
  }
  document.querySelectorAll('input[name=jenis]').forEach(function (r) { r.addEventListener('change', sync); });
  sync();
})();
</script>
@endpush
