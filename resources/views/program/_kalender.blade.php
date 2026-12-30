<form id="calendar-period-form" class="calendar-period-form" method="GET" action="{{ route('program.index') }}">
    <input type="hidden" name="view" value="kalender">
    <input type="hidden" name="skala" value="bulan">
    @foreach (['q', 'mitra', 'petugas', 'jenis', 'status'] as $filterName)
        @if (request()->filled($filterName))<input type="hidden" name="{{ $filterName }}" value="{{ request($filterName) }}">@endif
    @endforeach
    @if ($sorotIds)<input type="hidden" name="sorot" value="{{ implode(',', $sorotIds) }}">@endif
</form>

<div class="program-calendar-toolbar">
    <div class="lg calendar-legend calendar-legend--compact" data-compact-legend aria-label="Jenis jadwal dan sorotan program">
        <span class="tg pl calendar-legend-item">Pelatihan</span>
        <span class="tg uj calendar-legend-item">Sertifikasi</span>
        <span class="tg ok calendar-legend-item">Sertifikat</span>
        @if ($coloredPrograms->isNotEmpty())
            @foreach ($coloredPrograms->take(5) as $coloredProgram)
                <a href="{{ route('program.index', $q(['detail' => $coloredProgram['id'], 'edit' => null, 'tambah' => null])) }}" class="tg calendar-legend-item program-color-{{ $coloredProgram['warna'] }}" data-program-legend="{{ $coloredProgram['id'] }}" title="{{ $coloredProgram['nama'] }}">{{ $coloredProgram['nama'] }}</a>
            @endforeach
            @if ($coloredPrograms->count() > 5)
                <details class="calendar-legend-more">
                    <summary aria-label="Lihat {{ $coloredPrograms->count() - 5 }} legenda program lainnya">+{{ $coloredPrograms->count() - 5 }}</summary>
                    <div class="calendar-legend-more__list" aria-label="Legenda program lainnya">
                        <div class="calendar-legend-more__heading"><strong>Legenda lainnya</strong><span>{{ $coloredPrograms->count() - 5 }} program</span></div>
                        <p class="calendar-legend-more__hint">Klik nama untuk membuka detail program.</p>
                        @foreach ($coloredPrograms->skip(5) as $coloredProgram)
                            <a href="{{ route('program.index', $q(['detail' => $coloredProgram['id'], 'edit' => null, 'tambah' => null])) }}" class="tg calendar-legend-item program-color-{{ $coloredProgram['warna'] }}" data-program-legend="{{ $coloredProgram['id'] }}">{{ $coloredProgram['nama'] }}</a>
                        @endforeach
                    </div>
                </details>
            @endif
        @endif
    </div>
    <div class="program-calendar-controls">
        <div class="calendar-scale" role="group" aria-label="Rentang kalender">
            <a class="calendar-state-link {{ $skala === 'minggu' ? 'on' : '' }}" href="{{ route('program.index', $q(['view' => 'kalender', 'skala' => 'minggu', 'tanggal' => $fokusTanggal, 'bulan' => null])) }}">Minggu</a>
            <a class="calendar-state-link {{ $skala === 'bulan' ? 'on' : '' }}" href="{{ route('program.index', $q(['view' => 'kalender', 'skala' => 'bulan', 'bulan' => \Carbon\Carbon::parse($fokusTanggal)->format('Y-m'), 'tanggal' => null])) }}">Bulan</a>
        </div>
        <div class="lg calendar-nav" aria-label="Navigasi kalender">
            @php
                $paramPeriode = $skala === 'minggu' ? 'tanggal' : 'bulan';
                $labelNav = $skala === 'minggu' ? 'Minggu sebelumnya' : 'Bulan sebelumnya';
            @endphp
            <a class="nv calendar-nav__arrow calendar-state-link" aria-label="{{ $labelNav }}" href="{{ route('program.index', $q(['view' => 'kalender', $paramPeriode => $periodeSebelumnya, 'tanggal' => $skala === 'minggu' ? $periodeSebelumnya : null])) }}">&lsaquo;</a>
            @if ($skala === 'minggu')
                <span class="nv calendar-nav__label">{{ $periodeLabel }}</span>
            @else
                <input class="calendar-month-picker" type="month" name="bulan" value="{{ \Carbon\Carbon::parse($fokusTanggal)->format('Y-m') }}" aria-label="Pilih bulan dan tahun" form="calendar-period-form">
            @endif
            <a class="nv calendar-nav__arrow calendar-state-link" aria-label="{{ $skala === 'minggu' ? 'Minggu berikutnya' : 'Bulan berikutnya' }}" href="{{ route('program.index', $q(['view' => 'kalender', $paramPeriode => $periodeBerikutnya, 'tanggal' => $skala === 'minggu' ? $periodeBerikutnya : null])) }}">&rsaquo;</a>
            <a class="nv calendar-today-link calendar-state-link" href="{{ route('program.index', $q(['view' => 'kalender', 'bulan' => now()->format('Y-m'), 'tanggal' => now()->toDateString(), 'detail' => null, 'edit' => null, 'tambah' => null])) }}">Hari ini</a>
        </div>
    </div>
