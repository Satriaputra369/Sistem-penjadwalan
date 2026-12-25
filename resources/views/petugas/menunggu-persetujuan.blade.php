<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4F46E5">
    <title>Menunggu persetujuan admin - Sistem Penjadwalan</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}?v=20261214-2">
</head>
<body class="staff-login-page">
<main class="staff-login-card">
    <img class="staff-login-logo" src="{{ asset('images/brand/logo-lockup.svg') }}" alt="Sistem Penjadwalan — Pelatihan &amp; Sertifikasi">
    <h1>Menunggu persetujuan admin</h1>
    <p class="mu">Akun Anda sudah masuk, tetapi belum terhubung ke data petugas. Hubungi admin agar akses jadwal dapat diaktifkan.</p>
    <form method="POST" action="{{ route('petugas.logout') }}">
        @csrf
        <button class="btn" type="submit">Keluar</button>
    </form>
</main>
</body>
</html>
