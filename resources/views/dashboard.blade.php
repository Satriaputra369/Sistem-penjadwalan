@extends('layouts.admin')
@section('title', 'Dashboard')
@push('head')
<link rel="stylesheet" href="{{ asset('css/dashboard.css') }}?v=20261230-1">
<script src="{{ asset('js/dashboard-chart.js') }}?v=20261216-1" defer></script>
@endpush
@section('content')
<header class="income-heading dashboard-heading">
    <div><span class="income-eyebrow">RINGKASAN OPERASIONAL</span><h1>Dashboard</h1><p>{{ now()->locale('id')->translatedFormat('l, d F Y') }} · Ikhtisar program dan pendapatan</p></div>
    <div class="income-actions">
        <nav class="income-periods" aria-label="Filter periode">
            @foreach(['bulan' => 'Bulan ini', '3bulan' => '3 bulan', '6bulan' => '6 bulan', 'tahun' => 'Tahun ini'] as $key => $label)
                <a href="{{ route('dashboard', ['periode' => $key]) }}" class="{{ $periode === $key ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <a class="btn dashboard-add-program" href="{{ route('program.index', ['tambah' => 1]) }}">+ Tambah program</a>
        <form class="income-reminder-form" method="POST" action="{{ route('admin.whatsapp.reminder.send') }}">
            @csrf
            <button class="income-export income-reminder-send" type="submit"><x-heroicon-o-bell-alert class="hero-icon" aria-hidden="true" /> Kirim pengingat honor</button>
        </form>
        <button class="income-export" type="button" onclick="window.print()"><x-heroicon-o-printer class="hero-icon" aria-hidden="true" /> Cetak / Simpan PDF</button>
    </div>
</header>

<section class="dashboard-quick-stats" aria-label="Statistik utama">
    <a href="{{ route('program.index') }}"><span>Program</span><strong>{{ number_format($totalProgram) }}</strong><small>Lihat semua program <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></small></a>
    <a href="{{ route('mitra.index') }}"><span>Mitra kerja</span><strong>{{ number_format($totalMitra) }}</strong><small>Kelola mitra <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></small></a>
    <a href="{{ route('petugas.index') }}"><span>Petugas</span><strong>{{ number_format($totalPetugas) }}</strong><small>Lihat tim <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></small></a>
    <a href="{{ route('program.index', ['view' => 'status']) }}"><span>Menunggu sertifikat</span><strong>{{ number_format($menungguSertifikat) }}</strong><small>Tinjau status <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></small></a>
</section>

