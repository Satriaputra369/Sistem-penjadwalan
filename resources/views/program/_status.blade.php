<table>
    <thead>
    <tr><th class="row-number-column">No.</th><th>Program</th><th>Mitra</th><th>Tanggal</th><th>Petugas</th><th>Pembayaran</th><th>Sertifikat</th></tr>
    </thead>
    @php $nomorProgram = 0; @endphp
    @foreach (['direncanakan' => ['Direncanakan', 's1'], 'berjalan' => ['Berjalan', 's2'], 'menunggu_sertifikat' => ['Menunggu sertifikat', 's3'], 'selesai' => ['Selesai', 's4']] as $kunci => [$label, $kelas])
        @php $baris = collect($programs)->where('status', $kunci); @endphp
        <tbody>
        <tr class="gr">
            <td colspan="7"><span class="pill {{ $kelas }}">{{ $label }}</span> <span class="mu">&nbsp;{{ $baris->count() }} program</span></td>
        </tr>
        @if ($kunci === 'direncanakan' && $tambah && $view === 'status')
            <tr class="program-preview-row">
                <td>—</td>
                <td class="pn"><span class="preview-indicator">PRATINJAU · BELUM DISIMPAN</span><b data-preview-name>Program baru</b><span class="tg pl" data-preview-type>Pelatihan</span></td>
                <td data-preview-partner>Pilih mitra</td>
                <td data-preview-dates>Pilih tanggal</td>
                <td><span class="ps" data-preview-staff>Belum dipilih</span></td>
                <td><span class="tg wt">Belum diatur</span></td>
                <td>—</td>
            </tr>
        @endif
        @foreach ($baris as $p)
            <tr>
                @php $nomorProgram++; @endphp
                <td class="row-number-column">{{ $nomorProgram }}</td>
                <td class="pn">
                    <a href="{{ route('program.index', $q(['view' => 'status', 'detail' => $p['id'], 'tambah' => null])) }}"><b>{{ $p['nama'] }}</b></a>
                    <span class="tg {{ $p['jenis'] === 'ujk' ? 'uj' : 'pl' }}">{{ $p['jenis'] === 'ujk' ? 'Sertifikasi' : 'Pelatihan' }}</span>
                </td>
                <td>{{ $p['mitra'] }}</td>
                <td>{{ $p['mulai'] }} – {{ $p['selesai'] }}</td>
                <td><span class="program-staff-list">@forelse($p['petugas'] as $name)<span class="av" title="{{ $name }}">{{ collect(explode(' ', $name))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span><span>{{ $name }}</span>@empty<span class="mu">Belum ada petugas</span>@endforelse</span></td>
                <td><span class="tg {{ $p['bayar'] === 'Lunas' ? 'ok' : 'wt' }}">{{ $p['bayar'] }}</span></td>
                <td>{{ $p['sertifikat'] ? \Carbon\Carbon::parse($p['sertifikat'])->locale('id')->translatedFormat('j M Y') : 'Belum diisi' }}</td>
            </tr>
        @endforeach
        </tbody>
    @endforeach
</table>
