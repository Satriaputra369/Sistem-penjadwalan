@extends('layouts.invoice')

@php
    $isPaid = $termin->status === 'lunas';
    $invoiceDate = $termin->created_at?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y');
    $printedAt = now()->locale('id')->translatedFormat('d F Y, H:i');
    $programType = match ($program->jenis) {
        'pelatihan' => 'Pelatihan',
        'ujk' => 'Sertifikasi',
        default => ucfirst($program->jenis),
    };
@endphp

@section('title', 'Invoice '.$invoiceNumber)

@section('content')
<main class="invoice-sheet">
    <article class="invoice-document">
        <div class="invoice-watermark invoice-watermark--{{ $isPaid ? 'paid' : 'unpaid' }}" aria-hidden="true">{{ $isPaid ? 'LUNAS' : 'BELUM LUNAS' }}</div>
        <header class="invoice-header">
            <img class="invoice-logo" src="{{ asset('images/brand/logo-lockup.svg') }}" alt="Sistem Penjadwalan — Pelatihan dan Sertifikasi">
            <div class="invoice-title">
                <h1>INVOICE</h1>
                <span class="invoice-status invoice-status--{{ $isPaid ? 'paid' : 'unpaid' }}">{{ $isPaid ? 'LUNAS' : 'BELUM LUNAS' }}</span>
            </div>
        </header>

        <section class="invoice-parties">
            <div class="invoice-billed-to">
                <span class="invoice-label">DITAGIHKAN KEPADA</span>
                <strong>{{ $mitra?->nama ?? 'Mitra program' }}</strong>
                @if($mitra?->pic)<span>{{ $mitra->pic }}</span>@endif
                @if($mitra?->alamat)<span>{{ $mitra->alamat }}</span>@endif
                @if($mitra?->whatsapp)<span>WhatsApp: {{ $mitra->whatsapp }}</span>@endif
            </div>
            <dl class="invoice-meta">
                <div><dt>NOMOR INVOICE</dt><dd>{{ $invoiceNumber }}</dd></div>
                <div><dt>TANGGAL TERBIT</dt><dd>{{ $invoiceDate }}</dd></div>
                <div><dt>JATUH TEMPO</dt><dd class="{{ !$isPaid ? 'invoice-date--due' : '' }}">{{ $termin->jatuh_tempo?->locale('id')->translatedFormat('d F Y') ?? 'Belum ditentukan' }}</dd></div>
                @if($isPaid)
                    <div><dt>TANGGAL LUNAS</dt><dd class="invoice-date--paid">{{ $termin->tanggal_dibayar?->locale('id')->translatedFormat('d F Y') ?? '—' }}</dd></div>
                @endif
            </dl>
        </section>

        <section class="invoice-program">
            <span class="invoice-label">PROGRAM</span>
            <strong>{{ $program->nama }}</strong>
            <span>{{ $programType }} · {{ $program->tanggal_mulai->locale('id')->translatedFormat('d F Y') }}–{{ $program->tanggal_selesai->locale('id')->translatedFormat('d F Y') }}</span>
        </section>

        <table class="invoice-table">
            <thead>
                <tr><th>No.</th><th>Termin</th><th>Jatuh tempo</th><th class="invoice-amount">Nominal</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td><strong>{{ $termin->nama }}</strong></td>
                    <td>{{ $termin->jatuh_tempo?->locale('id')->translatedFormat('d F Y') ?? '—' }}</td>
                    <td class="invoice-amount">Rp {{ number_format((float) $termin->nominal, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <section class="invoice-total">
            <span>{{ $isPaid ? 'TOTAL DITERIMA' : 'SISA TAGIHAN' }}</span>
            <strong>Rp {{ number_format((float) $termin->nominal, 0, ',', '.') }}</strong>
        </section>

        <aside class="invoice-note">
            <h2>Informasi pembayaran</h2>
            <p>Invoice ini diterbitkan untuk termin <strong>{{ $termin->nama }}</strong> pada program <strong>{{ $program->nama }}</strong>.</p>
            <p>Cantumkan nomor invoice <strong>{{ $invoiceNumber }}</strong> saat melakukan konfirmasi pembayaran.</p>
        </aside>

        <footer class="invoice-footer">
            <strong>Terima kasih atas kerja sama Anda.</strong>
            <span>Dokumen ini dicetak dari Sistem Penjadwalan pada {{ $printedAt }}.</span>
        </footer>
    </article>
</main>
@endsection
