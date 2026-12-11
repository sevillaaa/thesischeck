@if (session('ok'))
  <div class="alert alert-ok" role="status">@include('partials.icon', ['n' => 'check', 's' => 16]) <span>{{ session('ok') }}</span></div>
@endif
@if (session('err'))
  <div class="alert alert-err" role="alert"><span>{{ session('err') }}</span></div>
@endif
@if ($errors->any())
  <div class="alert alert-err" role="alert">
    <div>
      <b>Periksa kembali isian Anda:</b>
      <ul style="margin:6px 0 0;padding-left:18px">
        @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
      </ul>
    </div>
  </div>
@endif
