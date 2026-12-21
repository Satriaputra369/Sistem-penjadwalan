@extends('layouts.petugas')
@section('title', 'Riwayat Program')

@php
    $queryFor = fn (array $changes = []) => array_merge(request()->query(), $changes);
@endphp

@section('content')
<div class="staff-mobile-title">
    <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" aria-hidden="true">
    <a class="staff-history-back" href="{{ route('petugas.jadwal') }}" aria-label="Kembali ke jadwal">&lsaquo;</a>
    <h1>Riwayat program</h1>
    <a class="staff-mobile-profile" href="{{ route('petugas.profile.edit') }}" aria-label="Buka profil dan keamanan">
        @if ($petugas->foto_profil)<img src="{{ asset('storage/'.$petugas->foto_profil) }}" alt="">@else{{ collect(explode(' ', $petugas->nama))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}@endif
    </a>
</div>

<header class="hd staff-page-header staff-history-page-header">
    <div>
        <h1>Riwayat Program</h1>
    </div>
    <a class="nv" href="{{ route('petugas.jadwal') }}">&larr; Kembali ke jadwal</a>
</header>

<section class="staff-history-summary" aria-label="Ringkasan honor dan program">
    <article class="card"><span>Total program</span><strong>{{ $summary['total'] }}</strong></article>
    <article class="card"><span>Sudah dibayar</span><strong>Rp{{ number_format($summary['paid'], 0, ',', '.') }}</strong></article>
    <article class="card"><span>Belum dibayar</span><strong>Rp{{ number_format($summary['unpaid'], 0, ',', '.') }}</strong></article>
</section>

<section class="card staff-history-table-panel" aria-label="Daftar riwayat program">
    <form class="staff-history-filters" method="GET" action="{{ route('petugas.riwayat') }}" role="search" aria-label="Cari dan filter riwayat program">
        <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari program atau instansi" aria-label="Cari program atau instansi">
        <select name="periode" aria-label="Rentang riwayat program" onchange="this.form.requestSubmit()">
            <option value="1_bulan" @selected($period === '1_bulan')>1 bulan terakhir</option>
            <option value="3_bulan" @selected($period === '3_bulan')>3 bulan terakhir</option>
            <option value="6_bulan" @selected($period === '6_bulan')>6 bulan terakhir</option>
            <option value="1_tahun" @selected($period === '1_tahun')>1 tahun terakhir</option>
        </select>
        <select name="jenis" aria-label="Filter jenis program" onchange="this.form.requestSubmit()">
            <option value="" @selected($jenis === '')>Semua jenis</option>
            <option value="pelatihan" @selected($jenis === 'pelatihan')>Pelatihan</option>
            <option value="ujk" @selected($jenis === 'ujk')>UJK</option>
        </select>
        <select name="status" aria-label="Filter status honor" onchange="this.form.requestSubmit()">
            <option value="" @selected($statusHonor === '')>Semua status</option>
            <option value="terbayar" @selected($statusHonor === 'terbayar')>Sudah dibayar</option>
            <option value="belum" @selected($statusHonor === 'belum')>Belum dibayar</option>
        </select>
    </form>

    <div class="table-wrap staff-history-table-wrap" role="region" aria-label="Riwayat program, geser untuk melihat semua kolom" tabindex="0">
        <table class="staff-history-table">
            <thead>
                <tr><th scope="col">Program</th><th scope="col">Tanggal</th><th scope="col">Peran</th><th scope="col">Honor</th><th scope="col">Status</th><th scope="col">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($historyPrograms as $program)
                    @php
                        $tanggalMulai = $program->tanggal_mulai->copy()->locale('id');
                        $tanggalSelesai = $program->tanggal_selesai->copy()->locale('id');
                        $rentangTanggal = $tanggalMulai->isSameDay($tanggalSelesai)
                            ? $tanggalMulai->translatedFormat('j M Y')
                            : ($tanggalMulai->isSameMonth($tanggalSelesai)
                                ? $tanggalMulai->format('j').'–'.$tanggalSelesai->translatedFormat('j M Y')
                                : $tanggalMulai->translatedFormat('j M Y').' – '.$tanggalSelesai->translatedFormat('j M Y'));
                    @endphp
                    <tr>
                        <td class="staff-history-program-cell">
                            <strong>{{ $program->nama }}</strong>
                            <span>{{ $program->jenis === 'ujk' ? 'UJK' : 'Pelatihan' }} · {{ $program->mitra?->nama ?? 'Mitra tidak tersedia' }}</span>
                        </td>
                        <td>{{ $rentangTanggal }}</td>
                        <td>{{ $program->jenis === 'ujk' ? 'Asesor' : 'Instruktur' }}</td>
                        <td class="staff-history-amount">Rp{{ number_format((float) $program->pivot->honor, 0, ',', '.') }}</td>
                        <td>
                            <span class="tg {{ $program->pivot->status_honor === 'terbayar' ? 'ok' : 'wt' }}">{{ $program->pivot->status_honor === 'terbayar' ? 'Terbayar' : 'Belum dibayar' }}</span>
                            @if ($program->pivot->status_honor === 'terbayar' && $program->pivot->honor_tanggal_dibayar)
                                <small class="staff-history-paid-date">{{ \Carbon\Carbon::parse($program->pivot->honor_tanggal_dibayar)->locale('id')->translatedFormat('j M') }}</small>
                            @endif
                        </td>
                        <td><a class="staff-history-detail-link" href="{{ route('petugas.program.detail', ['program' => $program->id, 'from' => 'riwayat']) }}">Detail</a></td>
                    </tr>
                @empty
                    <tr><td class="staff-history-table-empty" colspan="6">{{ $search !== '' || $period !== '1_tahun' || $jenis !== '' || $statusHonor !== '' ? 'Tidak ada riwayat yang cocok dengan filter.' : 'Belum ada riwayat program yang selesai.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($historyPrograms->hasPages())
        <nav class="staff-history-pagination" aria-label="Navigasi halaman riwayat">
            @if ($historyPrograms->onFirstPage())
                <span aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $historyPrograms->previousPageUrl() }}">Sebelumnya</a>
            @endif
            <span class="staff-history-pagination__count">Halaman {{ $historyPrograms->currentPage() }} dari {{ $historyPrograms->lastPage() }}</span>
            @if ($historyPrograms->hasMorePages())
                <a href="{{ $historyPrograms->nextPageUrl() }}">Berikutnya</a>
            @else
                <span aria-disabled="true">Berikutnya</span>
            @endif
        </nav>
    @endif
</section>

<nav class="staff-mobile-tabbar" aria-label="Navigasi petugas">
    <a class="is-active" href="{{ route('petugas.jadwal', ['view' => 'status']) }}" aria-current="page"><x-heroicon-o-clipboard-document-list class="hero-icon" aria-hidden="true" />Tugas</a>
    <a href="{{ route('petugas.jadwal', ['view' => 'kalender']) }}"><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" />Kalender</a>
    <button type="button" data-staff-account><x-heroicon-o-user-circle class="hero-icon" aria-hidden="true" />Akun</button>
</nav>
@endsection
