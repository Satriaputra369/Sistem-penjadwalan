<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppMessage;
use App\Models\Mitra;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\TestCase;

class OverdueHonorReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Queue::fake();
        $this->travelTo(now()->setDate(2026, 12, 26)->setTime(6, 30));
        config(['services.fonnte.reminder_to' => '081234567890']);
    }

    public function test_no_unpaid_overdue_honor_does_not_queue_a_message(): void
    {
        $this->createHonor('Honor sudah dibayar', '2026-12-20', 'terbayar');

        $this->artisan('app:send-overdue-honor-reminder')
            ->expectsOutput('Tidak ada honor tertunggak. WhatsApp tidak dikirim.')
            ->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('whats_app_messages', 0);
    }

    public function test_one_overdue_honor_is_queued_and_today_paid_and_cancelled_programs_are_ignored(): void
    {
        $this->createHonor('Program tertunggak', '2026-12-25', 'belum', 125000, 'Sari Petugas');
        $this->createHonor('Program selesai hari ini', '2026-12-26', 'belum', 90000, 'Budi Hari Ini');
        $this->createHonor('Program sudah dibayar', '2026-12-20', 'terbayar', 80000, 'Citra Lunas');
        $this->createHonor('Program dibatalkan', '2026-12-20', 'belum', 70000, 'Dedi Batal', 'dibatalkan');

        $this->artisan('app:send-overdue-honor-reminder')->assertSuccessful();

        Queue::assertPushed(SendWhatsAppMessage::class, 1);
        $this->assertDatabaseCount('whats_app_messages', 1);
        $message = WhatsAppMessage::query()->sole();
        $this->assertSame('queued', $message->status);
        $this->assertStringContainsString('*Pengingat Honor Belum Dibayar* (26 Desember 2026)', $message->message);
        $this->assertStringContainsString('1. Sari Petugas - Rp125.000', $message->message);
        $this->assertStringContainsString('Program tertunggak, selesai 25 Desember 2026', $message->message);
        $this->assertStringContainsString('Total: 1 honor, Rp125.000', $message->message);
        $this->assertStringNotContainsString('Program selesai hari ini', $message->message);
        $this->assertStringNotContainsString('Program sudah dibayar', $message->message);
        $this->assertStringNotContainsString('Program dibatalkan', $message->message);
    }

    public function test_dry_run_displays_the_message_without_writing_or_queueing_it(): void
    {
        $this->createHonor('Program mode kering', '2026-12-25', 'belum', 250000, 'Eka Petugas');

        $this->artisan('app:send-overdue-honor-reminder --dry-run')
            ->expectsOutput('DRY RUN: pesan hanya ditampilkan dan tidak dikirim.')
            ->expectsOutputToContain('1. Eka Petugas - Rp250.000')
            ->expectsOutputToContain('Total:')
            ->assertSuccessful();

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('whats_app_messages', 0);
    }

    public function test_many_overdue_honors_are_split_into_messages_that_keep_the_global_total(): void
    {
        $mitra = Mitra::create(['nama' => 'Mitra Pengujian', 'jenis' => 'Perusahaan']);
        $program = Program::create([
            'mitra_id' => $mitra->id,
            'jenis' => 'pelatihan',
            'nama' => str_repeat('Program Panjang ', 8),
            'tanggal_mulai' => '2026-12-10',
            'tanggal_selesai' => '2026-12-20',
            'status' => 'selesai',
        ]);

        for ($index = 1; $index <= 40; $index++) {
            $petugas = Petugas::create([
                'nama' => str_repeat('Petugas Panjang ', 8).$index,
                'peran' => 'instruktur',
                'kontak' => '081234567890',
            ]);
            $program->petugas()->attach($petugas->id, [
                'honor' => 10000,
                'status_honor' => 'belum',
            ]);
        }

        $this->artisan('app:send-overdue-honor-reminder')->assertSuccessful();

        $messages = WhatsAppMessage::query()->orderBy('id')->get();
        $this->assertGreaterThan(1, $messages->count());
        $listedHonors = 0;
        foreach ($messages as $index => $message) {
            $this->assertLessThanOrEqual(3000, mb_strlen($message->message));
            $this->assertStringContainsString('Bagian '.($index + 1).'/'.$messages->count(), $message->message);
            $this->assertStringContainsString('Total: 40 honor, Rp400.000', $message->message);
            preg_match_all('/^\d+\. /m', $message->message, $matches);
            $listedHonors += count($matches[0]);
        }
        $this->assertSame(40, $listedHonors);
        Queue::assertPushed(SendWhatsAppMessage::class, $messages->count());
    }

    public function test_running_the_command_again_does_not_queue_a_second_successful_daily_reminder(): void
    {
        $this->createHonor('Program harian', '2026-12-25');

        $this->artisan('app:send-overdue-honor-reminder')->assertSuccessful();
        WhatsAppMessage::query()->sole()->forceFill(['status' => 'sent'])->save();
        $this->artisan('app:send-overdue-honor-reminder')->assertSuccessful();

        Queue::assertPushed(SendWhatsAppMessage::class, 1);
        $this->assertDatabaseCount('whats_app_messages', 1);
    }

    public function test_running_the_command_again_requeues_a_failed_daily_reminder(): void
    {
        $this->createHonor('Program perlu dicoba ulang', '2026-12-25');

        $this->artisan('app:send-overdue-honor-reminder')->assertSuccessful();
        $message = WhatsAppMessage::query()->sole();
        $message->forceFill(['status' => 'failed', 'attempts' => 3, 'error_message' => 'Fonnte gagal'])->save();
        $this->artisan('app:send-overdue-honor-reminder')->assertSuccessful();

        Queue::assertPushed(SendWhatsAppMessage::class, 2);
        $this->assertSame('queued', $message->refresh()->status);
        $this->assertSame(0, $message->attempts);
        $this->assertNull($message->error_message);
        $this->assertDatabaseCount('whats_app_messages', 1);
    }

    public function test_admin_can_manually_queue_the_overdue_honor_summary_from_dashboard(): void
    {
        $this->createHonor('Program tombol dashboard', '2026-12-25', 'belum', 175000, 'Fani Petugas');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('dashboard'))
            ->post(route('admin.whatsapp.reminder.send'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('info', '1 pesan pengingat honor dimasukkan ke antrean WhatsApp.');

        Queue::assertPushed(SendWhatsAppMessage::class, 1);
        $this->assertDatabaseHas('whats_app_messages', [
            'category' => 'pengingat_honor',
            'recipient_number' => '6281234567890',
            'status' => 'queued',
        ]);
    }

    public function test_manual_dashboard_action_does_not_queue_when_no_honor_is_overdue(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('dashboard'))
            ->post(route('admin.whatsapp.reminder.send'))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('info', 'Tidak ada honor tertunggak untuk dikirim.');

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('whats_app_messages', 0);
    }

    public function test_fonnte_body_failure_is_logged_even_when_http_status_is_successful(): void
    {
        config(['services.fonnte.token' => 'test-token']);
        Http::fake([
            'https://api.fonnte.com/send' => Http::response(['status' => false, 'reason' => 'device offline'], 200),
        ]);
        $message = WhatsAppMessage::query()->create([
            'event_key' => hash('sha256', 'fonnte-failure'),
            'category' => 'pengingat_honor',
            'recipient_name' => 'Admin',
            'recipient_number' => '6281234567890',
            'message' => 'Uji kegagalan gateway',
            'status' => 'queued',
        ]);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                (new SendWhatsAppMessage($message->id))->handle(app(WhatsAppGateway::class));
            } catch (RuntimeException) {
            }
        }

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === 'https://api.fonnte.com/send'
            && $request->hasHeader('Authorization', 'test-token')
            && str_contains($request->body(), 'name="target"')
            && str_contains($request->body(), '6281234567890')
            && str_contains($request->body(), 'Uji kegagalan gateway'));
        $this->assertSame('failed', $message->refresh()->status);
        $this->assertSame(3, $message->attempts);
        $this->assertStringContainsString('device offline', $message->error_message);
    }

    private function createHonor(
        string $programName,
        string $endDate,
        string $honorStatus = 'belum',
        float $amount = 100000,
        string $petugasName = 'Ayu Petugas',
        string $programStatus = 'selesai',
    ): void {
        $mitra = Mitra::create(['nama' => 'Mitra '.$programName, 'jenis' => 'Perusahaan']);
        $program = Program::create([
            'mitra_id' => $mitra->id,
            'jenis' => 'pelatihan',
            'nama' => $programName,
            'tanggal_mulai' => $endDate,
            'tanggal_selesai' => $endDate,
            'status' => $programStatus,
        ]);
        $petugas = Petugas::create([
            'nama' => $petugasName,
            'peran' => 'instruktur',
            'kontak' => '081234567890',
        ]);

        $program->petugas()->attach($petugas->id, [
            'honor' => $amount,
            'status_honor' => $honorStatus,
        ]);
    }
}
