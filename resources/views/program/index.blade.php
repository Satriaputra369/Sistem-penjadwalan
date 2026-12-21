@extends('layouts.admin')
@section('title', 'Program & Jadwal')

@php
    $q = fn (array $ubah = []) => array_merge(request()->query(), $ubah);
    $detailId = $detail['id'] ?? null;
    $lokasiAwal = old('lokasi', ($editing['lokasi'] ?? '') !== '—' ? ($editing['lokasi'] ?? '') : '');
    $patokanAwal = old('patokan', $editing['patokan'] ?? '');
    $latitudeAwal = old('latitude', $editing['latitude'] ?? '');
    $longitudeAwal = old('longitude', $editing['longitude'] ?? '');
    $googlePlaceIdAwal = old('google_place_id', $editing['google_place_id'] ?? '');
    $mapProvider = config('services.google_maps.provider', 'osm');
    $titikValid = is_numeric($latitudeAwal)
        && is_numeric($longitudeAwal)
        && preg_match('/^-?\d+(?:\.\d{1,7})?$/', (string) $latitudeAwal) === 1
        && preg_match('/^-?\d+(?:\.\d{1,7})?$/', (string) $longitudeAwal) === 1
        && (float) $latitudeAwal >= -90 && (float) $latitudeAwal <= 90
        && (float) $longitudeAwal >= -180 && (float) $longitudeAwal <= 180;
    $lokasiTerpilih = trim((string) $googlePlaceIdAwal) !== '' || ($titikValid && trim((string) $lokasiAwal) !== '');
    $statusLabels = [
        'direncanakan' => ['Direncanakan', 's1'],
        'berjalan' => ['Berjalan', 's2'],
        'menunggu_sertifikat' => ['Menunggu sertifikat', 's3'],
        'selesai' => ['Selesai', 's4'],
    ];
@endphp

@if ($view === 'kalender' || $detail)
    @push('head')
        @vite(['resources/js/program-calendar.js'])
    @endpush
@endif
@if ($tambah || $editing)
    @push('head')
        @if ($mapProvider === 'osm')
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
            <script defer src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        @endif
        @vite(['resources/js/program-location-map.js'])
    @endpush
@endif

@section('content')
<div class="hd">
    <div class="lg program-page-heading">
        <h1>Program &amp; Jadwal</h1>
        <div class="sg" role="group" aria-label="Tampilan program">
            @foreach (['kalender' => 'Kalender', 'status' => 'Status', 'board' => 'Board'] as $k => $nama)
                <a href="{{ route('program.index', $q(['view' => $k])) }}" class="{{ $view === $k ? 'on' : '' }}" @if ($view === $k) aria-current="page" @endif>{{ $nama }}</a>
            @endforeach
        </div>
    </div>
    @unless ($tambah || $editing)
        <a class="btn" href="{{ route('program.index', $q(['view' => 'kalender', 'tambah' => 1, 'detail' => null, 'edit' => null, 'tanggal_mulai' => null, 'tanggal_selesai' => null])) }}">+ Tambah Program</a>
    @endunless
</div>

