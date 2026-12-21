<div class="table-wrap" role="region" aria-label="Status penugasan" tabindex="0">
    <table class="staff-status-table">
        <thead>
            <tr><th scope="col">Program</th><th scope="col">Mitra</th><th scope="col">Tanggal</th><th scope="col">Petugas</th><th scope="col">Honor saya</th><th scope="col">Perkiraan sertifikat</th></tr>
        </thead>
        @foreach ($labelsStatus as $statusKey => [$statusLabel, $statusClass])
            @php $statusPrograms = collect($programs)->where('status', $statusKey); @endphp
            <tbody>
                <tr class="gr">
                    <td colspan="6"><span class="pill {{ $statusClass }}">{{ $statusLabel }}</span> <span class="mu">&nbsp;{{ $statusPrograms->count() }} program</span></td>
                </tr>
                @foreach ($statusPrograms as $program)
                    <tr>
                        <td class="pn">
                            <a data-staff-detail href="{{ route('petugas.program.detail', $queryFor(['program' => $program['id'], 'bulan' => $bulan, 'tanggal' => $fokusTanggal])) }}"><b>{{ $program['nama'] }}</b></a>
                            <span class="tg {{ $program['jenis'] === 'ujk' ? 'uj' : 'pl' }}">{{ $program['jenis'] === 'ujk' ? 'UJK' : 'Pelatihan' }}</span>
                        </td>
                        <td>{{ $program['mitra'] }}</td>
                        <td>{{ \Carbon\Carbon::parse($program['mulai'])->locale('id')->translatedFormat('j M Y') }} – {{ \Carbon\Carbon::parse($program['selesai'])->locale('id')->translatedFormat('j M Y') }}</td>
                        <td><span class="program-staff-list">@forelse ($program['petugas'] as $name)<span class="av" title="{{ $name }}">{{ collect(explode(' ', $name))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span><span>{{ $name }}</span>@empty<span class="mu">Belum ada petugas</span>@endforelse</span></td>
                        <td><b>Rp {{ number_format($program['honor'], 0, ',', '.') }}</b><div><span class="tg {{ $program['status_honor'] === 'terbayar' ? 'ok' : 'wt' }}">{{ $program['status_honor'] === 'terbayar' ? 'Terbayar' : 'Belum dibayar' }}</span></div></td>
                        <td>{{ $program['sertifikat_tanggal'] ? \Carbon\Carbon::parse($program['sertifikat_tanggal'])->locale('id')->translatedFormat('j M Y') : 'Belum ditentukan' }}</td>
                    </tr>
                @endforeach
            </tbody>
        @endforeach
    </table>
</div>
@if (empty($programs))
    <p class="mu staff-calendar-empty">{{ $summary['total'] === 0 ? 'Belum ada program yang menugaskan Anda.' : 'Tidak ada program yang sesuai. Coba ubah atau reset filter.' }}</p>
@endif
