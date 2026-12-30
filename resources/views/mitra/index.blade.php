@extends('layouts.admin')
@section('title', 'Mitra Kerja')

@section('content')
@php
    $showMitraForm = $editing || request()->boolean('tambah') || $errors->any();
    $mitraFilters = array_filter([
        'q' => $search,
        'status_kontrak' => $contractStatus,
    ], fn (?string $value): bool => $value !== null && $value !== '');
@endphp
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
            <a class="nv mitra-detail-preview__close" href="{{ route('mitra.index', $mitraFilters) }}" aria-label="Tutup preview">&times;</a>
        </div>
        <div class="mitra-detail-preview__program-heading">
            <h3>Program yang diikuti</h3>
            <span class="tg pl">{{ $mitraDetail->programs->count() }} program</span>
        </div>
        @if ($mitraDetail->programs->isNotEmpty())
            <div class="table-wrap mitra-program-preview-wrap" role="region" aria-label="Program milik {{ $mitraDetail->nama }}" tabindex="0">
                <table class="mitra-program-preview-table">
                    <thead><tr><th class="row-number-column">No.</th><th>Program</th><th>Periode</th><th>Jenis</th><th>Status</th></tr></thead>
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
                            <td class="row-number-column">{{ $loop->iteration }}</td><td><a class="mitra-program-preview-link" href="{{ $programDetailUrl }}">{{ $program->nama }}</a></td>
                            <td>{{ $program->tanggal_mulai?->locale('id')->translatedFormat('j M Y') }}@if ($program->tanggal_selesai && $program->tanggal_selesai->toDateString() !== $program->tanggal_mulai?->toDateString()) – {{ $program->tanggal_selesai->locale('id')->translatedFormat('j M Y') }}@endif</td>
                            <td>{{ $program->jenis === 'ujk' ? 'Sertifikasi' : 'Pelatihan' }}</td>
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
        <form id="mitra-reminder-form" method="POST" action="{{ route('mitra.reminders.store') }}" data-preview-url="{{ route('mitra.reminders.preview') }}">
            @csrf
            <input type="hidden" name="q" value="{{ $search }}">
            <input type="hidden" name="status_kontrak" value="{{ $contractStatus }}">
        </form>
        <div class="mitra-reminder-selection" data-mitra-selection hidden aria-live="polite">
            <strong><span data-mitra-selection-count>0</span> mitra dipilih</strong>
            <div>
                <button type="button" class="btn" data-mitra-reminder-preview>Kirim pengingat</button>
                <button type="button" class="nv" data-mitra-selection-cancel>Batal</button>
            </div>
        </div>
        @if (session()->has('mitraReminderResults'))
            <section class="mitra-reminder-results" aria-labelledby="mitra-reminder-results-title" role="status">
                <h3 id="mitra-reminder-results-title">Hasil pengingat WhatsApp</h3>
                <ul>
                    @foreach (session('mitraReminderResults') as $result)
                        <li><strong>{{ $result['mitra'] }}</strong><span>{{ $result['status'] }}</span>@if ($result['reason'])<small>{{ $result['reason'] }}</small>@endif</li>
                    @endforeach
                </ul>
            </section>
        @endif
        <form method="GET" action="{{ route('mitra.index') }}" class="mitra-directory-filters" role="search" aria-label="Cari dan filter mitra">
            @if ($mitraDetail && ! $showMitraForm)<input type="hidden" name="detail" value="{{ $mitraDetail->id }}">@endif
            <input id="mitra-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="Cari mitra atau PIC" aria-label="Cari mitra atau PIC">
            <select name="status_kontrak" aria-label="Filter status kontrak" onchange="this.form.requestSubmit()">
                <option value="" @selected($contractStatus === '')>Semua status kontrak</option>
                <option value="lunas" @selected($contractStatus === 'lunas')>Lunas</option>
                <option value="belum_lunas" @selected($contractStatus === 'belum_lunas')>Belum lunas</option>
                <option value="belum_ada" @selected($contractStatus === 'belum_ada')>Belum ada kontrak</option>
            </select>
            <a class="mitra-filter-reset" href="{{ route('mitra.index') }}">Reset</a>
        </form>
        <div class="table-wrap"><table class="mitra-directory-table">
            <thead><tr><th class="mitra-selection-column"><input type="checkbox" data-mitra-select-all aria-label="Pilih semua mitra belum lunas yang tampil"></th><th class="row-number-column">No.</th><th>Mitra</th><th>PIC</th><th>Program</th><th>Status kontrak</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($daftarMitra as $mitra)
                @php
                    $programTypes = $mitra->programs->pluck('jenis')->unique()
                        ->sortBy(fn (string $jenis): int => $jenis === 'ujk' ? 1 : 0)
                        ->values();
                    $mitraWhatsappNumber = preg_replace('/\D+/', '', $mitra->whatsapp ?? '');
                    if (str_starts_with($mitraWhatsappNumber, '0')) {
                        $mitraWhatsappNumber = '62'.substr($mitraWhatsappNumber, 1);
                    } elseif (str_starts_with($mitraWhatsappNumber, '8')) {
                        $mitraWhatsappNumber = '62'.$mitraWhatsappNumber;
                    }
                @endphp
                @php $mitraIsSelected = $mitraDetail?->is($mitra) ?? false; $mitraDetailUrl = route('mitra.index', $mitraIsSelected ? $mitraFilters : array_merge($mitraFilters, ['detail' => $mitra->id])); @endphp
                <tr class="mitra-clickable-row {{ $mitraIsSelected ? 'is-selected' : '' }}" data-mitra-row data-detail-url="{{ $mitraDetailUrl }}" tabindex="0" aria-label="{{ $mitraIsSelected ? 'Tutup detail' : 'Lihat program' }} {{ $mitra->nama }}">
                    <td class="mitra-selection-column"><input type="checkbox" name="mitra_ids[]" value="{{ $mitra->id }}" form="mitra-reminder-form" data-mitra-select aria-label="Pilih {{ $mitra->nama }}" @disabled($mitra->contract_status !== 'belum_lunas') @if ($mitra->contract_status !== 'belum_lunas') title="{{ $mitra->contract_status === 'lunas' ? 'Kontrak mitra sudah lunas.' : 'Mitra belum memiliki kontrak pembayaran.' }}" @endif></td><td class="row-number-column">{{ $loop->iteration }}</td>
                    <td><a class="mitra-name-link {{ $mitraIsSelected ? 'is-selected' : '' }}" href="{{ $mitraDetailUrl }}" aria-expanded="{{ $mitraIsSelected ? 'true' : 'false' }}">{{ $mitra->nama }}</a><div class="mu">{{ $mitra->jenis }}</div><div class="mu mitra-address" title="{{ $mitra->alamat ?: 'Alamat belum diisi' }}">{{ $mitra->alamat ?: 'Alamat belum diisi' }}</div></td>
                    <td>{{ $mitra->pic ?: '—' }}<div class="mitra-contact-whatsapp"><span class="mu">WA: {{ $mitra->whatsapp ?: '—' }}</span>
                        @if ($mitraWhatsappNumber !== '')
                            <a class="mitra-whatsapp-link" href="https://wa.me/{{ $mitraWhatsappNumber }}" target="_blank" rel="noopener noreferrer" aria-label="Chat WhatsApp {{ $mitra->nama }}" title="Chat WhatsApp"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.1 11.7a8.1 8.1 0 0 1-12 7.1L4 20l1.2-4A8.1 8.1 0 1 1 20.1 11.7Z" /><path d="M9 8.4c.2-.4.4-.4.7-.4h.5c.2 0 .4.1.5.4l.7 1.7c.1.2.1.4-.1.6l-.5.6c-.2.2-.2.4-.1.6.5.9 1.2 1.6 2.1 2.1.2.1.4.1.6-.1l.7-.8c.2-.2.4-.2.6-.1l1.6.8c.2.1.3.3.3.5 0 .4-.2 1-.6 1.3-.4.4-1 .6-1.5.6-1 0-2.3-.5-3.6-1.7-1.5-1.3-2.4-2.9-2.5-4 0-.8.3-1.5.6-2.1Z" /></svg></a>
                        @endif
                    </div></td>
                    <td class="mitra-program-types">@forelse($programTypes as $jenis)<span class="tg {{ $jenis === 'ujk' ? 'uj' : 'pl' }}">{{ $jenis === 'ujk' ? 'Sertifikasi' : 'Pelatihan' }}</span>@empty<span class="mu">Belum ada</span>@endforelse</td>
                    <td class="mitra-contract-status">
                        @if ($mitra->contract_status === 'lunas')
                            <span class="tg ok">Lunas</span>
                        @elseif ($mitra->contract_status === 'belum_lunas')
                            <span class="tg wt">Belum lunas</span>
                            <small>Sisa kontrak</small>
                            <strong>Rp{{ number_format((float) $mitra->contract_unpaid_amount, 0, ',', '.') }}</strong>
                        @else
                            <span class="tg wt">Belum ada kontrak</span>
                        @endif
                    </td>
                    <td><div class="lg"><a class="nv" href="{{ route('mitra.index', ['edit' => $mitra->id]) }}" title="Edit mitra" aria-label="Edit mitra"><x-heroicon-o-pencil-square class="hero-icon" aria-hidden="true" /></a>
                        <form method="POST" action="{{ route('mitra.destroy', $mitra) }}" data-swal-title="Hapus mitra?" data-swal-confirm="Mitra {{ $mitra->nama }} akan dihapus. Tindakan ini tidak dapat dibatalkan." data-swal-confirm-label="Hapus mitra">@csrf @method('DELETE')<button class="nv danger-action" type="submit" title="Hapus mitra" aria-label="Hapus mitra"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></button></form></div></td>
                </tr>
            @empty<tr><td colspan="7" class="mu">{{ $search !== '' || $contractStatus !== '' ? 'Tidak ada mitra yang cocok dengan filter.' : 'Belum ada data mitra. Tambahkan mitra melalui formulir.' }}</td></tr>@endforelse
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
<dialog class="mitra-reminder-dialog" data-mitra-reminder-dialog aria-labelledby="mitra-reminder-dialog-title">
    <div class="mitra-reminder-dialog__heading">
        <div><span class="mitra-detail-preview__eyebrow">Konfirmasi pengiriman</span><h2 id="mitra-reminder-dialog-title">Pratinjau pengingat tunggakan</h2></div>
        <button type="button" class="nv" data-mitra-reminder-close aria-label="Tutup dialog">&times;</button>
    </div>
    <p class="mu" data-mitra-reminder-dialog-message>Periksa penerima dan isi pesan sebelum dikirim.</p>
    <div class="mitra-reminder-dialog__results" data-mitra-reminder-results aria-live="polite"></div>
    <div class="mitra-reminder-dialog__actions">
        <button type="button" class="nv" data-mitra-reminder-close>Batal</button>
        <button type="submit" class="btn" form="mitra-reminder-form" data-mitra-reminder-confirm disabled>Kirim pengingat</button>
    </div>