</div>

<p id="calendar-status" role="status" aria-live="polite"></p>

<div id="program-calendar" class="{{ $skala === 'minggu' ? 'is-week' : 'is-month' }}" data-add-program-url="{{ route('program.index', $q(['view' => 'kalender', 'tambah' => 1, 'detail' => null, 'edit' => null])) }}" style="display:flex;flex-direction:column;flex:1;min-width:0">
    @unless ($skala === 'minggu')
        <div class="dh7"><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span></div>
    @endunless
    @foreach ($minggu as $w)
        @php
            $hiddenCalendarBars = collect($w['bar'])->filter(fn (array $bar): bool => $bar['lane'] >= 3)->values();
            $jumlahLane = $skala === 'minggu' ? min(3, max(1, $w['jalur'])) : 3;
            $rentangHari = $jumlahLane + 1;
            $barisGrid = $skala === 'minggu'
                ? 'auto repeat('.$jumlahLane.', minmax(72px, auto))'
                : '26px repeat('.$jumlahLane.', 28px)';
        @endphp
        <div class="wk {{ $skala === 'minggu' ? 'wk-week' : 'calendar-month-week' }}"
             data-calendar-mode="{{ $skala }}"
             data-calendar-lanes="{{ $jumlahLane }}"
             data-calendar-base-lanes="{{ $jumlahLane }}"
             data-calendar-base-rows="{{ $barisGrid }}"
             style="grid-template-rows:{{ $barisGrid }}">
            @foreach ($w['hari'] as $i => $h)
                @if ($skala === 'minggu')
                    <div class="dc week-date-header" data-calendar-date="{{ $h['tgl']->format('Y-m-d') }}" data-date="{{ $h['tgl']->format('Y-m-d') }}" style="grid-column:{{ $i + 1 }};grid-row:1">
                        <span class="week-date-day">{{ ucfirst($h['tgl']->translatedFormat('D')) }}</span>
                        @if ($h['hariIni'])<span class="td">{{ $h['tgl']->day }}</span>@else<b>{{ $h['tgl']->day }}</b>@endif
                        @php
                            $hiddenEventsForDate = $hiddenCalendarBars->filter(fn (array $bar): bool => $bar['col'] <= $i + 1 && ($bar['col'] + $bar['span'] - 1) >= $i + 1);
                        @endphp
                        @if ($hiddenEventsForDate->isNotEmpty())
                            <details class="calendar-day-overflow">
                                <summary aria-label="{{ $hiddenEventsForDate->count() }} jadwal lainnya pada {{ $h['tgl']->translatedFormat('j F Y') }}">+{{ $hiddenEventsForDate->count() }} lainnya</summary>
                                <div class="calendar-day-overflow__list">
                                    <b>{{ $h['tgl']->translatedFormat('j F Y') }}</b>
                                    @foreach ($hiddenEventsForDate as $hiddenEvent)
                                        <a data-calendar-overflow-event="{{ $hiddenEvent['source'] }}-{{ $hiddenEvent['id'] }}" href="{{ route('program.index', $q(['view' => 'kalender', 'bulan' => $skala === 'minggu' ? null : $h['tgl']->format('Y-m'), 'tanggal' => $skala === 'minggu' ? $h['tgl']->format('Y-m-d') : null, 'detail' => $hiddenEvent['id'], 'tambah' => null, 'edit' => null])) }}">
                                            {{ $hiddenEvent['source'] === 'certificate' ? 'Sertifikat · '.$hiddenEvent['mitra'] : $hiddenEvent['nama'].' · '.$hiddenEvent['mitra'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                    <div class="week-day-bg {{ $i >= 5 ? 'we' : '' }}" data-calendar-date="{{ $h['tgl']->format('Y-m-d') }}" style="grid-column:{{ $i + 1 }};grid-row:2 / span {{ $jumlahLane }}"></div>
                @else
                    <div class="dc {{ $h['lain'] ? 'o' : ($i >= 5 ? 'we' : '') }}" data-calendar-date="{{ $h['tgl']->format('Y-m-d') }}" data-date="{{ $h['tgl']->format('Y-m-d') }}" style="grid-column:{{ $i + 1 }};grid-row:1 / span {{ $rentangHari }}">
                        @if ($h['hariIni'])<span class="td">{{ $h['tgl']->day }}</span>@else{{ $h['tgl']->day }}@endif
                        @php
                            $hiddenEventsForDate = $hiddenCalendarBars->filter(fn (array $bar): bool => $bar['col'] <= $i + 1 && ($bar['col'] + $bar['span'] - 1) >= $i + 1);
                        @endphp
                        @if ($hiddenEventsForDate->isNotEmpty())
                            <details class="calendar-day-overflow">
                                <summary aria-label="{{ $hiddenEventsForDate->count() }} jadwal lainnya pada {{ $h['tgl']->translatedFormat('j F Y') }}">+{{ $hiddenEventsForDate->count() }} lainnya</summary>
                                <div class="calendar-day-overflow__list">
                                    <b>{{ $h['tgl']->translatedFormat('j F Y') }}</b>
                                    @foreach ($hiddenEventsForDate as $hiddenEvent)
                                        <a data-calendar-overflow-event="{{ $hiddenEvent['source'] }}-{{ $hiddenEvent['id'] }}" href="{{ route('program.index', $q(['view' => 'kalender', 'bulan' => $skala === 'minggu' ? null : $h['tgl']->format('Y-m'), 'tanggal' => $skala === 'minggu' ? $h['tgl']->format('Y-m-d') : null, 'detail' => $hiddenEvent['id'], 'tambah' => null, 'edit' => null])) }}">
                                            {{ $hiddenEvent['source'] === 'certificate' ? 'Sertifikat · '.$hiddenEvent['mitra'] : $hiddenEvent['nama'].' · '.$hiddenEvent['mitra'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        @endif
                    </div>
                @endif
            @endforeach
            @foreach ($w['bar'] as $b)
                @if ($b['lane'] >= 3)
                    @continue
                @endif
                @php
                    $calendarBarAttributes = 'grid-column:'.$b['col'].' / span '.$b['span'].';grid-row:'.$b['row'];
                    $calendarBarClass = $b['source'] === 'certificate'
                        ? 'ok calendar-certificate-event'
                        : $b['kelas'];
                    $calendarBarDate = \Carbon\Carbon::parse($b['mulai'])->locale('id')->translatedFormat('j M Y')
                        .' – '.\Carbon\Carbon::parse($b['selesai'])->locale('id')->translatedFormat('j M Y');
                    $calendarBarStaff = collect($b['petugas'])
                        ->map(fn (string $namaPetugas): string => collect(preg_split('/\s+/', trim($namaPetugas)))
                            ->filter()
                            ->map(fn (string $bagianNama): string => mb_strtoupper(mb_substr($bagianNama, 0, 1)))
                            ->implode(''))
                        ->implode(', ') ?: '—';
                    $calendarBarTitle = $b['source'] === 'certificate'
                        ? implode(' · ', [
                            $b['program_induk'], $b['nama'], $b['mitra'], $calendarBarDate,
                            $b['jam'] ?? 'Jam belum ditentukan', $b['lokasi'] ?? 'Lokasi belum ditentukan',
                            implode(', ', $b['petugas']) ?: 'Belum ada petugas', $b['status'],
                        ])
                        : implode(' · ', [
                            $b['jenis'] === 'ujk' ? 'Sertifikasi' : 'Pelatihan', $b['nama'], $b['mitra'],
                            \Carbon\Carbon::parse($b['periode_mulai'])->locale('id')->translatedFormat('j M Y').' – '.\Carbon\Carbon::parse($b['periode_selesai'])->locale('id')->translatedFormat('j M Y'),
                            $b['jam'] ?? 'Jam belum ditentukan', $b['lokasi'] ?? 'Lokasi belum ditentukan',
                            implode(', ', $b['petugas']) ?: 'Belum ada petugas',
                            $statusLabels[$b['status']][0] ?? $b['status'],
                        ]);
                @endphp
                <a class="bar {{ $skala === 'minggu' ? 'week-event' : '' }} {{ $calendarBarClass }} {{ ($detailId === $b['id']) ? 'sel' : '' }}"
                       data-spotlight-id="{{ $b['id'] }}"
                       data-calendar-event-id="{{ $b['source'] }}-{{ $b['id'] }}"
                       data-calendar-col="{{ $b['col'] }}"
                       data-calendar-span="{{ $b['span'] }}"
                       data-calendar-lane="{{ $b['lane'] }}"
                       data-calendar-start="{{ $b['mulai'] }}"
                       data-calendar-end="{{ $b['selesai'] }}"
                       style="{{ $calendarBarAttributes }}"
                       title="{{ $calendarBarTitle }}"
                       aria-label="{{ $calendarBarTitle }}"
                       href="{{ route('program.index', $q(['view' => 'kalender', 'detail' => $b['id'], 'tambah' => null])) }}">
                        @if ($skala === 'minggu')
                            @if ($b['source'] === 'certificate')
                                <strong>Sertifikat keluar</strong>
                                <span>{{ $b['mitra'] }}</span>
                            @else
                            <strong>{{ $b['nama'] }} · {{ $b['mitra'] }} · {{ $calendarBarStaff }}</strong>
                                <span>{{ $b['jam'] }} · {{ $b['lokasi'] }}</span>
                            @endif
                        @else
                            @if ($b['source'] === 'certificate')
                                {{ 'Sertifikat · '.$b['mitra'] }}
                            @else
                                <span class="calendar-month-bar-label"><b>{{ $b['nama'] }}</b> · {{ $b['mitra'] }} · {{ $calendarBarStaff }}</span>
                            @endif
                        @endif
                </a>
            @endforeach
        </div>
    @endforeach
</div>

<p class="mu" style="margin:0">Klik balok program untuk mengganti warna atau melihat detail dan petugas.</p>

