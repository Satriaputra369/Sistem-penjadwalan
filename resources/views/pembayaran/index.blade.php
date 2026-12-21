@extends('layouts.admin')
@section('title', 'Pembayaran')

@section('content')
<div class="hd payment-page-heading">
    @if($showProgramList)
        <div><h1>Biaya &amp; Pembayaran</h1><p class="page-description">Pantau biaya program, termin pembayaran, dan honor petugas.</p></div>
    @else
        <div class="payment-breadcrumb"><a class="nv" href="{{ route('pembayaran.index', collect(request()->query())->except('program_id')->all()) }}">Kembali ke daftar</a><span aria-hidden="true">/</span><div><h1>{{ $program?->nama ?? 'Pembayaran' }}</h1><p class="page-description">{{ $program?->mitra?->nama }}</p></div></div>
    @endif
</div>
@if($programNotFound)
    <div class="mu" role="status">Program tidak ditemukan</div>
@endif
@if($showProgramList)
    @if($hasAnyPrograms)
        <form method="GET" action="{{ route('pembayaran.index') }}" class="card payment-program-filters">
            <div><label for="payment-search">Cari program atau mitra</label><input id="payment-search" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="Nama program atau mitra"></div>
            <div><label for="payment-partner-filter">Mitra</label><select id="payment-partner-filter" name="mitra_id"><option value="">Semua mitra</option>@foreach($mitras as $mitra)<option value="{{ $mitra->id }}" @selected($filters['mitra_id'] === (string) $mitra->id)>{{ $mitra->nama }}</option>@endforeach</select></div>
            <div><label for="payment-status-filter">Status pembayaran</label><select id="payment-status-filter" name="status"><option value="">Semua status</option>@foreach($paymentStatusLabels as $statusValue => $statusLabel)<option value="{{ $statusValue }}" @selected($filters['status'] === $statusValue)>{{ $statusLabel }}</option>@endforeach</select></div>
            <div><label for="payment-date-from">Tanggal program dari</label><input id="payment-date-from" type="date" name="dari" value="{{ $filters['dari'] }}"></div>
            <div><label for="payment-date-until">Tanggal program sampai</label><input id="payment-date-until" type="date" name="sampai" value="{{ $filters['sampai'] }}"></div>
            <button class="btn" type="submit">Terapkan filter</button>
        </form>
        <div class="payment-export-actions">
            <div class="payment-export-group"><span>Hasil filter</span><details class="payment-export-menu">
                <summary>Ekspor</summary>
                <div class="payment-export-menu__options">
                    <a href="{{ route('pembayaran.export.filtered', array_merge(request()->query(), ['format' => 'xlsx'])) }}">Excel (.xlsx)</a>
                    <a href="{{ route('pembayaran.export.filtered', array_merge(request()->query(), ['format' => 'csv'])) }}">CSV</a>
                </div>
            </details></div>
            @if($filters['mitra_id'] !== '')
                <div class="payment-export-group"><span>Semua program mitra</span><details class="payment-export-menu">
                    <summary>Ekspor</summary>
                    <div class="payment-export-menu__options">
                        <a href="{{ route('pembayaran.export.partner', ['mitra' => $filters['mitra_id'], 'format' => 'xlsx']) }}">Excel (.xlsx)</a>
                        <a href="{{ route('pembayaran.export.partner', ['mitra' => $filters['mitra_id'], 'format' => 'csv']) }}">CSV</a>
                    </div>
                </details></div>
            @endif
            <a class="payment-export-reset" href="{{ route('pembayaran.index') }}">Reset filter</a>
        </div>
        <section class="card payment-program-list">
            <div class="table-wrap"><table>
                <thead><tr><th>Program</th><th>Mitra</th><th>Tanggal program</th><th>Nilai kontrak</th><th>Sudah diterima</th><th>Sisa tagihan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($programs as $listProgram)
                        @php $detailUrl = route('pembayaran.index', array_merge(request()->query(), ['program_id' => $listProgram->id])); @endphp
                        <tr class="payment-program-row" data-payment-program-row data-href="{{ $detailUrl }}" tabindex="0">
                            <td><a class="payment-program-link" href="{{ $detailUrl }}">{{ $listProgram->nama }}</a></td>
                            <td>{{ $listProgram->mitra?->nama ?? '—' }}</td>
                            <td>{{ $listProgram->tanggal_mulai->format('d/m/Y') }} – {{ $listProgram->tanggal_selesai->format('d/m/Y') }}</td>
                            <td>{{ $listProgram->contract_total !== null ? 'Rp '.number_format((float) $listProgram->contract_total, 0, ',', '.') : '—' }}</td>
                            <td>Rp {{ number_format((float) $listProgram->received_total, 0, ',', '.') }}</td>
                            <td>{{ $listProgram->contract_total !== null ? 'Rp '.number_format((float) $listProgram->remaining_total, 0, ',', '.') : '—' }}</td>
                            <td><span class="tg {{ $listProgram->payment_status === 'lunas' ? 'ok' : ($listProgram->payment_status === 'ada_tunggakan' ? 'wt' : 'pl') }}">{{ $paymentStatusLabels[$listProgram->payment_status] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="mu">Tidak ada program yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="payment-program-pagination">{{ $programs->links() }}</div>
        </section>
    @else
        <section class="card"><p class="mu">Belum ada program. Tambahkan program terlebih dahulu untuk mengatur pembayaran dan honor.</p></section>
    @endif
@elseif(!$program)
    <section class="card"><p class="mu">Belum ada program. Tambahkan program terlebih dahulu untuk mengatur pembayaran dan honor.</p></section>
@else
@if($errors->any())
    <div class="payment-error-summary" id="payment-error-summary" role="alert" tabindex="-1" aria-labelledby="payment-error-title">
        <h2 id="payment-error-title">Periksa data pembayaran</h2>
        <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
@php
    $skemaAktif = (int) old('skema', $pembayaran?->skema ?? 1);
    $skemaLabel = $skema[$skemaAktif] ?? 'Belum diatur';
    $bukaEditBiaya = $errors->hasAny(['skema', 'nilai_kontrak', 'nominal_dp']);
    $nilaiKontrakValue = old('nilai_kontrak', $pembayaran?->nilai_kontrak);
    $nominalDpValue = old('nominal_dp', $pembayaran?->nominal_dp);
    $nilaiKontrakRaw = filled($nilaiKontrakValue) && is_numeric($nilaiKontrakValue) ? number_format((float) $nilaiKontrakValue, 0, '.', '') : '';
    $nominalDpRaw = filled($nominalDpValue) && is_numeric($nominalDpValue) ? number_format((float) $nominalDpValue, 0, '.', '') : '';
    $nilaiKontrakDisplay = $nilaiKontrakRaw !== '' ? number_format((float) $nilaiKontrakRaw, 0, ',', '.') : '';
    $nominalDpDisplay = $nominalDpRaw !== '' ? number_format((float) $nominalDpRaw, 0, ',', '.') : '';
@endphp
<div class="payment-export-actions payment-export-actions--detail">
    <details class="payment-export-menu">
        <summary>Ekspor</summary>
        <div class="payment-export-menu__options">
            <a href="{{ route('pembayaran.export.program', ['program' => $program->id, 'format' => 'xlsx']) }}">Excel (.xlsx)</a>
            <a href="{{ route('pembayaran.export.program', ['program' => $program->id, 'format' => 'csv']) }}">CSV</a>
        </div>
    </details>
    <small class="mu">Ekspor memakai data tersimpan; perubahan yang belum disimpan tidak ikut.</small>
</div>
<form id="pembayaran-form" method="POST" action="{{ route('pembayaran.store') }}" class="row payment-layout" data-program-start="{{ $program->tanggal_mulai->toDateString() }}" data-program-end="{{ $program->tanggal_selesai->toDateString() }}" style="align-items:flex-start;flex-wrap:wrap">
    @csrf
    <input type="hidden" name="program_id" value="{{ $program->id }}">
    <input type="hidden" name="pembayaran_version" value="{{ $pembayaran?->version ?? 0 }}">
    <input type="hidden" name="termin_present" value="1">
    <section class="card payment-card">
        <div class="payment-summary">
            <div class="payment-summary__heading">
                <div><h2>Pembayaran dari mitra</h2><p class="mu">Atur skema untuk membuat termin otomatis. Anda tetap bisa mengubahnya.</p></div>
                <div class="payment-scheme-actions"><span class="payment-scheme-badge">Skema: <b id="payment-scheme-summary">{{ $skemaLabel }}</b></span><button class="nv payment-edit-toggle" id="edit-biaya-toggle" type="button" aria-expanded="{{ $bukaEditBiaya ? 'true' : 'false' }}">{{ $bukaEditBiaya ? 'Tutup' : 'Atur skema' }}</button></div>
            </div>
            <dl class="payment-summary__list">
                <div><dt>Nilai kontrak</dt><dd id="payment-contract-total">{{ $pembayaran ? 'Rp '.number_format((float) $pembayaran->nilai_kontrak, 0, ',', '.') : 'Belum diatur' }}</dd></div>
                <div><dt>Sudah diterima</dt><dd id="payment-received-total">—</dd></div>
                <div><dt>Sisa tagihan</dt><dd id="payment-remaining-total">—</dd></div>
                <div><dt>Total rencana termin</dt><dd id="payment-terms-total">—</dd></div>
            </dl>
            <p id="payment-total-warning" class="payment-total-warning" role="status" hidden></p>
            <div id="edit-biaya-fields" class="payment-summary__edit" @if(!$bukaEditBiaya) hidden @endif>
                <div class="f"><label for="nilai-kontrak">Nilai kontrak</label><div class="currency-input" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input id="nilai-kontrak" class="input-rupiah" type="text" inputmode="numeric" value="{{ $nilaiKontrakDisplay }}" required><input type="hidden" data-rupiah-value name="nilai_kontrak" value="{{ $nilaiKontrakRaw }}"></div></div>
                <fieldset class="payment-scheme-options"><legend class="form-label">Pilih skema pembayaran</legend>
                    @foreach($skema as $value => $label)
                        <label class="payment-scheme-option"><input type="radio" name="skema" value="{{ $value }}" @checked($skemaAktif === (int) $value) required><span>{{ $label }}</span></label>
                    @endforeach
                </fieldset>
                <div class="f" id="dp-field" @if($skemaAktif !== 1) hidden @endif><label for="nominal-dp">Nominal DP</label><div class="currency-input" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input id="nominal-dp" class="input-rupiah" type="text" inputmode="numeric" value="{{ $nominalDpDisplay }}" @disabled($skemaAktif !== 1)><input type="hidden" data-rupiah-value name="nominal_dp" value="{{ $nominalDpRaw }}" @disabled($skemaAktif !== 1)></div></div>
            </div>
        </div>

        <div class="payment-terms-heading">
            <h2>Tagihan / termin mitra</h2>
            <button class="nv" id="add-termin" type="button">+ Tambah termin</button>
        </div>
        <template id="termin-trash-icon"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></template>
        <div class="table-wrap termin-table-wrap"><table class="termin-table"><colgroup><col class="termin-col-name"><col class="termin-col-date"><col class="termin-col-amount"><col class="termin-col-status"><col class="termin-col-date"><col class="termin-col-action"></colgroup><thead><tr><th>Nama termin</th><th>Jatuh tempo</th><th>Nominal</th><th>Status</th><th>Tanggal dibayar</th><th>Aksi</th></tr></thead><tbody id="termin-rows">
        @forelse($termin as $i => $term)
            @php
                $termAmount = $term['nominal'] ?? '';
                $termRaw = filled($termAmount) && is_numeric($termAmount) ? number_format((float) $termAmount, 0, '.', '') : '';
                $termDisplay = $termRaw !== '' ? number_format((float) $termRaw, 0, ',', '.') : '';
            @endphp
            <tr><td data-label="Nama termin"><input type="hidden" name="termin[{{ $i }}][id]" value="{{ $term['id'] ?? '' }}"><input aria-label="Nama termin" name="termin[{{ $i }}][nama]" value="{{ $term['nama'] ?? '' }}" @error("termin.{$i}.nama") aria-invalid="true" aria-describedby="termin-name-error-{{ $i }}" @enderror>@error("termin.{$i}.nama")<small id="termin-name-error-{{ $i }}" class="field-error">{{ $message }}</small>@enderror</td><td data-label="Jatuh tempo"><input aria-label="Jatuh tempo" type="date" name="termin[{{ $i }}][jatuh_tempo]" value="{{ $term['jatuh_tempo'] ?? '' }}"></td><td data-label="Nominal"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Nominal termin dalam rupiah" class="input-rupiah" type="text" inputmode="numeric" value="{{ $termDisplay }}"><input type="hidden" data-rupiah-value name="termin[{{ $i }}][nominal]" value="{{ $termRaw }}"></div></td><td data-label="Status"><select aria-label="Status termin" name="termin[{{ $i }}][status]"><option value="belum" @selected(($term['status'] ?? 'belum') === 'belum')>Belum dibayar</option><option value="lunas" @selected(($term['status'] ?? 'belum') === 'lunas')>Lunas</option></select></td><td data-label="Tanggal dibayar"><input aria-label="Tanggal dibayar" type="date" name="termin[{{ $i }}][tanggal_dibayar]" value="{{ $term['tanggal_dibayar'] ?? '' }}"></td><td data-label="Aksi"><button class="termin-remove" type="button" data-remove-termin aria-label="Hapus termin" title="Hapus termin"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></button></td></tr>
        @empty
            <tr><td data-label="Nama termin"><input aria-label="Nama termin" name="termin[0][nama]"></td><td data-label="Jatuh tempo"><input aria-label="Jatuh tempo" type="date" name="termin[0][jatuh_tempo]"></td><td data-label="Nominal"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Nominal termin dalam rupiah" class="input-rupiah" type="text" inputmode="numeric"><input type="hidden" data-rupiah-value name="termin[0][nominal]"></div></td><td data-label="Status"><select aria-label="Status termin" name="termin[0][status]"><option value="belum">Belum dibayar</option><option value="lunas">Lunas</option></select></td><td data-label="Tanggal dibayar"><input aria-label="Tanggal dibayar" type="date" name="termin[0][tanggal_dibayar]"></td><td data-label="Aksi"><button class="termin-remove" type="button" data-remove-termin aria-label="Hapus termin" title="Hapus termin"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></button></td></tr>
        @endforelse
        </tbody></table></div>
    </section>
    <div class="payment-card__footer payment-form-footer">
        <span id="payment-save-status" role="status" aria-live="polite">Perubahan berlaku setelah disimpan.</span>
        <button class="btn" id="save-payment" type="submit">Simpan perubahan</button>
    </div>

    <section class="card payment-card honor-card">
        <h2>Honor untuk petugas</h2><p class="mu">Pengeluaran kepada petugas, terpisah dari pembayaran mitra.</p>
        <div class="table-wrap"><table class="honor-table"><thead><tr><th>Petugas</th><th>Peran</th><th>Honor</th><th>Status</th><th>Tanggal dibayar</th><th>Aksi</th></tr></thead><tbody>
        @forelse($petugas as $staff)
            @php
                $assignment = $staff->pivot;
                $honorIsPaid = $assignment?->status_honor === 'terbayar' || filled($assignment?->honor_tanggal_dibayar);
                $honorValue = $honorIsPaid ? $assignment->honor : old('honor.'.$staff->id, $assignment?->honor);
                $honorRaw = $honorValue !== null && $honorValue !== '' ? number_format((float) $honorValue, 0, '.', '') : '';
                $honorDisplay = $honorRaw !== '' && (float) $honorRaw !== 0.0 ? number_format((float) $honorRaw, 0, ',', '.') : '';
                $honorStatusValue = $honorIsPaid ? 'terbayar' : old('status_honor.'.$staff->id, $assignment?->status_honor ?? 'belum');
                $honorPaidDateValue = $honorIsPaid
                    ? ($assignment?->honor_tanggal_dibayar ? \Illuminate\Support\Carbon::parse($assignment->honor_tanggal_dibayar)->format('Y-m-d') : '')
                    : old('honor_tanggal_dibayar.'.$staff->id, $assignment?->honor_tanggal_dibayar ? \Illuminate\Support\Carbon::parse($assignment->honor_tanggal_dibayar)->format('Y-m-d') : '');
            @endphp
            <tr>
                <td data-label="Petugas">{{ $staff->nama }}</td>
                <td data-label="Peran">{{ collect($staff->peranList())->map(fn ($peran) => ucfirst($peran))->join(', ') }}</td>
                <td data-label="Honor"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Honor dalam rupiah untuk {{ $staff->nama }}" class="honor-amount input-rupiah" type="text" inputmode="numeric" value="{{ $honorDisplay }}" @disabled($honorIsPaid)><input type="hidden" data-rupiah-value name="honor[{{ $staff->id }}]" value="{{ $honorRaw }}"></div></td>
                <td data-label="Status"><select aria-label="Status honor {{ $staff->nama }}" name="status_honor[{{ $staff->id }}]" @disabled($honorIsPaid)><option value="belum" @selected($honorStatusValue === 'belum')>Belum dibayar</option><option value="terbayar" @selected($honorStatusValue === 'terbayar')>Terbayar</option></select>@if($honorIsPaid)<input type="hidden" name="status_honor[{{ $staff->id }}]" value="terbayar">@endif</td>
                <td data-label="Tanggal dibayar"><input aria-label="Tanggal honor dibayar {{ $staff->nama }}" type="date" name="honor_tanggal_dibayar[{{ $staff->id }}]" value="{{ $honorPaidDateValue }}" @disabled($honorIsPaid)>@if($honorIsPaid)<input type="hidden" name="honor_tanggal_dibayar[{{ $staff->id }}]" value="{{ $honorPaidDateValue }}">@endif</td>
                <td data-label="Aksi">@if($honorIsPaid)<span class="honor-history-lock" title="Riwayat honor yang sudah dibayar dipertahankan">Terkunci</span>@else<button class="honor-clear-button" type="button" data-clear-honor data-staff-name="{{ $staff->nama }}" aria-label="Hapus honor {{ $staff->nama }}" title="Hapus honor"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span>Hapus honor</span></button>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="mu">Belum ada petugas yang ditugaskan. <a href="{{ route('program.index', ['edit' => $program->id]) }}">Atur petugas program</a>.</td></tr>
        @endforelse
        </tbody></table></div>
    </section>
</form>
@if($pembayaran)
    <form class="payment-delete" id="payment-delete-form" method="POST" action="{{ route('pembayaran.destroy', $pembayaran) }}">
        @csrf @method('DELETE')
        <input type="hidden" name="pembayaran_version" value="{{ $pembayaran->version }}">
        <button class="nv payment-delete-trigger" type="button" data-open-payment-delete>Hapus pembayaran</button>
    </form>
    <dialog class="payment-delete-dialog" id="payment-delete-dialog" aria-labelledby="payment-delete-title">
        <h2 id="payment-delete-title">Hapus pembayaran</h2>
        <p>Hapus pembayaran dan {{ $pembayaran->termin->count() }} termin? Tindakan tidak bisa dibatalkan.</p>
        <div class="payment-delete-dialog__actions">
            <button class="payment-delete-dialog__cancel" type="button" data-cancel-payment-delete>Batal</button>
            <button class="nv danger-action" type="submit" form="payment-delete-form">Hapus</button>
        </div>
    </dialog>
@endif
@endif
@vite(['resources/js/rupiah-input.js'])
<script>
    const terminRows = document.getElementById('termin-rows');
    const paymentForm = document.getElementById('pembayaran-form');
    document.querySelectorAll('[data-payment-program-row]').forEach(row => {
        row.addEventListener('click', event => {
            if (event.target.closest('a, button, input, select')) return;
            window.location.assign(row.dataset.href);
        });
        row.addEventListener('keydown', event => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                window.location.assign(row.dataset.href);
            }
        });
    });

    if (terminRows && paymentForm) {
        let hasUnsavedChanges = false;
        const markChanged = () => {
            hasUnsavedChanges = true;
            document.getElementById('payment-save-status').textContent = 'Perubahan belum disimpan';
        };
        paymentForm.addEventListener('input', markChanged);
        paymentForm.addEventListener('change', markChanged);
        window.addEventListener('beforeunload', event => {
            if (hasUnsavedChanges) { event.preventDefault(); event.returnValue = ''; }
        });
        const errorSummary = document.getElementById('payment-error-summary');
        errorSummary?.focus();

        const deletePaymentForm = document.getElementById('payment-delete-form');
        const deletePaymentDialog = document.getElementById('payment-delete-dialog');
        document.querySelector('[data-open-payment-delete]')?.addEventListener('click', () => deletePaymentDialog.showModal());
        document.querySelector('[data-cancel-payment-delete]')?.addEventListener('click', () => deletePaymentDialog.close());
        deletePaymentForm?.addEventListener('submit', () => { hasUnsavedChanges = false; });

        paymentForm.addEventListener('invalid', event => {
            const editFields = document.getElementById('edit-biaya-fields');
            if (editFields?.contains(event.target) && editFields.hidden) {
                editFields.hidden = false;
                const toggle = document.getElementById('edit-biaya-toggle');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.textContent = 'Tutup';
                requestAnimationFrame(() => event.target.focus());
            }
        }, true);

        paymentForm.addEventListener('submit', () => {
            hasUnsavedChanges = false;
            const button = document.getElementById('save-payment');
            button.disabled = true;
            paymentForm.setAttribute('aria-busy', 'true');
            button.textContent = 'Menyimpan…';
            document.getElementById('payment-save-status').textContent = 'Menyimpan pembayaran dan honor…';
        });

        let nextTermin = Math.max(-1, ...Array.from(terminRows.querySelectorAll('input[name$="[nama]"]'))
            .map(input => Number(input.name.match(/termin\[(\d+)\]/)?.[1] ?? -1))) + 1;

        const buatBarisTermin = (term = {}) => {
            const index = nextTermin++;
            const row = document.createElement('tr');
            row.innerHTML = `<td data-label="Nama termin"><input aria-label="Nama termin" name="termin[${index}][nama]"></td><td data-label="Jatuh tempo"><input aria-label="Jatuh tempo" type="date" name="termin[${index}][jatuh_tempo]"></td><td data-label="Nominal"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Nominal termin dalam rupiah" class="input-rupiah" type="text" inputmode="numeric"><input type="hidden" data-rupiah-value name="termin[${index}][nominal]"></div></td><td data-label="Status"><select aria-label="Status termin" name="termin[${index}][status]"><option value="belum">Belum dibayar</option><option value="lunas">Lunas</option></select></td><td data-label="Tanggal dibayar"><input aria-label="Tanggal dibayar" type="date" name="termin[${index}][tanggal_dibayar]"></td><td data-label="Aksi"><button class="termin-remove" type="button" data-remove-termin aria-label="Hapus termin" title="Hapus termin"></button></td>`;
            row.querySelector("[data-remove-termin]").append(document.getElementById("termin-trash-icon").content.cloneNode(true));
            row.querySelector('[name$="[nama]"]').value = term.nama ?? '';
            row.querySelector('[name$="[jatuh_tempo]"]').value = term.jatuh_tempo ?? '';
            row.querySelector('[data-rupiah-value]').value = term.nominal ?? '';
            row.querySelector('[name$="[status]"]').value = term.status ?? 'belum';
            row.querySelector('[name$="[tanggal_dibayar]"]').value = term.tanggal_dibayar ?? '';
            window.initializeRupiahInput(row.querySelector('.input-rupiah'));
            terminRows.append(row);
            setPaidDateState(row.querySelector('select[name$="[status]"]'), row.querySelector('input[name$="[tanggal_dibayar]"]'), 'lunas');
            return row;
        };

        const termTemplateForScheme = scheme => {
            const contract = rawMoneyValue(document.getElementById('nilai-kontrak'));
            const deposit = rawMoneyValue(document.getElementById('nominal-dp'));
            const startDate = paymentForm.dataset.programStart;
            const endDate = paymentForm.dataset.programEnd;
            const remaining = Math.max(0, Number(contract || 0) - Number(deposit || 0));

            if (scheme === '1') return [
                { nama: 'DP', jatuh_tempo: startDate, nominal: deposit, status: 'lunas', tanggal_dibayar: startDate },
                { nama: 'Pelunasan', jatuh_tempo: endDate, nominal: String(remaining), status: 'belum' },
            ];
            if (scheme === '2') return [
                { nama: 'Pelunasan', jatuh_tempo: startDate, nominal: contract, status: 'lunas', tanggal_dibayar: startDate },
            ];
            return [
                { nama: 'Pelunasan', jatuh_tempo: endDate, nominal: contract, status: 'belum' },
            ];
        };

        const replaceTerminRows = terms => {
            terminRows.replaceChildren();
            nextTermin = 0;
            terms.forEach(term => buatBarisTermin(term));
            updatePaymentSummary();
            markChanged();
        };

        document.getElementById('add-termin').addEventListener('click', () => { buatBarisTermin(); markChanged(); updatePaymentSummary(); });
        terminRows.addEventListener('click', async event => {
            if (event.target.closest('[data-remove-termin]')) {
                const result = await Swal.fire({
                    title: 'Hapus termin?',
                    text: 'Penghapusan berlaku setelah pembayaran disimpan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus termin',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    focusCancel: true,
                });
                if (!result.isConfirmed) return;
                event.target.closest('tr').remove();
                markChanged();
                updatePaymentSummary();
            }
        });
        const setPaidDateState = (statusInput, paidDate, paidValue) => {
            if (!statusInput || !paidDate) return;

            const isPaid = statusInput.value === paidValue;
            paidDate.disabled = !isPaid;
            paidDate.required = isPaid;
            if (!isPaid) {
                paidDate.value = '';
            }
        };
        const setTodayIfEmpty = paidDate => {
            if (!paidDate || paidDate.value) return;

            const date = new Date();
            paidDate.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
        };
        terminRows.querySelectorAll('select[name$="[status]"]').forEach(statusInput => {
            const paidDate = statusInput.closest('tr').querySelector('input[name$="[tanggal_dibayar]"]');
            setPaidDateState(statusInput, paidDate, 'lunas');
        });
        terminRows.addEventListener('change', event => {
            if (!event.target.matches('select[name$="[status]"]')) return;

            const paidDate = event.target.closest('tr').querySelector('input[name$="[tanggal_dibayar]"]');
            setPaidDateState(event.target, paidDate, 'lunas');
        });

        const editBiayaToggle = document.getElementById('edit-biaya-toggle');
        const editBiayaFields = document.getElementById('edit-biaya-fields');
        editBiayaToggle.addEventListener('click', () => {
            editBiayaFields.hidden = !editBiayaFields.hidden;
            editBiayaToggle.setAttribute('aria-expanded', String(!editBiayaFields.hidden));
            editBiayaToggle.textContent = editBiayaFields.hidden ? 'Atur skema' : 'Tutup';
        });

        const fieldDp = document.getElementById('dp-field');
        const inputDp = document.getElementById('nominal-dp');
        const updateSkemaFields = () => {
            const skemaDipilih = paymentForm.querySelector('input[name="skema"]:checked')?.value;
            fieldDp.hidden = skemaDipilih !== '1';
            inputDp.disabled = skemaDipilih !== '1';
            inputDp.closest('[data-rupiah-field]').querySelector('[data-rupiah-value]').disabled = skemaDipilih !== '1';
            inputDp.required = skemaDipilih === '1';
            const selectedOption = paymentForm.querySelector('input[name="skema"]:checked');
            document.getElementById('payment-scheme-summary').textContent = selectedOption?.closest('label').textContent.trim() ?? 'Belum diatur';
        };
        let activeScheme = paymentForm.querySelector('input[name="skema"]:checked')?.value ?? '1';
        paymentForm.addEventListener('change', event => {
            if (event.target.matches('input[name="skema"]')) {
                const selectedScheme = event.target.value;
                Swal.fire({
                    title: 'Buat ulang termin?',
                    text: 'Termin yang ada dan perubahan manualnya akan diganti sesuai skema baru.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Buat ulang termin',
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    focusCancel: true,
                }).then(result => {
                    if (!result.isConfirmed) {
                        paymentForm.querySelector(`input[name="skema"][value="${activeScheme}"]`).checked = true;
                        updateSkemaFields();
                        updatePaymentSummary();
                        return;
                    }
                    activeScheme = selectedScheme;
                    updateSkemaFields();
                    replaceTerminRows(termTemplateForScheme(selectedScheme));
                });
            }
            if (!event.target.matches('select[name^="status_honor["]')) return;

            const staffId = event.target.name.match(/\[(\d+)\]/)?.[1];
            const paidDate = paymentForm.querySelector(`input[name="honor_tanggal_dibayar[${staffId}]"]`);
            setPaidDateState(event.target, paidDate, 'terbayar');
            if (event.target.value === 'terbayar') setTodayIfEmpty(paidDate);
        });
        paymentForm.querySelectorAll('select[name^="status_honor["]').forEach(statusInput => {
            const staffId = statusInput.name.match(/\[(\d+)\]/)?.[1];
            const paidDate = paymentForm.querySelector(`input[name="honor_tanggal_dibayar[${staffId}]"]`);
            setPaidDateState(statusInput, paidDate, 'terbayar');
        });
        updateSkemaFields();

        const rawMoneyValue = input => {
            if (input?.matches('[data-rupiah-value]')) return input.value;
            return input?.closest('[data-rupiah-field]')?.querySelector('[data-rupiah-value]')?.value ?? '';
        };
        const moneyCents = input => {
            const rawValue = rawMoneyValue(input);
            if (rawValue === '') return 0;
            return /^\d+$/.test(rawValue) ? Number(rawValue) * 100 : NaN;
        };
        const rupiah = cents => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(cents / 100);
        const updatePaymentSummary = () => {
            const contractInput = document.getElementById('nilai-kontrak');
            const contract = moneyCents(contractInput);
            let total = 0;
            let received = 0;
            terminRows.querySelectorAll('tr').forEach(row => {
                const amount = moneyCents(row.querySelector('[name$="[nominal]"]'));
                total += amount;
                if (row.querySelector('[name$="[status]"]').value === 'lunas') received += amount;
            });
            const valid = rawMoneyValue(contractInput) !== '' && Number.isFinite(contract + total + received);
            document.getElementById('payment-contract-total').textContent = rawMoneyValue(contractInput) !== '' && Number.isFinite(contract) ? rupiah(contract) : 'Belum diatur';
            document.getElementById('payment-received-total').textContent = Number.isFinite(received) ? rupiah(received) : 'Periksa nominal';
            document.getElementById('payment-remaining-total').textContent = valid ? rupiah(Math.max(0, contract - received)) : '—';
            document.getElementById('payment-terms-total').textContent = Number.isFinite(total) ? rupiah(total) : 'Periksa nominal';
            const schemeOption = paymentForm.querySelector('[name="skema"]:checked');
            document.getElementById('payment-scheme-summary').textContent = schemeOption ? schemeOption.closest('label').textContent.trim() : 'Belum diatur';
            const warning = document.getElementById('payment-total-warning');
            if (valid && total !== contract) {
                warning.textContent = `Total termin ${total > contract ? 'melebihi' : 'kurang dari'} kontrak sebesar ${rupiah(Math.abs(total - contract))}.`;
                warning.hidden = false;
            } else {
                warning.textContent = '';
                warning.hidden = true;
            }
        };
        paymentForm.addEventListener('input', updatePaymentSummary);
        paymentForm.addEventListener('change', updatePaymentSummary);
        updatePaymentSummary();

        paymentForm.querySelector('.honor-table')?.addEventListener('click', async event => {
            const clearButton = event.target.closest('[data-clear-honor]');
            if (!clearButton) return;

            const result = await Swal.fire({
                title: 'Hapus honor?',
                text: `Honor ${clearButton.dataset.staffName} akan dikosongkan setelah disimpan.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Hapus honor',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusCancel: true,
            });
            if (!result.isConfirmed) return;

            const row = clearButton.closest('tr');
            const honorInput = row.querySelector('.honor-amount');
            honorInput.value = '';
            honorInput.dispatchEvent(new Event('input', { bubbles: true }));
            row.querySelector('select[name^="status_honor["]').value = 'belum';
            row.querySelector('input[name^="honor_tanggal_dibayar["]').value = '';
            clearButton.textContent = 'Akan dihapus saat simpan';
            clearButton.disabled = true;
            clearButton.classList.add('is-cleared');
            markChanged();
        });

    }
</script>
@endsection