</dialog>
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
            if (event.target.closest('a, button, form, input, select, label')) return;
            window.location.assign(row.dataset.detailUrl);
        });

        row.addEventListener('keydown', event => {
            if (event.target !== row || (event.key !== 'Enter' && event.key !== ' ')) return;
            event.preventDefault();
            window.location.assign(row.dataset.detailUrl);
        });
    });

    const mitraReminderForm = document.querySelector('#mitra-reminder-form');
    const mitraSelectionBar = document.querySelector('[data-mitra-selection]');
    const mitraSelectionCount = document.querySelector('[data-mitra-selection-count]');
    const mitraSelectAll = document.querySelector('[data-mitra-select-all]');
    const mitraSelectBoxes = [...document.querySelectorAll('[data-mitra-select]')];
    const mitraReminderDialog = document.querySelector('[data-mitra-reminder-dialog]');
    const mitraReminderResults = document.querySelector('[data-mitra-reminder-results]');
    const mitraReminderConfirm = document.querySelector('[data-mitra-reminder-confirm]');
    const selectedMitraBoxes = () => mitraSelectBoxes.filter(checkbox => checkbox.checked && ! checkbox.disabled);

    const updateMitraSelection = () => {
        const selectedCount = selectedMitraBoxes().length;
        mitraSelectionCount.textContent = String(selectedCount);
        mitraSelectionBar.hidden = selectedCount === 0;
        mitraSelectAll.checked = selectedCount > 0 && selectedCount === mitraSelectBoxes.filter(checkbox => ! checkbox.disabled).length;
        mitraSelectAll.indeterminate = selectedCount > 0 && ! mitraSelectAll.checked;
        mitraSelectAll.disabled = mitraSelectBoxes.every(checkbox => checkbox.disabled);
    };

    const clearMitraSelection = () => {
        mitraSelectBoxes.forEach(checkbox => {
            checkbox.checked = false;
        });
        updateMitraSelection();
    };

    const appendMitraReminderResult = (result) => {
        const card = document.createElement('article');
        card.className = 'mitra-reminder-preview-item';

        const heading = document.createElement('div');
        heading.className = 'mitra-reminder-preview-item__heading';
        const name = document.createElement('strong');
        name.textContent = result.name;
        const status = document.createElement('span');
        status.textContent = result.status === 'ready' ? 'Siap dikirim' : result.status === 'retry' ? 'Percobaan gagal, bisa dicoba lagi' : result.status === 'already_reminded' ? 'Sudah diingatkan hari ini' : 'Dilewati';
        heading.append(name, status);
        card.append(heading);

        const contact = document.createElement('p');
        contact.textContent = `PIC: ${result.pic} · WA: ${result.number} · Sisa tagihan: Rp${new Intl.NumberFormat('id-ID').format(result.amount)}`;
        card.append(contact);

        if (result.reason) {
            const reason = document.createElement('small');
            reason.textContent = result.reason;
            card.append(reason);
        }

        if (result.message) {
            const message = document.createElement('pre');
            message.textContent = result.message;
            card.append(message);
        }

        mitraReminderResults.append(card);
    };

    mitraSelectBoxes.forEach(checkbox => checkbox.addEventListener('change', updateMitraSelection));
    mitraSelectAll.addEventListener('change', () => {
        mitraSelectBoxes.forEach(checkbox => {
            if (! checkbox.disabled) checkbox.checked = mitraSelectAll.checked;
        });
        updateMitraSelection();
    });

    document.querySelector('[data-mitra-selection-cancel]').addEventListener('click', clearMitraSelection);
    document.querySelectorAll('.mitra-directory-filters input, .mitra-directory-filters select').forEach(input => {
        input.addEventListener('input', clearMitraSelection);
        input.addEventListener('change', clearMitraSelection);
    });

    document.querySelector('[data-mitra-reminder-preview]').addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        button.textContent = 'Menyiapkan pratinjau…';
        mitraReminderResults.replaceChildren();
        mitraReminderConfirm.disabled = true;
        document.querySelector('[data-mitra-reminder-dialog-message]').textContent = 'Server sedang memeriksa ulang status kontrak, nomor WA, dan pengingat hari ini.';
        mitraReminderDialog.showModal();

        try {
            const response = await fetch(mitraReminderForm.dataset.previewUrl, {
                method: 'POST',
                body: new FormData(mitraReminderForm),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (! response.ok) throw new Error('Pratinjau gagal dimuat. Muat ulang halaman lalu coba lagi.');

            const payload = await response.json();
            let sendableCount = 0;
            payload.results.forEach(result => {
                appendMitraReminderResult(result);
                if (result.status === 'ready' || result.status === 'retry') sendableCount++;
            });
            document.querySelector('[data-mitra-reminder-dialog-message]').textContent = sendableCount > 0
                ? `${sendableCount} pengingat siap diproses. Setiap PIC hanya menerima rincian mitranya sendiri.`
                : 'Tidak ada pengingat yang bisa dikirim dari pilihan ini.';
            mitraReminderConfirm.disabled = sendableCount === 0;
        } catch (error) {
            document.querySelector('[data-mitra-reminder-dialog-message]').textContent = error.message;
        } finally {
            button.disabled = false;
            button.textContent = 'Kirim pengingat';
        }
    });

    document.querySelectorAll('[data-mitra-reminder-close]').forEach(button => button.addEventListener('click', () => mitraReminderDialog.close()));
    mitraReminderDialog.addEventListener('click', event => {
        if (event.target === mitraReminderDialog) mitraReminderDialog.close();
    });
    mitraReminderForm.addEventListener('submit', () => {
        mitraReminderConfirm.disabled = true;
        mitraReminderConfirm.textContent = 'Memasukkan ke antrean…';
    });
    updateMitraSelection();
</script>
@endsection
