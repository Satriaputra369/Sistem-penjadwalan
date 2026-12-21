<?php

namespace App\Console\Commands;

use App\Models\Program;
use App\Services\WhatsAppNotificationService;
use App\Services\WhatsAppPhoneNumber;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('app:send-overdue-honor-reminder')]
#[Description('Kirim rangkuman WhatsApp honor petugas yang sudah melewati masa pembayaran.')]
class SendOverdueHonorReminder extends Command
{
    public function handle(WhatsAppNotificationService $notifications, WhatsAppPhoneNumber $phoneNumber): int
    {
        $cutoffDate = today()->subDays(3)->toDateString();
        $programs = Program::query()
            ->with(['petugas' => fn ($query) => $query->where('program_petugas.status_honor', 'belum')])
            ->whereDate('tanggal_selesai', '<=', $cutoffDate)
            ->whereHas('petugas', fn (Builder $query) => $query->where('program_petugas.status_honor', 'belum'))
            ->orderBy('tanggal_selesai')
            ->get();

        $groupedHonors = [];
        $grandTotal = 0.0;
        foreach ($programs as $program) {
            foreach ($program->petugas as $petugas) {
                $amount = (float) $petugas->pivot->honor;
                $groupedHonors[$petugas->id] ??= [
                    'name' => $petugas->nama,
                    'total' => 0.0,
                    'programs' => [],
                ];
                $daysLate = (int) Carbon::parse($program->tanggal_selesai)
                    ->addDays(3)
                    ->diffInDays(today());
                $groupedHonors[$petugas->id]['programs'][] = [
                    'name' => $program->nama,
                    'date' => $program->tanggal_mulai->locale('id')->translatedFormat('j M Y')
                        .' – '.$program->tanggal_selesai->locale('id')->translatedFormat('j M Y'),
                    'amount' => $amount,
                    'days_late' => $daysLate,
                ];
                $groupedHonors[$petugas->id]['total'] += $amount;
                $grandTotal += $amount;
            }
        }

        if ($groupedHonors === []) {
            $this->info('Tidak ada honor yang melewati batas pembayaran. WhatsApp tidak dikirim.');

            return self::SUCCESS;
        }

        $target = config('services.fonnte.reminder_to');
        if (! is_string($target) || $phoneNumber->normalize($target) === null) {
            $this->error('Nomor atasan belum valid. Isi WHATSAPP_REMINDER_TO di .env.');

            return self::FAILURE;
        }
        $message = 'Pengingat Honor Belum Dibayar ('.today()->locale('id')->translatedFormat('j M Y').")\n\n";
        $petugasNumber = 1;
        foreach ($groupedHonors as $petugas) {
            $message .= $petugasNumber.'. '.$petugas['name']."\n";
            foreach ($petugas['programs'] as $program) {
                $message .= '- Program: '.$program['name']."\n"
                    .'- Tanggal: '.$program['date']."\n"
                    .'- Honor: Rp'.number_format($program['amount'], 0, ',', '.')."\n"
                    .'- Terlambat: '.$program['days_late']." hari\n";
            }
            $message .= 'Total '.$petugas['name'].': Rp'.number_format($petugas['total'], 0, ',', '.')."\n\n";
            $petugasNumber++;
        }
        $message .= 'Total semua: Rp'.number_format($grandTotal, 0, ',', '.');

        $notifications->queueOverdueHonorSummary(
            $target,
            $message,
            today()->toDateString(),
        );

        $this->info('Rangkuman pengingat honor dimasukkan ke antrean WhatsApp.');

        return self::SUCCESS;
    }
}
