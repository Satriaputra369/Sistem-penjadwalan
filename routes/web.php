<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\AdminWhatsAppNotificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\MitraController;
use App\Http\Controllers\MitraOverdueReminderController;
use App\Http\Controllers\PembayaranController;
use App\Http\Controllers\PetugasAuthController;
use App\Http\Controllers\PetugasController;
use App\Http\Controllers\PetugasProfileController;
use App\Http\Controllers\PetugasScheduleController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\ProgramLocationReverseController;
use App\Http\Controllers\ProgramLocationSearchController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\UserWebhookController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');
Route::get('/login', [LoginController::class, 'create'])->name('login');
Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
Route::redirect('/admin/login', '/login')->name('admin.login');
Route::post('/admin/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('admin.login.store');
Route::post('/admin/logout', [AdminAuthController::class, 'destroy'])->middleware('auth')->name('admin.logout');
Route::redirect('/petugas/login', '/login')->name('petugas.login');
Route::post('/petugas/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('petugas.login.store');
Route::get('/sso/start', [SsoController::class, 'start'])->middleware('throttle:10,1')->name('sso.start');
Route::get('/sso/callback', [SsoController::class, 'callback'])->middleware('throttle:20,1')->name('sso.callback');
Route::post('/webhook/user', UserWebhookController::class)->middleware('throttle:60,1')->name('webhook.user');
Route::middleware(['auth', 'petugas.profile'])->group(function () {
    Route::view('/petugas/menunggu-persetujuan', 'petugas.menunggu-persetujuan')->name('petugas.menunggu-persetujuan');
    Route::get('/jadwal-petugas', [PetugasScheduleController::class, 'index'])->name('petugas.jadwal');
    Route::get('/riwayat-program', [PetugasScheduleController::class, 'history'])->name('petugas.riwayat');
    Route::get('/petugas/profil', [PetugasProfileController::class, 'edit'])->name('petugas.profile.edit');
    Route::put('/petugas/profil', [PetugasProfileController::class, 'update'])->name('petugas.profile.update');
    Route::get('/jadwal-petugas/{program}/detail', [PetugasScheduleController::class, 'detail'])->name('petugas.program.detail');
    Route::post('/jadwal-petugas/{program}/highlight-color', [PetugasScheduleController::class, 'updateHighlightColor'])->name('petugas.jadwal.highlight-color');
    Route::post('/petugas/logout', [PetugasAuthController::class, 'destroy'])->name('petugas.logout');
});
Route::middleware(['auth', 'admin.access'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/admin/profil', [AdminProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/admin/profil', [AdminProfileController::class, 'update'])->name('admin.profile.update');
    Route::get('/admin/notifikasi-whatsapp', [AdminWhatsAppNotificationController::class, 'index'])->name('admin.whatsapp.index');
    Route::post('/admin/notifikasi-whatsapp/pengingat-honor', [AdminWhatsAppNotificationController::class, 'sendOverdueHonorReminder'])->name('admin.whatsapp.reminder.send');
    Route::post('/admin/notifikasi-whatsapp/tes', [AdminWhatsAppNotificationController::class, 'test'])->name('admin.whatsapp.test');
    Route::post('/admin/notifikasi-whatsapp/{whatsAppMessage}/kirim-ulang', [AdminWhatsAppNotificationController::class, 'retry'])->name('admin.whatsapp.retry');

    Route::get('/mitra', [MitraController::class, 'index'])->name('mitra.index');
    Route::post('/mitra/pengingat-tunggakan/pratinjau', [MitraOverdueReminderController::class, 'preview'])->name('mitra.reminders.preview');
    Route::post('/mitra/pengingat-tunggakan', [MitraOverdueReminderController::class, 'store'])->name('mitra.reminders.store');
    Route::post('/mitra', [MitraController::class, 'store'])->name('mitra.store');
    Route::put('/mitra/{mitra}', [MitraController::class, 'update'])->name('mitra.update');
    Route::delete('/mitra/{mitra}', [MitraController::class, 'destroy'])->name('mitra.destroy');

    Route::get('/petugas', [PetugasController::class, 'index'])->name('petugas.index');
    Route::post('/petugas', [PetugasController::class, 'store'])->name('petugas.store');
    Route::put('/petugas/{petugas}', [PetugasController::class, 'update'])->name('petugas.update');
    Route::delete('/petugas/{petugas}', [PetugasController::class, 'destroy'])->name('petugas.destroy');

    Route::get('/program', [ProgramController::class, 'index'])->name('program.index');
    Route::get('/program/location-search', ProgramLocationSearchController::class)->middleware('throttle:15,1')->name('program.location-search');
    Route::get('/program/location-reverse', ProgramLocationReverseController::class)->middleware('throttle:60,1')->name('program.location-reverse');
    Route::post('/program/schedule-conflicts', [ProgramController::class, 'scheduleConflicts'])->name('program.schedule-conflicts');
    Route::post('/program', [ProgramController::class, 'store'])->name('program.store');
    Route::post('/program/{program}/highlight-color', [ProgramController::class, 'updateHighlightColor'])->name('program.highlight-color');
    Route::put('/program/{program}', [ProgramController::class, 'update'])->name('program.update');
    Route::delete('/program/{program}', [ProgramController::class, 'destroy'])->name('program.destroy');

    Route::redirect('/kalender', '/program')->name('calendar.page');

    Route::get('/pembayaran', [PembayaranController::class, 'index'])->name('pembayaran.index');
    Route::get('/pembayaran/termin/{termin}/invoice', [PembayaranController::class, 'invoice'])->name('pembayaran.termin.invoice');
    Route::post('/pembayaran/termin/{termin}/bukti-transfer', [PembayaranController::class, 'uploadProof'])->name('pembayaran.termin.proof.upload');
    Route::delete('/pembayaran/termin/{termin}/bukti-transfer', [PembayaranController::class, 'deleteProof'])->name('pembayaran.termin.proof.destroy');
    Route::get('/pembayaran/termin/{termin}/bukti-transfer', [PembayaranController::class, 'downloadProof'])->name('pembayaran.termin.proof.download');
    Route::get('/pembayaran/termin/{termin}/bukti-transfer/lihat', [PembayaranController::class, 'viewProof'])->name('pembayaran.termin.proof.view');
    Route::post('/pembayaran/program/{program}/petugas/{petugas}/bukti-transfer', [PembayaranController::class, 'uploadHonorProof'])->name('pembayaran.honor.proof.upload');
    Route::delete('/pembayaran/program/{program}/petugas/{petugas}/bukti-transfer', [PembayaranController::class, 'destroyHonorProof'])->name('pembayaran.honor.proof.destroy');
    Route::get('/pembayaran/program/{program}/petugas/{petugas}/bukti-transfer/lihat', [PembayaranController::class, 'viewHonorProof'])->name('pembayaran.honor.proof.view');
    Route::get('/pembayaran/program/{program}/petugas/{petugas}/bukti-transfer/unduh', [PembayaranController::class, 'downloadHonorProof'])->name('pembayaran.honor.proof.download');
    Route::get('/pembayaran/ekspor/hasil', [PembayaranController::class, 'exportFiltered'])->name('pembayaran.export.filtered');
    Route::get('/pembayaran/ekspor/mitra/{mitra}', [PembayaranController::class, 'exportPartner'])->name('pembayaran.export.partner');
    Route::get('/pembayaran/ekspor/program/{program}', [PembayaranController::class, 'exportProgram'])->name('pembayaran.export.program');
    Route::post('/pembayaran', [PembayaranController::class, 'store'])->name('pembayaran.store');
    Route::delete('/pembayaran/{pembayaran}', [PembayaranController::class, 'destroy'])->name('pembayaran.destroy');
});
