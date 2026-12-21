<?php

namespace Tests\Feature;

use App\Models\Mitra;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramHighlightColorTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_color_and_see_matching_calendar_bars_and_legend_then_reset(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $program = $this->program();
        $url = route('program.index', ['bulan' => '2027-01', 'detail' => $program->id]);
        $this->from($url)->post(route('program.highlight-color', $program), ['highlight_color' => 0])
            ->assertRedirect($url)->assertSessionHasNoErrors();
        $this->assertSame(0, $program->fresh()->highlight_color);
        foreach ([['bulan' => '2027-01'], ['skala' => 'minggu', 'tanggal' => '2027-01-11']] as $period) {
            $this->get(route('program.index', $period + ['detail' => $program->id]))->assertOk()
                ->assertSee('Warna balok program')->assertSee('data-program-legend="'.$program->id.'"', false)
                ->assertViewHas('coloredPrograms', fn ($programs): bool => $programs->pluck('id')->all() === [$program->id])
                ->assertViewHas('minggu', fn (array $weeks): bool => collect($weeks)->pluck('bar')->flatten(1)->where('source', 'program')->every(fn (array $bar): bool => $bar['kelas'] === 'program-color-0'));
        }
        $this->post(route('program.highlight-color', $program), ['highlight_color' => ''])->assertRedirect();
        $this->assertNull($program->fresh()->highlight_color);
        $this->get($url)->assertOk()->assertDontSee('data-program-legend="'.$program->id.'"', false);
    }

    public function test_legend_respects_period_and_filters_without_a_three_program_limit(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        for ($index = 0; $index < 4; $index++) {
            $this->program()->update(['highlight_color' => $index]);
        }
        $this->get(route('program.index', ['bulan' => '2027-01']))->assertOk()
            ->assertViewHas('coloredPrograms', fn ($programs): bool => $programs->count() === 4);
        foreach ([['bulan' => '2027-03'], ['bulan' => '2027-01', 'q' => 'Tidak ditemukan']] as $filters) {
            $this->get(route('program.index', $filters))->assertOk()
                ->assertViewHas('coloredPrograms', fn ($programs): bool => $programs->isEmpty());
        }
    }

    public function test_color_updates_require_admin_and_valid_palette_value(): void
    {
        $program = $this->program();
        $route = route('program.highlight-color', $program);
        $this->post($route, ['highlight_color' => 1])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'petugas']))->post($route, ['highlight_color' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([-1, 16, 'red', 1.5] as $color) {
            $this->postJson($route, ['highlight_color' => $color])->assertUnprocessable();
        }
        $this->postJson($route, [])->assertUnprocessable();
        $this->assertNull($program->fresh()->highlight_color);
    }

    private function program(): Program
    {
        $mitra = Mitra::create(['nama' => 'Mitra Warna', 'jenis' => 'Perusahaan']);

        return Program::create([
            'mitra_id' => $mitra->id, 'nama' => 'Pelatihan Warna', 'jenis' => 'pelatihan',
            'tanggal_mulai' => '2027-01-10', 'tanggal_selesai' => '2027-01-12', 'status' => 'direncanakan',
        ]);
    }
}
