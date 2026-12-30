@extends('layouts.admin')
@section('title', 'Petugas')

@section('content')
@php
    $showPetugasForm = $editing || request()->boolean('tambah') || $errors->any();
    $activeFilters = array_filter([
        'q' => $search,
        'status_honor' => $statusHonor,
        'peran' => $peran,
    ], fn (?string $value): bool => $value !== null && $value !== '');
@endphp
<div class="hd"><div><h1>Petugas</h1><p class="page-description">Kelola instruktur, asesor, kontak, dan akses akun.</p></div>@unless($showPetugasForm)<a class="btn" href="{{ route('petugas.index', ['tambah' => 1]) }}">+ Tambah petugas</a>@endunless</div>
@if ($petugasDetail && ! $showPetugasForm)
    @php
        $programCount = $petugasDetail->programs->count();
        $totalHonor = $petugasDetail->programs->sum(fn ($program): float => (float) $program->pivot->honor);
        $paidHonor = $petugasDetail->programs->where('pivot.status_honor', 'terbayar')->sum(fn ($program): float => (float) $program->pivot->honor);
        $unpaidPrograms = $petugasDetail->programs->where('pivot.status_honor', 'belum');
        $unpaidHonor = $unpaidPrograms->sum(fn ($program): float => (float) $program->pivot->honor);
        $unpaidProgramCount = $unpaidPrograms->count();
        $filteredProgramCount = $petugasPrograms->count();
        $initials = collect(preg_split('/\s+/', trim($petugasDetail->nama)))
            ->filter()
            ->take(2)
            ->map(fn ($word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    @endphp
    <section id="petugas-detail-card" class="card petugas-detail-card" aria-labelledby="petugas-detail-title">
        <div class="petugas-detail-identity">
            <div class="petugas-detail-avatar" aria-hidden="true">{{ $initials }}</div>
            <div class="petugas-detail-person">
                <h2 id="petugas-detail-title">{{ $petugasDetail->nama }}</h2>
                <div class="petugas-role-badges">@foreach ($petugasDetail->peranList() as $peran)<span class="petugas-role-badge petugas-role-badge--{{ $peran }}">{{ ucfirst($peran) }}</span>@endforeach</div>
                <p class="petugas-detail-contact">
                    @if ($petugasDetail->kontak)<x-heroicon-o-phone class="hero-icon" aria-hidden="true" />{{ $petugasDetail->formattedKontak() }}@else Belum ada nomor kontak @endif
                </p>
                <span class="petugas-detail-status {{ $petugasDetail->user_id ? 'is-active' : 'is-inactive' }}">{{ $petugasDetail->user_id ? 'Aktif' : 'Belum ada akun' }}</span>
            </div>
        </div>
        <div class="petugas-detail-summary" aria-label="Ringkasan program dan honor">
            <div class="petugas-detail-stat petugas-detail-stat--program"><span class="petugas-detail-stat-icon"><x-heroicon-o-calendar-days class="hero-icon" aria-hidden="true" /></span><strong>{{ number_format($programCount) }}</strong><span>Total Program</span></div>
            <div class="petugas-detail-stat petugas-detail-stat--total"><span class="petugas-detail-stat-icon"><x-heroicon-o-wallet class="hero-icon" aria-hidden="true" /></span><strong>Rp{{ number_format($totalHonor, 0, ',', '.') }}</strong><span>Total Honor</span></div>
            <div class="petugas-detail-stat petugas-detail-stat--paid"><span class="petugas-detail-stat-icon"><x-heroicon-o-check-circle class="hero-icon" aria-hidden="true" /></span><strong>Rp{{ number_format($paidHonor, 0, ',', '.') }}</strong><span>Sudah Dibayar</span></div>
            <div class="petugas-detail-stat petugas-detail-stat--unpaid"><span class="petugas-detail-stat-icon"><x-heroicon-o-clock class="hero-icon" aria-hidden="true" /></span><strong>Rp{{ number_format($unpaidHonor, 0, ',', '.') }}</strong><span>Belum Dibayar</span><small>{{ number_format($unpaidProgramCount) }} program</small></div>
        </div>
        <div class="petugas-detail-programs">
            <div class="petugas-detail-programs-heading">
                <h3><span class="petugas-detail-programs-icon"><x-heroicon-o-list-bullet class="hero-icon" aria-hidden="true" /></span>Program yang Diikuti</h3>
                <div class="petugas-detail-programs-controls">
                    @if ($filteredProgramCount > 3)
                        <button type="button" class="petugas-program-toggle" data-program-toggle aria-expanded="false" aria-controls="petugas-program-rows">
                            <span data-program-toggle-label>Lihat Semua Program</span>
                            <x-heroicon-o-chevron-down class="hero-icon petugas-program-chevron petugas-program-chevron--down" aria-hidden="true" />
                            <x-heroicon-o-chevron-up class="hero-icon petugas-program-chevron petugas-program-chevron--up" aria-hidden="true" />
                        </button>
                    @endif
                </div>
            </div>
            @if ($filteredProgramCount > 0)
                <div class="table-wrap petugas-program-table-wrap" role="region" aria-label="Daftar program {{ $petugasDetail->nama }}" tabindex="0">
                    <table class="petugas-program-table">
                        <colgroup><col class="petugas-program-col--number"><col class="petugas-program-col--name"><col class="petugas-program-col--date"><col class="petugas-program-col--honor"><col class="petugas-program-col--status"></colgroup>
                        <thead><tr><th class="row-number-column">No.</th><th>Program</th><th>Tanggal</th><th>Honor</th><th>Status</th></tr></thead>
                        <tbody id="petugas-program-rows">
                            @foreach ($petugasPrograms as $program)
                                <tr
                                    @if ($loop->iteration > 3) data-extra-program hidden @endif
                                    data-payment-row data-payment-url="{{ route('pembayaran.index', ['program_id' => $program->id]) }}" tabindex="0" aria-label="Buka pembayaran untuk {{ $program->nama }}"
                                >
                                    <td class="row-number-column">{{ $loop->iteration }}</td><td><strong>{{ $program->nama }}</strong></td>
                                    <td>{{ $program->tanggal_mulai?->locale('id')->translatedFormat('j M Y') }}@if ($program->tanggal_selesai && $program->tanggal_selesai->toDateString() !== $program->tanggal_mulai?->toDateString()) – {{ $program->tanggal_selesai->locale('id')->translatedFormat('j M Y') }}@endif</td>
                                    <td>Rp{{ number_format((float) $program->pivot->honor, 0, ',', '.') }}</td>
                                    <td>
                                        <a class="tg {{ $program->pivot->status_honor === 'terbayar' ? 'ok' : 'wt' }} petugas-program-detail-link" href="{{ route('pembayaran.index', ['program_id' => $program->id]) }}">{{ $program->pivot->status_honor === 'terbayar' ? 'Lunas' : 'Belum dibayar' }}</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="mu petugas-detail-empty">{{ $statusHonor === '' ? 'Belum ada program yang diikuti.' : 'Tidak ada program dengan status honor tersebut.' }}</p>
            @endif
        </div>
    </section>
@endif
<div class="row row--with-form">
    <section class="card directory-card" style="flex:1.5;min-width:0">
        <form class="petugas-directory-filters" method="GET" action="{{ route('petugas.index') }}" role="search" aria-label="Cari dan filter petugas">
            @if ($petugasDetail && ! $showPetugasForm)<input type="hidden" name="detail" value="{{ $petugasDetail->id }}">@endif
            <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari nama atau no. HP" aria-label="Cari nama atau nomor HP">
            <select id="petugas-directory-status-filter" name="status_honor" aria-label="Filter status honor" onchange="this.form.requestSubmit()">
                <option value="" @selected($statusHonor === '')>Semua status honor</option>
                <option value="belum" @selected($statusHonor === 'belum')>Belum dibayar</option>
                <option value="terbayar" @selected($statusHonor === 'terbayar')>Sudah dibayar</option>
                <option value="belum_ada" @selected($statusHonor === 'belum_ada')>Belum ada honor</option>
            </select>
            <select name="peran" aria-label="Filter peran" onchange="this.form.requestSubmit()">
                <option value="" @selected($peran === '')>Semua peran</option>
                <option value="instruktur" @selected($peran === 'instruktur')>Instruktur</option>
                <option value="asesor" @selected($peran === 'asesor')>Asesor</option>
            </select>
            <a class="petugas-filter-reset" href="{{ route('petugas.index') }}">Reset</a>
        </form>
        <div class="table-wrap" role="region" aria-label="Daftar petugas" tabindex="0"><table>
            <thead><tr><th class="row-number-column">No.</th><th>Nama</th><th>Peran</th><th>No. HP</th><th>Akun</th><th>Status honor</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse ($petugasList as $petugas)
                <tr class="petugas-clickable-row {{ $petugasDetail?->is($petugas) ? 'is-selected' : '' }}" data-petugas-row data-detail-url="{{ route('petugas.index', $petugasDetail?->is($petugas) ? $activeFilters : array_merge($activeFilters, ['detail' => $petugas->id])) }}" tabindex="0" aria-label="Buka detail {{ $petugas->nama }}">
                    <td class="row-number-column">{{ $loop->iteration }}</td><td><a class="petugas-name-link {{ $petugasDetail?->is($petugas) ? 'is-selected' : '' }}" href="{{ route('petugas.index', $petugasDetail?->is($petugas) ? $activeFilters : array_merge($activeFilters, ['detail' => $petugas->id])) }}" aria-expanded="{{ $petugasDetail?->is($petugas) ? 'true' : 'false' }}" aria-controls="petugas-detail-card">{{ $petugas->nama }}</a></td><td><div class="petugas-role-badges">@foreach($petugas->peranList() as $peran)<span class="petugas-role-badge petugas-role-badge--{{ $peran }}">{{ ucfirst($peran) }}</span>@endforeach</div></td><td>{{ $petugas->formattedKontak() ?: '—' }}</td><td>{{ $petugas->user_id ? 'Aktif' : 'Belum dibuat' }}</td>
                    <td class="petugas-directory-honor">
                        @if ($petugas->unpaid_program_count > 0)
                            <span class="tg wt">Belum dibayar</span>
                            <strong>Rp{{ number_format((float) $petugas->unpaid_honor_total, 0, ',', '.') }}</strong>
                            <small>{{ number_format($petugas->unpaid_program_count) }} program</small>
                        @elseif ($petugas->paid_program_count > 0)
                            <span class="tg ok">Sudah dibayar</span>
                        @else
                            <span class="mu">Belum ada honor</span>
                        @endif
                    </td>
                    <td><div class="lg"><a class="nv" href="{{ route('petugas.index', ['edit' => $petugas->id]) }}" title="Edit {{ $petugas->nama }}" aria-label="Edit petugas {{ $petugas->nama }}"><x-heroicon-o-pencil-square class="hero-icon" aria-hidden="true" /></a>
                        <form method="POST" action="{{ route('petugas.destroy', $petugas) }}" data-swal-title="Hapus petugas?" data-swal-confirm="Petugas {{ $petugas->nama }} akan dihapus. Tindakan ini tidak dapat dibatalkan." data-swal-confirm-label="Hapus petugas">
    @csrf 
    @method('DELETE')
    <button class="nv danger-action" type="submit" title="Hapus {{ $petugas->nama }}" aria-label="Hapus petugas {{ $petugas->nama }}">
        <x-heroicon-o-trash class="hero-icon" aria-hidden="true" />
    </button>
</form></div></td>
                </tr>
            @empty
                <tr><td colspan="7" class="mu">{{ $statusHonor === '' ? 'Belum ada data petugas.' : 'Tidak ada petugas dengan status honor tersebut.' }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </section>
    @if($showPetugasForm)
    <x-side-panel class="directory-form" :form-action="$editing ? route('petugas.update', $editing) : route('petugas.store')" form-class="directory-form__form" header-class="directory-form__heading" body-class="directory-form__body" footer-class="directory-form__actions" :spoof-method="$editing ? 'PUT' : null">
        <x-slot:header><h2>{{ $editing ? 'Edit petugas' : 'Tambah petugas' }}</h2><a class="program-form__close" href="{{ route('petugas.index') }}" aria-label="Tutup formulir">&times;</a></x-slot:header>
        <x-slot:body>
            <fieldset class="form-section"><legend>Data petugas</legend>
                <div class="f"><label for="nama">Nama</label><input id="nama" name="nama" value="{{ old('nama', $editing?->nama) }}" required maxlength="150"></div>
                @php $selectedRoles = old('peran', $editing?->peranList() ?? []); @endphp
                <div class="f"><span class="form-label">Peran</span><div class="petugas-roles">
                    <label><input type="checkbox" name="peran[]" value="instruktur" @checked(in_array('instruktur', $selectedRoles, true))><span>Instruktur</span></label>
                    <label><input type="checkbox" name="peran[]" value="asesor" @checked(in_array('asesor', $selectedRoles, true))><span>Asesor</span></label>
                </div>@error('peran')<small class="field-error">{{ $message }}</small>@enderror @error('peran.*')<small class="field-error">{{ $message }}</small>@enderror</div>
                <div class="f"><label for="kontak">No. WhatsApp</label><input id="kontak" name="kontak" type="tel" inputmode="numeric" value="{{ old('kontak', $editing?->formattedKontak()) }}" maxlength="20" autocomplete="tel"><small class="mu">Nomor Indonesia otomatis disimpan dengan awalan 62.</small>@error('kontak')<small class="field-error">{{ $message }}</small>@enderror</div>
            </fieldset>
            <fieldset class="form-section"><legend>Akun untuk melihat jadwal</legend>
                <div class="f"><label for="email">Email login</label><input id="email" name="email" type="email" value="{{ old('email', $editing?->user?->email) }}" maxlength="255" autocomplete="username" @required(! $editing)></div>
                <div class="f"><label for="password">{{ $editing?->user ? 'Password baru (opsional)' : 'Password' }}</label><input id="password" name="password" type="password" minlength="8" autocomplete="new-password" @required(! $editing) placeholder="Minimal 8 karakter"></div>
                <p class="mu">Petugas masuk melalui <a href="{{ route('petugas.login') }}">halaman login</a> untuk melihat program yang ditugaskan.</p>
            </fieldset>
        @foreach($errors->all() as $error)<p class="mu" style="color:#9B1C1C">{{ $error }}</p>@endforeach
        </x-slot:body>
        <x-slot:footer><button class="btn" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan petugas' }}</button><a class="nv" href="{{ route('petugas.index') }}">Batal</a></x-slot:footer>
    </x-side-panel>
    @endif
</div>
<script>
    const phoneInput = document.getElementById('kontak');
    if (phoneInput) {
        const formatPhone = (value) => value.replace(/\D/g, '').replace(/(\d{4})(?=\d)/g, '$1-');
        const displayNumber = phoneInput.value.replace(/\D/g, '').replace(/^62/, '0');
        phoneInput.value = formatPhone(displayNumber);
        phoneInput.addEventListener('input', () => {
            phoneInput.value = formatPhone(phoneInput.value);
        });
    }

    document.querySelectorAll('[data-petugas-row]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button, form, input, select, textarea, label')) {
                return;
            }

            window.location.assign(row.dataset.detailUrl);
        });

        row.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.assign(row.dataset.detailUrl);
            }
        });
    });

    document.querySelectorAll('[data-program-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            if (button.disabled) {
                return;
            }

            const opening = button.getAttribute('aria-expanded') !== 'true';
            const tableWrap = button.closest('.petugas-detail-programs').querySelector('.petugas-program-table-wrap');
            const extraRows = tableWrap.querySelectorAll('[data-extra-program]');

            if (! tableWrap.dataset.previewHeight) {
                tableWrap.dataset.previewHeight = String(tableWrap.scrollHeight);
            }

            button.disabled = true;
            tableWrap.style.maxHeight = `${tableWrap.offsetHeight}px`;
            tableWrap.classList.add('is-sliding');
            tableWrap.offsetHeight;

            if (opening) {
                extraRows.forEach((row) => {
                    row.hidden = false;
                });
            }

            button.setAttribute('aria-expanded', String(opening));
            button.querySelector('[data-program-toggle-label]').textContent = opening ? 'Tampilkan Lebih Sedikit' : 'Lihat Semua Program';

            const finishAnimation = () => {
                window.clearTimeout(animationTimeout);
                tableWrap.removeEventListener('transitionend', onTransitionEnd);

                if (! opening) {
                    extraRows.forEach((row) => {
                        row.hidden = true;
                    });
                }

                tableWrap.style.maxHeight = '';
                tableWrap.classList.remove('is-sliding');
                button.disabled = false;
            };

            const onTransitionEnd = (event) => {
                if (event.target === tableWrap && event.propertyName === 'max-height') {
                    finishAnimation();
                }
            };

            tableWrap.addEventListener('transitionend', onTransitionEnd);

            window.requestAnimationFrame(() => {
                tableWrap.style.maxHeight = opening ? `${tableWrap.scrollHeight}px` : `${tableWrap.dataset.previewHeight}px`;
            });

            const animationTimeout = window.setTimeout(finishAnimation, 300);
        });
    });

    document.querySelectorAll('[data-payment-row]').forEach((row) => {
        row.addEventListener('click', (event) => {
            if (event.target.closest('a, button')) {
                return;
            }

            window.location.assign(row.dataset.paymentUrl);
        });

        row.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.assign(row.dataset.paymentUrl);
            }
        });
    });
</script>
@endsection
