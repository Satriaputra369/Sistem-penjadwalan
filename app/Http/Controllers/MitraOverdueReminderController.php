<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Models\User;
use App\Services\MitraContractSummaryService;
use App\Services\WhatsAppNotificationService;
use App\Services\WhatsAppPhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MitraOverdueReminderController extends Controller
{
    public function preview(
        Request $request,
        MitraContractSummaryService $contractSummary,
        WhatsAppPhoneNumber $phoneNumber,
        WhatsAppNotificationService $notifications,
    ): JsonResponse {
        $mitraIds = $this->validatedMitraIds($request);
        $mitras = Mitra::query()
            ->with('programs.pembayaran.termin')
            ->whereKey($mitraIds)
            ->get()
            ->keyBy('id');
        $dateKey = today()->toDateString();

        $results = collect($mitraIds)
            ->map(fn (int $mitraId): array => $this->previewMitra(
                $mitraId,
                $mitras->get($mitraId),
                $dateKey,
                $contractSummary,
                $phoneNumber,
                $notifications,
            ))
            ->values();

        return response()->json(['results' => $results]);
    }

    public function store(
        Request $request,
        MitraContractSummaryService $contractSummary,
        WhatsAppPhoneNumber $phoneNumber,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        $mitraIds = $this->validatedMitraIds($request);
        $mitras = Mitra::query()
            ->with('programs.pembayaran.termin')
            ->whereKey($mitraIds)
            ->get()
            ->keyBy('id');
        $dateKey = today()->toDateString();
        $requestedBy = $request->user();
        abort_unless($requestedBy instanceof User && $requestedBy->role === 'admin', 403);

        $results = [];
        foreach ($mitraIds as $mitraId) {
            $mitra = $mitras->get($mitraId);
            $preview = $this->previewMitra($mitraId, $mitra, $dateKey, $contractSummary, $phoneNumber, $notifications);
            if ($preview['status'] === 'already_reminded') {
                $results[] = $this->result($preview, 'dilewati', 'Mitra sudah diingatkan hari ini.');

                continue;
            }

            $skipReason = in_array($preview['status'], ['ready', 'retry'], true) ? null : $preview['reason'];
            $whatsAppMessage = $notifications->queueMitraReminder(
                $mitraId,
                $mitra,
                $requestedBy,
                $mitra?->whatsapp,
                $preview['message'] ?? '',
                $dateKey,
                $skipReason,
            );

            $status = match ($whatsAppMessage->status) {
                'sent' => 'terkirim',
                'queued', 'sending' => 'antrean',
                'failed' => 'gagal',
                default => 'dilewati',
            };
            $results[] = $this->result($preview, $status, $whatsAppMessage->error_message);
        }

        $queuedCount = collect($results)->where('status', 'antrean')->count();
        $message = $queuedCount > 0
            ? $queuedCount.' pengingat dimasukkan ke antrean WhatsApp. Status akhir terlihat di riwayat Notifikasi WhatsApp.'
            : 'Tidak ada pengingat baru yang masuk ke antrean.';

        return back()->with('info', $message)->with('mitraReminderResults', $results);
    }

    /**
     * @return list<int>
     */
    private function validatedMitraIds(Request $request): array
    {
        $data = $request->validate([
            'mitra_ids' => ['required', 'array', 'min:1', 'max:100'],
            'mitra_ids.*' => ['required', 'integer', 'min:1', 'distinct:strict'],
        ]);

        return array_map(static fn (mixed $mitraId): int => (int) $mitraId, $data['mitra_ids']);
    }

    /**
     * @return array{id: int, name: string, pic: string, number: string, amount: float, message: string, status: string, reason: string|null}
     */
    private function previewMitra(
        int $mitraId,
        ?Mitra $mitra,
        string $dateKey,
        MitraContractSummaryService $contractSummary,
        WhatsAppPhoneNumber $phoneNumber,
        WhatsAppNotificationService $notifications,
    ): array {
        if (! $mitra) {
            return [
                'id' => $mitraId,
                'name' => 'Mitra #'.$mitraId,
                'pic' => '—',
                'number' => '—',
                'amount' => 0,
                'message' => '',
                'status' => 'skipped',
                'reason' => 'Data mitra sudah tidak ditemukan.',
            ];
        }

        $summary = $contractSummary->summarize($mitra);
        $target = $phoneNumber->normalize($mitra->whatsapp);
        $message = $contractSummary->reminderMessage($mitra, $summary['unpaid_amount']);
        $existingMessage = $notifications->findMitraReminder($mitraId, $dateKey);

        if ($existingMessage && in_array($existingMessage->status, ['queued', 'sending', 'sent'], true)) {
            return [
                'id' => $mitraId,
                'name' => $mitra->nama,
                'pic' => $mitra->pic ?: '—',
                'number' => $target ?? ($mitra->whatsapp ?: '—'),
                'amount' => $summary['unpaid_amount'],
                'message' => $message,
                'status' => 'already_reminded',
                'reason' => 'Mitra sudah diingatkan hari ini.',
            ];
        }

        $reason = match (true) {
            $summary['status'] !== 'belum_lunas' => $summary['status'] === 'lunas'
                ? 'Kontrak mitra sudah lunas.'
                : 'Mitra belum memiliki kontrak pembayaran.',
            $summary['unpaid_amount'] <= 0 => 'Tidak ada sisa tagihan yang dapat diingatkan.',
            $target === null => 'Nomor WhatsApp kosong atau tidak valid.',
            default => null,
        };

        return [
            'id' => $mitraId,
            'name' => $mitra->nama,
            'pic' => $mitra->pic ?: '—',
            'number' => $target ?? ($mitra->whatsapp ?: '—'),
            'amount' => $summary['unpaid_amount'],
            'message' => $message,
            'status' => $reason === null ? ($existingMessage?->status === 'failed' ? 'retry' : 'ready') : 'skipped',
            'reason' => $reason ?? ($existingMessage?->status === 'failed' ? 'Percobaan sebelumnya gagal; pengiriman dapat dicoba lagi.' : null),
        ];
    }

    /** @param array<string, mixed> $preview */
    private function result(array $preview, string $status, ?string $reason): array
    {
        return [
            'mitra' => $preview['name'],
            'pic' => $preview['pic'],
            'status' => $status,
            'reason' => $reason,
        ];
    }
}
