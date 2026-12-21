<?php

namespace App\Services;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\WhatsAppMessage;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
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

            $previousAssignment = $previousPetugas->firstWhere('id', $petugas->getKey());
            $honorChanged = (float) $previousAssignment?->pivot?->honor !== (float) $petugas->pivot->honor;
            if ($programDetailsChanged || $honorChanged) {
                $previousRevision = json_encode([
                    $previousDetails,
                    (float) $previousAssignment?->pivot?->honor,
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $revision = ($program->updated_at?->format('Y-m-d H:i:s.u') ?? '').':'.hash('sha256', $previousRevision);
                $this->queueScheduleMessage('schedule-updated', 'jadwal_diubah', 'Perubahan jadwal program', $currentDetails, $petugas, $revision);
            }
        }

        foreach ($previousPetugas->whereNotIn('id', $program->petugas->modelKeys()) as $petugas) {
            $previousDetails['honor'] = (float) $petugas->pivot->honor;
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
            $details['honor'] = (float) $petugas->pivot->honor;
            $this->queueScheduleMessage('schedule-cancelled', 'jadwal_dibatalkan', 'Penugasan jadwal dibatalkan', $details, $petugas, $revision);
        }
    }

    public function queueOverdueHonorSummary(string $target, string $message, string $dateKey): WhatsAppMessage
    {
        return $this->queueMessage('honor-reminder:'.$dateKey, 'pengingat_honor', 'Atasan', $target, $message);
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
     * @param  array{id: int, name: string, partner: string, type: string, start: string, end: string, time: string, location: string, landmark: string|null, honor?: float}  $details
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
        $message = "Halo {$petugas->nama},\n\n{$heading}.\n\n"
            .'Program: '.$details['name']."\n"
            .'Mitra: '.$details['partner']."\n"
            .'Hari/tanggal: '.$dateRange."\n"
            .'Jam: '.$details['time']."\n"
            .'Lokasi: '.$details['location']."\n";
        if ($details['landmark']) {
            $message .= 'Patokan: '.$details['landmark']."\n";
        }
        $message .= 'Honor Anda: Rp'.number_format((float) ($details['honor'] ?? $petugas->pivot->honor), 0, ',', '.');

        $eventFingerprint = json_encode([
            $eventType,
            $details,
            $petugas->getKey(),
            (float) ($details['honor'] ?? $petugas->pivot->honor),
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
