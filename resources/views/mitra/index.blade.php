@extends('layouts.admin')
@section('title', 'Mitra Kerja')

@section('content')
@php $showMitraForm = $editing || request()->boolean('tambah') || $errors->any(); @endphp
<div class="hd"><div><h1>Mitra Kerja</h1><p class="page-description">Kelola mitra, penanggung jawab, dan informasi kerja sama.</p></div>@unless($showMitraForm)<a class="btn" href="{{ route('mitra.index', ['tambah' => 1]) }}">+ Tambah mitra</a>@endunless</div>
@if ($mitraDetail && ! $showMitraForm)
    @php
        $mitraWhatsappNumber = preg_replace('/\D+/', '', $mitraDetail->whatsapp ?? '');
        if (str_starts_with($mitraWhatsappNumber, '0')) {
            $mitraWhatsappNumber = '62'.substr($mitraWhatsappNumber, 1);
        } elseif (str_starts_with($mitraWhatsappNumber, '8')) {
            $mitraWhatsappNumber = '62'.$mitraWhatsappNumber;
        }
    @endphp
    <section id="mitra-detail-preview" class="card mitra-detail-preview" aria-labelledby="mitra-detail-title">
        <div class="mitra-detail-preview__heading">
            <div>
                <span class="mitra-detail-preview__eyebrow">Preview mitra</span>
                <h2 id="mitra-detail-title">{{ $mitraDetail->nama }}</h2>
                <p class="mu">{{ $mitraDetail->jenis }} · {{ $mitraDetail->pic ?: 'PIC belum diisi' }} · WA {{ $mitraDetail->whatsapp ?: '—' }}</p>
                @if ($mitraWhatsappNumber !== '')
                    <a class="nv" href="https://wa.me/{{ $mitraWhatsappNumber }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp {{ $mitraDetail->nama }}">Chat WhatsApp</a>
                @endif
            </div>
            <a class="nv mitra-detail-preview__close" href="{{ route('mitra.index', request()->only('q')) }}" aria-label="Tutup preview">&times;</a>
        </div>
        <div class="mitra-detail-preview__program-heading">
            <h3>Program yang diikuti</h3>
            <span class="tg pl">{{ $mitraDetail->programs->count() }} program</span>
        </div>
        @if ($mitraDetail->programs->isNotEmpty())
            <div class="table-wrap mitra-program-preview-wrap" role="region" aria-label="Program milik {{ $mitraDetail->nama }}" tabindex="0">
                <table class="mitra-program-preview-table">
                    <thead><tr><th>Program</th><th>Periode</th><th>Jenis</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($mitraDetail->programs->sortBy('tanggal_mulai') as $program)
                        @php
                            $statusLabels = [
                                'direncanakan' => 'Direncanakan',
                                'berjalan' => 'Berjalan',
                                'menunggu_sertifikat' => 'Menunggu sertifikat',
                                'selesai' => 'Selesai',
                            ];
                            $statusClass = $program->status === 'selesai' ? 'ok' : ($program->status === 'berjalan' ? 'pl' : 'wt');
                        @endphp
                        @php $programDetailUrl = route('program.index', ['program' => $program->id, 'buka' => 'detail']); @endphp
                        <tr class="mitra-program-preview-row" data-program-detail-url="{{ $programDetailUrl }}" tabindex="0" aria-label="Buka detail program {{ $program->nama }}">
                            <td><a class="mitra-program-preview-link" href="{{ $programDetailUrl }}">{{ $program->nama }}</a></td>
                            <td>{{ $program->tanggal_mulai?->locale('id')->translatedFormat('j M Y') }}@if ($program->tanggal_selesai && $program->tanggal_selesai->toDateString() !== $program->tanggal_mulai?->toDateString()) – {{ $program->tanggal_selesai->locale('id')->translatedFormat('j M Y') }}@endif</td>
                            <td>{{ $program->jenis === 'ujk' ? 'UJK' : 'Pelatihan' }}</td>
                            <td><span class="tg {{ $statusClass }}">{{ $statusLabels[$program->status] ?? ucfirst($program->status) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="mu mitra-detail-preview__empty">Mitra ini belum memiliki program.</p>
        @endif
    </section>
@endif
<div class="row row--with-form">
    <section class="card directory-card" style="flex:1.7;min-width:0">
        <form method="GET" action="{{ route('mitra.index') }}" class="f" style="max-width:360px"><label for="q">Cari mitra atau PIC</label><input id="q" name="q" value="{{ request('q') }}" placeholder="Nama mitra atau PIC"></form>
        <div class="table-wrap"><table>
            <thead><tr><th>Mitra</th><th>PIC</th><th>Program</th><th>Pembayaran</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($daftarMitra as $mitra)
                @php
                    $programTypes = $mitra->programs->pluck('jenis')->unique();
                    $hasPayment = $mitra->programs->contains(fn ($program) => $program->pembayaran);
                    $mitraWhatsappNumber = preg_replace('/\D+/', '', $mitra->whatsapp ?? '');
                    if (str_starts_with($mitraWhatsappNumber, '0')) {
                        $mitraWhatsappNumber = '62'.substr($mitraWhatsappNumber, 1);
                    } elseif (str_starts_with($mitraWhatsappNumber, '8')) {
                        $mitraWhatsappNumber = '62'.$mitraWhatsappNumber;
                    }
                @endphp
                @php $mitraIsSelected = $mitraDetail?->is($mitra) ?? false; $mitraDetailUrl = route('mitra.index', $mitraIsSelected ? request()->only('q') : array_merge(request()->only('q'), ['detail' => $mitra->id])); @endphp
                <tr class="mitra-clickable-row {{ $mitraIsSelected ? 'is-selected' : '' }}" data-mitra-row data-detail-url="{{ $mitraDetailUrl }}" tabindex="0" aria-label="{{ $mitraIsSelected ? 'Tutup detail' : 'Lihat program' }} {{ $mitra->nama }}">
                    <td><a class="mitra-name-link {{ $mitraIsSelected ? 'is-selected' : '' }}" href="{{ $mitraDetailUrl }}" aria-expanded="{{ $mitraIsSelected ? 'true' : 'false' }}">{{ $mitra->nama }}</a><div class="mu">{{ $mitra->jenis }}</div><div class="mu">{{ $mitra->alamat ?: 'Alamat belum diisi' }}</div></td>
                    <td>{{ $mitra->pic ?: '—' }}<div class="mu">WA: {{ $mitra->whatsapp ?: '—' }}</div>
                        @if ($mitraWhatsappNumber !== '')
                            <a class="nv" href="https://wa.me/{{ $mitraWhatsappNumber }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp {{ $mitra->nama }}">Chat</a>
                        @endif
                    </td>
                    <td>@forelse($programTypes as $jenis)<span class="tg {{ $jenis === 'ujk' ? 'uj' : 'pl' }}">{{ $jenis === 'ujk' ? 'UJK' : 'Pelatihan' }}</span>@empty<span class="mu">Belum ada</span>@endforelse</td>
                    <td><span class="tg {{ $hasPayment ? 'ok' : 'wt' }}">{{ $hasPayment ? 'Skema tersedia' : 'Belum ada skema' }}</span></td>
                    <td><div class="lg"><a class="nv" href="{{ route('mitra.index', ['edit' => $mitra->id]) }}" title="Edit {{ $mitra->nama }}" aria-label="Edit mitra {{ $mitra->nama }}"><x-heroicon-o-pencil-square class="hero-icon" aria-hidden="true" /></a>
                        <form method="POST" action="{{ route('mitra.destroy', $mitra) }}" data-swal-title="Hapus mitra?" data-swal-confirm="Mitra {{ $mitra->nama }} akan dihapus. Tindakan ini tidak dapat dibatalkan." data-swal-confirm-label="Hapus mitra">@csrf @method('DELETE')<button class="nv danger-action" type="submit" title="Hapus {{ $mitra->nama }}" aria-label="Hapus mitra {{ $mitra->nama }}"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></button></form></div></td>
                </tr>
            @empty<tr><td colspan="5" class="mu">{{ request('q') ? 'Tidak ditemukan mitra yang cocok dengan pencarian.' : 'Belum ada data mitra. Tambahkan mitra melalui formulir.' }}</td></tr>@endforelse
            </tbody>
        </table></div>
    </section>
    @if($showMitraForm)
    <x-side-panel id="mitra-form" class="directory-form" :form-action="$editing ? route('mitra.update', $editing) : route('mitra.store')" form-class="directory-form__form" header-class="directory-form__heading" body-class="directory-form__body" footer-class="directory-form__actions" :spoof-method="$editing ? 'PUT' : null">
        <x-slot:header><h2>{{ $editing ? 'Edit mitra' : 'Daftarkan mitra baru' }}</h2><a class="program-form__close" href="{{ route('mitra.index') }}" aria-label="Tutup formulir">&times;</a></x-slot:header>
        <x-slot:body>
            <fieldset class="form-section"><legend>Data mitra</legend>
                <div class="f"><label for="n">Nama mitra</label><input id="n" name="nama" value="{{ old('nama', $editing?->nama) }}" required maxlength="150"></div>
                <div class="f"><label for="j">Jenis mitra</label><select id="j" name="jenis" required>@foreach(['Sekolah','Perusahaan','Instansi'] as $jenis)<option value="{{ $jenis }}" @selected(old('jenis', $editing?->jenis) === $jenis)>{{ $jenis }}</option>@endforeach</select></div>
                <div class="f"><label for="a">Alamat</label><textarea id="a" name="alamat" rows="3">{{ old('alamat', $editing?->alamat) }}</textarea></div>
            </fieldset>
            <fieldset class="form-section"><legend>Penanggung jawab</legend>
                <div class="f"><label for="p">Nama PIC</label><input id="p" name="pic" value="{{ old('pic', $editing?->pic) }}" maxlength="150"></div>
                <div class="f"><label for="w">No. WhatsApp</label><input id="w" name="whatsapp" value="{{ old('whatsapp', $editing?->whatsapp) }}" maxlength="30"></div>
            </fieldset>
            @foreach($errors->all() as $error)<p class="mu" style="color:#9B1C1C">{{ $error }}</p>@endforeach
        </x-slot:body>
        <x-slot:footer><button class="btn" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan mitra' }}</button><a class="nv" href="{{ route('mitra.index') }}">Batal</a></x-slot:footer>
    </x-side-panel>
    @endif
</div>
<script>
    document.querySelectorAll('[data-program-detail-url]').forEach(row => {
        row.addEventListener('click', event => {
            if (event.target.closest('a, button')) return;
            window.location.assign(row.dataset.programDetailUrl);
        });

        row.addEventListener('keydown', event => {
            if (event.target !== row || (event.key !== 'Enter' && event.key !== ' ')) return;
            event.preventDefault();
            window.location.assign(row.dataset.programDetailUrl);
        });
    });

    document.querySelectorAll('[data-mitra-row]').forEach(row => {
        row.addEventListener('click', event => {
            if (event.target.closest('a, button, form')) return;
            window.location.assign(row.dataset.detailUrl);
        });

        row.addEventListener('keydown', event => {
            if (event.target !== row || (event.key !== 'Enter' && event.key !== ' ')) return;
            event.preventDefault();
            window.location.assign(row.dataset.detailUrl);
        });
    });
</script>
@endsection
