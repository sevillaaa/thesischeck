<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'ThesisCheck') — ThesisCheck</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/thesischeck.css') }}?v=1">
</head>
<body>
@php
    $u = auth()->user();
    $menu = match ($u->role) {
        'mahasiswa' => [
            ['Dashboard', 'mahasiswa.dashboard', 'mahasiswa.dashboard|mahasiswa.checkin.*'],
            ['Riwayat Bimbingan', 'mahasiswa.riwayat', 'mahasiswa.riwayat'],
            ['Jadwal', 'mahasiswa.jadwal.index', 'mahasiswa.jadwal.*'],
            ['Profil', 'profil', 'profil'],
        ],
        'dosen' => [
            ['Dashboard', 'dosen.dashboard', 'dosen.dashboard|dosen.checkin.*'],
            ['Mahasiswa Bimbingan', 'dosen.mahasiswa.index', 'dosen.mahasiswa.*'],
            ['Jadwal', 'dosen.jadwal.index', 'dosen.jadwal.*'],
            ['Profil', 'profil', 'profil'],
        ],
        default => [
            ['Dashboard', 'koordinator.dashboard', 'koordinator.dashboard'],
            ['Mahasiswa', 'koordinator.mahasiswa.index', 'koordinator.mahasiswa.*|koordinator.tindaklanjut.*|koordinator.impor.*'],
            ['Dosen Pembimbing', 'koordinator.dosen.index', 'koordinator.dosen.*'],
            ['Laporan', 'koordinator.laporan.index', 'koordinator.laporan.*'],
        ],
    };
@endphp
<div style="min-height:100vh;display:flex;flex-direction:column">
  <header class="topbar">
    <a class="brand" href="{{ route('home') }}">
      <span class="logo">TC</span>
      <span class="brand-name">ThesisCheck</span>
      <span class="pill-usu">USU</span>
    </a>
    <nav class="nav" aria-label="Menu utama">
      @foreach ($menu as [$label, $route, $pattern])
        <a class="tab {{ request()->routeIs(...explode('|', $pattern)) ? 'on' : '' }}" href="{{ route($route) }}">{{ $label }}</a>
      @endforeach
    </nav>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit" class="logout">@include('partials.icon', ['n' => 'logout', 's' => 14]) Keluar</button>
    </form>
  </header>

  <main class="wrap @yield('main-class')" style="flex:1">
    @include('partials.flash')
    @yield('content')
  </main>
</div>
@stack('scripts')
</body>
</html>
