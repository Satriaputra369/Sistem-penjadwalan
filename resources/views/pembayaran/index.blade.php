@extends('layouts.admin')
@section('title', 'Pembayaran')

@section('content')
@if($showProgramList)
    <div class="hd payment-page-heading">
        <div><h1>Biaya &amp; Pembayaran</h1><p class="page-description">Pantau biaya program, termin pembayaran, dan honor petugas.</p></div>
    </div>
@elseif(!$program)
    <div class="hd payment-page-heading"><div><h1>Pembayaran</h1></div></div>
@endif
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
                <thead><tr><th class="row-number-column">No.</th><th>Program</th><th>Mitra</th><th>Tanggal program</th><th>Nilai kontrak</th><th>Sudah diterima</th><th>Sisa tagihan</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse($programs as $listProgram)
                        @php $detailUrl = route('pembayaran.index', array_merge(request()->query(), ['program_id' => $listProgram->id])); @endphp
                        <tr class="payment-program-row" data-payment-program-row data-href="{{ $detailUrl }}" tabindex="0">
                            <td class="row-number-column">{{ $programs->firstItem() + $loop->index }}</td><td><a class="payment-program-link" href="{{ $detailUrl }}">{{ $listProgram->nama }}</a></td>
                            <td>{{ $listProgram->mitra?->nama ?? '—' }}</td>
                            <td>{{ $listProgram->tanggal_mulai->format('d/m/Y') }} – {{ $listProgram->tanggal_selesai->format('d/m/Y') }}</td>
                            <td>{{ $listProgram->contract_total !== null ? 'Rp '.number_format((float) $listProgram->contract_total, 0, ',', '.') : '—' }}</td>
                            <td>Rp {{ number_format((float) $listProgram->received_total, 0, ',', '.') }}</td>
                            <td>{{ $listProgram->contract_total !== null ? 'Rp '.number_format((float) $listProgram->remaining_total, 0, ',', '.') : '—' }}</td>
                            <td><span class="tg {{ $listProgram->payment_status === 'lunas' ? 'ok' : ($listProgram->payment_status === 'ada_tunggakan' ? 'wt' : 'pl') }}">{{ $paymentStatusLabels[$listProgram->payment_status] }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="mu">Tidak ada program yang cocok dengan filter.</td></tr>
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
<div class="payment-detail">
<div class="payment-detail__heading">
    <div class="payment-detail__identity">
        <a class="payment-detail__back" href="{{ route('pembayaran.index', collect(request()->query())->except('program_id')->all()) }}"><x-heroicon-o-arrow-left class="hero-icon" aria-hidden="true" /><span>Kembali ke daftar</span></a>
        <div><h1>{{ $program->nama }}</h1><p class="page-description">{{ $program->mitra?->nama }}</p></div>
    </div>
    <div class="payment-detail__actions">
        <details class="payment-export-menu">
            <summary><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span>Ekspor</span></summary>
            <div class="payment-export-menu__options">
                <a href="{{ route('pembayaran.export.program', ['program' => $program->id, 'format' => 'xlsx']) }}">Excel (.xlsx)</a>
                <a href="{{ route('pembayaran.export.program', ['program' => $program->id, 'format' => 'csv']) }}">CSV</a>
                <small class="payment-export-menu__note">Ekspor memakai data tersimpan; perubahan yang belum disimpan tidak ikut.</small>
            </div>
        </details>
        @if($pembayaran)
            <details class="payment-overflow-menu">
                <summary aria-label="Menu lainnya" title="Menu lainnya"><span aria-hidden="true">⋯</span></summary>
                <div class="payment-overflow-menu__options">
                    <button class="payment-delete-trigger" type="button" data-open-payment-delete><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span>Hapus pembayaran</span></button>
                </div>
            </details>
        @endif
    </div>
</div>
@if($errors->any())
    <div class="payment-error-summary payment-toast" id="payment-error-summary" role="alert" tabindex="-1" aria-labelledby="payment-error-title" data-payment-toast>
        <div class="payment-error-summary__content">
            <h2 id="payment-error-title">Periksa data pembayaran</h2>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
        <button class="payment-toast__close" type="button" data-toast-close aria-label="Tutup pesan error" title="Tutup pesan error"><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /></button>
    </div>
@endif
@php
    $skemaAktif = (int) old('skema', $pembayaran?->skema ?? 1);
    $skemaLabel = $skema[$skemaAktif] ?? 'Belum diatur';
    $paymentTermsById = $pembayaran?->termin->keyBy('id') ?? collect();
    $bukaEditBiaya = $errors->hasAny(['skema', 'nilai_kontrak', 'nominal_dp']);
    $nilaiKontrakValue = old('nilai_kontrak', $pembayaran?->nilai_kontrak);
    $nominalDpValue = old('nominal_dp', $pembayaran?->nominal_dp);
    $nilaiKontrakRaw = filled($nilaiKontrakValue) && is_numeric($nilaiKontrakValue) ? number_format((float) $nilaiKontrakValue, 0, '.', '') : '';
    $nominalDpRaw = filled($nominalDpValue) && is_numeric($nominalDpValue) ? number_format((float) $nominalDpValue, 0, '.', '') : '';
    $nilaiKontrakDisplay = $nilaiKontrakRaw !== '' ? number_format((float) $nilaiKontrakRaw, 0, ',', '.') : '';
    $nominalDpDisplay = $nominalDpRaw !== '' ? number_format((float) $nominalDpRaw, 0, ',', '.') : '';
@endphp
<div class="payment-detail__proof-forms" hidden>
    @foreach($paymentTermsById as $savedTerm)
        <form id="termin-proof-form-{{ $savedTerm->id }}" method="POST" action="{{ route('pembayaran.termin.proof.upload', $savedTerm) }}" enctype="multipart/form-data">@csrf</form>
        @if($savedTerm->bukti_transfer_path)
            <form id="termin-proof-delete-form-{{ $savedTerm->id }}" method="POST" action="{{ route('pembayaran.termin.proof.destroy', $savedTerm) }}">@csrf @method('DELETE')</form>
        @endif
    @endforeach
    @foreach($petugas as $staff)
        <form id="honor-proof-form-{{ $program->id }}-{{ $staff->id }}" method="POST" action="{{ route('pembayaran.honor.proof.upload', ['program' => $program, 'petugas' => $staff]) }}" enctype="multipart/form-data">@csrf</form>
        @if($staff->pivot?->honor_bukti_transfer_path)
            <form id="honor-proof-delete-form-{{ $program->id }}-{{ $staff->id }}" method="POST" action="{{ route('pembayaran.honor.proof.destroy', ['program' => $program, 'petugas' => $staff]) }}">@csrf @method('DELETE')</form>
        @endif
    @endforeach
</div>
@if($pembayaran)
    <form class="payment-delete" id="payment-delete-form" method="POST" action="{{ route('pembayaran.destroy', $pembayaran) }}" hidden>
        @csrf @method('DELETE')
        <input type="hidden" name="pembayaran_version" value="{{ $pembayaran->version }}">
    </form>
@endif
<form id="pembayaran-form" method="POST" action="{{ route('pembayaran.store') }}" class="payment-layout" data-program-start="{{ $program->tanggal_mulai->toDateString() }}" data-program-end="{{ $program->tanggal_selesai->toDateString() }}">
    @csrf
    <input type="hidden" name="program_id" value="{{ $program->id }}">
    <input type="hidden" name="pembayaran_version" value="{{ $pembayaran?->version ?? 0 }}">
    <input type="hidden" name="termin_present" value="1">
    <section class="card payment-card">
        <div class="payment-summary">
            <div class="payment-summary__heading">
                <h2>Pembayaran dari mitra</h2>
                <div class="payment-scheme-actions"><span class="payment-scheme-badge">Skema: <b id="payment-scheme-summary">{{ $skemaLabel }}</b></span><button class="nv payment-edit-toggle" id="edit-biaya-toggle" type="button" aria-expanded="{{ $bukaEditBiaya ? 'true' : 'false' }}"><x-heroicon-o-adjustments-horizontal class="hero-icon" aria-hidden="true" /><span data-toggle-label>{{ $bukaEditBiaya ? 'Tutup' : 'Atur skema' }}</span></button></div>
            </div>
            <dl class="payment-summary__list">
                <div><dt><x-heroicon-o-banknotes class="hero-icon" aria-hidden="true" />Nilai kontrak</dt><dd id="payment-contract-total">{{ $pembayaran ? 'Rp '.number_format((float) $pembayaran->nilai_kontrak, 0, ',', '.') : 'Belum diatur' }}</dd></div>
                <div><dt><x-heroicon-o-check-circle class="hero-icon" aria-hidden="true" />Sudah diterima</dt><dd id="payment-received-total">—</dd></div>
                <div><dt><x-heroicon-o-credit-card class="hero-icon" aria-hidden="true" />Sisa tagihan</dt><dd id="payment-remaining-total">—</dd></div>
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
            <h2>Termin</h2>
            <button class="nv payment-add-term" id="add-termin" type="button"><x-heroicon-o-plus class="hero-icon" aria-hidden="true" /><span>Tambah termin</span></button>
        </div>
        <template id="termin-trash-icon"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></template>
        <template id="proof-upload-icon"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /></template>
        <div class="table-wrap termin-table-wrap"><table class="termin-table"><colgroup><col class="termin-col-number"><col class="termin-col-name"><col class="termin-col-due-date"><col class="termin-col-amount"><col class="termin-col-status"><col class="termin-col-paid-date"><col class="termin-col-proof"><col class="termin-col-action"></colgroup><thead><tr><th class="row-number-column">No.</th><th>Nama termin</th><th>Jatuh tempo</th><th>Nominal</th><th>Status</th><th>Tanggal dibayar</th><th>Bukti transfer</th><th>Aksi</th></tr></thead><tbody id="termin-rows">
        @forelse($termin as $i => $term)
            @php
                $termAmount = $term['nominal'] ?? '';
                $termRaw = filled($termAmount) && is_numeric($termAmount) ? number_format((float) $termAmount, 0, '.', '') : '';
                $termDisplay = $termRaw !== '' ? number_format((float) $termRaw, 0, ',', '.') : '';
                $savedTerm = $paymentTermsById->get((int) ($term['id'] ?? 0));
                $termDueDate = $term['jatuh_tempo'] ?? null;
                $termDueDateParts = is_string($termDueDate) ? explode('-', $termDueDate) : [];
                $hasValidTermDueDate = count($termDueDateParts) === 3
                    && ctype_digit($termDueDateParts[0])
                    && ctype_digit($termDueDateParts[1])
                    && ctype_digit($termDueDateParts[2])
                    && checkdate((int) $termDueDateParts[1], (int) $termDueDateParts[2], (int) $termDueDateParts[0]);
                $termIsOverdue = ($term['status'] ?? 'belum') === 'belum'
                    && $hasValidTermDueDate
                    && $termDueDate < today()->toDateString();
                $termProofName = $savedTerm?->bukti_transfer_path
                    ? ($savedTerm->bukti_transfer_name ?: basename($savedTerm->bukti_transfer_path))
                    : null;
            @endphp
            <tr>
                <td class="row-number-column" data-label="No." data-termin-number>{{ $loop->iteration }}</td>
                <td data-label="Nama termin"><input type="hidden" name="termin[{{ $i }}][id]" value="{{ $term['id'] ?? '' }}"><input aria-label="Nama termin" name="termin[{{ $i }}][nama]" value="{{ $term['nama'] ?? '' }}" @error("termin.{$i}.nama") aria-invalid="true" aria-describedby="termin-name-error-{{ $i }}" @enderror>@error("termin.{$i}.nama")<small id="termin-name-error-{{ $i }}" class="field-error">{{ $message }}</small>@enderror</td>
                <td data-label="Jatuh tempo"><input aria-label="Jatuh tempo" type="date" name="termin[{{ $i }}][jatuh_tempo]" value="{{ $term['jatuh_tempo'] ?? '' }}"></td>
                <td data-label="Nominal"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Nominal termin dalam rupiah" class="input-rupiah" type="text" inputmode="numeric" value="{{ $termDisplay }}"><input type="hidden" data-rupiah-value name="termin[{{ $i }}][nominal]" value="{{ $termRaw }}"></div></td>
                <td data-label="Status"><select aria-label="Status termin" name="termin[{{ $i }}][status]"><option value="belum" @selected(($term['status'] ?? 'belum') === 'belum')>Belum dibayar</option><option value="lunas" @selected(($term['status'] ?? 'belum') === 'lunas')>Lunas</option></select><small class="payment-overdue-badge" data-overdue-indicator @if(!$termIsOverdue) hidden @endif>Lewat jatuh tempo</small></td>
                <td data-label="Tanggal dibayar"><input aria-label="Tanggal dibayar" type="date" name="termin[{{ $i }}][tanggal_dibayar]" value="{{ $term['tanggal_dibayar'] ?? '' }}"></td>
                <td class="payment-proof-cell" data-label="Bukti transfer">
                    <div class="payment-proof-cell__content">
                    @if($termProofName)
                        <span class="payment-proof-file-name" title="{{ $termProofName }}">{{ $termProofName }}</span>
                        <div class="payment-proof-actions">
                            <button class="payment-proof-action" type="button" data-proof-preview data-proof-url="{{ route('pembayaran.termin.proof.view', $savedTerm) }}" data-proof-name="{{ $termProofName }}" data-delete-form="termin-proof-delete-form-{{ $savedTerm->id }}" aria-label="Lihat bukti transfer"><x-heroicon-o-eye class="hero-icon" aria-hidden="true" /><span>Lihat</span></button>
                            <label class="payment-proof-picker" for="payment-proof-{{ $savedTerm->id }}" title="JPG, PNG, PDF, maks. 5 MB"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span data-proof-upload-label>Ganti</span><input id="payment-proof-{{ $savedTerm->id }}" type="file" name="bukti_transfer" form="termin-proof-form-{{ $savedTerm->id }}" accept=".jpg,.jpeg,.png,.pdf" title="JPG, PNG, PDF, maks. 5 MB" data-payment-proof-input required></label>
                            <button class="payment-proof-action payment-proof-action--delete" type="button" data-proof-delete data-delete-form="termin-proof-delete-form-{{ $savedTerm->id }}" aria-label="Hapus bukti transfer"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span data-delete-proof-label>Hapus</span></button>
                        </div>
                    @elseif($savedTerm)
                        <label class="payment-proof-picker" for="payment-proof-{{ $savedTerm->id }}" title="JPG, PNG, PDF, maks. 5 MB"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span data-proof-upload-label>Unggah</span><input id="payment-proof-{{ $savedTerm->id }}" type="file" name="bukti_transfer" form="termin-proof-form-{{ $savedTerm->id }}" accept=".jpg,.jpeg,.png,.pdf" title="JPG, PNG, PDF, maks. 5 MB" data-payment-proof-input required></label>
                    @else
                        <button class="payment-proof-picker" type="button" disabled title="Simpan termin terlebih dahulu. JPG, PNG, PDF, maks. 5 MB"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span>Unggah</span></button>
                    @endif
                    <small class="payment-proof-error" data-proof-error role="alert" hidden></small>
                    </div>
                </td>
                <td data-label="Aksi"><div class="termin-actions">@if($savedTerm)<a class="termin-invoice-link" href="{{ route('pembayaran.termin.invoice', $savedTerm) }}" aria-label="Cetak invoice untuk {{ $term['nama'] ?? 'termin' }}" title="Cetak invoice"><x-heroicon-o-printer class="hero-icon" aria-hidden="true" /><span>Invoice</span></a>@endif<button class="termin-remove" type="button" data-remove-termin aria-label="Hapus termin" title="Hapus termin"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></button></div></td>
            </tr>
        @empty
            <tr>
                <td class="row-number-column" data-label="No." data-termin-number>1</td>
                <td data-label="Nama termin"><input aria-label="Nama termin" name="termin[0][nama]"></td>
                <td data-label="Jatuh tempo"><input aria-label="Jatuh tempo" type="date" name="termin[0][jatuh_tempo]"></td>
                <td data-label="Nominal"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Nominal termin dalam rupiah" class="input-rupiah" type="text" inputmode="numeric"><input type="hidden" data-rupiah-value name="termin[0][nominal]"></div></td>
                <td data-label="Status"><select aria-label="Status termin" name="termin[0][status]"><option value="belum">Belum dibayar</option><option value="lunas">Lunas</option></select><small class="payment-overdue-badge" data-overdue-indicator hidden>Lewat jatuh tempo</small></td>
                <td data-label="Tanggal dibayar"><input aria-label="Tanggal dibayar" type="date" name="termin[0][tanggal_dibayar]"></td>
                <td class="payment-proof-cell" data-label="Bukti transfer"><div class="payment-proof-cell__content"><button class="payment-proof-picker" type="button" disabled title="Simpan termin terlebih dahulu. JPG, PNG, PDF, maks. 5 MB"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span>Unggah</span></button><small class="payment-proof-error" data-proof-error role="alert" hidden></small></div></td>
                <td data-label="Aksi"><button class="termin-remove" type="button" data-remove-termin aria-label="Hapus termin" title="Hapus termin"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /></button></td>
            </tr>
        @endforelse
        </tbody></table></div>
    </section>
    <section class="card payment-card honor-card">
        <h2>Honor untuk petugas</h2>
        <div class="table-wrap"><table class="honor-table"><colgroup><col class="honor-col-number"><col class="honor-col-staff"><col class="honor-col-role"><col class="honor-col-amount"><col class="termin-col-status"><col class="termin-col-paid-date"><col class="termin-col-proof"><col class="termin-col-action"></colgroup><thead><tr><th class="row-number-column">No.</th><th>Petugas</th><th>Peran</th><th>Honor</th><th>Status</th><th>Tanggal dibayar</th><th>Bukti transfer</th><th>Aksi</th></tr></thead><tbody>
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
                $honorProofName = $assignment?->honor_bukti_transfer_path
                    ? ($assignment->honor_bukti_transfer_name ?: basename($assignment->honor_bukti_transfer_path))
                    : null;
            @endphp
            <tr><td class="row-number-column" data-label="No.">{{ $loop->iteration }}</td>
                <td data-label="Petugas">{{ $staff->nama }}</td>
                <td data-label="Peran">{{ collect($staff->peranList())->map(fn ($peran) => ucfirst($peran))->join(', ') }}</td>
                <td data-label="Honor"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Honor dalam rupiah untuk {{ $staff->nama }}" class="honor-amount input-rupiah" type="text" inputmode="numeric" value="{{ $honorDisplay }}" @disabled($honorIsPaid)><input type="hidden" data-rupiah-value name="honor[{{ $staff->id }}]" value="{{ $honorRaw }}"></div></td>
                <td data-label="Status"><select aria-label="Status honor {{ $staff->nama }}" name="status_honor[{{ $staff->id }}]" @disabled($honorIsPaid)><option value="belum" @selected($honorStatusValue === 'belum')>Belum dibayar</option><option value="terbayar" @selected($honorStatusValue === 'terbayar')>Terbayar</option></select>@if($honorIsPaid)<input type="hidden" name="status_honor[{{ $staff->id }}]" value="terbayar">@endif</td>
                <td data-label="Tanggal dibayar"><input aria-label="Tanggal honor dibayar {{ $staff->nama }}" type="date" name="honor_tanggal_dibayar[{{ $staff->id }}]" value="{{ $honorPaidDateValue }}" @disabled($honorIsPaid)>@if($honorIsPaid)<input type="hidden" name="honor_tanggal_dibayar[{{ $staff->id }}]" value="{{ $honorPaidDateValue }}">@endif</td>
                <td class="payment-proof-cell" data-label="Bukti transfer">
                    <div class="payment-proof-cell__content">
                    @if($honorProofName)
                        <span class="payment-proof-file-name" title="{{ $honorProofName }}">{{ $honorProofName }}</span>
                        <div class="payment-proof-actions">
                            <button class="payment-proof-action" type="button" data-proof-preview data-proof-url="{{ route('pembayaran.honor.proof.view', ['program' => $program, 'petugas' => $staff]) }}" data-proof-name="{{ $honorProofName }}" data-delete-form="honor-proof-delete-form-{{ $program->id }}-{{ $staff->id }}" aria-label="Lihat bukti honor"><x-heroicon-o-eye class="hero-icon" aria-hidden="true" /><span>Lihat</span></button>
                            <label class="payment-proof-picker" for="honor-proof-{{ $program->id }}-{{ $staff->id }}" title="JPG, PNG, PDF, maks. 5 MB"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span data-proof-upload-label>Ganti</span><input id="honor-proof-{{ $program->id }}-{{ $staff->id }}" type="file" name="bukti_honor" form="honor-proof-form-{{ $program->id }}-{{ $staff->id }}" accept=".jpg,.jpeg,.png,.pdf" title="JPG, PNG, PDF, maks. 5 MB" data-payment-proof-input required></label>
                            <button class="payment-proof-action payment-proof-action--delete" type="button" data-proof-delete data-delete-form="honor-proof-delete-form-{{ $program->id }}-{{ $staff->id }}" aria-label="Hapus bukti honor"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span data-delete-proof-label>Hapus</span></button>
                        </div>
                    @else
                        <label class="payment-proof-picker" for="honor-proof-{{ $program->id }}-{{ $staff->id }}" title="JPG, PNG, PDF, maks. 5 MB"><x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" /><span data-proof-upload-label>Unggah</span><input id="honor-proof-{{ $program->id }}-{{ $staff->id }}" type="file" name="bukti_honor" form="honor-proof-form-{{ $program->id }}-{{ $staff->id }}" accept=".jpg,.jpeg,.png,.pdf" title="JPG, PNG, PDF, maks. 5 MB" data-payment-proof-input required></label>
                    @endif
                    <small class="payment-proof-error" data-proof-error role="alert" hidden></small>
                    </div>
                </td>
                <td data-label="Aksi">@if($honorIsPaid)<span class="honor-history-lock" title="Riwayat honor yang sudah dibayar dipertahankan">Terkunci</span>@else<button class="honor-clear-button" type="button" data-clear-honor data-staff-name="{{ $staff->nama }}" aria-label="Hapus honor {{ $staff->nama }}" title="Hapus honor"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span>Hapus honor</span></button>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8" class="mu">Belum ada petugas yang ditugaskan. <a href="{{ route('program.index', ['edit' => $program->id]) }}">Atur petugas program</a>.</td></tr>
        @endforelse
        </tbody></table></div>
    </section>
    <div class="payment-card__footer payment-form-footer" hidden>
        <span id="payment-save-status" role="status" aria-live="polite">Ada perubahan belum disimpan</span>
        <button class="btn" id="save-payment" type="submit"><x-heroicon-o-check-circle class="hero-icon" aria-hidden="true" /><span data-save-label>Simpan pembayaran &amp; honor</span></button>
    </div>
</form>
@if($pembayaran)
    <dialog class="payment-delete-dialog" id="payment-delete-dialog" aria-labelledby="payment-delete-title">
        <h2 id="payment-delete-title">Hapus pembayaran</h2>
        <p>Hapus pembayaran dan {{ $pembayaran->termin->count() }} termin? Tindakan tidak bisa dibatalkan.</p>
        <div class="payment-delete-dialog__actions">
            <button class="payment-delete-dialog__cancel" type="button" data-cancel-payment-delete><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /><span>Batal</span></button>
            <button class="nv danger-action" type="submit" form="payment-delete-form"><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span>Hapus</span></button>
        </div>
    </dialog>
@endif
<dialog class="payment-proof-preview" id="payment-proof-preview-dialog" aria-labelledby="payment-proof-preview-title">
    <div class="payment-proof-preview__panel">
        <div class="payment-proof-preview__header">
            <div>
                <h2 id="payment-proof-preview-title">Pratinjau bukti transfer</h2>
                <p data-proof-preview-name></p>
            </div>
            <button class="payment-proof-preview__close" type="button" data-close-proof-preview aria-label="Tutup pratinjau" title="Tutup pratinjau"><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /></button>
        </div>
        <iframe class="payment-proof-preview__frame" data-proof-preview-frame src="about:blank" title="Pratinjau bukti transfer"></iframe>
        <div class="payment-proof-preview__actions">
            <button class="payment-proof-preview__close-action" type="button" data-close-proof-preview><x-heroicon-o-x-mark class="hero-icon" aria-hidden="true" /><span>Tutup</span></button>
            <button class="payment-proof-preview__delete" type="button" data-proof-delete><x-heroicon-o-trash class="hero-icon" aria-hidden="true" /><span data-delete-proof-label>Hapus bukti</span></button>
        </div>
    </div>
</dialog>
</div>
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
            const saveBar = document.querySelector('.payment-form-footer');
            saveBar.hidden = false;
            document.getElementById('payment-save-status').textContent = 'Ada perubahan belum disimpan';
        };
        const markPaymentFormChanged = event => {
            if (event.target.matches('[data-payment-proof-input]')) return;

            markChanged();
        };
        paymentForm.addEventListener('input', markPaymentFormChanged);
        paymentForm.addEventListener('change', markPaymentFormChanged);
        window.addEventListener('beforeunload', event => {
            if (hasUnsavedChanges) { event.preventDefault(); event.returnValue = ''; }
        });
        const errorSummary = document.getElementById('payment-error-summary');
        errorSummary?.focus();

        const deletePaymentForm = document.getElementById('payment-delete-form');
        const deletePaymentDialog = document.getElementById('payment-delete-dialog');
        const deletePaymentTrigger = document.querySelector('[data-open-payment-delete]');
        deletePaymentTrigger?.addEventListener('click', () => {
            deletePaymentTrigger.closest('details')?.removeAttribute('open');
            deletePaymentDialog.showModal();
        });
        document.querySelector('[data-cancel-payment-delete]')?.addEventListener('click', () => deletePaymentDialog.close());
        deletePaymentForm?.addEventListener('submit', () => { hasUnsavedChanges = false; });

        paymentForm.addEventListener('invalid', event => {
            const editFields = document.getElementById('edit-biaya-fields');
            if (editFields?.contains(event.target) && editFields.hidden) {
                editFields.hidden = false;
                const toggle = document.getElementById('edit-biaya-toggle');
                toggle.setAttribute('aria-expanded', 'true');
                toggle.querySelector('[data-toggle-label]').textContent = 'Tutup';
                requestAnimationFrame(() => event.target.focus());
            }
        }, true);

        paymentForm.addEventListener('submit', () => {
            hasUnsavedChanges = false;
            const button = document.getElementById('save-payment');
            button.disabled = true;
            paymentForm.setAttribute('aria-busy', 'true');
            button.querySelector('[data-save-label]').textContent = 'Menyimpan…';
        });

        let nextTermin = Math.max(-1, ...Array.from(terminRows.querySelectorAll('input[name$="[nama]"]'))
            .map(input => Number(input.name.match(/termin\[(\d+)\]/)?.[1] ?? -1))) + 1;

        const updateTerminNumbers = () => {
            terminRows.querySelectorAll('tr').forEach((row, index) => {
                let numberCell = row.querySelector('[data-termin-number]');
                if (! numberCell) {
                    numberCell = document.createElement('td');
                    numberCell.classList.add('row-number-column');
                    numberCell.dataset.terminNumber = '';
                    numberCell.dataset.label = 'No.';
                    row.prepend(numberCell);
                }
                numberCell.textContent = String(index + 1);
            });
        };

        const today = new Date();
        const todayDate = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-${String(today.getDate()).padStart(2, '0')}`;
        const updateOverdueIndicator = row => {
            const dueDate = row.querySelector('input[name$="[jatuh_tempo]"]').value;
            const isOverdue = row.querySelector('select[name$="[status]"]').value === 'belum'
                && dueDate !== ''
                && dueDate < todayDate;
            row.querySelector('[data-overdue-indicator]').hidden = !isOverdue;
        };

        terminRows.querySelectorAll('tr').forEach(updateOverdueIndicator);

        const buatBarisTermin = (term = {}) => {
            const index = nextTermin++;
            const row = document.createElement('tr');
            row.innerHTML = `<td data-label="Nama termin"><input aria-label="Nama termin" name="termin[${index}][nama]"></td><td data-label="Jatuh tempo"><input aria-label="Jatuh tempo" type="date" name="termin[${index}][jatuh_tempo]"></td><td data-label="Nominal"><div class="currency-input currency-input--compact" data-rupiah-field><span class="currency-input__prefix" aria-hidden="true">Rp</span><input aria-label="Nominal termin dalam rupiah" class="input-rupiah" type="text" inputmode="numeric"><input type="hidden" data-rupiah-value name="termin[${index}][nominal]"></div></td><td data-label="Status"><select aria-label="Status termin" name="termin[${index}][status]"><option value="belum">Belum dibayar</option><option value="lunas">Lunas</option></select><small class="payment-overdue-badge" data-overdue-indicator hidden>Lewat jatuh tempo</small></td><td data-label="Tanggal dibayar"><input aria-label="Tanggal dibayar" type="date" name="termin[${index}][tanggal_dibayar]"></td><td class="payment-proof-cell" data-label="Bukti transfer"><div class="payment-proof-cell__content"><button class="payment-proof-picker" type="button" disabled title="Simpan termin terlebih dahulu. JPG, PNG, PDF, maks. 5 MB"><span>Unggah</span></button><small class="payment-proof-error" data-proof-error role="alert" hidden></small></div></td><td data-label="Aksi"><button class="termin-remove" type="button" data-remove-termin aria-label="Hapus termin" title="Hapus termin"></button></td>`;
            row.querySelector("[data-remove-termin]").append(document.getElementById("termin-trash-icon").content.cloneNode(true));
            row.querySelector('.payment-proof-picker').prepend(document.getElementById('proof-upload-icon').content.cloneNode(true));
            row.querySelector('[name$="[nama]"]').value = term.nama ?? '';
            row.querySelector('[name$="[jatuh_tempo]"]').value = term.jatuh_tempo ?? '';
            row.querySelector('[data-rupiah-value]').value = term.nominal ?? '';
            row.querySelector('[name$="[status]"]').value = term.status ?? 'belum';
            row.querySelector('[name$="[tanggal_dibayar]"]').value = term.tanggal_dibayar ?? '';
            window.initializeRupiahInput(row.querySelector('.input-rupiah'));
            terminRows.append(row);
            updateTerminNumbers();
            setPaidDateState(row.querySelector('select[name$="[status]"]'), row.querySelector('input[name$="[tanggal_dibayar]"]'), 'lunas');
            updateOverdueIndicator(row);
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
            updateTerminNumbers();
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
                updateTerminNumbers();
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
            const row = event.target.closest('tr');
            if (event.target.matches('select[name$="[status]"]')) {
                const paidDate = row.querySelector('input[name$="[tanggal_dibayar]"]');
                setPaidDateState(event.target, paidDate, 'lunas');
            }
            if (event.target.matches('select[name$="[status]"], input[name$="[jatuh_tempo]"]')) {
                updateOverdueIndicator(row);
            }
        });

        const editBiayaToggle = document.getElementById('edit-biaya-toggle');
        const editBiayaFields = document.getElementById('edit-biaya-fields');
        editBiayaToggle.addEventListener('click', () => {
            editBiayaFields.hidden = !editBiayaFields.hidden;
            editBiayaToggle.setAttribute('aria-expanded', String(!editBiayaFields.hidden));
            editBiayaToggle.querySelector('[data-toggle-label]').textContent = editBiayaFields.hidden ? 'Atur skema' : 'Tutup';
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
            const schemeOption = paymentForm.querySelector('[name="skema"]:checked');
            document.getElementById('payment-scheme-summary').textContent = schemeOption ? schemeOption.closest('label').textContent.trim() : 'Belum diatur';
            const warning = document.getElementById('payment-total-warning');
            if (valid && total !== contract) {
                warning.textContent = `Total rencana termin ${rupiah(total)} berbeda dari nilai kontrak ${rupiah(contract)}.`;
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
            clearButton.querySelector('span').textContent = 'Akan dihapus';
            clearButton.disabled = true;
            clearButton.classList.add('is-cleared');
            markChanged();
        });

    }

    document.querySelectorAll('[data-payment-proof-input]').forEach(input => {
        input.addEventListener('change', () => {
            const cell = input.closest('.payment-proof-cell');
            const error = cell.querySelector('[data-proof-error]');
            const file = input.files[0];
            let message = '';

            if (file) {
                const extension = file.name.split('.').pop().toLowerCase();
                if (!['jpg', 'jpeg', 'png', 'pdf'].includes(extension)) {
                    message = 'Format tidak didukung. Gunakan JPG, PNG, atau PDF; ukuran maksimal 5 MB.';
                } else if (file.size > 5 * 1024 * 1024) {
                    message = 'Ukuran file melebihi 5 MB. Gunakan JPG, PNG, atau PDF.';
                }
            }

            input.setCustomValidity(message);
            error.textContent = message;
            error.hidden = message === '';
            if (file && message === '') {
                input.form.requestSubmit();
            }
        });
    });

    document.querySelectorAll('.payment-detail__proof-forms form').forEach(form => {
        form.addEventListener('submit', () => {
            const input = document.querySelector(`[form="${form.id}"][data-payment-proof-input]`);
            if (!input) return;
            const picker = input.closest('.payment-proof-cell').querySelector('.payment-proof-picker');
            picker.classList.add('is-uploading');
            picker.setAttribute('aria-busy', 'true');
            picker.querySelector('[data-proof-upload-label]').textContent = 'Mengunggah…';
            form.setAttribute('aria-busy', 'true');
        });
    });

    const proofPreviewDialog = document.getElementById('payment-proof-preview-dialog');
    if (proofPreviewDialog) {
        const previewFrame = proofPreviewDialog.querySelector('[data-proof-preview-frame]');
        const previewName = proofPreviewDialog.querySelector('[data-proof-preview-name]');
        const deleteProofButton = proofPreviewDialog.querySelector('[data-proof-delete]');

        document.querySelectorAll('[data-proof-preview]').forEach(button => {
            button.addEventListener('click', () => {
                previewFrame.src = button.dataset.proofUrl;
                previewName.textContent = button.dataset.proofName;
                deleteProofButton.dataset.deleteForm = button.dataset.deleteForm;
                deleteProofButton.disabled = false;
                deleteProofButton.querySelector('[data-delete-proof-label]').textContent = 'Hapus bukti';
                proofPreviewDialog.showModal();
            });
        });

        document.querySelectorAll('[data-close-proof-preview]').forEach(button => {
            button.addEventListener('click', () => proofPreviewDialog.close());
        });

        document.addEventListener('click', async event => {
            const deleteButton = event.target.closest('[data-proof-delete]');
            if (!deleteButton) return;

            const deleteForm = document.getElementById(deleteButton.dataset.deleteForm);
            if (!(deleteForm instanceof HTMLFormElement)) {
                throw new Error('Form penghapusan bukti tidak ditemukan.');
            }

            const result = await Swal.fire({
                title: 'Hapus bukti transfer?',
                text: 'Bukti yang dihapus tidak dapat dipulihkan.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Hapus bukti',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusCancel: true,
            });
            if (!result.isConfirmed) return;

            deleteButton.disabled = true;
            deleteButton.querySelector('[data-delete-proof-label]').textContent = 'Menghapus…';
            deleteForm.requestSubmit();
        });

        proofPreviewDialog.addEventListener('close', () => { previewFrame.src = 'about:blank'; });
        proofPreviewDialog.addEventListener('click', event => {
            if (event.target === proofPreviewDialog) proofPreviewDialog.close();
        });
    }

    document.querySelectorAll('[data-payment-toast]').forEach(toast => {
        toast.querySelector('[data-toast-close]')?.addEventListener('click', () => { toast.hidden = true; });

        const dismissAfter = Number(toast.dataset.toastDismissAfter);
        if (dismissAfter > 0) {
            window.setTimeout(() => { toast.hidden = true; }, dismissAfter);
        }
    });
</script>
@endsection
