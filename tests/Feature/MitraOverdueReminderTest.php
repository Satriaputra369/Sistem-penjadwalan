<?php

namespace Tests\Feature;

use App\Jobs\SendMitraOverdueReminder;
use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\Program;
use App\Models\TerminPembayaran;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\MitraContractSummaryService;
use App\Services\WhatsAppGateway;
use App\Services\WhatsAppPhoneNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mockery;
use Tests\TestCase;

class MitraOverdueReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Queue::fake();
        $this->travelTo(now()->setDate(2026, 12, 26)->setTime(10, 0));
    }

    public function test_preview_is_a_dry_run_and_returns_a_separate_message_per_mitra(): void
    {
        $first = $this->createMitraWithContract('Mitra Satu', 'PIC Satu', '081234567801', 200000, 50000);
        $second = $this->createMitraWithContract('Mitra Dua', 'PIC Dua', '081234567802', 120000, 20000);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->postJson(route('mitra.reminders.preview'), [
            'mitra_ids' => [$first->id, $second->id],
        ]);

        $response->assertOk()
            ->assertJsonCount(2, 'results')
            ->assertJsonPath('results.0.name', 'Mitra Satu')
            ->assertJsonPath('results.0.pic', 'PIC Satu')
            ->assertJsonPath('results.0.number', '6281234567801')
            ->assertJsonPath('results.0.amount', 150000)
            ->assertJsonPath('results.0.status', 'ready')
            ->assertJsonPath('results.1.name', 'Mitra Dua')
            ->assertJsonPath('results.1.message', "Yth. Bapak/Ibu PIC Dua,\nKami ingin mengingatkan bahwa masih terdapat sisa pembayaran kontrak Mitra Dua sebesar Rp100.000. Mohon konfirmasinya. Jika sudah melakukan pembayaran, abaikan pesan ini.\nTerima kasih.");

        Queue::assertNothingPushed();
        $this->assertDatabaseCount('whats_app_messages', 0);
    }

    public function test_selected_unpaid_mitra_are_queued_and_paid_mitra_are_logged_as_skipped(): void
    {
        $unpaid = $this->createMitraWithContract('Mitra Menunggak', 'PIC Menunggak', '081234567803', 250000, 50000);
        $paid = $this->createMitraWithContract('Mitra Lunas', 'PIC Lunas', '081234567804', 100000, 100000, true);
        $admin = $this->admin();

        $response = $this->actingAs($admin)->from(route('mitra.index'))->post(route('mitra.reminders.store'), [
            'mitra_ids' => [$unpaid->id, $paid->id],
        ]);

        $response->assertRedirect(route('mitra.index'))
            ->assertSessionHas('mitraReminderResults', function (array $results): bool {
                return $results[0]['status'] === 'antrean'
                    && $results[1]['status'] === 'dilewati';
            });
        Queue::assertPushed(SendMitraOverdueReminder::class, 1);
        $this->assertDatabaseHas('whats_app_messages', [
            'recipient_mitra_id' => $unpaid->id,
            'requested_by_user_id' => $admin->id,
            'status' => 'queued',
        ]);
        $this->assertDatabaseHas('whats_app_messages', [
            'recipient_mitra_id' => $paid->id,
            'requested_by_user_id' => $admin->id,
            'status' => 'skipped',
        ]);
        $this->assertDatabaseHas('whats_app_messages', [
            'recipient_mitra_id' => $unpaid->id,
            'message' => "Yth. Bapak/Ibu PIC Menunggak,\nKami ingin mengingatkan bahwa masih terdapat sisa pembayaran kontrak Mitra Menunggak sebesar Rp200.000. Mohon konfirmasinya. Jika sudah melakukan pembayaran, abaikan pesan ini.\nTerima kasih.",
        ]);
    }

    public function test_same_mitra_cannot_be_queued_twice_on_the_same_day(): void
    {
        $mitra = $this->createMitraWithContract('Mitra Idempoten', 'PIC Idempoten', '081234567805', 150000, 25000);
        $admin = $this->admin();
        $payload = ['mitra_ids' => [$mitra->id]];

        $this->actingAs($admin)->post(route('mitra.reminders.store'), $payload)->assertRedirect();
        $this->actingAs($admin)->post(route('mitra.reminders.store'), $payload)
            ->assertSessionHas('mitraReminderResults', fn (array $results): bool => $results[0]['status'] === 'dilewati');

        Queue::assertPushed(SendMitraOverdueReminder::class, 1);
        $this->assertDatabaseCount('whats_app_messages', 1);
    }

    public function test_invalid_number_is_skipped_and_logged_without_queueing(): void
    {
        $mitra = $this->createMitraWithContract('Mitra Tanpa WA', 'PIC Kosong', '', 50000, 10000);

        $this->actingAs($this->admin())->post(route('mitra.reminders.store'), ['mitra_ids' => [$mitra->id]])
            ->assertSessionHas('mitraReminderResults', fn (array $results): bool => $results[0]['status'] === 'dilewati');

        Queue::assertNothingPushed();
        $this->assertDatabaseHas('whats_app_messages', [
            'recipient_mitra_id' => $mitra->id,
            'status' => 'skipped',
            'error_message' => 'Nomor WhatsApp kosong atau tidak valid.',
        ]);
    }

    public function test_worker_rechecks_contract_and_skips_if_mitra_paid_after_queueing(): void
    {
        $mitra = $this->createMitraWithContract('Mitra Baru Lunas', 'PIC Baru Lunas', '081234567806', 80000, 20000);
        $this->actingAs($this->admin())->post(route('mitra.reminders.store'), ['mitra_ids' => [$mitra->id]]);
        $message = WhatsAppMessage::query()->sole();
        TerminPembayaran::query()->whereHas('pembayaran', fn ($query) => $query->where('program_id', $mitra->programs()->value('programs.id')))
            ->update(['status' => 'lunas', 'nominal' => 80000]);

        $gateway = Mockery::mock(WhatsAppGateway::class);
        $gateway->shouldNotReceive('send');
        (new SendMitraOverdueReminder($message->id))->handle(
            $gateway,
            app(MitraContractSummaryService::class),
            app(WhatsAppPhoneNumber::class),
        );

        $this->assertSame('skipped', $message->refresh()->status);
        $this->assertStringContainsString('sudah lunas', $message->error_message);
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function createMitraWithContract(
        string $name,
        string $pic,
        string $phone,
        float $contractAmount,
        float $receivedAmount,
        bool $paid = false,
    ): Mitra {
        $mitra = Mitra::create([
            'nama' => $name,
            'jenis' => 'Perusahaan',
            'pic' => $pic,
            'whatsapp' => $phone,
        ]);
        $program = Program::create([
            'mitra_id' => $mitra->id,
            'jenis' => 'pelatihan',
            'nama' => 'Program '.$name,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'status' => 'selesai',
        ]);
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 1,
            'nilai_kontrak' => $contractAmount,
            'nominal_dp' => $receivedAmount,
        ]);
        TerminPembayaran::create([
            'pembayaran_id' => $payment->id,
            'nama' => 'Termin pertama',
            'jatuh_tempo' => '2026-12-20',
            'tanggal_dibayar' => $paid ? '2026-12-20' : null,
            'nominal' => $paid ? $contractAmount : $receivedAmount,
            'status' => 'lunas',
        ]);
        if (! $paid) {
            TerminPembayaran::create([
                'pembayaran_id' => $payment->id,
                'nama' => 'Termin tersisa',
                'jatuh_tempo' => '2026-12-25',
                'nominal' => max($contractAmount - $receivedAmount, 0),
                'status' => 'belum',
            ]);
        }

        return $mitra;
    }
}
