{{-- $items: koleksi Lampiran --}}
@foreach ($items as $l)
  <a href="{{ route('lampiran.unduh', $l) }}" class="semibold" style="font-size:13px;display:inline-flex;align-items:center;gap:4px;margin-right:10px">@include('partials.icon', ['n' => 'clip', 's' => 13]){{ $l->nama_file }}</a>
@endforeach
