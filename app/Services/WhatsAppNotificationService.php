<?php

namespace App\Services;

use App\Jobs\SendMitraOverdueReminder;
use App\Jobs\SendWhatsAppMessage;
use App\Models\Mitra;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsAppNotificationService
{
    public function __construct(private WhatsAppPhoneNumber $phoneNumber) {}

    public function notifyProgramCreated(Program $program): void
    {
        $program->loadMissing(['mitra', 'petugas']);
        $details = $this->programDetails($program);
        $revision = $program->created_at?->format('Y-m-d H:i:s.u') ?? '';

        foreach ($program->petugas as $petugas) {
            $this->queueScheduleMessage('schedule-created', 'jadwal_baru', 'Jadwal baru untuk Anda', $details, $petugas, $revision);
        }
    }

    /**
     * @param  Collection<int, Petugas>  $previousPetugas
     */
    public function notifyProgramUpdated(Program $program, Program $previousProgram, Collection $previousPetugas): void
    {
        $program->loadMissing(['mitra', 'petugas']);
        $previousProgram->loadMissing('mitra');
        $previousDetails = $this->programDetails($previousProgram);
        $currentDetails = $this->programDetails($program);
        $programDetailsChanged = $previousDetails !== $currentDetails;
        $previousIds = $previousPetugas->modelKeys();

        foreach ($program->petugas as $petugas) {
            if (! in_array($petugas->getKey(), $previousIds, true)) {
                $revision = $program->updated_at?->format('Y-m-d H:i:s.u') ?? '';
                $this->queueScheduleMessage('schedule-created', 'jadwal_baru', 'Jadwal baru untuk Anda', $currentDetails, $petugas, $revision);

                continue;
            }

            if ($programDetailsChanged) {
                $previousRevision = json_encode($previousDetails, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $revision = ($program->updated_at?->format('Y-m-d H:i:s.u') ?? '').':'.hash('sha256', $previousRevision);
                $this->queueScheduleMessage('schedule-updated', 'jadwal_diubah', 'Perubahan jadwal program', $currentDetails, $petugas, $revision);
            }
        }

        foreach ($previousPetugas->whereNotIn('id', $program->petugas->modelKeys()) as $petugas) {
            $revision = $program->updated_at?->format('Y-m-d H:i:s.u') ?? '';
            $this->queueScheduleMessage('schedule-cancelled', 'jadwal_dibatalkan', 'Penugasan jadwal dibatalkan', $previousDetails, $petugas, $revision);
        }
    }

    public function notifyProgramDeleted(Program $program): void
    {
        $program->loadMissing(['mitra', 'petugas']);
        $details = $this->programDetails($program);
        $revision = $program->updated_at?->format('Y-m-d H:i:s.u') ?? '';

        foreach ($program->petugas as $petugas) {
            $this->queueScheduleMessage('schedule-cancelled', 'jadwal_dibatalkan', 'Penugasan jadwal dibatalkan', $details, $petugas, $revision);
        }
    }

    public function queueOverdueHonorSummary(string $target, string $message, string $dateKey, int $part = 1): WhatsAppMessage
    {
        $eventKey = 'honor-reminder:'.$dateKey.($part > 1 ? ':part:'.$part : '');
        $whatsAppMessage = $this->queueMessage($eventKey, 'pengingat_honor', 'Admin', $target, $message);
        $normalizedTarget = $this->phoneNumber->normalize($target);

        if ($whatsAppMessage->status === 'failed' && $normalizedTarget !== null) {
            $wasRequeued = DB::transaction(function () use ($normalizedTarget, $message, $whatsAppMessage): bool {
                $storedMessage = WhatsAppMessage::query()->lockForUpdate()->find($whatsAppMessage->getKey());
                if (! $storedMessage || $storedMessage->status !== 'failed') {
                    return false;
                }

                $storedMessage->forceFill([
                    'recipient_number' => $normalizedTarget,
                    'message' => $message,
                    'status' => 'queued',
                    'attempts' => 0,
                    'provider_message_id' => null,
                    'error_message' => null,
                    'sent_at' => null,
                ])->save();

                return true;
            });

            if ($wasRequeued) {
                $this->dispatchQueuedMessage($whatsAppMessage->refresh());
            }
        }

        return $whatsAppMessage->refresh();
    }

    public function findMitraReminder(int $mitraId, string $dateKey): ?WhatsAppMessage
    {
        return WhatsAppMessage::query()
            ->where('event_key', hash('sha256', "mitra-overdue-reminder:{$dateKey}:{$mitraId}"))
            ->first();
    }

    public function queueMitraReminder(
        int $mitraId,
        ?Mitra $mitra,
        User $requestedBy,
        ?string $target,
        string $message,
        string $dateKey,
        ?string $skipReason = null,
    ): WhatsAppMessage {
        $normalizedTarget = $this->phoneNumber->normalize($target);
        $canQueue = $normalizedTarget !== null && $skipReason === null;
        $eventKey = hash('sha256', "mitra-overdue-reminder:{$dateKey}:{$mitraId}");
        $attributes = [
            'category' => 'mitra_tunggakan',
            'recipient_mitra_id' => $mitra?->getKey(),
            'requested_by_user_id' => $requestedBy->getKey(),
            'recipient_name' => $mitra?->pic ?: ($mitra?->nama ?? 'Mitra #'.$mitraId),
            'recipient_number' => $normalizedTarget ?? ($target ?: 'Nomor WhatsApp belum diisi'),
            'message' => $message,
            'status' => $canQueue ? 'queued' : 'skipped',
            'attempts' => 0,
            'provider_message_id' => null,
            'error_message' => $canQueue ? null : ($skipReason ?? 'Nomor WhatsApp tidak valid atau belum diisi.'),
            'sent_at' => null,
        ];
        $whatsAppMessage = WhatsAppMessage::query()->firstOrCreate(['event_key' => $eventKey], $attributes);
        if ($whatsAppMessage->wasRecentlyCreated) {
            if ($canQueue) {
                $this->dispatchQueuedMitraReminder($whatsAppMessage);
            }

            return $whatsAppMessage;
        }

        $shouldDispatch = false;
        $whatsAppMessage = DB::transaction(function () use ($eventKey, $attributes, $canQueue, &$shouldDispatch): WhatsAppMessage {
            $message = WhatsAppMessage::query()->where('event_key', $eventKey)->lockForUpdate()->firstOrFail();
            if (in_array($message->status, ['queued', 'sending', 'sent'], true)) {
                return $message;
            }

            $message->forceFill($attributes)->save();
            $shouldDispatch = $canQueue;

            return $message;
        });

        if ($shouldDispatch) {
            $this->dispatchQueuedMitraReminder($whatsAppMessage);
        }

        return $whatsAppMessage->refresh();
    }

    public function queueTest(Petugas $petugas): WhatsAppMessage
    {
        return $this->queueMessage(
            'test:'.Str::uuid(),
            'tes_kirim',
            $petugas->nama,
            $petugas->kontak,
            'Tes kirim WhatsApp dari '.config('app.name').' berhasil dijadwalkan pada '.now()->locale('id')->translatedFormat('j M Y H.i').'.',
            (int) $petugas->getKey(),
        );
    }

    public function queueMessage(
        string $eventKey,
        string $category,
        ?string $recipientName,
        ?string $recipientNumber,
        string $message,
        ?int $recipientPetugasId = null,
    ): WhatsAppMessage {
        $normalizedNumber = $this->phoneNumber->normalize($recipientNumber);
        $isValidNumber = $normalizedNumber !== null;
        $whatsAppMessage = WhatsAppMessage::query()->firstOrCreate(
            ['event_key' => hash('sha256', $eventKey)],
            [
                'category' => $category,
                'recipient_petugas_id' => $recipientPetugasId,
                'recipient_name' => $recipientName,
                'recipient_number' => $normalizedNumber ?? ($recipientNumber ?: 'Nomor belum diatur'),
                'message' => $message,
                'status' => $isValidNumber ? 'queued' : 'failed',
                'error_message' => $isValidNumber ? null : 'Nomor WhatsApp tidak valid atau belum diatur.',
            ],
        );

        if ($whatsAppMessage->wasRecentlyCreated && $isValidNumber) {
            $this->dispatchQueuedMessage($whatsAppMessage);
        }

        return $whatsAppMessage;
    }

    public function dispatchQueuedMessage(WhatsAppMessage $whatsAppMessage): void
    {
        Cache::lock('whatsapp:send-schedule', 10)->block(5, function () use ($whatsAppMessage): void {
            $now = now()->timestamp;
            $scheduledAt = max($now, (int) Cache::get('whatsapp:send-next-at', $now));
            Cache::put('whatsapp:send-next-at', $scheduledAt + 30, now()->addDay());

            SendWhatsAppMessage::dispatch($whatsAppMessage->id)
                ->delay(max(0, $scheduledAt - $now));
        });
    }

    public function dispatchQueuedMitraReminder(WhatsAppMessage $whatsAppMessage): void
    {
        Cache::lock('whatsapp:send-schedule', 10)->block(5, function () use ($whatsAppMessage): void {
            $now = now()->timestamp;
            $scheduledAt = max($now, (int) Cache::get('whatsapp:send-next-at', $now));
            Cache::put('whatsapp:send-next-at', $scheduledAt + 30, now()->addDay());

            SendMitraOverdueReminder::dispatch($whatsAppMessage->id)
                ->delay(max(0, $scheduledAt - $now));
        });
    }

    /**
     * @return array{id: int, name: string, partner: string, type: string, start: string, end: string, time: string, location: string, landmark: string|null}
     */
    private function programDetails(Program $program): array
    {
        return [
            'id' => (int) $program->id,
            'name' => $program->nama,
            'partner' => $program->mitra?->nama ?? 'Mitra',
            'type' => $program->jenis,
            'start' => $program->tanggal_mulai->toDateString(),
            'end' => $program->tanggal_selesai->toDateString(),
            'time' => $program->jam ?: 'Belum ditentukan',
            'location' => $program->lokasi ?: 'Belum ditentukan',
            'landmark' => $program->patokan,
        ];
    }

    /**
     * @param  array{id: int, name: string, partner: string, type: string, start: string, end: string, time: string, location: string, landmark: string|null}  $details
     */
    private function queueScheduleMessage(
        string $eventType,
        string $category,
        string $heading,
        array $details,
        Petugas $petugas,
        string $eventRevision,
    ): void {
        $startsAt = Carbon::parse($details['start'])->locale('id');
        $endsAt = Carbon::parse($details['end'])->locale('id');
        $dateRange = $startsAt->isSameDay($endsAt)
            ? $startsAt->translatedFormat('l, j M Y')
            : $startsAt->translatedFormat('j M Y').' – '.$endsAt->translatedFormat('j M Y');
        $message = rtrim("Halo {$petugas->nama},\n\n{$heading}.\n\n"
            .'Program: '.$details['name']."\n"
            .'Mitra: '.$details['partner']."\n"
            .'Hari/tanggal: '.$dateRange."\n"
            .'Jam: '.$details['time']."\n"
            .'Lokasi: '.$details['location']."\n");
        if ($details['landmark']) {
            $message .= 'Patokan: '.$details['landmark']."\n";
        }
        $eventFingerprint = json_encode([
            $eventType,
            $details,
            $petugas->getKey(),
            $eventRevision,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        $this->queueMessage(
            $eventFingerprint,
            $category,
            $petugas->nama,
            $petugas->kontak,
            $message,
            (int) $petugas->getKey(),
        );
    }
}
