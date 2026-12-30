<div class="kb">
    @foreach (['direncanakan' => ['Direncanakan', 's1'], 'berjalan' => ['Berjalan', 's2'], 'menunggu_sertifikat' => ['Menunggu sertifikat', 's3'], 'selesai' => ['Selesai', 's4']] as $kunci => [$label, $kelas])
        @php $kartu = collect($programs)->where('status', $kunci); @endphp
        <div class="kc">
            <div class="hd"><span class="pill {{ $kelas }}">{{ $label }}</span><span class="mu">{{ $kartu->count() }}</span></div>
            @if ($kunci === 'direncanakan' && $tambah && $view === 'board')
                <div class="kd kd-preview" aria-label="Pratinjau program baru">
                    <span class="preview-indicator">PRATINJAU · BELUM DISIMPAN</span>
                    <span class="tg pl" data-preview-type style="align-self:flex-start">Pelatihan</span>
                    <b data-preview-name>Program baru</b>
                    <span class="mu" data-preview-partner>Pilih mitra</span>
                    <span data-preview-dates>Pilih tanggal</span>
                    <div class="hd"><span class="tg wt">Belum diatur</span></div>
                </div>
            @endif
            @foreach ($kartu as $p)
                <div class="kd">
                    <span class="tg {{ $p['jenis'] === 'ujk' ? 'uj' : 'pl' }}" style="align-self:flex-start">{{ $p['jenis'] === 'ujk' ? 'Sertifikasi' : 'Pelatihan' }}</span>
                    <b class="pn"><a href="{{ route('program.index', $q(['view' => 'board', 'detail' => $p['id'], 'tambah' => null])) }}">{{ $p['nama'] }}</a></b>
                    <span class="mu">{{ $p['mitra'] }}</span>
                    <span>{{ $p['mulai'] }} – {{ $p['selesai'] }}</span>
                    <div class="program-board-staff">@forelse($p['petugas'] as $name)<span class="av" title="{{ $name }}">{{ collect(explode(' ', $name))->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('') }}</span><span>{{ $name }}</span>@empty<span class="mu">Belum ada program</span>@endforelse</div>
                    <div class="hd">
                        <span class="tg {{ $p['bayar'] === 'Lunas' ? 'ok' : 'wt' }}">{{ $p['bayar'] }}</span>
                        <span style="display:flex;align-items:center;gap:6px">
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    @endforeach
</div>
