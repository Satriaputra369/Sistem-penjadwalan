<?php

namespace Tests\Feature;

use App\Models\Mitra;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetugasPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_roles_and_dual_role_staff_can_view_each_schedule_layout(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 9));
        foreach ([['instruktur', null], ['asesor', null], ['instruktur', 'asesor']] as [$role, $secondRole]) {
            $staff = $this->createStaff($role, $secondRole);
            $program = $this->assignProgram($staff, 'Penugasan '.$staff->id, $role === 'asesor' ? 'ujk' : 'pelatihan');
            foreach (['kalender', 'board', 'status'] as $view) {
                $response = $this->actingAs($staff->user)->get(route('petugas.jadwal', [
                    'view' => $view, 'bulan' => '2027-01', 'detail' => $program->id,
                ]));
                $response->assertOk()->assertSee($program->nama)->assertSee(ucfirst($role))->assertSee('data-staff-detail', false)
                    ->assertSee('/jadwal-petugas/'.$program->id.'/detail', false)
                    ->assertSee('Sudah Dibayar')->assertDontSee('500.000');
                if ($view === 'kalender') {
                    $response->assertSee('staff-selected-day-agenda', false)
                        ->assertSee('data-staff-detail-panel hidden', false)
                        ->assertDontSee('<section class="card staff-selected-day-agenda" hidden', false);
                }
            }
            $this->get(route('petugas.program.detail', $program))->assertRedirect(route('petugas.jadwal'));
            $this->get(route('petugas.program.detail', $program), ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertOk()->assertSee('Sudah Dibayar')->assertDontSee('500.000')->assertDontSee('Tanggal dibayar')->assertSee('staff-program-page', false);
        }
    }

    public function test_direct_program_detail_urls_never_render_a_full_page(): void
    {
        $staff = $this->createStaff();
        $program = $this->assignProgram($staff, 'Detail AJAX Saja');
        $this->actingAs($staff->user);

        $this->get(route('petugas.program.detail', [
            'program' => $program->id,
            'view' => 'board',
            'skala' => 'minggu',
            'bulan' => '2027-01',
            'tanggal' => '2027-01-11',
            'q' => 'Detail',
            'jenis' => 'pelatihan',
            'status' => 'direncanakan',
        ]))->assertRedirect(route('petugas.jadwal', [
            'view' => 'board',
            'skala' => 'minggu',
            'bulan' => '2027-01',
            'tanggal' => '2027-01-11',
            'q' => 'Detail',
            'jenis' => 'pelatihan',
            'status' => 'direncanakan',
        ]));

        $this->get('/petugas/program/'.$program->id)->assertNotFound();
    }

    public function test_detail_interactions_have_no_full_page_navigation_fallback(): void
    {
        $script = file_get_contents(public_path('js/petugas-portal.js'));

        $this->assertIsString($script);
        $this->assertStringContainsString("event.target.closest('a[data-staff-detail]')", $script);
        $this->assertStringContainsString('event.preventDefault();', $script);
        $this->assertStringContainsString("setDetailMode('program')", $script);
        $this->assertStringContainsString('agenda.hidden = isProgramDetail', $script);
        $this->assertStringNotContainsString('window.location.assign', $script);
        $this->assertStringNotContainsString('Buka halaman detail', $script);
        $this->assertStringNotContainsString('history.pushState({ staffDetail:', $script);
    }

    public function test_agenda_includes_a_selected_date_from_the_adjacent_calendar_month(): void
    {
        $staff = $this->createStaff();
        $program = $this->assignProgram($staff, 'Agenda Bulan Berikutnya');
        $this->actingAs($staff->user)->get(route('petugas.jadwal', [
            'view' => 'kalender',
            'bulan' => '2026-12',
            'tanggal' => '2027-01-10',
        ]))->assertOk()->assertSee('staff-selected-day-agenda', false)
            ->assertSee('Agenda Bulan Berikutnya')
            ->assertViewHas('bulan', '2026-12');
    }

    public function test_filters_and_summary_only_include_own_assignments(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 9));
        $staff = $this->createStaff('instruktur', 'asesor');
        $this->assignProgram($staff, 'Pelatihan Mesin');
        $assessment = $this->assignProgram($staff, 'Uji Mesin', 'ujk');
        $other = $this->assignProgram($this->createStaff(), 'Program Rahasia');
        $this->actingAs($staff->user)->get(route('petugas.jadwal', [
            'view' => 'status', 'q' => 'Mesin', 'jenis' => 'ujk', 'status' => 'direncanakan',
        ]))->assertOk()->assertViewHas('programs', fn (array $programs): bool => array_column($programs, 'id') === [$assessment->id])
            ->assertViewHas('summary', fn (array $summary): bool => $summary['total'] === 2 && $summary['paid'] === 2)
            ->assertDontSee($other->nama);
        $this->get(route('petugas.program.detail', $other))->assertNotFound();
        $this->get(route('program.index'))->assertForbidden();
        $this->get(route('pembayaran.index'))->assertForbidden();
    }

    public function test_staff_history_response_contains_status_without_honor_amount(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 20));
        $staff = $this->createStaff();
        $program = $this->assignProgram($staff, 'Riwayat Tanpa Nominal');
        $program->update(['tanggal_selesai' => '2027-01-10', 'status' => 'selesai']);

        $response = $this->actingAs($staff->user)->get(route('petugas.riwayat'));

        $response->assertOk()->assertSee($program->nama)->assertSee('Sudah Dibayar')
            ->assertDontSee('500.000')->assertDontSee('honor_tanggal_dibayar');
        $this->assertArrayNotHasKey('honor', $response->viewData('historyPrograms')->first()->pivot->getAttributes());
    }

    public function test_week_navigation_includes_overlapping_programs(): void
    {
        $staff = $this->createStaff();
        $program = $this->assignProgram($staff, 'Lintas Minggu');
        $program->update(['tanggal_mulai' => '2027-01-08', 'tanggal_selesai' => '2027-01-12']);
        $this->actingAs($staff->user)->get(route('petugas.jadwal', [
            'skala' => 'minggu', 'tanggal' => '2027-01-11',
        ]))->assertOk()->assertViewHas('fokusTanggal', '2027-01-11')
            ->assertViewHas('periodeSebelumnya', '2027-01-04')
            ->assertViewHas('periodeBerikutnya', '2027-01-18')->assertSee('Lintas Minggu');
    }

    public function test_personal_highlight_does_not_change_colleague_or_admin_colors(): void
    {
        $staff = $this->createStaff();
        $colleague = $this->createStaff();
        $program = $this->assignProgram($staff, 'Program Bersama');
        $program->update(['highlight_color' => 3]);
        $program->petugas()->attach($colleague->id, ['highlight_color' => 4]);
        $this->actingAs($staff->user)->get(route('petugas.jadwal', ['bulan' => '2027-01']))
            ->assertOk()->assertViewHas('programs', fn (array $programs): bool => $programs[0]['warna'] === null);
        $this->get(route('petugas.program.detail', $program), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertSee('Warna jadwal saya');
        $this->actingAs($staff->user)->postJson(route('petugas.jadwal.highlight-color', $program), ['highlight_color' => 8])->assertOk();
        $this->assertDatabaseHas('program_petugas', ['program_id' => $program->id, 'petugas_id' => $staff->id, 'highlight_color' => 8]);
        $this->assertDatabaseHas('program_petugas', ['program_id' => $program->id, 'petugas_id' => $colleague->id, 'highlight_color' => 4]);
        $this->assertSame(3, $program->fresh()->highlight_color);
        $other = $this->assignProgram($colleague, 'Program Lain');
        $this->postJson(route('petugas.jadwal.highlight-color', $other), ['highlight_color' => 8])->assertNotFound();
        $this->postJson(route('petugas.jadwal.highlight-color', $program), ['highlight_color' => 16])->assertUnprocessable();
        $this->get(route('petugas.jadwal', ['bulan' => '2027-01']))->assertOk()
            ->assertSee('data-personal-legend="'.$program->id.'"', false)
            ->assertViewHas('programs', fn (array $programs): bool => $programs[0]['warna'] === 8);
        $this->postJson(route('petugas.jadwal.highlight-color', $program), ['highlight_color' => null])
            ->assertOk()->assertJsonPath('highlight_color', null)->assertJsonPath('class', 'pl');
        $this->get(route('petugas.jadwal', ['bulan' => '2027-01']))->assertOk()
            ->assertDontSee('data-personal-legend="'.$program->id.'"', false);
        $this->assertSame(3, $program->fresh()->highlight_color);
        $this->actingAs($colleague->user)->get(route('petugas.jadwal', ['bulan' => '2027-01']))
            ->assertOk()->assertViewHas('programs', fn (array $programs): bool => $programs[0]['warna'] === 4);
    }

    public function test_empty_state_and_invalid_query_values_render_safely(): void
    {
        $staff = $this->createStaff('asesor');
        $this->actingAs($staff->user)->get(route('petugas.jadwal', [
            'q' => ['bad'], 'jenis' => ['bad'], 'status' => ['bad'], 'bulan' => 'invalid', 'tanggal' => '2027-02-31',
        ]))->assertOk()->assertSee('Belum ada jadwal pada periode ini.')->assertViewHas('search', '');
    }

    public function test_guests_admins_and_unlinked_accounts_cannot_access_portal(): void
    {
        $this->get(route('petugas.jadwal'))->assertRedirect(route('login'));
        $user = User::factory()->create();
        $user->forceFill(['role' => 'admin'])->save();
        $this->actingAs($user)->get(route('petugas.jadwal'))->assertForbidden();
        $user->forceFill(['role' => 'petugas'])->save();
        $this->get(route('petugas.jadwal'))->assertForbidden();
    }

    private function createStaff(string $role = 'instruktur', ?string $secondRole = null): Petugas
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'petugas'])->save();

        return Petugas::create(['user_id' => $user->id, 'nama' => $user->name, 'peran' => $role, 'peran_kedua' => $secondRole]);
    }

    private function assignProgram(Petugas $staff, string $name, string $type = 'pelatihan'): Program
    {
        $mitra = Mitra::create(['nama' => 'Mitra Uji', 'jenis' => 'Perusahaan']);
        $program = Program::create([
            'mitra_id' => $mitra->id, 'nama' => $name, 'jenis' => $type,
            'tanggal_mulai' => '2027-01-10', 'tanggal_selesai' => '2027-01-10', 'status' => 'direncanakan',
        ]);
        $program->petugas()->attach($staff->id, ['honor' => 500000, 'status_honor' => 'terbayar', 'honor_tanggal_dibayar' => '2027-01-05']);

        return $program;
    }
}
