@extends('layouts.petugas')
@section('title', $program->nama)

@php
    $tanggalMulai = $program->tanggal_mulai->copy()->locale('id');
    $tanggalSelesai = $program->tanggal_selesai->copy()->locale('id');
    $rentangTanggal = $tanggalMulai->isSameDay($tanggalSelesai)
        ? $tanggalMulai->translatedFormat('j M Y')
        : ($tanggalMulai->isSameMonth($tanggalSelesai)
            ? $tanggalMulai->format('j').'-'.$tanggalSelesai->translatedFormat('j M Y')
            : $tanggalMulai->translatedFormat('j M Y').' – '.$tanggalSelesai->translatedFormat('j M Y'));
    $hariMulai = $program->tanggal_mulai->copy()->startOfDay();
    $hariSelesai = $program->tanggal_selesai->copy()->endOfDay();
    $penandaRelatif = today()->lt($hariMulai)
        ? today()->diffInDays($hariMulai).' hari lagi'
        : (today()->betweenIncluded($hariMulai, $hariSelesai) ? 'Sedang berlangsung' : 'Sudah selesai');
    $kelasPenandaRelatif = $penandaRelatif === 'Sedang berlangsung' ? 's2' : ($penandaRelatif === 'Sudah selesai' ? 's4' : 's1');
    $jenisPetugas = $program->jenis === 'ujk' ? 'Asesor' : 'Instruktur';
    $jamProgram = $program->jam ? str_replace([':', '–'], ['.', '-'], $program->jam) : 'Belum ditentukan';
    $kembaliKeHalaman = $kembaliKeHalaman ?? route('petugas.jadwal', ['view' => 'kalender', 'skala' => 'bulan', 'bulan' => $bulan, 'tanggal' => $tanggal]);
    $koordinatPeta = $program->latitude !== null && $program->longitude !== null
        ? $program->latitude.','.$program->longitude
        : null;
    $tautanPeta = $program->google_place_id
        ? 'https://www.google.com/maps/search/?api=1&query=Google+Maps&query_place_id='.urlencode($program->google_place_id)
        : ($koordinatPeta
            ? 'https://www.google.com/maps/search/?api=1&query='.urlencode($koordinatPeta)
            : null);
@endphp

