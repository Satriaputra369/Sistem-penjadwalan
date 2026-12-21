<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4F46E5">
    <title>@yield('title', 'Jadwal Saya') - Sistem Penjadwalan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/brand/app-icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/app-icon-192.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=20261220-14">
    <link rel="stylesheet" href="{{ asset('css/petugas.css') }}?v=20261221-1">
    @stack('head')
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}?v=20261214-2">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261220-4">
</head>
<body class="staff-portal">
<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
<div class="app">
    <nav class="sb" aria-label="Menu petugas">
        <div class="sidebar-brand" role="img" aria-label="Sistem Penjadwalan — Pelatihan &amp; Sertifikasi"><img class="sidebar-brand__mark" src="{{ asset('images/brand/logo-mark.svg') }}" alt=""><img class="sidebar-brand__wordmark" src="{{ asset('images/brand/logo-wordmark.svg') }}" alt=""></div>
        <button class="sidebar-toggle" type="button" aria-label="Buka menu" aria-expanded="false"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg></button>
        <a href="{{ route('petugas.jadwal') }}" title="Jadwal Saya" class="on" aria-current="page"><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Jadwal Saya</span></a>
        <div class="staff-sidebar-note">Jadwal dan honor mengikuti penugasan dari admin. Hubungi admin jika ada perubahan.</div>
    </nav>
    <main class="mn" id="main-content" tabindex="-1">
        <div class="admin-topbar staff-topbar">
            <div class="workspace-label"><span>Portal petugas</span><span aria-hidden="true">/</span><strong>{{ collect($petugas->peranList())->map(fn ($peran) => ucfirst($peran))->join(' & ') }}</strong></div>
            <details class="admin-account-menu">
                <summary aria-label="Menu akun {{ $petugas->nama }}">@if ($petugas->foto_profil)<img src="{{ asset('storage/'.$petugas->foto_profil) }}" alt="">@else{{ collect(explode(' ', $petugas->nama))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}@endif</summary>
                <div class="admin-account-popover"><b>{{ $petugas->nama }}</b><span class="mu">{{ auth()->user()->email }}</span><a href="{{ route('petugas.profile.edit') }}">Profil &amp; keamanan</a><form method="POST" action="{{ route('petugas.logout') }}">@csrf<button type="submit">Keluar</button></form></div>
            </details>
        </div>
        @if (session('info'))<div class="info" role="status">{{ session('info') }}</div>@endif
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/petugas-portal.js') }}?v=20261212-2" defer></script>
<script src="{{ asset('js/sidebar.js') }}?v=20261216-1" defer></script>
</body>
</html>
