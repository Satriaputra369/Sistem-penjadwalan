@extends('layouts.petugas')
@section('title', 'Profil Saya')

@php
    $profileInitials = collect(explode(' ', $petugas->nama))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

@push('head')
    @vite(['resources/js/profile.js'])
@endpush

@section('content')
<div class="staff-mobile-title staff-profile-mobile-heading">
    <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" aria-hidden="true">
    <h1>Profil Saya</h1>
    <a href="{{ route('petugas.jadwal') }}" aria-label="Kembali ke jadwal">Jadwal</a>
</div>

<div class="hd staff-profile-page-heading">
    <div>
        <p class="staff-eyebrow">Akun petugas</p>
        <h1>Profil &amp; keamanan</h1>
        <p class="page-description">Perbarui foto profil dan password akun Anda.</p>
    </div>
</div>

<section class="profile-identity-card" aria-labelledby="staff-profile-identity-title">
    <div class="profile-identity-avatar" data-profile-avatar aria-hidden="true">
        @if ($petugas->foto_profil)<img src="{{ asset('storage/'.$petugas->foto_profil) }}" alt="">@else{{ $profileInitials }}@endif
    </div>
    <div class="profile-identity-copy">
        <h2 id="staff-profile-identity-title">{{ $petugas->nama }}</h2>
        <p>{{ $user->email }}</p>
        <div class="profile-identity-badges">
            @foreach ($petugas->peranList() as $peran)<span class="tg pl">{{ ucfirst($peran) }}</span>@endforeach
            <span class="tg ok">Aktif</span>
        </div>
    </div>
</section>

<form method="POST" action="{{ route('petugas.profile.update') }}" enctype="multipart/form-data" class="profile-settings-form" data-profile-upload>
    @csrf
    @method('PUT')

    <div class="profile-settings-grid">
        <section class="profile-settings-card profile-photo-card" aria-labelledby="staff-profile-photo-title">
            <div class="profile-card-heading">
                <h2 id="staff-profile-photo-title">Foto profil</h2>
                <p>JPG, PNG, atau WebP hingga 2 MB.</p>
            </div>
            <div class="profile-upload-box">
                <div class="profile-upload-avatar" data-profile-avatar aria-hidden="true">
                    @if ($petugas->foto_profil)<img src="{{ asset('storage/'.$petugas->foto_profil) }}" alt="">@else{{ $profileInitials }}@endif
                </div>
                <label class="profile-upload-button" for="staff-profile-photo">
                    <x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" />
                    <span>Pilih foto</span>
                </label>
                <input class="profile-file-input" id="staff-profile-photo" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" data-profile-file @error('foto_profil') aria-invalid="true" aria-describedby="staff-profile-photo-error" @enderror>
                <p class="profile-file-status" data-profile-file-status aria-live="polite">Belum ada file dipilih</p>
                @error('foto_profil')<small class="field-error" id="staff-profile-photo-error">{{ $message }}</small>@enderror
            </div>
        </section>

        <section class="profile-settings-card profile-password-card" aria-labelledby="staff-profile-security-title">
            <div class="profile-card-heading">
                <h2 id="staff-profile-security-title">Ganti password</h2>
                <p>Isi bagian ini jika ingin mengganti password. Minimal 8 karakter.</p>
            </div>
            <div class="profile-password-fields">
                <div class="f">
                    <label for="staff-current-password">Password saat ini</label>
                    <div class="profile-password-input-wrap">
                        <input id="staff-current-password" name="current_password" type="password" autocomplete="current-password" data-password-field @error('current_password') aria-invalid="true" aria-describedby="staff-current-password-error" @enderror>
                        <button class="profile-password-toggle" type="button" data-password-toggle="staff-current-password" aria-label="Tampilkan password saat ini" aria-pressed="false"><x-heroicon-o-eye data-eye class="hero-icon" aria-hidden="true" /><x-heroicon-o-eye-slash data-eye-slash class="hero-icon" aria-hidden="true" hidden /></button>
                    </div>
                    @error('current_password')<small class="field-error" id="staff-current-password-error">{{ $message }}</small>@enderror
                </div>
                <div class="profile-password-pair">
                    <div class="f">
                        <label for="staff-new-password">Password baru</label>
                        <div class="profile-password-input-wrap">
                            <input id="staff-new-password" name="password" type="password" minlength="8" autocomplete="new-password" data-password-field @error('password') aria-invalid="true" aria-describedby="staff-new-password-error" @enderror>
                            <button class="profile-password-toggle" type="button" data-password-toggle="staff-new-password" aria-label="Tampilkan password baru" aria-pressed="false"><x-heroicon-o-eye data-eye class="hero-icon" aria-hidden="true" /><x-heroicon-o-eye-slash data-eye-slash class="hero-icon" aria-hidden="true" hidden /></button>
                        </div>
                        @error('password')<small class="field-error" id="staff-new-password-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="f">
                        <label for="staff-password-confirmation">Ulangi password baru</label>
                        <div class="profile-password-input-wrap">
                            <input id="staff-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" data-password-field>
                            <button class="profile-password-toggle" type="button" data-password-toggle="staff-password-confirmation" aria-label="Tampilkan ulangi password baru" aria-pressed="false"><x-heroicon-o-eye data-eye class="hero-icon" aria-hidden="true" /><x-heroicon-o-eye-slash data-eye-slash class="hero-icon" aria-hidden="true" hidden /></button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="profile-settings-actions">
        <a class="profile-back-link" href="{{ route('petugas.jadwal') }}"><x-heroicon-o-arrow-left class="hero-icon" aria-hidden="true" />Kembali ke jadwal</a>
        <button class="profile-save-button" type="submit">Simpan perubahan</button>
    </div>

    <dialog class="profile-crop-dialog" data-profile-crop-dialog aria-labelledby="staff-profile-crop-title" aria-describedby="staff-profile-crop-help">
        <div class="profile-crop-dialog__content">
            <div class="profile-crop-dialog__heading">
                <h2 id="staff-profile-crop-title">Atur foto profil</h2>
                <button type="button" class="profile-crop-close" data-crop-cancel aria-label="Batal mengatur foto">&times;</button>
            </div>
            <p id="staff-profile-crop-help" class="profile-crop-help">Geser foto untuk mengatur posisi. Gunakan slider, scroll, atau cubit untuk zoom.</p>
            <div class="profile-crop-viewport" data-crop-viewport aria-label="Pratinjau potongan foto bulat">
                <img class="profile-crop-image" data-crop-image alt="Foto yang sedang diatur">
                <span class="profile-crop-mask" aria-hidden="true"></span>
            </div>
            <label class="profile-crop-zoom" for="staff-profile-crop-zoom"><span>Zoom</span><input id="staff-profile-crop-zoom" data-crop-zoom type="range" min="1" max="3" value="1" step="0.01"><output data-crop-zoom-value>1×</output></label>
            <div class="profile-crop-actions">
                <button type="button" class="profile-crop-cancel" data-crop-cancel>Batal</button>
                <button type="button" class="profile-save-button" data-crop-apply>Gunakan foto</button>
            </div>
        </div>
    </dialog>
</form>
@endsection