@section('content')
<div class="staff-program-page">
    <a class="staff-program-back" href="{{ $kembaliKeHalaman }}"><span aria-hidden="true">‹</span> {{ request()->query('from') === 'riwayat' ? 'Riwayat program' : 'Tugas saya' }}</a>
    <section class="program-detail-hero staff-program-hero" aria-label="Informasi program">
        <h1 class="program-detail__title-text">{{ $program->nama }}</h1>
        <p class="program-detail__partner">{{ $program->mitra?->nama ?? 'Mitra' }}</p>
        <div class="program-detail__badges staff-detail-badges">
            <span class="tg program-detail__kind {{ $program->jenis === 'ujk' ? 'uj' : 'pl' }}">{{ $program->jenis === 'ujk' ? 'UJK' : 'Pelatihan' }}</span>
            <span class="pill program-detail__status {{ $kelasPenandaRelatif }}">{{ $penandaRelatif }}</span>
            <details class="program-highlight-picker" data-program-color-picker>
                <summary aria-label="Ubah warna jadwal saya" title="Ubah warna jadwal saya"><span class="program-highlight-current staff-personal-color {{ $program->pivot->highlight_color === null ? ($program->jenis === 'ujk' ? 'uj' : 'pl') : 'program-color-'.$program->pivot->highlight_color }}" aria-hidden="true"></span><x-heroicon-o-chevron-down class="hero-icon" aria-hidden="true" /></summary>
                <form class="program-highlight-form" data-program-color-form data-personal-highlight data-program-id="{{ $program->id }}" data-program-name="{{ $program->nama }}" data-detail-url="{{ request()->fullUrl() }}" action="{{ route('petugas.jadwal.highlight-color', $program) }}" method="POST">
            @csrf
            <fieldset>
            <legend>Warna jadwal saya</legend>
            <p class="mu">Warna ini hanya untuk Anda. Warna admin dan rekan tidak berubah.</p>
            <div class="staff-personal-palette">
                @foreach (['Kuning muda', 'Kuning', 'Jingga muda', 'Jingga', 'Merah muda', 'Merah', 'Merah jambu muda', 'Merah jambu', 'Cokelat muda', 'Abu-abu muda', 'Abu-abu', 'Biru', 'Ungu', 'Lavender', 'Hijau toska', 'Abu-abu tua'] as $color => $colorName)
                    <button type="submit" name="highlight_color" value="{{ $color }}" class="program-color-{{ $color }}" aria-label="{{ $colorName }}" title="{{ $colorName }}" aria-pressed="{{ $program->pivot->highlight_color !== null && (int) $program->pivot->highlight_color === $color ? 'true' : 'false' }}">@if ($program->pivot->highlight_color !== null && (int) $program->pivot->highlight_color === $color)<x-heroicon-o-check class="hero-icon" aria-hidden="true" />@endif</button>
                @endforeach
            </div>
            <template data-personal-check-icon><x-heroicon-o-check class="hero-icon" aria-hidden="true" /></template>
            <button class="nv" type="submit" name="highlight_color" value="">Gunakan warna bawaan</button>
            <p data-highlight-status role="status" aria-live="polite"></p>
            </fieldset>
                </form>
            </details>
        </div>
    </section>

    <dl class="card staff-program-info program-detail-schedule" aria-label="Informasi program">
        <x-program.detail-row icon="calendar-days" label="Periode" :value="$rentangTanggal" />
        <x-program.detail-row icon="clock" label="Jam" :value="$jamProgram" />
        <div class="program-detail-schedule__row staff-program-location">
            <x-heroicon-o-map-pin class="hero-icon" aria-hidden="true" />
            <dt>Lokasi</dt>
            <dd>
                <span>{{ $program->lokasi ?: 'Belum ditentukan' }}</span>
                @if ($program->patokan)<small>Patokan: {{ $program->patokan }}</small>@endif
            </dd>
        </div>
        <x-program.detail-row icon="user" label="Peran Anda" :value="$jenisPetugas" />
        <x-program.detail-row icon="academic-cap" label="Perkiraan sertifikat" :value="$program->sertifikat_tanggal?->locale('id')->translatedFormat('j M Y') ?? 'Belum diisi'" />
    </dl>

    <section class="program-payment-section staff-program-honor" aria-labelledby="staff-honor-title">
        <div class="program-payment-heading">
            <b id="staff-honor-title">Honor Anda</b>
            <span class="tg {{ $program->pivot->status_honor === 'terbayar' ? 'ok' : 'wt' }}">{{ $program->pivot->status_honor === 'terbayar' ? 'Terbayar' : 'Belum dibayar' }}</span>
        </div>
        <div class="program-detail-financial-grid staff-honor-value">
            <b>Rp {{ number_format((float) $program->pivot->honor, 0, ',', '.') }}</b>
        </div>
        <div class="dl"><span>Tanggal dibayar</span><b>{{ $program->pivot->status_honor === 'terbayar' && $program->pivot->honor_tanggal_dibayar ? \Carbon\Carbon::parse($program->pivot->honor_tanggal_dibayar)->locale('id')->translatedFormat('j M Y') : '—' }}</b></div>
    </section>

    <section class="program-honor-section staff-program-colleagues" aria-labelledby="staff-colleagues-title">
        <div class="program-honor-heading">
            <div>
                <b id="staff-colleagues-title">Rekan tugas</b>
                @if (count($rekanTugas) > 0)
                    <span class="mu">{{ count($rekanTugas) }} petugas lainnya</span>
                @endif
            </div>
        </div>
        <div class="program-honor-list">
        @forelse ($rekanTugas as $rekan)
            @php
                $inisialRekan = collect(preg_split('/\s+/', trim($rekan['nama'])))->filter()->take(2)->map(fn (string $kata): string => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
            @endphp
            <div class="program-honor-person program-honor-person--colleague">
                <span class="program-honor-avatar honor-avatar-{{ $loop->index % 6 }}" aria-hidden="true">{{ $inisialRekan }}</span>
                <div class="program-honor-name"><b>{{ $rekan['nama'] }}</b><small>{{ $rekan['peran'] }}</small></div>
            </div>
        @empty
            <p class="program-detail-empty">Tidak ada rekan tugas.</p>
        @endforelse
        </div>
    </section>

    <div class="staff-program-actions staff-program-actions-source" data-staff-actions-source>
        @if ($tautanPeta)
            <a class="btn" href="{{ $tautanPeta }}" target="_blank" rel="noopener noreferrer">Buka lokasi di peta</a>
        @else
            <span class="btn" aria-disabled="true">Lokasi belum ditentukan</span>
        @endif
        @if ($adminEmail)
            <a class="nv" href="mailto:{{ $adminEmail }}?subject={{ rawurlencode('Jadwal '.$program->nama) }}">Hubungi admin</a>
        @else
            <span class="nv" aria-disabled="true">Hubungi admin</span>
        @endif
    </div>
</div>
<nav class="staff-mobile-tabbar" aria-label="Navigasi petugas">
    <a class="is-active" href="{{ route('petugas.jadwal', ['view' => 'status']) }}" aria-current="page"><x-heroicon-o-clipboard-document-list class="hero-icon" aria-hidden="true" />Tugas</a>
    <a href="{{ route('petugas.jadwal', ['view' => 'kalender', 'bulan' => $bulan, 'tanggal' => $tanggal]) }}"><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" />Kalender</a>
    <button type="button" data-staff-account><x-heroicon-o-user-circle class="hero-icon" aria-hidden="true" />Akun</button>
</nav>
@endsection
