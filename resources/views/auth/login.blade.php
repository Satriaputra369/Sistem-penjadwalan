<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#4F46E5">
    <title>Masuk - Sistem Penjadwalan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/brand/app-icon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/app-icon-192.png') }}">
    <link rel="manifest" href="{{ asset('site.webmanifest') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}?v=20261214-2">
</head>
<body class="staff-login-page">
<main class="staff-login-card">
    <img class="staff-login-logo" src="{{ asset('images/brand/logo-lockup.svg') }}" alt="Sistem Penjadwalan — Pelatihan &amp; Sertifikasi">
    <h1>Selamat datang</h1>
    <p class="mu">Masuk dengan akun admin atau petugas. Sistem akan membuka halaman sesuai peran akun Anda.</p>
    @if (session('sso_error'))<p class="field-error" role="alert">{{ session('sso_error') }}</p>@endif
    <form method="POST" action="{{ route('login.store') }}">
        @csrf
        <div class="f">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        </div>
        <div class="f">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        @error('email')<p class="field-error" role="alert">{{ $message }}</p>@enderror
        <label class="staff-remember"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
        <button class="btn" type="submit">Masuk</button>
    </form>
</main>
</body>
</html>
