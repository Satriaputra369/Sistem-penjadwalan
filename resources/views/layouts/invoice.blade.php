<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Invoice') - Sistem Penjadwalan</title>
    <link rel="stylesheet" href="{{ asset('css/invoice.css') }}?v=20261230-1">
</head>
<body>
    <div class="invoice-toolbar">
        <a href="{{ route('pembayaran.index', ['program_id' => $program->id]) }}">Kembali ke pembayaran</a>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
    @yield('content')
</body>
</html>
