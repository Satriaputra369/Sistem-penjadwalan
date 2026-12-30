<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4F46E5">
    <title>@yield('title', 'Admin') - Sistem Penjadwalan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/brand/app-icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/app-icon-192.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=20261230-11">
    @stack('head')
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}?v=20261230-1">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}?v=20261230-1">
</head>
<body class="admin-portal">
<a class="skip-link" href="#main-content">Lewati ke konten utama</a>
<div class="app">
    <nav class="sb" aria-label="Menu admin">
        <div class="sidebar-brand" role="img" aria-label="Sistem Penjadwalan — Pelatihan &amp; Sertifikasi"><img class="sidebar-brand__mark" src="{{ asset('images/brand/logo-mark.svg') }}" alt=""><span class="sidebar-brand__copy"><strong>Sistem Penjadwalan</strong><small>Pelatihan &amp; Sertifikasi</small></span></div>
        <div class="sidebar-middle" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" title="Dashboard" aria-label="Dashboard" class="sidebar-link {{ request()->routeIs('dashboard') ? 'on' : '' }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><x-heroicon-o-squares-2x2 class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Dashboard</span></a>
            <a href="{{ route('mitra.index') }}" title="Mitra Kerja" aria-label="Mitra Kerja" class="sidebar-link {{ request()->routeIs('mitra.*') ? 'on' : '' }}" @if(request()->routeIs('mitra.*')) aria-current="page" @endif><x-heroicon-o-building-office-2 class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Mitra Kerja</span></a>
            <a href="{{ route('petugas.index') }}" title="Petugas" aria-label="Petugas" class="sidebar-link {{ request()->routeIs('petugas.index') ? 'on' : '' }}" @if(request()->routeIs('petugas.index')) aria-current="page" @endif><x-heroicon-o-user-group class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Petugas</span></a>
            <a href="{{ route('program.index') }}" title="Program &amp; Jadwal" aria-label="Program &amp; Jadwal" class="sidebar-link {{ request()->routeIs('program.*') ? 'on' : '' }}" @if(request()->routeIs('program.*')) aria-current="page" @endif><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Program &amp; Jadwal</span></a>
            <a href="{{ route('pembayaran.index') }}" title="Pembayaran" aria-label="Pembayaran" class="sidebar-link {{ request()->routeIs('pembayaran.*') ? 'on' : '' }}" @if(request()->routeIs('pembayaran.*')) aria-current="page" @endif><x-heroicon-o-credit-card class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Pembayaran</span></a>
            <a href="{{ route('admin.whatsapp.index') }}" title="Notifikasi WhatsApp" aria-label="Notifikasi WhatsApp" class="sidebar-link {{ request()->routeIs('admin.whatsapp.*') ? 'on' : '' }}" @if(request()->routeIs('admin.whatsapp.*')) aria-current="page" @endif><x-heroicon-o-bell class="hero-icon" aria-hidden="true" /><span class="sidebar-label">Notifikasi WA</span></a>
        </div>
        <div class="sidebar-footer">
            <a class="sidebar-profile {{ request()->routeIs('admin.profile.*') ? 'on' : '' }}" href="{{ route('admin.profile.edit') }}" title="Edit profil" @if(request()->routeIs('admin.profile.*')) aria-current="page" @endif>
                <span class="sidebar-profile__avatar" aria-hidden="true">@if (auth()->user()->foto_profil)<img src="{{ asset('storage/'.auth()->user()->foto_profil) }}" alt="">@else{{ collect(explode(' ', auth()->user()->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}@endif</span>
                <span class="sidebar-profile__copy"><strong>{{ auth()->user()->name }}</strong><small>Profil</small></span>
            </a>
            <details class="sidebar-more-menu">
                <summary aria-label="Buka menu lainnya"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" /></svg><span class="sidebar-label">Lainnya</span></summary>
                <div class="sidebar-more-popover"><form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit"><x-heroicon-o-arrow-right-start-on-rectangle class="hero-icon" aria-hidden="true" />Keluar</button></form></div>
            </details>
        </div>
    </nav>
    <main class="mn" id="main-content" tabindex="-1">
        <div class="admin-topbar"><div class="workspace-label"><span>Ruang kerja admin</span><span aria-hidden="true">/</span><strong>@yield('title', 'Dashboard')</strong></div></div>
        @if (session('info'))
            <div class="info {{ request()->routeIs('pembayaran.index') ? 'payment-toast payment-toast--success' : '' }}" role="status" @if(request()->routeIs('pembayaran.index')) data-payment-toast data-toast-dismiss-after="4000" @endif>
                @if(request()->routeIs('pembayaran.index') && in_array(session('info'), ['Bukti transfer berhasil diunggah.', 'Bukti transfer honor berhasil diunggah.'], true))
                    Bukti tersimpan
                @else
                    {{ session('info') }}
                @endif
                @if(request()->routeIs('pembayaran.index'))
                    <button class="payment-toast__close" type="button" data-toast-close aria-label="Tutup notifikasi" title="Tutup notifikasi"><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /></button>
                @endif
            </div>
        @endif
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/sidebar.js') }}?v=20261216-1" defer></script>
@vite('resources/js/app.js')
</body>
</html>
