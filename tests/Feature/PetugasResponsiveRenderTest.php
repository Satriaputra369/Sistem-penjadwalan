<?php

namespace Tests\Feature;

use App\Models\Mitra;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Vite;
use Tests\TestCase;

class PetugasResponsiveRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_views_render_long_assignment_content_and_empty_states(): void
    {
        app(Vite::class)->useHotFile(storage_path('app/responsive-preview/unused.hot'));
        $this->travelTo(now()->setDate(2027, 1, 10)->startOfDay());
        foreach (['instruktur', 'asesor'] as $role) {
            $user = User::factory()->create(['name' => 'Petugas Pengujian Tampilan Perangkat Seluler']);
            $user->forceFill(['role' => 'petugas'])->save();
            $staff = Petugas::create(['user_id' => $user->id, 'nama' => $user->name, 'peran' => $role]);
            $mitra = Mitra::create(['nama' => 'Mitra Pengujian Pendidikan dan Pelatihan Kompetensi Indonesia', 'jenis' => 'Perusahaan']);
            $this->actingAs($user);
            foreach (['empty', 'assigned'] as $state) {
                $program = null;
                if ($state === 'assigned') {
                    $program = Program::create([
                        'mitra_id' => $mitra->id, 'nama' => 'Program Pengembangan Kompetensi dan Sertifikasi Keselamatan Kerja',
                        'jenis' => $role === 'asesor' ? 'ujk' : 'pelatihan',
                        'tanggal_mulai' => '2027-01-10', 'tanggal_selesai' => '2027-01-15', 'status' => 'direncanakan',
                        'lokasi' => 'Gedung Pelatihan Lantai 10, Jalan Pendidikan dan Pengembangan Kompetensi Nomor 125 Jakarta',
                        'jam' => '08:00–16:00',
                    ]);
                    $program->petugas()->attach($staff->id, ['honor' => 12500000, 'status_honor' => 'belum']);
                }
                foreach (['kalender', 'minggu', 'status', 'board'] as $view) {
                    foreach ($program ? [false, true] : [false] as $detail) {
                        $response = $this->get(route('petugas.jadwal', [
                            'view' => $view === 'minggu' ? 'kalender' : $view,
                            'skala' => $view === 'minggu' ? 'minggu' : 'bulan', 'bulan' => '2027-01',
                            'tanggal' => '2027-01-11', 'detail' => $detail ? $program->id : null,
                        ]))->assertOk()->assertSee($staff->nama);
                        if ($detail) {
                            $response->assertSee('data-staff-detail', false)->assertSee('Tutup detail');
                            $this->get(route('petugas.program.detail', $program), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()
                                ->assertSee($program->lokasi)->assertSee('Warna jadwal saya');
                        }
                        if (getenv('EXPORT_RESPONSIVE_FIXTURES')) {
                            $directory = storage_path('app/responsive-preview');
                            if (! is_dir($directory)) {
                                mkdir($directory, 0777, true);
                            }
                            file_put_contents($directory.'/'.$role.'-'.$state.'-'.$view.($detail ? '-detail' : '').'.html', $response->getContent());
                        }
                    }
                }
            }
        }

    }
}
