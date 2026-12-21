@extends('layouts.admin')
@section('title', 'Profil Admin')

@php
    $profileInitials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

@push('head')
    @vite(['resources/js/profile.js'])
@endpush

@section('content')
<div class="hd profile-page-heading">
    <div>
        <h1>Profil admin</h1>
        <p class="page-description">Kelola informasi akun, foto profil, dan keamanan login.</p>
    </div>
</div>

<section class="profile-identity-card" aria-labelledby="profile-identity-title">
    <div class="profile-identity-avatar" data-profile-avatar aria-hidden="true">
        @if ($user->foto_profil)<img src="{{ asset('storage/'.$user->foto_profil) }}" alt="">@else{{ $profileInitials }}@endif
    </div>
    <div class="profile-identity-copy">
        <h2 id="profile-identity-title">{{ $user->name }}</h2>
        <p>{{ $user->email }}</p>
        <div class="profile-identity-badges"><span class="tg pl">Admin</span><span class="tg ok">Aktif</span></div>
    </div>
</section>

<form method="POST" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" class="profile-settings-form" data-profile-upload>
    @csrf
    @method('PUT')

    <div class="profile-settings-grid">
        <section class="profile-settings-card profile-photo-card" aria-labelledby="profile-photo-title">
            <div class="profile-card-heading">
                <h2 id="profile-photo-title">Foto profil</h2>
                <p>JPG, PNG, atau WebP hingga 2 MB.</p>
            </div>
            <div class="profile-upload-box">
                <div class="profile-upload-avatar" data-profile-avatar aria-hidden="true">
                    @if ($user->foto_profil)<img src="{{ asset('storage/'.$user->foto_profil) }}" alt="">@else{{ $profileInitials }}@endif
                </div>
                <label class="profile-upload-button" for="admin-profile-photo">
                    <x-heroicon-o-arrow-up-tray class="hero-icon" aria-hidden="true" />
                    <span>Pilih foto</span>
                </label>
                <input class="profile-file-input" id="admin-profile-photo" name="foto_profil" type="file" accept="image/jpeg,image/png,image/webp" data-profile-file @error('foto_profil') aria-invalid="true" aria-describedby="admin-profile-photo-error" @enderror>
                <p class="profile-file-status" data-profile-file-status aria-live="polite">Belum ada file dipilih</p>
                @error('foto_profil')<small class="field-error" id="admin-profile-photo-error">{{ $message }}</small>@enderror
            </div>
        </section>

        <section class="profile-settings-card profile-password-card" aria-labelledby="profile-security-title">
            <div class="profile-card-heading">
                <h2 id="profile-security-title">Informasi akun &amp; password</h2>
                <p>Perubahan email dan password memerlukan password saat ini.</p>
            </div>
            <div class="profile-account-fields">
                <div class="f">
                    <label for="profile-name">Nama</label>
                    <input id="profile-name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required @error('name') aria-invalid="true" aria-describedby="profile-name-error" @enderror>
                    @error('name')<small class="field-error" id="profile-name-error">{{ $message }}</small>@enderror
                </div>
                <div class="f">
                    <label for="profile-email">Email login</label>
                    <input id="profile-email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="255" autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="profile-email-error" @enderror>
                    @error('email')<small class="field-error" id="profile-email-error">{{ $message }}</small>@enderror
                </div>
            </div>
            <div class="profile-password-fields">
                <div class="f">
                    <label for="profile-current-password">Password saat ini</label>
                    <div class="profile-password-input-wrap">
                        <input id="profile-current-password" name="current_password" type="password" autocomplete="current-password" data-password-field @error('current_password') aria-invalid="true" aria-describedby="profile-current-password-error" @enderror>
                        <button class="profile-password-toggle" type="button" data-password-toggle="profile-current-password" aria-label="Tampilkan password saat ini" aria-pressed="false"><x-heroicon-o-eye data-eye class="hero-icon" aria-hidden="true" /><x-heroicon-o-eye-slash data-eye-slash class="hero-icon" aria-hidden="true" hidden /></button>
                    </div>
                    @error('current_password')<small class="field-error" id="profile-current-password-error">{{ $message }}</small>@enderror
                </div>
                <div class="profile-password-pair">
                    <div class="f">
                        <label for="profile-password">Password baru</label>
                        <div class="profile-password-input-wrap">
                            <input id="profile-password" name="password" type="password" minlength="8" autocomplete="new-password" data-password-field aria-describedby="profile-password-hint @error('password') profile-password-error @enderror" @error('password') aria-invalid="true" @enderror>
                            <button class="profile-password-toggle" type="button" data-password-toggle="profile-password" aria-label="Tampilkan password baru" aria-pressed="false"><x-heroicon-o-eye data-eye class="hero-icon" aria-hidden="true" /><x-heroicon-o-eye-slash data-eye-slash class="hero-icon" aria-hidden="true" hidden /></button>
                        </div>
                        <small class="mu" id="profile-password-hint">Minimal 8 karakter.</small>
                        @error('password')<small class="field-error" id="profile-password-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="f">
                        <label for="profile-password-confirmation">Ulangi password baru</label>
                        <div class="profile-password-input-wrap">
                            <input id="profile-password-confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" data-password-field>
                            <button class="profile-password-toggle" type="button" data-password-toggle="profile-password-confirmation" aria-label="Tampilkan ulangi password baru" aria-pressed="false"><x-heroicon-o-eye data-eye class="hero-icon" aria-hidden="true" /><x-heroicon-o-eye-slash data-eye-slash class="hero-icon" aria-hidden="true" hidden /></button>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="profile-settings-actions">
        <a class="profile-back-link" href="{{ route('dashboard') }}"><x-heroicon-o-arrow-left class="hero-icon" aria-hidden="true" />Kembali ke dashboard</a>
        <button class="profile-save-button" type="submit">Simpan perubahan</button>
    </div>

    <dialog class="profile-crop-dialog" data-profile-crop-dialog aria-labelledby="admin-profile-crop-title" aria-describedby="admin-profile-crop-help">
        <div class="profile-crop-dialog__content">
            <div class="profile-crop-dialog__heading">
                <h2 id="admin-profile-crop-title">Atur foto profil</h2>
                <button type="button" class="profile-crop-close" data-crop-cancel aria-label="Batal mengatur foto">&times;</button>
            </div>
            <p id="admin-profile-crop-help" class="profile-crop-help">Geser foto untuk mengatur posisi. Gunakan slider, scroll, atau cubit untuk zoom.</p>
            <div class="profile-crop-viewport" data-crop-viewport aria-label="Pratinjau potongan foto bulat">
                <img class="profile-crop-image" data-crop-image alt="Foto yang sedang diatur">
                <span class="profile-crop-mask" aria-hidden="true"></span>
            </div>
            <label class="profile-crop-zoom" for="admin-profile-crop-zoom"><span>Zoom</span><input id="admin-profile-crop-zoom" data-crop-zoom type="range" min="1" max="3" value="1" step="0.01"><output data-crop-zoom-value>1×</output></label>
            <div class="profile-crop-actions">
                <button type="button" class="profile-crop-cancel" data-crop-cancel>Batal</button>
                <button type="button" class="profile-save-button" data-crop-apply>Gunakan foto</button>
            </div>
        </div>
    </dialog>
</form>
@endsection
