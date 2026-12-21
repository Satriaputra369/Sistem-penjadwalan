@extends('layouts.petugas')
@section('title', 'Jadwal Saya')

@php
    $queryFor = fn (array $changes = []) => array_merge(request()->query(), $changes);
    $labelsStatus = [
        'direncanakan' => ['Direncanakan', 's1'],
        'berjalan' => ['Berjalan', 's2'],
        'menunggu_sertifikat' => ['Menunggu sertifikat', 's3'],
        'selesai' => ['Selesai', 's4'],
    ];
@endphp

@push('head')
    @vite(['resources/js/program-calendar.js'])
@endpush

@section('content')
<div class="staff-mobile-title">
    <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" aria-hidden="true">
    <h1>Kalender saya</h1>
    <a class="staff-mobile-history-link" href="{{ route('petugas.riwayat') }}">Riwayat</a>
    <a class="staff-mobile-profile" href="{{ route('petugas.profile.edit') }}" aria-label="Buka profil dan keamanan">
        @if ($petugas->foto_profil)<img src="{{ asset('storage/'.$petugas->foto_profil) }}" alt="">@else{{ collect(explode(' ', $petugas->nama))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}@endif
    </a>
</div>
<div class="hd staff-page-header">
    <div>
        <p class="staff-eyebrow">{{ collect($petugas->peranList())->map(fn ($peran) => ucfirst($peran))->join(' · ') }}</p>
        <h1>Jadwal Saya</h1>
        <p class="mu">Halo, {{ $petugas->nama }}. Berikut program yang menugaskan Anda.</p>
    </div>
    <div class="sg" role="group" aria-label="Tampilan jadwal">
        @foreach (['kalender' => 'Kalender', 'status' => 'Status', 'board' => 'Board'] as $key => $label)
            <a href="{{ route('petugas.jadwal', $queryFor(['view' => $key])) }}" class="{{ $view === $key ? 'on' : '' }}" @if ($view === $key) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
        <a href="{{ route('petugas.riwayat') }}">Riwayat Program</a>
    </div>
</div>

<section class="staff-summary" aria-label="Ringkasan seluruh penugasan">
    <div class="card"><span>Total penugasan</span><strong>{{ $summary['total'] }}</strong><small>Seluruh program Anda</small></div>
    <div class="card"><span>Jadwal mendatang</span><strong>{{ $summary['upcoming'] }}</strong><small>Program yang akan dimulai</small></div>
    <div class="card"><span>Honor belum dibayar</span><strong>Rp {{ number_format($summary['unpaid'], 0, ',', '.') }}</strong><small>Dari seluruh penugasan</small></div>
    <div class="card"><span>Honor terbayar</span><strong>Rp {{ number_format($summary['paid'], 0, ',', '.') }}</strong><small>Dari seluruh penugasan</small></div>
</section>

@if ($nextProgram && $view !== 'status')
    <section class="card staff-next" aria-label="Penugasan terdekat">
        <div><p class="staff-eyebrow">{{ $nextProgram['mulai'] <= today()->toDateString() ? 'Jadwal hari ini' : 'Penugasan terdekat' }}</p><h2>{{ $nextProgram['nama'] }}</h2><p class="mu">{{ $nextProgram['mitra'] }} · {{ \Carbon\Carbon::parse($nextProgram['mulai'])->locale('id')->translatedFormat('j M Y') }} · {{ $nextProgram['jam'] }}</p><p class="mu">{{ $nextProgram['lokasi'] }}</p></div>
        <a class="nv" data-staff-detail href="{{ route('petugas.program.detail', $queryFor(['program' => $nextProgram['id'], 'bulan' => $bulan, 'tanggal' => $fokusTanggal])) }}">Lihat detail &rarr;</a>
    </section>
@endif

<details class="staff-filter-disclosure">
    <summary class="nv">Cari &amp; filter jadwal{{ $search !== '' || $jenis !== '' || $status !== '' ? ' · Aktif' : '' }}</summary>
<form method="GET" action="{{ route('petugas.jadwal') }}" class="card staff-filters" role="search" aria-label="Filter penugasan">
    <input type="hidden" name="view" value="{{ $view }}">
    <input type="hidden" name="skala" value="{{ $skala }}">
    <input type="hidden" name="bulan" value="{{ $bulan }}">
    <input type="hidden" name="tanggal" value="{{ $fokusTanggal }}">
    <div><label for="staff-search">Cari penugasan</label><input id="staff-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Program, mitra, atau lokasi"></div>
    <div><label for="staff-type">Jenis program</label><select id="staff-type" name="jenis"><option value="">Semua jenis</option><option value="pelatihan" @selected($jenis === 'pelatihan')>Pelatihan · Instruktur</option><option value="ujk" @selected($jenis === 'ujk')>UJK · Asesor</option></select></div>
    <div><label for="staff-status">Status program</label><select id="staff-status" name="status"><option value="">Semua status</option>@foreach ($labelsStatus as $key => [$label])<option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>@endforeach</select></div>
    <button class="btn" type="submit">Terapkan</button>
    @if ($search !== '' || $jenis !== '' || $status !== '')<a class="nv" href="{{ route('petugas.jadwal', $queryFor(['q' => null, 'jenis' => null, 'status' => null])) }}">Reset</a>@endif
</form>
</details>

<div class="row staff-schedule-layout">
<section class="card staff-schedule-card">
    <p class="staff-mobile-hint">{{ $view === 'kalender' ? 'Geser kalender ke samping untuk melihat semua hari. Ketuk jadwal untuk detail.' : ($view === 'status' ? 'Geser tabel ke samping untuk melihat semua kolom. Ketuk nama program untuk detail.' : 'Geser board ke samping untuk melihat semua status. Ketuk nama program untuk detail.') }}</p>
    @if ($view === 'kalender')
        @php
            $agendaTanggal = \Carbon\Carbon::parse($fokusTanggal)->locale('id');
            $agendaPrograms = collect($agendaProgramSource)
                ->filter(fn (array $program): bool => $program['mulai'] <= $fokusTanggal && $program['selesai'] >= $fokusTanggal)
                ->values();
        @endphp
        <div class="hd staff-calendar-toolbar">
            <div class="calendar-scale" role="group" aria-label="Rentang kalender">
                <a href="{{ route('petugas.jadwal', $queryFor(['skala' => 'minggu', 'tanggal' => $fokusTanggal, 'bulan' => null])) }}" class="{{ $skala === 'minggu' ? 'on' : '' }}" data-staff-calendar-nav>Minggu</a>
                <a href="{{ route('petugas.jadwal', $queryFor(['skala' => 'bulan', 'bulan' => substr($fokusTanggal, 0, 7), 'tanggal' => null])) }}" class="{{ $skala === 'bulan' ? 'on' : '' }}" data-staff-calendar-nav>Bulan</a>
            </div>
            <div class="lg calendar-nav" aria-label="Navigasi kalender">
                @if ($skala === 'minggu')
                    <a class="nv calendar-nav__arrow" data-staff-calendar-nav aria-label="Minggu sebelumnya" href="{{ route('petugas.jadwal', $queryFor(['tanggal' => $periodeSebelumnya])) }}">&lsaquo;</a>
                    <span class="nv calendar-nav__label">{{ $periodeLabel }}</span>
                    <a class="nv calendar-nav__arrow" data-staff-calendar-nav aria-label="Minggu berikutnya" href="{{ route('petugas.jadwal', $queryFor(['tanggal' => $periodeBerikutnya])) }}">&rsaquo;</a>
                @else
                    <a class="nv calendar-nav__arrow" data-staff-calendar-nav aria-label="Bulan sebelumnya" href="{{ route('petugas.jadwal', $queryFor(['bulan' => $periodeSebelumnya, 'tanggal' => null])) }}">&lsaquo;</a>
                    <span class="nv calendar-nav__label">{{ $periodeLabel }}</span>
                    <a class="nv calendar-nav__arrow" data-staff-calendar-nav aria-label="Bulan berikutnya" href="{{ route('petugas.jadwal', $queryFor(['bulan' => $periodeBerikutnya, 'tanggal' => null])) }}">&rsaquo;</a>
                @endif
                <a class="nv" data-staff-calendar-nav href="{{ route('petugas.jadwal', $queryFor(['bulan' => now()->format('Y-m'), 'tanggal' => now()->toDateString()])) }}">Hari ini</a>
            </div>
        </div>
        <div class="lg calendar-legend staff-calendar-legend" aria-label="Jenis jadwal">
            <span class="tg pl calendar-legend-item">Pelatihan</span>
            <span class="tg uj calendar-legend-item">UJK</span>
            <span class="tg ok calendar-legend-item">Sertifikat</span>
            @php $personalLegends = collect($programs)->whereNotNull('warna')->sortBy('nama')->values(); @endphp
            <span data-personal-legends>
                @foreach ($personalLegends as $personalProgram)
                    <a data-staff-detail data-personal-legend="{{ $personalProgram['id'] }}" class="tg calendar-legend-item program-color-{{ $personalProgram['warna'] }}" href="{{ route('petugas.program.detail', $queryFor(['program' => $personalProgram['id'], 'bulan' => $bulan, 'tanggal' => $fokusTanggal])) }}">{{ $personalProgram['nama'] }}</a>
                @endforeach
            </span>
            <details class="staff-legend-more" hidden><summary>+0</summary><div class="staff-legend-overflow"><strong>Legenda pribadi lainnya</strong><div data-personal-overflow></div></div></details>
        </div>
        <div class="staff-calendar-scroll" role="region" aria-label="Kalender penugasan, geser untuk melihat semua hari" tabindex="0">
        <div id="program-calendar" class="{{ $skala === 'minggu' ? 'is-week' : 'is-month' }}" data-readonly="true" style="display:flex;flex-direction:column;flex:1;min-width:0">
            @unless ($skala === 'minggu')
                <div class="dh7"><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span></div>
            @endunless
            @foreach ($minggu as $week)
                @php
                    $jumlahLane = $skala === 'minggu' ? max(1, $week['jalur']) : max(3, $week['jalur']);
                    $rentangHari = $jumlahLane + 1;
                    $jumlahBarPerTanggal = [];
                    foreach ($week['hari'] as $indexHari => $hariKalender) {
                        $jumlahBarPerTanggal[$indexHari + 1] = collect($week['bar'])
                            ->filter(fn (array $bar): bool => $bar['col'] <= $indexHari + 1 && $bar['col'] + $bar['span'] > $indexHari + 1)
                            ->count();
                    }
                    $barisGrid = $skala === 'minggu'
                        ? 'auto repeat('.$jumlahLane.', minmax(72px, auto))'
                        : '28px repeat('.$jumlahLane.', 25px)';
                @endphp
                <div class="wk {{ $skala === 'minggu' ? 'wk-week' : 'calendar-month-week' }}"
                     data-calendar-mode="{{ $skala }}"
                     data-calendar-lanes="{{ $jumlahLane }}"
                     data-calendar-base-lanes="{{ $jumlahLane }}"
                     data-calendar-base-rows="{{ $barisGrid }}"
                     style="--calendar-lanes:{{ $jumlahLane }};grid-template-rows:{{ $barisGrid }}">
                    @foreach ($week['hari'] as $dayIndex => $day)
                        @if ($skala === 'minggu')
                            <div class="dc week-date-header {{ $day['tgl']->toDateString() === $fokusTanggal ? 'is-selected' : '' }}" data-calendar-date="{{ $day['tgl']->format('Y-m-d') }}" style="grid-column:{{ $dayIndex + 1 }};grid-row:1">
                                <a class="staff-calendar-week-day" data-staff-date-select data-calendar-date="{{ $day['tgl']->format('Y-m-d') }}" href="{{ route('petugas.jadwal', $queryFor(['tanggal' => $day['tgl']->toDateString()])) }}" aria-label="Pilih {{ $day['tgl']->locale('id')->translatedFormat('j F Y') }}">
                                    <span class="week-date-day">{{ ucfirst($day['tgl']->translatedFormat('D')) }}</span>
                                    @if ($day['hariIni'])<span class="td">{{ $day['tgl']->day }}</span>@else<b>{{ $day['tgl']->day }}</b>@endif
                                </a>
                            </div>
                            <div class="week-day-bg {{ $dayIndex >= 5 ? 'we' : '' }}" data-calendar-date="{{ $day['tgl']->format('Y-m-d') }}" style="grid-column:{{ $dayIndex + 1 }};grid-row:2 / span {{ $jumlahLane }}"></div>
                        @else
                            <div class="dc {{ $day['lain'] ? 'o' : ($dayIndex >= 5 ? 'we' : '') }}" data-calendar-date="{{ $day['tgl']->format('Y-m-d') }}" style="grid-column:{{ $dayIndex + 1 }};grid-row:1 / span {{ $rentangHari }}">
                                <a class="staff-calendar-day {{ $day['tgl']->toDateString() === $fokusTanggal ? 'is-selected' : '' }}" data-staff-date-select data-calendar-date="{{ $day['tgl']->format('Y-m-d') }}" href="{{ route('petugas.jadwal', $queryFor(['tanggal' => $day['tgl']->toDateString()])) }}" aria-label="Pilih {{ $day['tgl']->locale('id')->translatedFormat('j F Y') }}">
                                    @if ($day['hariIni'])<span class="td">{{ $day['tgl']->day }}</span>@else{{ $day['tgl']->day }}@endif
                                </a>
                            </div>
                        @endif
                    @endforeach
                    @foreach ($week['bar'] as $bar)
                        @php
                            $barAttributes = 'grid-column:'.$bar['col'].' / span '.$bar['span'].';grid-row:'.$bar['row'];
                            $barLabel = $bar['nama'].' · '.$bar['mitra'];
                            $barAccessibleLabel = $bar['nama'].' · '.$bar['mitra'].' · '.\Carbon\Carbon::parse($bar['mulai_program'])->locale('id')->translatedFormat('j M Y').' – '.\Carbon\Carbon::parse($bar['selesai_program'])->locale('id')->translatedFormat('j M Y');
                        @endphp
                        <a class="bar {{ $skala === 'minggu' ? 'week-event' : '' }} {{ $bar['kelas'] }} {{ $bar['jenis'] }} {{ $bar['lane'] >= 3 ? 'staff-calendar-overflow-bar' : '' }}"
                           data-calendar-event-id="program-{{ $bar['id'] }}"
                           data-calendar-col="{{ $bar['col'] }}"
                           data-calendar-span="{{ $bar['span'] }}"
                           data-calendar-lane="{{ $bar['lane'] }}"
                           data-calendar-start="{{ $bar['mulai'] }}"
                           data-calendar-end="{{ $bar['selesai'] }}"
                           style="{{ $barAttributes }}"
                           title="{{ $barAccessibleLabel }}"
                           aria-label="{{ $barAccessibleLabel }}"
                           data-staff-detail href="{{ route('petugas.program.detail', $queryFor(['program' => $bar['id'], 'bulan' => $bulan, 'tanggal' => $fokusTanggal])) }}">
                            @if ($skala === 'minggu')
                                <strong>{{ $bar['nama'] }} · {{ $bar['mitra'] }}</strong>
                                <span>{{ $bar['jam'] }} · {{ $bar['lokasi'] }}</span>
                            @else
                                <span class="staff-calendar-bar-label">{{ $barLabel }}</span>
                            @endif
                        </a>
                    @endforeach
                    @if ($skala !== 'minggu')
                        @foreach ($jumlahBarPerTanggal as $kolomHari => $jumlahBar)
                            @if ($jumlahBar > 3)
                                <span class="staff-calendar-overflow-count" style="grid-column:{{ $kolomHari }};grid-row:4">+{{ $jumlahBar - 3 }}</span>
                            @endif
                        @endforeach
                    @endif
                </div>
            @endforeach
        </div>
        </div>

    @elseif ($view === 'board')
        <div class="kb staff-board">
            @foreach ($labelsStatus as $statusKey => [$statusLabel, $statusClass])
                @php $cards = collect($programs)->where('status', $statusKey); @endphp
                <section class="kc">
                    <div class="hd"><span class="pill {{ $statusClass }}">{{ $statusLabel }}</span><span class="mu">{{ $cards->count() }}</span></div>
                    @forelse ($cards as $program)
                        <article class="kd">
                            <span class="tg {{ $program['jenis'] === 'ujk' ? 'uj' : 'pl' }}" style="align-self:flex-start">{{ $program['jenis'] === 'ujk' ? 'UJK' : 'Pelatihan' }}</span>
                            <div class="staff-board-program-heading">
                            <span class="staff-program-highlight-dot {{ $program['warna'] === null ? ($program['jenis'] === 'ujk' ? 'uj' : 'pl') : 'program-color-'.$program['warna'] }}" data-calendar-event-id="program-{{ $program['id'] }}" aria-label="Highlight jadwal"></span>
                            <b><a data-staff-detail href="{{ route('petugas.program.detail', $queryFor(['program' => $program['id'], 'bulan' => $bulan, 'tanggal' => $fokusTanggal])) }}">{{ $program['nama'] }}</a></b>
                            </div>
                            <span class="mu">{{ $program['mitra'] }}</span>
                            <span>{{ \Carbon\Carbon::parse($program['mulai'])->locale('id')->translatedFormat('j M Y') }} – {{ \Carbon\Carbon::parse($program['selesai'])->locale('id')->translatedFormat('j M Y') }}</span>
                            <span class="mu">{{ $program['jam'] }} · {{ $program['lokasi'] }}</span>
                            <div class="staff-honor-line">
                                <b>Rp {{ number_format($program['honor'], 0, ',', '.') }}</b>
                                <span class="tg {{ $program['status_honor'] === 'terbayar' ? 'ok' : 'wt' }}">{{ $program['status_honor'] === 'terbayar' ? 'Terbayar' : 'Belum dibayar' }}</span>
                            </div>
                        </article>
                    @empty
                        <p class="mu staff-empty-column">Tidak ada jadwal.</p>
                    @endforelse
                </section>
            @endforeach
        </div>
    @else
        @include('petugas._status')
    @endif
    @if ($view === 'kalender' && empty($programs))
        <p class="mu staff-calendar-empty">Belum ada jadwal pada periode ini.</p>
    @endif
</section>
@if ($view === 'kalender')
    <section class="card staff-selected-day-agenda" aria-label="Agenda tanggal terpilih">
        <header class="staff-selected-day-agenda__header">
            <div><span class="staff-eyebrow">AGENDA TANGGAL TERPILIH</span><h2>{{ ucfirst($agendaTanggal->translatedFormat('l, j M Y')) }}</h2></div>
            <span class="staff-selected-day-agenda__count">{{ $agendaPrograms->count() }} program</span>
        </header>
        <div class="staff-selected-day-agenda__list">
            @forelse ($agendaPrograms as $agendaProgram)
                @php
                    $programCode = collect(preg_split('/\s+/', trim($agendaProgram['nama'])))
                        ->filter()
                        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
                        ->take(4)
                        ->implode('');
                    $hariKe = \Carbon\Carbon::parse($agendaProgram['mulai'])->diffInDays($agendaTanggal) + 1;
                    $durasi = \Carbon\Carbon::parse($agendaProgram['mulai'])->diffInDays(\Carbon\Carbon::parse($agendaProgram['selesai'])) + 1;
                @endphp
                <a class="staff-mobile-agenda-card" data-staff-detail href="{{ route('petugas.program.detail', $queryFor(['program' => $agendaProgram['id'], 'bulan' => $bulan, 'tanggal' => $fokusTanggal])) }}" aria-label="Detail {{ $agendaProgram['nama'] }} untuk {{ $agendaProgram['mitra'] }}">
                    <div class="staff-mobile-agenda-badges">
                        <span class="tg {{ $agendaProgram['jenis'] === 'ujk' ? 'uj' : 'pl' }}">{{ $agendaProgram['jenis'] === 'ujk' ? 'UJK' : 'Pelatihan' }}</span>
                        <span class="tg staff-code-badge">{{ $programCode }}</span>
                        <span class="tg staff-day-badge">Hari ke-{{ $hariKe }} dari {{ $durasi }}</span>
                    </div>
                    <h3>{{ $agendaProgram['nama'] }}</h3>
                    <p>{{ $agendaProgram['mitra'] }}</p>
                    <div class="staff-mobile-agenda-meta">{{ $agendaProgram['jam'] }} <span aria-hidden="true">·</span> {{ $agendaProgram['lokasi'] }}</div>
                    <div class="staff-mobile-honor" aria-label="Informasi honor">
                        <div class="staff-agenda-honor-value"><span>Honor</span><strong>Rp {{ number_format($agendaProgram['honor'], 0, ',', '.') }}</strong></div>
                        <span class="tg {{ $agendaProgram['status_honor'] === 'terbayar' ? 'ok' : 'wt' }}">{{ $agendaProgram['status_honor'] === 'terbayar' ? 'Terbayar' : 'Belum dibayar' }}</span>
                        @if ($agendaProgram['status_honor'] === 'terbayar' && $agendaProgram['honor_tanggal_dibayar'])
                            <small>Dibayar {{ \Carbon\Carbon::parse($agendaProgram['honor_tanggal_dibayar'])->locale('id')->translatedFormat('j M Y') }}</small>
                        @endif
                    </div>
                </a>
            @empty
                <p class="staff-mobile-agenda-empty">Tidak ada agenda pada tanggal ini.</p>
            @endforelse
        </div>
    </section>
@endif
<aside class="card program-detail-panel staff-program-detail" data-staff-detail-panel hidden aria-labelledby="staff-detail-panel-title">
    <header class="program-detail-panel__header"><h2 id="staff-detail-panel-title">Detail penugasan</h2><button type="button" class="nv program-form__close" data-close-staff-detail aria-label="Tutup detail"><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /></button></header>
    <div class="program-detail-panel__body" data-staff-detail-content role="region" aria-label="Informasi penugasan" tabindex="0"></div>
    <footer class="program-detail__footer" data-staff-detail-footer hidden></footer>
</aside>
</div>
<nav class="staff-mobile-tabbar" aria-label="Navigasi petugas">
    <a class="{{ $view !== 'kalender' ? 'is-active' : '' }}" href="{{ route('petugas.jadwal', $queryFor(['view' => 'status'])) }}"><x-heroicon-o-clipboard-document-list class="hero-icon" aria-hidden="true" />Tugas</a>
    <a class="{{ $view === 'kalender' ? 'is-active' : '' }}" href="{{ route('petugas.jadwal', $queryFor(['view' => 'kalender'])) }}"><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" />Kalender</a>
    <button type="button" data-staff-account><x-heroicon-o-user-circle class="hero-icon" aria-hidden="true" />Akun</button>
</nav>
@endsection