<section class="dashboard-operations">
    <article class="card dashboard-agenda-panel"><div class="income-panel-heading"><div><h2>Agenda terdekat</h2><p>Program aktif dan yang akan datang</p></div><a href="{{ route('program.index') }}">Lihat kalender <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></a></div>
        @forelse($agenda as $program)
            @php
                $agendaStart = $program->tanggal_mulai->locale('id');
                $agendaEnd = $program->tanggal_selesai->locale('id');
                $agendaDateRange = match (true) {
                    $agendaStart->isSameDay($agendaEnd) => $agendaStart->format('j'),
                    $agendaStart->isSameMonth($agendaEnd) => $agendaStart->format('j').'–'.$agendaEnd->format('j'),
                    $agendaStart->isSameYear($agendaEnd) => $agendaStart->translatedFormat('j M').' – '.$agendaEnd->translatedFormat('j M'),
                    default => $agendaStart->translatedFormat('j M Y').' – '.$agendaEnd->translatedFormat('j M Y'),
                };
                $agendaDateContext = $agendaStart->isSameYear($agendaEnd)
                    ? ($agendaStart->isSameMonth($agendaEnd) ? $agendaStart->translatedFormat('M Y') : $agendaStart->format('Y'))
                    : null;
                $agendaDateLabel = $agendaStart->translatedFormat('j F Y').' sampai '.$agendaEnd->translatedFormat('j F Y');
            @endphp
            <a class="dashboard-agenda-row" href="{{ route('program.index', ['detail' => $program->id]) }}">
                <div class="dashboard-agenda-date {{ $agendaStart->isSameDay($agendaEnd) ? '' : 'dashboard-agenda-date--range' }}" aria-label="Periode {{ $agendaDateLabel }}"><strong>{{ $agendaDateRange }}</strong>@if ($agendaDateContext)<span>{{ $agendaDateContext }}</span>@endif</div>
                <div class="dashboard-agenda-copy"><b>{{ $program->nama }}</b><span>{{ $program->mitra?->nama ?? 'Tanpa mitra' }}</span><small>{{ $program->jam ?: 'Jam belum diatur' }} · {{ $program->lokasi ?: 'Lokasi belum diatur' }}</small></div>
                <div class="dashboard-agenda-avatars">@foreach($program->petugas->take(3) as $staff)<span title="{{ $staff->nama }}">{{ collect(explode(' ', $staff->nama))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>@endforeach</div>
            </a>
        @empty
            <div class="dashboard-empty-state"><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" /><b>Belum ada agenda mendatang</b><small>Tambahkan program untuk mulai menyusun jadwal tim.</small></div>
        @endforelse
    </article>
    <div class="dashboard-next-actions">
        <aside class="card income-panel income-attention"><h2>Perlu ditindaklanjuti</h2>
            @forelse($attentionTerms as $term)
                @php $daysLate = \Carbon\Carbon::parse($term->jatuh_tempo)->diffInDays(today()); @endphp
                <div class="income-attention-row"><span class="income-attention-icon"><x-heroicon-o-clock class="hero-icon" aria-hidden="true" /></span><div><b>{{ $term->nama }} · {{ $term->pembayaran?->program?->mitra?->nama ?? 'Mitra' }}</b><small>Jatuh tempo {{ $term->jatuh_tempo?->locale('id')->translatedFormat('j M') }} · {{ $daysLate ? $daysLate.' hari lalu' : 'hari ini' }}</small></div><strong>Rp {{ number_format((float) $term->nominal, 0, ',', '.') }}</strong></div>
            @empty<div class="income-all-clear"><x-heroicon-o-check-circle class="hero-icon" aria-hidden="true" />Semua tagihan aman</div>@endforelse
            <a class="income-action-link" href="{{ route('pembayaran.index') }}">Kelola pembayaran <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></a>
        </aside>
        <aside class="card dashboard-health-panel"><div class="income-panel-heading"><div><h2>Status program</h2><p>Ringkasan tindak lanjut</p></div><a href="{{ route('program.index', ['view' => 'status']) }}">Lihat status <x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></a></div>
            @foreach(['direncanakan' => 'Direncanakan', 'berjalan' => 'Berjalan', 'menunggu_sertifikat' => 'Menunggu sertifikat', 'selesai' => 'Selesai'] as $statusKey => $statusName)
                <div class="dashboard-status-row"><span>{{ $statusName }}</span><b>{{ number_format((int) ($programStatusCounts[$statusKey] ?? 0)) }}</b></div>
            @endforeach
            <div class="dashboard-attention-summary">
                @if($tanpaPetugas + $menungguSertifikat === 0)<span class="dashboard-all-clear"><x-heroicon-o-check class="hero-icon" aria-hidden="true" /></span><b>Semua beres</b>
                @else @if($tanpaPetugas > 0)<a href="{{ route('program.index', ['view' => 'status']) }}">{{ $tanpaPetugas }} program belum memiliki petugas</a>@endif @if($menungguSertifikat > 0)<a href="{{ route('program.index', ['view' => 'board']) }}">{{ $menungguSertifikat }} program menunggu sertifikat</a>@endif @endif
            </div>
        </aside>
    </div>
</section>

<div class="dashboard-finance-heading"><div><h2>Ringkasan pendapatan</h2><p>Pemasukan, tagihan, dan honor · {{ $periodeLabel }}</p></div></div>
<section class="income-summary" aria-label="Ringkasan pendapatan">
    <article class="income-stat income-stat--primary"><span class="income-stat-icon"><x-heroicon-o-banknotes class="hero-icon" aria-hidden="true" /></span><span>Pendapatan diterima</span><strong>Rp {{ number_format($revenueReceived, 0, ',', '.') }}</strong><small>{{ $periodeLabel }}</small></article>
    <article class="income-stat"><span class="income-stat-icon income-stat-icon--amber"><x-heroicon-o-clock class="hero-icon" aria-hidden="true" /></span><span>Belum diterima</span><strong>Rp {{ number_format($revenuePending, 0, ',', '.') }}</strong><small>{{ $attentionTermCount }} tagihan perlu ditindaklanjuti</small></article>
    <article class="income-stat"><span class="income-stat-icon income-stat-icon--blue"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /></span><span>Honor dibayar</span><strong>Rp {{ number_format($honorPaid, 0, ',', '.') }}</strong><small>Rp {{ number_format($honorPending, 0, ',', '.') }} belum dibayar</small></article>
    <article class="income-stat"><span class="income-stat-icon income-stat-icon--green"><x-heroicon-o-calculator class="hero-icon" aria-hidden="true" /></span><span>Pendapatan bersih</span><strong>Rp {{ number_format($revenueReceived - $honorPaid, 0, ',', '.') }}</strong><small>Pemasukan diterima setelah honor</small></article>
</section>

<section class="income-analytics">
    <article class="card income-panel income-trend">
        <div class="income-panel-heading"><div><h2>Tren pendapatan</h2><p>Total ditagih per bulan, dalam juta rupiah</p></div><div class="income-legend"><span><i></i>Diterima</span><span><i></i>Belum diterima</span></div></div>
        @php $maxTrend = max(1, $months->max(fn ($month) => $month['received'] + $month['pending'])); @endphp
        <div class="income-chart {{ $months->count() === 1 ? 'income-chart--single' : '' }}" role="group" aria-label="Tren pendapatan diterima dan belum diterima per bulan">
            <div class="income-chart-axis"><span>{{ number_format($maxTrend / 1000000, 0, ',', '.') }}</span><span>{{ number_format($maxTrend / 2000000, 0, ',', '.') }}</span><span>0</span></div>
            <div class="income-chart-grid" data-income-chart><i></i><i></i><i></i><div class="income-chart-columns">
                @foreach($months as $month)
                    @php $receivedHeight = ($month['received'] / $maxTrend) * 100; $pendingHeight = ($month['pending'] / $maxTrend) * 100; @endphp
                    <div class="income-chart-column" data-income-chart-column data-month="{{ $month['label'] }}" data-received="Rp {{ number_format($month['received'], 0, ',', '.') }}" data-pending="Rp {{ number_format($month['pending'], 0, ',', '.') }}" data-total="Rp {{ number_format($month['received'] + $month['pending'], 0, ',', '.') }}" tabindex="0" role="img" aria-describedby="income-chart-tooltip" aria-label="{{ $month['label'] }}: diterima Rp {{ number_format($month['received'], 0, ',', '.') }}, belum diterima Rp {{ number_format($month['pending'], 0, ',', '.') }}, total Rp {{ number_format($month['received'] + $month['pending'], 0, ',', '.') }}">
                        <div class="income-chart-stack" aria-hidden="true"><span class="received" style="height:{{ $receivedHeight }}%"></span><span class="pending" style="height:{{ $pendingHeight }}%"></span></div><b aria-hidden="true">{{ $month['label'] }}</b>
                    </div>
                @endforeach
            </div><div class="income-chart-tooltip" id="income-chart-tooltip" role="tooltip" aria-hidden="true"><strong data-tooltip-month></strong><div><span><i class="received"></i>Diterima</span><b data-tooltip-received></b></div><div><span><i class="pending"></i>Belum diterima</span><b data-tooltip-pending></b></div><footer><strong>Total</strong><b data-tooltip-total></b></footer></div></div>
        </div>
    </article>
    <article class="card income-panel income-composition">
        <div class="income-panel-heading"><div><h2>Komposisi per jenis</h2><p>Pendapatan diterima {{ $periode === 'bulan' ? 'bulan ini' : 'periode ini' }}</p></div></div>
        @php $trainingIncome = (float) ($incomeByType['pelatihan'] ?? 0); $ujkIncome = (float) ($incomeByType['ujk'] ?? 0); $incomeTotal = $trainingIncome + $ujkIncome; $trainingShare = $incomeTotal ? ($trainingIncome / $incomeTotal) * 100 : 0; @endphp
        <div class="income-donut-layout"><div class="income-donut {{ $incomeTotal ? '' : 'income-donut--empty' }}" style="--training-share:{{ $trainingShare }}%" role="img" aria-label="{{ $incomeTotal ? 'Komposisi pendapatan diterima' : 'Belum ada pendapatan' }}"><div>@if($incomeTotal)<strong>Rp {{ number_format($incomeTotal / 1000000, 1, ',', '.') }} jt</strong><span>diterima</span>@else<strong>Belum ada</strong><span>pendapatan</span>@endif</div></div>
            <div class="income-donut-legend"><div><span><i class="training"></i>Pelatihan<small>{{ $incomeTotal ? round($trainingShare) : 0 }}%</small></span><b>Rp {{ number_format($trainingIncome, 0, ',', '.') }}</b></div><div><span><i class="ujk"></i>Sertifikasi<small>{{ $incomeTotal ? 100 - round($trainingShare) : 0 }}%</small></span><b>Rp {{ number_format($ujkIncome, 0, ',', '.') }}</b></div></div>
        </div>
    </article>
</section>

<section class="income-lower">
    <article class="card income-panel income-partners"><div class="income-panel-heading"><div><h2>Mitra berdasarkan tagihan</h2><p>Termin jatuh tempo pada periode ini</p></div><span>{{ $periodeLabel }}</span></div>
        <div class="table-wrap"><table><thead><tr><th class="row-number-column">No.</th><th>Mitra</th><th>Ditagih</th><th>Diterima</th><th>Kemajuan</th><th>Status</th></tr></thead><tbody>
            @forelse($partnerRows as $partner)
                @php $paymentProgress = $partner['billed'] ? min(100, ($partner['received'] / $partner['billed']) * 100) : 0; @endphp
                <tr><td class="row-number-column">{{ ($partnerRows->firstItem() ?? 1) + $loop->index }}</td><td><b>{{ $partner['name'] }}</b><div class="mu">{{ $partner['count'] }} termin</div></td><td>Rp {{ number_format($partner['billed'], 0, ',', '.') }}</td><td>Rp {{ number_format($partner['received'], 0, ',', '.') }}</td><td><div class="income-progress"><span style="width:{{ $paymentProgress }}%"></span></div><small>{{ $partner['remaining'] ? 'Sisa Rp '.number_format($partner['remaining'], 0, ',', '.') : 'Lunas' }}</small></td><td><span class="income-status {{ $partner['remaining'] ? 'pending' : 'paid' }}">{{ $partner['remaining'] ? 'Belum lunas' : 'Lunas' }}</span></td></tr>
            @empty<tr><td colspan="6" class="mu">Belum ada termin jatuh tempo pada periode ini.</td></tr>@endforelse
        </tbody></table></div>
        @if($partnerRows->hasPages())
            <nav class="income-partners-pagination" aria-label="Navigasi halaman mitra berdasarkan tagihan">
                @if($partnerRows->onFirstPage())<span aria-disabled="true">Sebelumnya</span>@else<a href="{{ $partnerRows->previousPageUrl() }}">Sebelumnya</a>@endif
                <span class="income-partners-pagination__count">Halaman {{ $partnerRows->currentPage() }} dari {{ $partnerRows->lastPage() }}</span>
                @if($partnerRows->hasMorePages())<a href="{{ $partnerRows->nextPageUrl() }}">Berikutnya</a>@else<span aria-disabled="true">Berikutnya</span>@endif
            </nav>
        @endif
    </article>
</section>
@endsection

