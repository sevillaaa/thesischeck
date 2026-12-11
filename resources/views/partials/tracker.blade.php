{{-- $mhs: App\Models\Mahasiswa, $tahapan: koleksi Tahapan --}}
@php $cur = $mhs->tahap->urutan; $n = $tahapan->count(); @endphp
<div class="tracker" role="list" aria-label="Progress skripsi">
  @foreach ($tahapan as $i => $t)
    @php
      $done = $t->urutan < $cur;
      $isCur = (int) $t->urutan === (int) $cur;
    @endphp
    <div class="step" role="listitem">
      <div class="line">
        <div class="seg-l {{ $i === 0 ? 'none' : ($t->urutan <= $cur ? 'done' : '') }}"></div>
        <div class="dot {{ $done ? 'done' : ($isCur ? 'cur' : '') }}">
          @if ($done) @include('partials.icon', ['n' => 'check', 's' => 15]) @else {{ $t->urutan }} @endif
        </div>
        <div class="seg-l {{ $i === $n - 1 ? 'none' : ($t->urutan < $cur ? 'done' : '') }}"></div>
      </div>
      <div class="nm {{ $done ? 'done' : ($isCur ? 'cur' : '') }}">{{ $t->nama }}</div>
      @if ($done)
        <div class="xs c-green">{{ (int) $t->urutan === 1 ? 'Disetujui' : 'Selesai' }}</div>
      @elseif ($isCur)
        <div class="xs c-amber">Berjalan</div>
      @endif
    </div>
  @endforeach
</div>
