@extends('layouts.admin')
@section('title', 'Notifikasi WhatsApp')

@php
    $categoryLabels = [
        'pengingat_honor' => 'Pengingat honor',
        'mitra_tunggakan' => 'Pengingat tunggakan mitra',
        'jadwal_baru' => 'Jadwal baru',
        'jadwal_diubah' => 'Jadwal diubah',
        'jadwal_dibatalkan' => 'Jadwal dibatalkan',
        'tes_kirim' => 'Tes kirim',
    ];
    $statusLabels = [
        'queued' => ['Menunggu antrean', 'wt'],
        'sending' => ['Sedang dikirim', 'pl'],
        'sent' => ['Terkirim', 'ok'],
        'failed' => ['Gagal', 'er'],
        'skipped' => ['Dilewati', 'wt'],
    ];
@endphp

@section('content')
<div class="hd">
    <div>
        <h1>Notifikasi WhatsApp</h1>
        <p class="mu">Kirim tes dan lihat riwayat pesan otomatis ke petugas serta atasan.</p>
    </div>
</div>

@unless ($gatewayReady)
    <section class="card" role="status">
        <strong>Gateway belum siap.</strong>
        <p>Isi <code>FONNTE_TOKEN</code> di file <code>.env</code>, lalu jalankan <code>php artisan config:clear</code>.</p>
    </section>
@endunless
@unless ($reminderReady)
    <section class="card" role="status">
        <strong>Nomor atasan belum diatur.</strong>
        <p>Isi <code>WHATSAPP_REMINDER_TO</code> di file <code>.env</code> dengan nomor WhatsApp atasan.</p>
    </section>
@endunless

<section class="card whatsapp-test-panel" aria-labelledby="whatsapp-test-title">
    <div>
        <h2 id="whatsapp-test-title">Tes kirim</h2>
        <p class="mu">Pesan tes dikirim ke nomor kontak petugas yang dipilih melalui antrean WhatsApp.</p>
    </div>
    <form method="POST" action="{{ route('admin.whatsapp.test') }}" class="whatsapp-test-form">
        @csrf
        <div class="f">
            <label for="whatsapp-test-petugas">Petugas penerima</label>
            <select id="whatsapp-test-petugas" name="petugas_id" required>
                <option value="">Pilih petugas dengan nomor WhatsApp</option>
                @foreach ($testPetugas as $petugas)
                    <option value="{{ $petugas->id }}" @selected((string) old('petugas_id') === (string) $petugas->id)>
                        {{ $petugas->nama }} — {{ $petugas->kontak }}
                    </option>
                @endforeach
            </select>
            @error('petugas_id')<small class="field-error">{{ $message }}</small>@enderror
            @if ($testPetugas->isEmpty())
                <small class="field-error">Belum ada petugas dengan nomor WhatsApp valid. Isi nomor kontak petugas terlebih dahulu.</small>
            @endif
        </div>
        <button class="btn" type="submit" @disabled($testPetugas->isEmpty() || ! $gatewayReady)>Tes Kirim</button>
    </form>
</section>

<section class="card whatsapp-log-panel" aria-labelledby="whatsapp-log-title">
    <div class="hd whatsapp-log-heading">
        <div>
            <h2 id="whatsapp-log-title">Riwayat pengiriman</h2>
            <p class="mu">{{ $messages->total() }} pesan tercatat</p>
        </div>
    </div>
    <div class="table-wrap">
        <table class="whatsapp-log-table">
            <thead>
                <tr><th class="row-number-column">No.</th><th>Waktu</th><th>Jenis</th><th>Penerima</th><th>Pengirim</th><th>Isi pesan</th><th>Percobaan</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($messages as $message)
                    @php [$statusLabel, $statusClass] = $statusLabels[$message->status] ?? ['Status tidak dikenal', 'wt']; @endphp
                    <tr><td class="row-number-column">{{ $messages->firstItem() + $loop->index }}</td>
                        <td>{{ $message->created_at?->locale('id')->translatedFormat('j M Y, H.i') ?? '—' }}@if ($message->sent_at)<small>Terkirim {{ $message->sent_at->locale('id')->translatedFormat('j M Y, H.i') }}</small>@endif</td>
                        <td>{{ $categoryLabels[$message->category] ?? str_replace('_', ' ', ucfirst($message->category)) }}</td>
                        <td>{{ $message->recipient_name ?: 'Penerima' }}<small>{{ $message->recipient_number }}</small>@if ($message->recipientMitra)<small>Mitra: {{ $message->recipientMitra->nama }}</small>@endif</td>
                        <td>{{ $message->requestedBy?->name ?? 'Sistem' }}</td>
                        <td class="whatsapp-log-message">{{ $message->message }}@if ($message->error_message)<small class="whatsapp-log-error">{{ $message->error_message }}</small>@endif</td>
                        <td>{{ $message->attempts }}/3</td>
                        <td><span class="tg {{ $statusClass }}">{{ $statusLabel }}</span></td>
                        <td>
                            @if ($message->status === 'failed')
                                <form method="POST" action="{{ route('admin.whatsapp.retry', $message) }}">
                                    @csrf
                                    <button class="nv" type="submit">Kirim Ulang</button>
                                </form>
                            @else
                                <span class="mu">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="mu">Belum ada pesan WhatsApp yang dikirim.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($messages->hasPages())
        <nav class="whatsapp-log-pagination" aria-label="Navigasi riwayat pengiriman">
            @if ($messages->onFirstPage())<span aria-disabled="true">Sebelumnya</span>@else<a href="{{ $messages->previousPageUrl() }}">Sebelumnya</a>@endif
            <span>Halaman {{ $messages->currentPage() }} dari {{ $messages->lastPage() }}</span>
            @if ($messages->hasMorePages())<a href="{{ $messages->nextPageUrl() }}">Berikutnya</a>@else<span aria-disabled="true">Berikutnya</span>@endif
        </nav>
    @endif
</section>
@endsection
