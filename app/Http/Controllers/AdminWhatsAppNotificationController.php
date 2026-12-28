<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\Petugas;
use App\Models\WhatsAppMessage;
use App\Services\OverdueHonorReminderService;
use App\Services\WhatsAppNotificationService;
use App\Services\WhatsAppPhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminWhatsAppNotificationController extends Controller
{
    public function sendOverdueHonorReminder(OverdueHonorReminderService $reminders): RedirectResponse
    {
        $summary = $reminders->prepare();
        if ($summary['honor_count'] === 0) {
            return back()->with('info', 'Tidak ada honor tertunggak untuk dikirim.');
        }

        $messages = $reminders->queue($summary);
        if ($messages === null) {
            return back()->with('info', 'Nomor admin belum valid. Periksa WHATSAPP_REMINDER_TO di konfigurasi.');
        }

        $hasPendingMessages = $messages->contains(fn (WhatsAppMessage $message): bool => in_array($message->status, ['queued', 'sending'], true));
        $hasFailedMessages = $messages->contains(fn (WhatsAppMessage $message): bool => $message->status === 'failed');

        return back()->with('info', $hasPendingMessages
            ? $messages->count().' pesan pengingat honor dimasukkan ke antrean WhatsApp.'
            : ($hasFailedMessages
                ? 'Pengiriman pengingat gagal. Periksa alasan kegagalan di riwayat WhatsApp.'
                : 'Pengingat honor hari ini sudah dikirim. Pesan duplikat tidak dibuat.'));
    }

    public function index(WhatsAppPhoneNumber $phoneNumber): View
    {
        return view('whatsapp.index', [
            'messages' => WhatsAppMessage::query()->with(['recipientMitra', 'requestedBy'])->latest()->paginate(25),
            'testPetugas' => Petugas::query()
                ->whereNotNull('kontak')
                ->where('kontak', '!=', '')
                ->orderBy('nama')
                ->get(['id', 'nama', 'kontak'])
                ->filter(fn (Petugas $petugas): bool => $phoneNumber->normalize($petugas->kontak) !== null),
            'reminderReady' => $phoneNumber->normalize(config('services.fonnte.reminder_to')) !== null,
            'gatewayReady' => filled(config('services.fonnte.token')),
        ]);
    }

    public function test(Request $request, WhatsAppNotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'petugas_id' => ['required', 'integer', 'exists:petugas,id'],
        ]);

        $petugas = Petugas::query()->findOrFail($data['petugas_id']);
        $message = $notifications->queueTest($petugas);
        if ($message->status === 'failed') {
            return back()->with('info', 'Tes gagal dimasukkan: '.$message->error_message);
        }

        return back()->with('info', 'Pesan tes dimasukkan ke antrean. Periksa statusnya di riwayat pengiriman.');
    }

    public function retry(
        Request $request,
        WhatsAppMessage $whatsAppMessage,
        WhatsAppPhoneNumber $phoneNumber,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        $recipientNumber = match (true) {
            $whatsAppMessage->recipient_petugas_id !== null => Petugas::query()->whereKey($whatsAppMessage->recipient_petugas_id)->value('kontak'),
            $whatsAppMessage->recipient_mitra_id !== null => Mitra::query()->whereKey($whatsAppMessage->recipient_mitra_id)->value('whatsapp'),
            default => $whatsAppMessage->recipient_number,
        };
        $normalizedNumber = $phoneNumber->normalize($recipientNumber);
        if ($normalizedNumber === null) {
            return back()->with('info', 'Nomor penerima tidak valid. Perbarui nomor petugas atau WHATSAPP_REMINDER_TO terlebih dahulu.');
        }

        $wasQueued = DB::transaction(function () use ($request, $whatsAppMessage, $normalizedNumber): ?WhatsAppMessage {
            $message = WhatsAppMessage::query()->lockForUpdate()->findOrFail($whatsAppMessage->id);
            if ($message->status !== 'failed') {
                return null;
            }

            $message->forceFill([
                'recipient_number' => $normalizedNumber,
                'status' => 'queued',
                'attempts' => 0,
                'error_message' => null,
                'sent_at' => null,
                'requested_by_user_id' => $message->recipient_mitra_id !== null ? $request->user()?->id : $message->requested_by_user_id,
            ])->save();

            return $message;
        });
        if ($wasQueued !== null) {
            if ($wasQueued->recipient_mitra_id !== null) {
                $notifications->dispatchQueuedMitraReminder($wasQueued);
            } else {
                $notifications->dispatchQueuedMessage($wasQueued);
            }
        }

        return back()->with('info', $wasQueued
            ? 'Pesan dimasukkan kembali ke antrean.'
            : 'Hanya pesan yang gagal yang dapat dikirim ulang.');
    }
}