<div class="row {{ $tambah || $editing || $detail ? 'row--with-panel' : '' }}">
    <section class="card program-calendar-panel" style="display:flex;flex-direction:column;gap:14px">
        <form method="GET" action="{{ route('program.index') }}" class="program-filters">
            <input type="hidden" name="view" value="{{ $view }}">
            <input type="hidden" name="bulan" value="{{ request('bulan') }}">
            <input type="hidden" name="skala" value="{{ $skala }}">
            <input type="hidden" name="tanggal" value="{{ $fokusTanggal }}">
            @if ($sorotIds)<input type="hidden" name="sorot" value="{{ implode(',', $sorotIds) }}">@endif
            @if ($tambah)<input type="hidden" name="tambah" value="1">@endif
            @if ($editing)<input type="hidden" name="edit" value="{{ $editing['id'] }}">@endif
            @if ($detail)<input type="hidden" name="detail" value="{{ $detail['id'] }}">@endif
            <div class="program-search-control">
                <label for="program-search">Nama program</label>
                <input id="program-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari nama program">
            </div>
            <button class="btn program-search-submit" type="submit">Cari</button>
            <details class="program-filter-menu">
                <summary class="nv" aria-label="Filter" title="Filter">
                    <x-heroicon-o-funnel class="hero-icon" aria-hidden="true" />
                    @if ($activeFilterCount > 0)<span class="program-filter-count" aria-hidden="true">{{ $activeFilterCount }}</span>@endif
                </summary>
                <div class="program-filter-popover">
                    <strong>Filter program</strong>
                    <div class="program-filter-grid">
                <div><label for="fm">Mitra</label>
                    <select id="fm" name="mitra">
                        <option value="">Semua mitra</option>
                        @foreach ($daftarMitra as $m)<option value="{{ $m->id }}" @selected((string) request('mitra') === (string) $m->id)>{{ $m->nama }}</option>@endforeach
                    </select></div>
                <div><label for="fp">Petugas</label>
                    <select id="fp" name="petugas">
                        <option value="">Semua petugas</option>
                        @foreach ($daftarPetugas as $p)<option value="{{ $p->id }}" @selected((string) request('petugas') === (string) $p->id)>{{ $p->nama }}</option>@endforeach
                    </select></div>
                <div><label for="fj">Jenis kegiatan</label>
                    <select id="fj" name="jenis">
                        <option value="">Semua jenis kegiatan</option>
                        <option value="pelatihan" @selected(request('jenis') === 'pelatihan')>Pelatihan</option>
                        <option value="ujk" @selected(request('jenis') === 'ujk')>UJK</option>
                    </select></div>
                <div><label for="fstatus">Status program</label>
                    <select id="fstatus" name="status">
                        <option value="">Semua status</option>
                        @foreach ($daftarStatus as $nilaiStatus => $labelStatus)
                            <option value="{{ $nilaiStatus }}" @selected(request('status') === $nilaiStatus)>{{ $labelStatus }}</option>
                        @endforeach
                    </select></div>
                    </div>
                    <button class="btn" type="submit">Terapkan filter</button>
                </div>
            </details>
            @if ($activeFilterCount > 0)
                <a class="program-filter-reset" href="{{ route('program.index', $q(['q' => null, 'mitra' => null, 'petugas' => null, 'jenis' => null, 'status' => null])) }}">Reset</a>
            @endif
        </form>

        @if ($view === 'kalender')
            @include('program._kalender')
        @elseif ($view === 'status')
            <div class="table-wrap" role="region" aria-label="Status program" tabindex="0">
                @include('program._status')
            </div>
        @else
            @include('program._board')
        @endif
    </section>

    @if ($tambah || $editing)
        <x-side-panel class="program-form" :form-action="$editing ? route('program.update', $editing['id']) : route('program.store')" :form-attributes="['data-schedule-conflicts-url' => route('program.schedule-conflicts'), 'data-program-id' => $editing['id'] ?? '']" form-class="program-form__form" body-class="program-form__body" header-class="program-form__header" footer-class="program-form__footer" :spoof-method="$editing ? 'PUT' : null" data-form-mode="{{ $editing ? 'edit' : 'create' }}">
            <x-slot:header>
                <div>
                    <h2>{{ $editing ? 'Edit program' : 'Tambah program' }}</h2>
                    @unless ($editing)<p>Status awal: Direncanakan</p>@endunless
                </div>
                <a class="program-form__close" href="{{ route('program.index', $q(['tambah' => null, 'edit' => null, 'tanggal_mulai' => null, 'tanggal_selesai' => null])) }}" aria-label="Tutup">&times;</a>
            </x-slot:header>
            <x-slot:body>
                @if (collect($errors->all())->contains(fn ($error) => ! in_array($error, ['Pilih lokasi di peta dulu.', 'Alamat lokasi wajib diisi.', 'Alamat lokasi maksimal 200 karakter.'], true)))
                    <div style="margin-bottom:16px">
                        @foreach ($errors->all() as $error)
                            @if (! in_array($error, ['Pilih lokasi di peta dulu.', 'Alamat lokasi wajib diisi.', 'Alamat lokasi maksimal 200 karakter.'], true))
                                <p class="mu" style="color:#9B1C1C;margin:0 0 4px">{{ $error }}</p>
                            @endif
                        @endforeach
                    </div>
                @endif
                @foreach (['return_view' => $view, 'return_skala' => $skala, 'return_bulan' => request('bulan'), 'return_tanggal' => $fokusTanggal, 'return_sorot' => $sorotIds ? implode(',', $sorotIds) : null, 'return_mitra' => request('mitra'), 'return_jenis' => request('jenis'), 'return_status' => request('status'), 'return_petugas' => request('petugas'), 'return_q' => $search] as $namaParam => $nilaiParam)
                    @if ($nilaiParam !== null)<input type="hidden" name="{{ $namaParam }}" value="{{ $nilaiParam }}">@endif
                @endforeach
                <input id="program-latitude" type="hidden" name="latitude" value="{{ $latitudeAwal }}">
                <input id="program-longitude" type="hidden" name="longitude" value="{{ $longitudeAwal }}">
                <input id="program-google-place-id" type="hidden" name="google_place_id" value="{{ $googlePlaceIdAwal }}">
                <input id="program-location-address" type="hidden" name="lokasi" value="{{ $lokasiAwal }}">
                <input id="program-location-anchor" type="hidden" name="patokan" value="{{ $patokanAwal }}">
                @php
                    $jamLama = explode('–', $editing['jam'] ?? '');
                    $selectedPetugas = (array) old('petugas_ids', $editing['petugas_ids'] ?? []);
                @endphp
                <fieldset class="form-section program-section"><legend>Program</legend>
                    <div class="f"><label for="fm-search">Mitra <span class="required-mark">*</span></label><div class="searchable-select" id="mitra-combobox"><input id="fm-search" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="mitra-options" placeholder="Cari mitra" autocomplete="off" required><div id="mitra-options" class="searchable-options" role="listbox" hidden></div><select id="fmt" name="mitra_id" hidden><option value="">Pilih mitra</option>@foreach ($daftarMitra as $m)<option value="{{ $m->id }}" data-alamat="{{ $m->alamat }}" @selected((string) old('mitra_id', $editing['mitra_id'] ?? '') === (string) $m->id)>{{ $m->nama }}</option>@endforeach</select></div>@error('mitra_id')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="f"><span class="form-label">Jenis <span class="required-mark">*</span></span><div class="program-type-options" role="radiogroup" aria-label="Jenis program"><label><input type="radio" name="jenis" value="pelatihan" @checked(old('jenis', $editing['jenis'] ?? 'pelatihan') === 'pelatihan') required><span>Pelatihan</span></label><label><input type="radio" name="jenis" value="ujk" @checked(old('jenis', $editing['jenis'] ?? '') === 'ujk') required><span>UJK</span></label></div>@error('jenis')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="f"><label for="fnp">Nama program <span class="required-mark">*</span></label><input id="fnp" name="nama" placeholder="Pelatihan AI" value="{{ old('nama', $editing['nama'] ?? '') }}" required>@error('nama')<small class="field-error">{{ $message }}</small>@enderror</div>
                </fieldset>
                <fieldset class="form-section program-section"><legend>Jadwal</legend>
                    <div class="program-form__date-grid"><div class="f"><label for="fd1">Tanggal mulai <span class="required-mark">*</span></label><input id="fd1" name="tanggal_mulai" type="date" value="{{ old('tanggal_mulai', $editing['mulai'] ?? $tanggalMulaiAwal ?? '') }}" required>@error('tanggal_mulai')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="f"><label for="fd2">Tanggal selesai <span class="required-mark">*</span></label><input id="fd2" name="tanggal_selesai" type="date" value="{{ old('tanggal_selesai', $editing['selesai'] ?? $tanggalSelesaiAwal ?? '') }}" required>@error('tanggal_selesai')<small class="field-error">{{ $message }}</small>@enderror</div></div>
                    @php $jamMulaiForm = old('jam_mulai', $jamLama[0] ?? ''); $jamSelesaiForm = old('jam_selesai', $jamLama[1] ?? ''); @endphp
                    <div class="program-form__date-grid"><div class="f"><label for="fjam1">Jam mulai</label><input id="fjam1" name="jam_mulai" type="time" step="60" value="{{ $jamMulaiForm }}">@error('jam_mulai')<small class="field-error">{{ $message }}</small>@enderror</div>
                    <div class="f"><label for="fjam2">Jam selesai</label><input id="fjam2" name="jam_selesai" type="time" step="60" value="{{ $jamSelesaiForm }}">@error('jam_selesai')<small class="field-error">{{ $message }}</small>@enderror</div></div>
                    <div class="f program-location-picker">
                        <span class="form-label">Lokasi <span class="required-mark">*</span></span>
                        <div class="program-location-summary">
                            <div class="program-location-unmarked" data-location-unmarked @if ($lokasiTerpilih) hidden @endif>
                                <span class="program-location-badge">Belum dipilih</span>
                                <button class="nv program-location-open" id="program-location-open" type="button" data-open-location-dialog aria-describedby="location-point-error">
                                    <x-heroicon-o-map-pin class="hero-icon" aria-hidden="true" />Pilih lokasi di peta
                                </button>
                            </div>
                            <div class="program-location-marked" data-location-marked @unless ($lokasiTerpilih) hidden @endunless>
                                <div class="program-location-mini" aria-hidden="true"><span class="program-location-mini-pin"></span></div>
                                <div class="program-location-point-row">
                                    <div class="program-location-copy"><span class="program-location-address-preview" data-location-address-preview>{{ $lokasiAwal }}</span><span class="program-location-anchor-preview" data-location-anchor-preview @if (trim((string) $patokanAwal) === '') hidden @endif>{{ $patokanAwal }}</span></div>
                                    <button class="program-location-change" type="button" data-open-location-dialog aria-describedby="location-point-error">Ubah</button>
                                </div>
                            </div>
                        </div>
                        @php $locationError = $errors->first('latitude') ?: $errors->first('longitude') ?: $errors->first('lokasi'); @endphp
                        <small class="field-error program-location-error" id="location-point-error" data-location-error role="alert" @if ($locationError === '') hidden @endif>{{ $locationError }}</small>
                    </div>
                    <dialog class="program-location-dialog" id="program-location-dialog" role="dialog" aria-modal="true" aria-labelledby="program-location-dialog-title" data-location-dialog data-search-url="{{ route('program.location-search') }}" data-reverse-url="{{ route('program.location-reverse') }}">
                        <header class="program-location-dialog__header">
                            <h2 id="program-location-dialog-title">Pilih lokasi</h2>
                            <button class="program-form__close" type="button" data-close-location-dialog aria-label="Tutup dialog lokasi">&times;</button>
                        </header>
                        <div class="program-location-dialog__body">
                            @if ($mapProvider === 'google')
                                <div class="program-location-search" data-google-place-autocomplete></div>
                            @else
                                <div class="program-location-search">
                                    <x-heroicon-o-magnifying-glass class="hero-icon" aria-hidden="true" />
                                    <input id="location-search" type="text" placeholder="Cari alamat atau tempat" aria-label="Cari alamat atau tempat" autocomplete="off">
                                    <button type="button" data-search-location>Cari</button>
                                </div>
                            @endif
                            <p class="program-location-search-status" data-location-search-status role="status" aria-live="polite"></p>
                            <div class="program-location-map" data-program-location-map data-map-provider="{{ $mapProvider }}" data-google-maps-api-key="{{ config('services.google_maps.browser_api_key') }}" data-google-maps-map-id="{{ config('services.google_maps.map_id') }}" role="application" aria-label="Peta pemilih titik lokasi program"></div>
                            <div class="program-location-map-actions"><span>Pilih hasil pencarian atau klik peta untuk menentukan titik.</span><button class="program-location-geolocate" type="button" data-use-current-location>Gunakan lokasi saya</button></div>
                            <div class="program-location-address-field">
                                <label for="location-address">Alamat <span class="required-mark">*</span></label>
                                <input id="location-address" type="text" maxlength="200" value="{{ $lokasiAwal }}" aria-required="true" data-location-address autocomplete="street-address">
                                <small class="program-location-address-help" data-location-address-help role="status" aria-live="polite">@if ($mapProvider === 'google')Isi alamat yang akan ditampilkan pada jadwal. Hasil Google Maps tidak disimpan sebagai alamat.@elseAlamat terisi otomatis berdasarkan peta; periksa sebelum menyimpan.@endif</small>
                            </div>
                            <div class="program-location-anchor-field">
                                <label for="location-anchor">Patokan <span>(opsional)</span></label>
                                <input id="location-anchor" type="text" maxlength="200" value="{{ $patokanAwal }}" placeholder="Gedung B lantai 2, dekat parkiran" data-location-anchor>
                            </div>
                            <details class="program-location-manual">
                                <summary><x-heroicon-o-chevron-right class="hero-icon" aria-hidden="true" />Isi koordinat manual</summary>
                                <div class="program-location-coordinates">
                                    <div class="f"><label for="dialog-latitude">Latitude</label><input id="dialog-latitude" type="number" step="any" min="-90" max="90" value="{{ $latitudeAwal }}" placeholder="Contoh: -6.9175000"></div>
                                    <div class="f"><label for="dialog-longitude">Longitude</label><input id="dialog-longitude" type="number" step="any" min="-180" max="180" value="{{ $longitudeAwal }}" placeholder="Contoh: 107.6191000"></div>
                                </div>
                            </details>
                            <p class="program-location-map-status" data-location-map-status role="status" aria-live="polite"></p>
                        </div>
                        <footer class="program-location-dialog__footer">
                            <a class="program-location-google-link" data-location-google-link target="_blank" rel="noopener noreferrer" hidden><x-heroicon-o-arrow-top-right-on-square class="hero-icon" aria-hidden="true" />Buka di Google Maps</a>
                            <span class="program-location-dialog__spacer"></span>
                            <button class="program-location-cancel" type="button" data-close-location-dialog>Batal</button>
                            <button class="btn" type="button" data-apply-location-point @unless ($lokasiTerpilih) disabled @endunless>Gunakan lokasi ini</button>
                        </footer>
                    </dialog>
                    <div class="f"><label for="fsr">Perkiraan sertifikat keluar</label><input id="fsr" name="sertifikat_tanggal" type="date" value="{{ old('sertifikat_tanggal', $editing['sertifikat'] ?? '') }}">@error('sertifikat_tanggal')<small class="field-error">{{ $message }}</small>@enderror</div>
                </fieldset>
                <fieldset class="form-section program-section"><legend>Petugas</legend>
                    <div class="f"><label id="fps-label">Instruktur</label>
                        <div id="selected-petugas" class="selected-staff" aria-live="polite"></div>
                        <template id="program-chip-remove-icon"><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /></template>
                        <div id="selected-honor" class="selected-honor" aria-live="polite"></div>
                        <button class="nv staff-add-button" type="button" data-open-staff-dialog>+ Tambah</button>
                        <dialog class="staff-dialog" id="staff-dialog" aria-labelledby="staff-dialog-title">
                            <div class="staff-dialog__header"><h2 id="staff-dialog-title">Pilih petugas</h2><button class="program-form__close" type="button" data-close-staff-dialog aria-label="Tutup">&times;</button></div>
                            <div class="f"><label for="fps-search">Cari petugas</label><input id="fps-search" type="search" placeholder="Cari nama"></div>
                            <div id="fps-list" class="staff-options">
                                @foreach ($daftarPetugas as $p)
                                    @php
                                        $inisial = collect(preg_split('/\s+/', trim($p->nama)))->filter()->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->take(2)->implode('');
                                        $honorValue = old('honor.'.$p->id, $editing['honor_by_petugas'][$p->id] ?? '');
                                        $honorRaw = filled($honorValue) && is_numeric($honorValue) ? number_format((float) $honorValue, 0, '.', '') : '';
                                        $honorDisplay = $honorRaw !== '' && (float) $honorRaw !== 0.0 ? number_format((float) $honorRaw, 0, ',', '.') : '';
                                    @endphp
                                    <label class="staff-option" data-roles="{{ implode(',', $p->peranList()) }}" data-staff-name="{{ $p->nama }}" data-staff-initials="{{ $inisial }}" data-staff-photo="{{ $p->foto_profil ? asset('storage/'.$p->foto_profil) : '' }}" data-old-honor="{{ $honorDisplay }}" data-honor-raw="{{ $honorRaw }}" data-honor-locked="{{ in_array($p->id, $editing['petugas_honor_locked_ids'] ?? [], true) ? 'true' : 'false' }}">
                                        <input type="checkbox" name="petugas_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, $selectedPetugas))>
                                        @if ($p->foto_profil)<img src="{{ asset('storage/'.$p->foto_profil) }}" alt="">@else<span class="staff-avatar" aria-hidden="true">{{ $inisial }}</span>@endif
                                        <span>{{ $p->nama }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <div class="staff-dialog__footer"><button class="nv" type="button" data-done-staff-dialog>Selesai</button></div>
                        </dialog>
                        @error('petugas_ids')<small class="field-error">{{ $message }}</small>@enderror @error('petugas_ids.*')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                </fieldset>
                <div class="program-conflict-panel" id="program-schedule-conflicts" role="status" aria-live="polite" hidden>
                    <strong>Konflik jadwal petugas</strong>
                    <ul></ul>
                </div>
                @unless ($editing)
                    @php
                    $nilaiKontrakValue = old('nilai_kontrak');
                    $nominalDpValue = old('nominal_dp');
                    $nilaiKontrakRaw = filled($nilaiKontrakValue) && is_numeric($nilaiKontrakValue) ? number_format((float) $nilaiKontrakValue, 0, '.', '') : '';
                    $nominalDpRaw = filled($nominalDpValue) && is_numeric($nominalDpValue) ? number_format((float) $nominalDpValue, 0, '.', '') : '';
                    $nilaiKontrakDisplay = $nilaiKontrakRaw !== '' ? number_format((float) $nilaiKontrakRaw, 0, ',', '.') : '';
                    $nominalDpDisplay = $nominalDpRaw !== '' ? number_format((float) $nominalDpRaw, 0, ',', '.') : '';
                    @endphp
                    <fieldset class="form-section program-section"><legend>Biaya</legend>
                        <div class="f"><span class="form-label">Skema pembayaran <span class="required-mark">*</span></span><div class="program-schemes">
                            @foreach ($daftarSkema as $nilaiSkema => $labelSkema)
                                <label class="program-scheme-option"><input type="radio" name="skema" value="{{ $nilaiSkema }}" @checked((string) old('skema') === (string) $nilaiSkema) required><span>{{ $labelSkema }}</span></label>
                            @endforeach
                            </div>
                            @error('skema')<small class="field-error">{{ $message }}</small>@enderror
                        </div>
                        <div class="f"><label for="nilai-kontrak">Nilai kontrak <span class="required-mark">*</span></label><div class="currency-input" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input id="nilai-kontrak" class="input-rupiah" type="text" inputmode="numeric" value="{{ $nilaiKontrakDisplay }}" required><input type="hidden" data-rupiah-value name="nilai_kontrak" value="{{ $nilaiKontrakRaw }}"></div>@error('nilai_kontrak')<small class="field-error">{{ $message }}</small>@enderror</div>
                        <div id="program-dp-field" class="f" hidden><label for="program-nominal-dp">Nominal DP <span class="required-mark">*</span></label><div class="currency-input" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input id="program-nominal-dp" class="input-rupiah" type="text" inputmode="numeric" value="{{ $nominalDpDisplay }}" disabled><input type="hidden" data-rupiah-value name="nominal_dp" value="{{ $nominalDpRaw }}" disabled></div>@error('nominal_dp')<small class="field-error">{{ $message }}</small>@enderror</div>
                        <small class="program-payment-hint">Termin dan pembayaran dicatat di menu Pembayaran.</small>
                    </fieldset>
                @endunless
                @if ($editing)
                <fieldset class="form-section program-section"><legend>Status</legend>
                    <div class="f"><label for="fst">Status <span class="required-mark">*</span></label><select id="fst" name="status" required>@foreach ($statusLabels as $key => [$label])<option value="{{ $key }}" @selected(old('status', $editing['status'] ?? 'direncanakan') === $key)>{{ $label }}</option>@endforeach</select>@error('status')<small class="field-error">{{ $message }}</small>@enderror</div>
                </fieldset>
                @endif
            </x-slot:body>
            <x-slot:footer>
                    <a href="{{ route('program.index', $q(['tambah' => null, 'edit' => null, 'tanggal_mulai' => null, 'tanggal_selesai' => null])) }}">Batal</a>
                    <button class="btn" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan program' }}</button>
                    <span id="program-save-status" role="status" aria-live="polite"></span>
            </x-slot:footer>
        </x-side-panel>
    @elseif ($detail)
        @php
            [$sLabel, $sKelas] = $statusLabels[$detail['status']] ?? ['Direncanakan', 's1'];
            $petugasHonor = collect($detail['petugas_honor']);
            $honorTerbayar = $petugasHonor->where('status_honor', 'terbayar')->sum('honor');
            $sisaHonor = max(0, $detail['total_honor'] - $honorTerbayar);
            $honorBelumDibayar = $petugasHonor->where('status_honor', '!=', 'terbayar')->count();
            $pembayaranProgress = $detail['nilai_kontrak'] > 0
                ? min(100, max(0, round($detail['total_terbayar'] / $detail['nilai_kontrak'] * 100)))
                : 0;
            $sertifikatBelumLengkap = blank($detail['sertifikat']);
            $jumlahTindakLanjut = (int) ($detail['pembayaran_status'] !== 'Lunas')
                + (int) ($honorBelumDibayar > 0)
                + (int) $sertifikatBelumLengkap;
            $warnaProgramDefault = $detail['jenis'] === 'ujk' ? 'uj' : 'pl';
            $urlEditProgram = route('program.index', $q(['edit' => $detail['id'], 'detail' => null]));
            $urlKelolaPembayaran = route('pembayaran.index', ['program_id' => $detail['id']]);
            $tanggalMulaiDetail = \Carbon\Carbon::parse($detail['mulai'])->locale('id');
            $tanggalSelesaiDetail = \Carbon\Carbon::parse($detail['selesai'])->locale('id');
            $rentangDetail = $tanggalMulaiDetail->isSameMonth($tanggalSelesaiDetail)
                ? $tanggalMulaiDetail->format('j').'-'.$tanggalSelesaiDetail->translatedFormat('j M Y')
                : $tanggalMulaiDetail->translatedFormat('j M').' - '.$tanggalSelesaiDetail->translatedFormat('j M Y');
            $jamDetail = $detail['jam'] === '—' ? '—' : str_replace([':', '–'], ['.', '-'], $detail['jam']);
            $tanggalSertifikat = $detail['sertifikat']
                ? \Carbon\Carbon::parse($detail['sertifikat'])->locale('id')->translatedFormat('j M Y')
                : null;
        @endphp
        <x-side-panel class="program-detail-panel" header-class="hd program-detail-heading-row program-detail-panel__header" body-class="program-detail-panel__body" footer-class="program-detail__footer" :body-attributes="['role' => 'region', 'aria-label' => 'Konten detail program', 'tabindex' => '0']" aria-labelledby="program-detail-title">
            <x-slot:header>
                <h2>Detail program</h2>
                <a class="nv program-form__close" href="{{ route('program.index', $q(['detail' => null, 'program' => null, 'buka' => null])) }}" aria-label="Tutup detail"><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /></a>
            </x-slot:header>
            <x-slot:body>
                <section class="program-detail-hero" aria-label="Informasi program">
                    <h2 id="program-detail-title" class="program-detail__title-text">{{ $detail['nama'] }}</h2>
                    <p class="program-detail__partner">{{ $detail['mitra'] }}</p>
                    <div class="program-detail__badges">
                        <span class="tg program-detail__kind {{ $warnaProgramDefault }}">{{ $detail['jenis'] === 'ujk' ? 'UJK' : 'Pelatihan' }}</span>
                        <span class="pill program-detail__status {{ $sKelas }}">{{ $sLabel }}</span>
                        <details class="program-highlight-picker" data-program-color-picker>
                            <summary aria-label="Ubah warna program" title="Ubah warna program">
                                <span class="program-highlight-current {{ $detail['warna'] === null ? $warnaProgramDefault : 'program-color-'.$detail['warna'] }}" aria-hidden="true"></span>
                                <x-heroicon-o-chevron-down class="hero-icon" aria-hidden="true" />
                            </summary>
                            <form method="POST" action="{{ route('program.highlight-color', $detail['id']) }}" class="program-highlight-form" data-program-color-form>
                                @csrf
                                <fieldset>
                                    <legend>Warna balok program</legend>
                                    <p class="mu">Pilih warna untuk menandai program di kalender dan legenda.</p>
                                    <div class="program-color-options">
                                        @foreach (['Kuning muda', 'Kuning', 'Jingga muda', 'Jingga', 'Merah muda', 'Merah', 'Merah jambu muda', 'Merah jambu', 'Cokelat muda', 'Abu-abu muda', 'Abu-abu', 'Biru', 'Ungu', 'Lavender', 'Hijau toska', 'Abu-abu tua'] as $color => $colorName)
                                            <button type="submit" name="highlight_color" value="{{ $color }}" class="program-highlight-swatch program-color-{{ $color }}" title="{{ $colorName }}" aria-label="{{ $colorName }}" aria-pressed="{{ $detail['warna'] === $color ? 'true' : 'false' }}">@if ($detail['warna'] === $color)<x-heroicon-o-check class="hero-icon" aria-hidden="true" />@endif</button>
                                        @endforeach
                                    </div>
                                    <button type="submit" name="highlight_color" value="" class="nv">Reset warna</button>
                                </fieldset>
                            </form>
                        </details>
                    </div>
                </section>
                @if ($jumlahTindakLanjut > 0)
                    <details class="program-follow-up">
                        <summary aria-label="Lihat {{ $jumlahTindakLanjut }} tindak lanjut program">
                            <span class="program-follow-up__dot" aria-hidden="true"></span>
                            <span>Perlu tindak lanjut</span>
                            <b>{{ $jumlahTindakLanjut }}</b>
                            <x-heroicon-o-chevron-down class="hero-icon" aria-hidden="true" />
                        </summary>
                        <ul>
                            @if ($detail['pembayaran_status'] !== 'Lunas')
                                <li><x-heroicon-o-banknotes class="hero-icon" aria-hidden="true" /><span>{{ $detail['pembayaran_status'] === 'Belum diatur' ? 'Pembayaran mitra belum diatur' : 'Pembayaran mitra belum lunas' }}</span><button class="program-section-action" type="button" data-program-navigation="{{ $urlKelolaPembayaran }}">Kelola<x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></button></li>
                            @endif
                            @if ($honorBelumDibayar > 0)
                                <li><x-heroicon-o-clock class="hero-icon" aria-hidden="true" /><span>{{ $honorBelumDibayar }} honor petugas belum dibayar</span><button class="program-section-action" type="button" data-program-navigation="{{ $urlKelolaPembayaran }}">Kelola<x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></button></li>
                            @endif
                            @if ($sertifikatBelumLengkap)
                                <li><x-heroicon-o-academic-cap class="hero-icon" aria-hidden="true" /><span>Tanggal sertifikat belum diisi</span><button class="program-section-action" type="button" data-program-navigation="{{ $urlEditProgram }}#fsr">Lengkapi<x-heroicon-o-arrow-right class="hero-icon" aria-hidden="true" /></button></li>
                            @endif
                        </ul>
                    </details>
                @endif
                <dl class="program-detail-schedule" aria-label="Jadwal program">
                    <x-program.detail-row icon="calendar-days" label="Periode" :value="$rentangDetail" />
                    <x-program.detail-row icon="clock" label="Jam" :value="$jamDetail" />
                    <x-program.detail-row icon="map-pin" label="Lokasi" :value="$detail['lokasi']" />
                    @if ($detail['google_place_id'])
                        <a class="nv" href="https://www.google.com/maps/search/?api=1&amp;query=Google+Maps&amp;query_place_id={{ urlencode($detail['google_place_id']) }}" target="_blank" rel="noopener noreferrer">Buka lokasi di Google Maps</a>
                    @endif
                </dl>
                <section class="program-payment-section" aria-labelledby="program-payment-title">
                    <div class="program-payment-heading">
                        <b id="program-payment-title">Pembayaran mitra</b>
                        <button class="program-section-action" type="button" data-program-navigation="{{ $urlKelolaPembayaran }}">Kelola</button>
                    </div>
                    <div class="program-detail-financial-grid">
                        <div><small>Nilai kontrak</small><b>{{ $detail['nilai_kontrak'] === null ? 'Belum diatur' : 'Rp '.number_format($detail['nilai_kontrak'], 0, ',', '.') }}</b></div>
                        <div><small>Sudah dibayar</small><b>Rp {{ number_format($detail['total_terbayar'], 0, ',', '.') }}</b></div>
                        <div><small>Sisa pembayaran</small><b>{{ $detail['sisa_pembayaran'] === null ? '—' : 'Rp '.number_format($detail['sisa_pembayaran'], 0, ',', '.') }}</b></div>
                    </div>
                    @if ($detail['nilai_kontrak'] !== null)
                        <div class="program-payment-progress-row">
                            <progress class="program-payment-progress" value="{{ $pembayaranProgress }}" max="100" aria-label="Realisasi pembayaran mitra"></progress>
                            <span>{{ $pembayaranProgress }}%</span>
                        </div>
                    @endif
                    <div class="program-payment-status">
                        <span class="tg {{ $detail['pembayaran_status'] === 'Lunas' ? 'ok' : ($detail['pembayaran_status'] === 'Baru DP' ? 'pl' : 'wt') }}">{{ $detail['pembayaran_status'] }}</span>
                    </div>
                </section>
                <section class="program-honor-section" aria-labelledby="program-honor-title">
                    <div class="program-honor-heading">
                        <div><b id="program-honor-title">{{ $detail['jenis'] === 'ujk' ? 'Asesor' : 'Instruktur' }} &amp; honor</b><span class="mu">{{ $detail['jumlah_petugas'] }} petugas</span></div>
                        <button class="program-section-action" type="button" data-program-navigation="{{ $urlKelolaPembayaran }}">Kelola</button>
                    </div>
                    <div class="program-detail-financial-grid program-detail-financial-grid--honor">
                        <div><small>Total honor</small><b>Rp {{ number_format($detail['total_honor'], 0, ',', '.') }}</b></div>
                        <div><small>Sudah dibayar</small><b>Rp {{ number_format($honorTerbayar, 0, ',', '.') }}</b></div>
                        <div><small>Sisa honor</small><b>Rp {{ number_format($sisaHonor, 0, ',', '.') }}</b></div>
                    </div>
                    <div class="program-honor-list">
                        @forelse ($detail['petugas_honor'] as $indexPetugas => $petugas)
                            @php $inisialHonor = collect(preg_split('/\s+/', trim($petugas['nama'])))->filter()->take(2)->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode(''); @endphp
                            <div class="program-honor-person">
                                <span class="program-honor-avatar honor-avatar-{{ $indexPetugas % 6 }}">{{ $inisialHonor }}</span>
                                <div class="program-honor-name"><b>{{ $petugas['nama'] }}</b><small>{{ $detail['jenis'] === 'ujk' ? 'Asesor' : 'Instruktur' }}</small></div>
                                <div class="program-honor-amount"><b>Rp {{ number_format($petugas['honor'], 0, ',', '.') }}</b><span class="tg {{ $petugas['status_honor'] === 'terbayar' ? 'ok' : 'wt' }}">{{ $petugas['status_honor'] === 'terbayar' ? 'Dibayar' : 'Belum dibayar' }}</span></div>
                            </div>
                        @empty
                            <p class="program-detail-empty">Belum ada honor yang diatur.</p>
                        @endforelse
                    </div>
                </section>
                <section class="program-certificate-section" aria-labelledby="program-certificate-title">
                    <div class="program-certificate-heading">
                        <div><b id="program-certificate-title">Sertifikat</b><span>{{ $tanggalSertifikat ?? 'Tanggal belum diisi' }}</span><span class="tg {{ $sertifikatBelumLengkap ? 'wt' : 'ok' }}">{{ $sertifikatBelumLengkap ? 'Belum lengkap' : 'Terjadwal' }}</span></div>
                        <button class="program-section-action" type="button" data-program-navigation="{{ $urlEditProgram }}#fsr">{{ $sertifikatBelumLengkap ? 'Lengkapi' : 'Kelola' }}</button>
                    </div>
                </section>
            </x-slot:body>
            <x-slot:footer>
                <a class="btn" href="{{ $urlEditProgram }}">Edit Program</a>
                <form class="program-delete-form" method="POST" action="{{ route('program.destroy', $detail['id']) }}" data-swal-title="Hapus program?" data-swal-confirm="Program ini beserta jadwal petugas, pengaturan pembayaran, termin yang belum lunas, dan honor yang belum dibayar akan dihapus. Data yang sudah lunas tidak dapat dihapus melalui aksi ini." data-swal-confirm-label="Hapus program">
                    @csrf
                    @method('DELETE')
                    <button class="program-delete-trigger" type="submit"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" />Hapus Program</button>
                </form>
            </x-slot:footer>
        </x-side-panel>
    @endif
</div>
@if ($tambah || $editing)
    @vite(['resources/js/rupiah-input.js', 'resources/js/program-form.js'])
@endif
<script>
    const filterMenu = document.querySelector('.program-filter-menu');
    document.addEventListener('wheel', (event) => {
        if (event.ctrlKey || event.deltaY === 0 || Math.abs(event.deltaY) < Math.abs(event.deltaX)) return;
        const target = event.target instanceof Element ? event.target : null;
        const panel = target?.closest('.program-form, .program-detail-panel');
        const body = panel?.querySelector('.program-form__body, .program-detail-panel__body');
        if (!body || body.contains(target)) return;

        const deltaScale = event.deltaMode === WheelEvent.DOM_DELTA_LINE
            ? 16
            : (event.deltaMode === WheelEvent.DOM_DELTA_PAGE ? body.clientHeight : 1);
        event.preventDefault();
        body.scrollTop += event.deltaY * deltaScale;
    }, { passive: false });
    document.addEventListener('click', (event) => {
        const navigationAction = event.target instanceof Element
            ? event.target.closest('[data-program-navigation]')
            : null;
        if (navigationAction) {
            window.location.assign(navigationAction.dataset.programNavigation);
            return;
        }
        if (filterMenu && !filterMenu.contains(event.target)) filterMenu.open = false;
    });
    filterMenu?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            filterMenu.open = false;
            filterMenu.querySelector('summary').focus();
        }
    });
    detailActionsMenu?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            detailActionsMenu.open = false;
            detailActionsMenu.querySelector('summary').focus();
        }
    });
    document.querySelector('.calendar-month-picker')?.addEventListener('change', (event) => {
        event.currentTarget.form?.requestSubmit();
    });
</script>
@endsection

