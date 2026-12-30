<?php

namespace Tests\Feature;

use App\Exports\PaymentTermsExport;
use App\Exports\PaymentWorkbookExport;
use App\Models\Mitra;
use App\Models\Pembayaran;
use App\Models\Petugas;
use App\Models\Program;
use App\Models\TerminPembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class BackendIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_numeric_payment_program_id_falls_back_to_latest_program(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra A1', 'jenis' => 'Perusahaan']);
        $this->createProgram($mitra, 'Program lama', '2027-01-01');
        $latestProgram = $this->createProgram($mitra, 'Program terbaru', '2027-02-01');

        $this->get(route('pembayaran.index', ['program_id' => 999999]))
            ->assertOk()
            ->assertSee('Program tidak ditemukan')
            ->assertViewHas('program', fn (?Program $program): bool => $program?->is($latestProgram) ?? false);
    }

    public function test_non_numeric_payment_program_id_falls_back_to_latest_program(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra A1', 'jenis' => 'Perusahaan']);
        $latestProgram = $this->createProgram($mitra, 'Program terbaru', '2027-02-01');

        $this->get(route('pembayaran.index', ['program_id' => 'abc']))
            ->assertOk()
            ->assertSee('Program tidak ditemukan')
            ->assertViewHas('program', fn (?Program $program): bool => $program?->is($latestProgram) ?? false);
    }

    public function test_payment_page_reports_no_program_when_program_table_is_empty(): void
    {
        $this->actingAs($this->createAdmin());

        $this->get(route('pembayaran.index'))
            ->assertOk()
            ->assertSee('Belum ada program.')
            ->assertDontSee('Program tidak ditemukan');
    }

    public function test_payment_page_uses_program_list_without_id_and_detail_with_valid_id(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Tampilan Pembayaran', 'jenis' => 'Perusahaan']), 'Program Detail Pembayaran');

        $this->get(route('pembayaran.index'))
            ->assertOk()
            ->assertViewHas('showProgramList', true)
            ->assertSee('Program Detail Pembayaran')
            ->assertSee('Reset filter')
            ->assertSee('Excel (.xlsx)')
            ->assertSee('id="payment-search" type="search" name="q"', false)
            ->assertSee('type="submit">Terapkan filter', false);
        $detailResponse = $this->get(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertOk()
            ->assertViewHas('showProgramList', false)
            ->assertViewHas('program', fn (?Program $selectedProgram): bool => $selectedProgram?->is($program) ?? false)
            ->assertSee('Kembali ke daftar')
            ->assertSee('Mitra Tampilan Pembayaran')
            ->assertSee('Excel (.xlsx)')
            ->assertSee('Termin')
            ->assertSee('Honor untuk petugas')
            ->assertSee('id="payment-proof-preview-dialog"', false)
            ->assertSee('Pratinjau bukti transfer')
            ->assertSee('Simpan pembayaran &amp; honor', false)
            ->assertDontSee('program-select');
        $this->assertSame(1, substr_count($detailResponse->getContent(), 'Program Detail Pembayaran'));
    }

    public function test_admin_can_print_paid_and_unpaid_term_invoices(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 16)->setTime(9, 50));
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create([
            'nama' => 'Mitra Invoice Test',
            'jenis' => 'Perusahaan',
            'pic' => 'PIC Invoice',
            'whatsapp' => '081234567890',
            'alamat' => 'Jl. Invoice No. 1',
        ]);
        $program = $this->createProgram($mitra, 'Program Invoice Test');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 750000,
            'nominal_dp' => 0,
        ]);
        $term = $payment->termin()->create([
            'nama' => 'Pelunasan',
            'nominal' => 750000,
            'status' => 'belum',
            'jatuh_tempo' => '2026-10-20',
        ]);

        $this->get(route('pembayaran.termin.invoice', $term))
            ->assertOk()
            ->assertSee('BELUM LUNAS')
            ->assertSee('Program Invoice Test')
            ->assertSee('Mitra Invoice Test')
            ->assertSee('PIC Invoice')
            ->assertSee('081234567890')
            ->assertSee('Rp 750.000')
            ->assertSee('SISA TAGIHAN');

        $term->update(['status' => 'lunas', 'tanggal_dibayar' => '2026-10-16']);

        $this->get(route('pembayaran.termin.invoice', $term))
            ->assertOk()
            ->assertSee('LUNAS')
            ->assertDontSee('BELUM LUNAS')
            ->assertSee('TANGGAL LUNAS')
            ->assertSee('16 Oktober 2026')
            ->assertSee('TOTAL DITERIMA');
    }

    public function test_admin_can_upload_replace_and_download_a_private_payment_proof(): void
    {
        Storage::fake('local');
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(
            Mitra::create(['nama' => 'Mitra Bukti Transfer', 'jenis' => 'Perusahaan']),
            'Program Bukti Transfer',
        );
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 500000,
            'nominal_dp' => 0,
        ]);
        $term = $payment->termin()->create(['nama' => 'Termin pertama', 'nominal' => 500000, 'status' => 'belum']);
        $firstFile = UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf');

        $this->post(route('pembayaran.termin.proof.upload', $term), ['bukti_transfer' => $firstFile])
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSessionHas('info', 'Bukti transfer berhasil diunggah.');

        $firstPath = $term->fresh()->bukti_transfer_path;
        $this->assertIsString($firstPath);
        $this->assertSame('transfer.pdf', $term->fresh()->bukti_transfer_name);
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('pembayaran.termin.proof.view', $term))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="bukti-transfer-termin-'.$term->id.'.pdf"');
        $this->get(route('pembayaran.termin.proof.download', $term))
            ->assertDownload('bukti-transfer-termin-'.$term->id.'.pdf');

        $secondFile = UploadedFile::fake()->create('transfer-kedua.pdf', 100, 'application/pdf');
        $this->post(route('pembayaran.termin.proof.upload', $term), ['bukti_transfer' => $secondFile])
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]));

        $secondPath = $term->fresh()->bukti_transfer_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);
        $this->assertSame('belum', $term->fresh()->status);
        $this->get(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSee('Bukti tersimpan')
            ->assertSee('transfer-kedua.pdf')
            ->assertSee('Unggah')
            ->assertSee('data-proof-preview', false)
            ->assertSee('Hapus bukti');

        $this->delete(route('pembayaran.termin.proof.destroy', $term))
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSessionHas('info', 'Bukti transfer berhasil dihapus.');
        $this->assertNull($term->fresh()->bukti_transfer_path);
        $this->assertNull($term->fresh()->bukti_transfer_name);
        Storage::disk('local')->assertMissing($secondPath);
    }

    public function test_admin_can_upload_replace_view_and_download_a_private_honor_proof(): void
    {
        Storage::fake('local');
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(
            Mitra::create(['nama' => 'Mitra Bukti Honor', 'jenis' => 'Perusahaan']),
            'Program Bukti Honor',
        );
        $staff = Petugas::create(['nama' => 'Petugas Bukti Honor', 'peran' => 'instruktur']);
        $program->petugas()->attach($staff->id, ['honor' => 500000, 'status_honor' => 'belum']);

        $this->post(route('pembayaran.honor.proof.upload', ['program' => $program, 'petugas' => $staff]), [
            'bukti_honor' => UploadedFile::fake()->create('bukti-honor.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSessionHas('info', 'Bukti transfer honor berhasil diunggah.');

        $assignment = $program->fresh()->petugas()->whereKey($staff->id)->firstOrFail()->pivot;
        $firstPath = $assignment->honor_bukti_transfer_path;
        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'honor_bukti_transfer_path' => $firstPath,
            'honor_bukti_transfer_name' => 'bukti-honor.pdf',
        ]);
        Storage::disk('local')->assertExists($firstPath);
        $this->get(route('pembayaran.honor.proof.view', ['program' => $program, 'petugas' => $staff]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'inline; filename="bukti-transfer-honor-'.$program->id.'-'.$staff->id.'.pdf"');
        $this->get(route('pembayaran.honor.proof.download', ['program' => $program, 'petugas' => $staff]))
            ->assertDownload('bukti-transfer-honor-'.$program->id.'-'.$staff->id.'.pdf');

        $this->post(route('pembayaran.honor.proof.upload', ['program' => $program, 'petugas' => $staff]), [
            'bukti_honor' => UploadedFile::fake()->create('bukti-honor-kedua.pdf', 100, 'application/pdf'),
        ])->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]));

        $secondPath = $program->fresh()->petugas()->whereKey($staff->id)->firstOrFail()->pivot->honor_bukti_transfer_path;
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($secondPath);
        $this->get(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertOk()
            ->assertSee('Bukti tersimpan')
            ->assertSee('bukti-honor-kedua.pdf')
            ->assertSee('Unggah')
            ->assertSee('data-proof-preview', false)
            ->assertSee('Hapus bukti');

        $this->delete(route('pembayaran.honor.proof.destroy', ['program' => $program, 'petugas' => $staff]))
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSessionHas('info', 'Bukti honor berhasil dihapus.');
        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'honor_bukti_transfer_path' => null,
            'honor_bukti_transfer_name' => null,
        ]);
        Storage::disk('local')->assertMissing($secondPath);
    }

    public function test_honor_proof_upload_rejects_unsupported_and_oversized_files(): void
    {
        Storage::fake('local');
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(
            Mitra::create(['nama' => 'Mitra Validasi Bukti Honor', 'jenis' => 'Perusahaan']),
            'Program Validasi Bukti Honor',
        );
        $staff = Petugas::create(['nama' => 'Petugas Validasi Bukti Honor', 'peran' => 'instruktur']);
        $program->petugas()->attach($staff->id, ['honor' => 500000, 'status_honor' => 'belum']);
        $uploadUrl = route('pembayaran.honor.proof.upload', ['program' => $program, 'petugas' => $staff]);

        $this->post($uploadUrl, [
            'bukti_honor' => UploadedFile::fake()->create('payload.exe', 100, 'application/octet-stream'),
        ])->assertSessionHasErrors('bukti_honor');

        $this->post($uploadUrl, [
            'bukti_honor' => UploadedFile::fake()->create('terlalu-besar.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('bukti_honor');

        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'honor_bukti_transfer_path' => null,
        ]);
        Storage::disk('local')->assertEmpty();
    }

    public function test_admin_payment_proof_upload_rejects_unsupported_files(): void
    {
        Storage::fake('local');
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(
            Mitra::create(['nama' => 'Mitra File Tidak Valid', 'jenis' => 'Perusahaan']),
            'Program File Tidak Valid',
        );
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 100000,
            'nominal_dp' => 0,
        ]);
        $term = $payment->termin()->create(['nama' => 'Termin pertama', 'nominal' => 100000, 'status' => 'belum']);

        $this->post(route('pembayaran.termin.proof.upload', $term), [
            'bukti_transfer' => UploadedFile::fake()->create('payload.exe', 100, 'application/octet-stream'),
        ])->assertSessionHasErrors('bukti_transfer');

        $this->post(route('pembayaran.termin.proof.upload', $term), [
            'bukti_transfer' => UploadedFile::fake()->create('too-large.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('bukti_transfer');

        $this->assertNull($term->fresh()->bukti_transfer_path);
        Storage::disk('local')->assertEmpty();
    }

    public function test_removing_a_term_deletes_its_private_payment_proof(): void
    {
        Storage::fake('local');
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(
            Mitra::create(['nama' => 'Mitra Hapus Bukti', 'jenis' => 'Perusahaan']),
            'Program Hapus Bukti',
        );
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 100000,
            'nominal_dp' => 0,
        ]);
        $term = $payment->termin()->create([
            'nama' => 'Termin dengan bukti',
            'nominal' => 100000,
            'status' => 'belum',
        ]);
        $proofPath = 'payment-proofs/'.$term->id.'/proof.pdf';
        $term->update(['bukti_transfer_path' => $proofPath]);
        Storage::disk('local')->put($proofPath, 'proof');

        $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment))
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]));

        $this->assertDatabaseMissing('termin_pembayarans', ['id' => $term->id]);
        Storage::disk('local')->assertMissing($proofPath);
    }

    public function test_non_admin_cannot_upload_or_download_payment_proofs(): void
    {
        Storage::fake('local');
        $program = $this->createProgram(
            Mitra::create(['nama' => 'Mitra Bukti Terbatas', 'jenis' => 'Perusahaan']),
            'Program Bukti Terbatas',
        );
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 100000,
            'nominal_dp' => 0,
        ]);
        $term = $payment->termin()->create([
            'nama' => 'Termin pertama',
            'nominal' => 100000,
            'status' => 'belum',
        ]);

        $proofPath = 'payment-proofs/'.$term->id.'/proof.pdf';
        Storage::disk('local')->put($proofPath, 'proof');
        $term->update(['bukti_transfer_path' => $proofPath]);
        $staff = Petugas::create(['nama' => 'Petugas Bukti Terbatas', 'peran' => 'instruktur']);
        $honorProofPath = 'payment-proofs/honor/'.$program->id.'/'.$staff->id.'/proof.pdf';
        Storage::disk('local')->put($honorProofPath, 'proof');
        $program->petugas()->attach($staff->id, [
            'honor' => 100000,
            'status_honor' => 'belum',
            'honor_bukti_transfer_path' => $honorProofPath,
            'honor_bukti_transfer_name' => 'proof.pdf',
        ]);

        $user = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($user)
            ->post(route('pembayaran.termin.proof.upload', $term), [
                'bukti_transfer' => UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();
        $this->get(route('pembayaran.termin.proof.download', $term))->assertForbidden();
        $this->get(route('pembayaran.termin.proof.view', $term))->assertForbidden();
        $this->delete(route('pembayaran.termin.proof.destroy', $term))->assertForbidden();
        $this->post(route('pembayaran.honor.proof.upload', ['program' => $program, 'petugas' => $staff]), [
            'bukti_honor' => UploadedFile::fake()->create('transfer-honor.pdf', 100, 'application/pdf'),
        ])->assertForbidden();
        $this->get(route('pembayaran.honor.proof.view', ['program' => $program, 'petugas' => $staff]))->assertForbidden();
        $this->get(route('pembayaran.honor.proof.download', ['program' => $program, 'petugas' => $staff]))->assertForbidden();
        $this->delete(route('pembayaran.honor.proof.destroy', ['program' => $program, 'petugas' => $staff]))->assertForbidden();
        Storage::disk('local')->assertExists([$proofPath, $honorProofPath]);
    }

    public function test_admin_payment_page_still_displays_staff_honor_amounts(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Honor Admin', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program Honor Admin');
        $staff = Petugas::create(['nama' => 'Petugas Admin Test', 'peran' => 'instruktur']);
        $program->petugas()->attach($staff->id, ['honor' => 500000, 'status_honor' => 'belum']);

        $this->get(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertOk()->assertSee('500.000')->assertSee('Petugas Admin Test');
    }

    public function test_payment_list_search_partner_and_status_filters_return_matching_programs(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 14));
        $this->actingAs($this->createAdmin());
        $mitraSatu = Mitra::create(['nama' => 'Mitra Arunika', 'jenis' => 'Perusahaan']);
        $mitraDua = Mitra::create(['nama' => 'Mitra Borneo', 'jenis' => 'Perusahaan']);
        $programTanpaTermin = $this->createProgram($mitraSatu, 'Alpha Training', '2027-01-10', '2027-01-12');
        $programTunggakan = $this->createProgram($mitraDua, 'Beta Workshop', '2027-02-10', '2027-02-12');
        $programLunas = $this->createProgram($mitraSatu, 'Gamma Uji', '2027-03-10', '2027-03-12');
        $programBelumLunas = $this->createProgram($mitraDua, 'Delta Kelas', '2027-04-10', '2027-04-12');
        $paymentTunggakan = Pembayaran::create(['program_id' => $programTunggakan->id, 'skema' => 2, 'nilai_kontrak' => 1000000, 'nominal_dp' => 0]);
        $paymentTunggakan->termin()->create(['nama' => 'Lewat tempo', 'nominal' => 1000000, 'status' => 'belum', 'jatuh_tempo' => '2026-12-13']);
        $paymentLunas = Pembayaran::create(['program_id' => $programLunas->id, 'skema' => 2, 'nilai_kontrak' => 1000000, 'nominal_dp' => 0]);
        $paymentLunas->termin()->create(['nama' => 'Lunas', 'nominal' => 1000000, 'status' => 'lunas', 'tanggal_dibayar' => '2026-12-10']);
        $paymentBelumLunas = Pembayaran::create(['program_id' => $programBelumLunas->id, 'skema' => 2, 'nilai_kontrak' => 1000000, 'nominal_dp' => 0]);
        $paymentBelumLunas->termin()->create(['nama' => 'Belum lunas', 'nominal' => 300000, 'status' => 'belum', 'jatuh_tempo' => '2026-12-20']);

        $this->assertSame([$programTanpaTermin->id], $this->get(route('pembayaran.index', ['q' => 'Alpha']))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame([$programBelumLunas->id, $programTunggakan->id], $this->get(route('pembayaran.index', ['q' => 'Mitra Borneo']))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame([$programBelumLunas->id, $programTunggakan->id], $this->get(route('pembayaran.index', ['mitra_id' => $mitraDua->id]))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame([$programTanpaTermin->id], $this->get(route('pembayaran.index', ['status' => 'belum_ada_termin']))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame([$programBelumLunas->id], $this->get(route('pembayaran.index', ['status' => 'belum_lunas']))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame([$programLunas->id], $this->get(route('pembayaran.index', ['status' => 'lunas']))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame([$programTunggakan->id], $this->get(route('pembayaran.index', ['status' => 'ada_tunggakan']))->assertOk()->viewData('programs')->getCollection()->pluck('id')->all());
    }

    public function test_payment_list_date_range_uses_overlap_and_combines_with_other_filters(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Rentang Tanggal', 'jenis' => 'Perusahaan']);
        $overlappingProgram = $this->createProgram($mitra, 'Program Melintasi Rentang', '2027-01-30', '2027-02-02');
        $this->createProgram($mitra, 'Program Sesudah Rentang', '2027-03-01', '2027-03-03');
        $payment = Pembayaran::create(['program_id' => $overlappingProgram->id, 'skema' => 2, 'nilai_kontrak' => 500000, 'nominal_dp' => 0]);
        $payment->termin()->create(['nama' => 'Termin rentang', 'nominal' => 500000, 'status' => 'lunas', 'tanggal_dibayar' => '2027-01-30']);

        $response = $this->get(route('pembayaran.index', [
            'q' => 'Melintasi',
            'mitra_id' => $mitra->id,
            'status' => 'lunas',
            'dari' => '2027-02-01',
            'sampai' => '2027-02-28',
        ]))->assertOk();

        $this->assertSame([$overlappingProgram->id], $response->viewData('programs')->getCollection()->pluck('id')->all());
        $this->assertSame('2027-02-01', $response->viewData('filters')['dari']);
        $this->assertSame('2027-02-28', $response->viewData('filters')['sampai']);
    }

    public function test_payment_list_paginates_fifteen_rows_and_preserves_filter_query(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Pagination', 'jenis' => 'Perusahaan']);
        for ($index = 1; $index <= 17; $index++) {
            $this->createProgram($mitra, 'Pagination program '.$index, '2027-01-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT));
        }

        $firstPage = $this->get(route('pembayaran.index', ['q' => 'Pagination']))->assertOk();
        $this->assertSame(15, $firstPage->viewData('programs')->count());
        $this->assertSame(17, $firstPage->viewData('programs')->total());
        $this->assertStringContainsString('q=Pagination', $firstPage->viewData('programs')->url(2));

        $secondPage = $this->get(route('pembayaran.index', ['q' => 'Pagination', 'page' => 2]))->assertOk();
        $this->assertSame(2, $secondPage->viewData('programs')->count());
        $this->assertSame('Pagination program 2', $secondPage->viewData('programs')->first()->nama);
    }

    public function test_non_admin_cannot_open_payment_program_list(): void
    {
        $staff = Petugas::create(['nama' => 'Petugas Bukan Admin', 'peran' => 'instruktur']);
        $user = User::factory()->create(['role' => 'petugas']);
        $staff->user()->associate($user)->save();

        $this->actingAs($user)->get(route('pembayaran.index'))->assertForbidden();
    }

    public function test_program_term_export_contains_only_the_programs_saved_terms(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Ekspor Program', 'jenis' => 'Perusahaan']), 'Program Ekspor Satu');
        $payment = Pembayaran::create(['program_id' => $program->id, 'skema' => 2, 'nilai_kontrak' => 1500000, 'nominal_dp' => 0]);
        $payment->termin()->create(['nama' => 'DP tersimpan', 'nominal' => 500000, 'status' => 'lunas', 'jatuh_tempo' => '2027-01-01', 'tanggal_dibayar' => '2027-01-02']);
        $payment->termin()->create(['nama' => 'Pelunasan tersimpan', 'nominal' => 1000000, 'status' => 'belum', 'jatuh_tempo' => '2027-01-10']);
        Excel::fake();

        $this->get(route('pembayaran.export.program', ['program' => $program->id]))->assertOk();

        Excel::assertDownloaded('termin_program-program-ekspor-satu_'.today()->toDateString().'.xlsx', function (PaymentWorkbookExport $export): bool {
            [$termsExport] = $export->sheets();
            $rows = iterator_to_array($termsExport->generator(), false);
            $detailRows = array_values(array_filter($rows, fn (array $row): bool => in_array($row[3], ['DP tersimpan', 'Pelunasan tersimpan'], true)));

            return count($detailRows) === 2
                && $detailRows[0][0] === 'Mitra Ekspor Program'
                && $detailRows[0][1] === 'Program Ekspor Satu'
                && $detailRows[0][5] === 500000.0
                && $detailRows[0][6] === 'Lunas'
                && $detailRows[1][5] === 1000000.0
                && $detailRows[1][6] === 'Belum dibayar';
        });
    }

    public function test_partner_term_export_excludes_other_partners_programs(): void
    {
        $this->actingAs($this->createAdmin());
        $partner = Mitra::create(['nama' => 'Mitra Ekspor Pilihan', 'jenis' => 'Perusahaan']);
        $otherPartner = Mitra::create(['nama' => 'Mitra Ekspor Lain', 'jenis' => 'Perusahaan']);
        $partnerProgram = $this->createProgram($partner, 'Program Mitra Dipilih');
        $otherProgram = $this->createProgram($otherPartner, 'Program Mitra Lain');
        foreach ([$partnerProgram, $otherProgram] as $program) {
            $payment = Pembayaran::create(['program_id' => $program->id, 'skema' => 2, 'nilai_kontrak' => 100000, 'nominal_dp' => 0]);
            $payment->termin()->create(['nama' => 'Termin '.$program->nama, 'nominal' => 100000, 'status' => 'belum']);
        }
        Excel::fake();

        $this->get(route('pembayaran.export.partner', ['mitra' => $partner->id]))->assertOk();

        Excel::assertDownloaded('termin_mitra-mitra-ekspor-pilihan_'.today()->toDateString().'.xlsx', function (PaymentWorkbookExport $export) use ($otherProgram): bool {
            [$termsExport] = $export->sheets();
            $rows = iterator_to_array($termsExport->generator(), false);
            $programNames = array_values(array_unique(array_filter(array_column($rows, 1), fn (mixed $name): bool => is_string($name) && str_starts_with($name, 'Program '))));

            return $programNames === ['Program Mitra Dipilih'] && ! in_array($otherProgram->nama, $programNames, true);
        });
    }

    public function test_multi_program_term_export_has_program_subtotals_and_overall_totals(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Total Ekspor', 'jenis' => 'Perusahaan']);
        $firstProgram = $this->createProgram($mitra, 'Program Ekspor A', '2027-01-10');
        $secondProgram = $this->createProgram($mitra, 'Program Ekspor B', '2027-02-10');
        $firstPayment = Pembayaran::create(['program_id' => $firstProgram->id, 'skema' => 2, 'nilai_kontrak' => 1400, 'nominal_dp' => 0]);
        $firstPayment->termin()->create(['nama' => 'Terbayar A', 'nominal' => 1000, 'status' => 'lunas', 'tanggal_dibayar' => '2027-01-01']);
        $firstPayment->termin()->create(['nama' => 'Belum A', 'nominal' => 400, 'status' => 'belum']);
        $secondPayment = Pembayaran::create(['program_id' => $secondProgram->id, 'skema' => 2, 'nilai_kontrak' => 500, 'nominal_dp' => 0]);
        $secondPayment->termin()->create(['nama' => 'Terbayar B', 'nominal' => 500, 'status' => 'lunas', 'tanggal_dibayar' => '2027-02-01']);
        Excel::fake();

        $this->get(route('pembayaran.export.filtered'))->assertOk();

        Excel::assertDownloaded('termin_hasil-filter_'.today()->toDateString().'.xlsx', function (PaymentWorkbookExport $export) use ($firstProgram, $secondProgram): bool {
            [, $summaryExport] = $export->sheets();
            $rows = iterator_to_array($summaryExport->generator(), false);

            return $rows === [
                ['Mitra Total Ekspor', $firstProgram->nama, 1400.0, 1000.0, 400.0],
                ['Mitra Total Ekspor', $secondProgram->nama, 500.0, 500.0, 0.0],
                ['', 'TOTAL KESELURUHAN', 1900.0, 1500.0, 400.0],
            ];
        });
    }

    public function test_filtered_term_export_uses_active_filters_and_csv_format(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Hasil Ekspor', 'jenis' => 'Perusahaan']);
        $matchingProgram = $this->createProgram($mitra, 'Program Cocok Ekspor');
        $otherProgram = $this->createProgram($mitra, 'Program Lain Ekspor', '2027-02-10');
        foreach ([$matchingProgram, $otherProgram] as $program) {
            $payment = Pembayaran::create(['program_id' => $program->id, 'skema' => 2, 'nilai_kontrak' => 250000, 'nominal_dp' => 0]);
            $payment->termin()->create(['nama' => 'Termin tersimpan '.$program->nama, 'nominal' => 250000, 'status' => 'belum']);
        }
        Excel::fake();

        $this->get(route('pembayaran.export.filtered', ['q' => 'Cocok', 'mitra_id' => $mitra->id, 'format' => 'csv']))->assertOk();

        Excel::assertDownloaded('termin_hasil-filter_'.today()->toDateString().'.csv', function (PaymentTermsExport $export) use ($otherProgram): bool {
            $rows = iterator_to_array($export->generator(), false);
            $programNames = array_values(array_unique(array_filter(array_column($rows, 1), fn (mixed $name): bool => is_string($name) && str_starts_with($name, 'Program '))));

            return $export->headings()[0] === 'Mitra'
                && $programNames === ['Program Cocok Ekspor']
                && ! in_array($otherProgram->nama, $programNames, true);
        });
    }

    public function test_xlsx_export_has_flat_term_rows_and_numeric_summary_in_separate_sheets(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Workbook', 'jenis' => 'Perusahaan']);
        $programWithoutTerms = $this->createProgram($mitra, 'Program Tanpa Termin Workbook', '2027-01-10');
        $programWithTerms = $this->createProgram($mitra, 'Program Dengan Termin Workbook', '2027-02-10');
        $payment = Pembayaran::create(['program_id' => $programWithTerms->id, 'skema' => 2, 'nilai_kontrak' => 250000, 'nominal_dp' => 0]);
        $payment->termin()->create(['nama' => 'Termin Workbook', 'nominal' => 250000, 'status' => 'lunas', 'jatuh_tempo' => '2027-02-01', 'tanggal_dibayar' => '2027-02-02']);

        $xlsx = Excel::raw(new PaymentWorkbookExport(Program::query()->whereIn('id', [$programWithoutTerms->id, $programWithTerms->id])), ExcelWriter::XLSX);
        $temporaryFile = tempnam(sys_get_temp_dir(), 'payment-export-');
        file_put_contents($temporaryFile, $xlsx);

        try {
            $workbook = IOFactory::load($temporaryFile);
            $this->assertSame(['Termin', 'Ringkasan'], $workbook->getSheetNames());

            $termsSheet = $workbook->getSheetByName('Termin');
            $termRows = $termsSheet->toArray();
            $this->assertSame('Belum ada termin', $termRows[1][3]);
            $this->assertSame('Mitra Workbook', $termRows[1][0]);
            $this->assertSame('Program Tanpa Termin Workbook', $termRows[1][1]);
            $this->assertSame('Termin Workbook', $termRows[2][3]);
            $this->assertSame('A2', $termsSheet->getFreezePane());
            $this->assertSame('A1:H3', $termsSheet->getAutoFilter()->getRange());
            $this->assertStringContainsString('dd/mm/yyyy', strtolower($termsSheet->getStyle('C2')->getNumberFormat()->getFormatCode()));
            $this->assertStringContainsString('#,##0', $termsSheet->getStyle('F3')->getNumberFormat()->getFormatCode());

            $summarySheet = $workbook->getSheetByName('Ringkasan');
            $this->assertSame('Mitra Workbook', $summarySheet->getCell('A2')->getValue());
            $this->assertSame('Program Tanpa Termin Workbook', $summarySheet->getCell('B2')->getValue());
            foreach (['C2', 'D2', 'E2', 'E3', 'E4'] as $zeroCell) {
                $this->assertSame(DataType::TYPE_NUMERIC, $summarySheet->getCell($zeroCell)->getDataType());
                $this->assertSame(0.0, (float) $summarySheet->getCell($zeroCell)->getValue());
            }
            $this->assertSame(250000.0, (float) $summarySheet->getCell('C3')->getValue());
            $this->assertSame(250000.0, (float) $summarySheet->getCell('D3')->getValue());
            $this->assertSame('TOTAL KESELURUHAN', $summarySheet->getCell('B4')->getValue());
            $this->assertSame(250000.0, (float) $summarySheet->getCell('C4')->getValue());
            $this->assertSame(250000.0, (float) $summarySheet->getCell('D4')->getValue());
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_csv_export_has_utf8_bom_semicolon_delimiter_and_flat_rows(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Cendekia', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Pelatihan AI — Jakarta', '2027-01-10');
        $payment = Pembayaran::create(['program_id' => $program->id, 'skema' => 2, 'nilai_kontrak' => 1000000, 'nominal_dp' => 0]);
        $payment->termin()->create(['nama' => 'Termin — Pelatihan AI', 'nominal' => 1000000, 'status' => 'lunas', 'jatuh_tempo' => '2027-01-09', 'tanggal_dibayar' => '2027-01-10']);

        $csv = Excel::raw(new PaymentTermsExport(Program::query()->whereKey($program->id), true), ExcelWriter::CSV);
        $lines = array_values(array_filter(preg_split('/\r\n|\n|\r/', $csv) ?: [], fn (string $line): bool => $line !== ''));

        $this->assertSame("\xEF\xBB\xBF", substr($csv, 0, 3));
        $this->assertStringContainsString('"Mitra";"Program";"Tanggal program";"Nama termin";"Jatuh tempo";"Nominal";"Status";"Tanggal dibayar"', $csv);
        $this->assertCount(2, $lines);
        $this->assertStringContainsString('"Mitra Cendekia";"Pelatihan AI — Jakarta";"2027-01-10";"Termin — Pelatihan AI";"2027-01-09";"1000000";"Lunas";"2027-01-10"', $csv);
        $this->assertStringNotContainsString('TOTAL KESELURUHAN', $csv);
        $this->assertStringNotContainsString('Subtotal', $csv);
    }

    public function test_non_admin_cannot_download_payment_term_exports(): void
    {
        $user = User::factory()->create(['role' => 'petugas']);
        $partner = Mitra::create(['nama' => 'Mitra Proteksi Ekspor', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($partner, 'Program Proteksi Ekspor');

        $this->actingAs($user)->get(route('pembayaran.export.filtered'))->assertForbidden();
        $this->get(route('pembayaran.export.partner', ['mitra' => $partner->id]))->assertForbidden();
        $this->get(route('pembayaran.export.program', ['program' => $program->id]))->assertForbidden();
    }

    public function test_program_cannot_detach_a_staff_member_with_honor_history(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra A', 'jenis' => 'Perusahaan']);
        $staff = Petugas::create(['nama' => 'Petugas A', 'peran' => 'instruktur']);
        $program = $this->createProgram($mitra, 'Program A');
        $program->petugas()->attach($staff->id, [
            'honor' => 500000,
            'status_honor' => 'terbayar',
            'honor_tanggal_dibayar' => '2027-01-05',
        ]);

        $response = $this->put(route('program.update', $program), [
            'mitra_id' => $mitra->id,
            'jenis' => 'pelatihan',
            'nama' => 'Program A',
            'tanggal_mulai' => '2027-01-10',
            'tanggal_selesai' => '2027-01-10',
            'status' => 'direncanakan',
        ]);

        $response->assertSessionHasErrors('petugas_ids');
        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'honor' => '500000.00',
            'status_honor' => 'terbayar',
            'honor_tanggal_dibayar' => '2027-01-05',
        ]);
    }

    public function test_program_creation_rejects_overlapping_assignment_for_the_same_staff(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra B', 'jenis' => 'Perusahaan']);
        $staff = Petugas::create(['nama' => 'Petugas B', 'peran' => 'instruktur']);
        $existingProgram = $this->createProgram($mitra, 'Jadwal lama', '2027-01-10', '2027-01-12', '09:00–16:00');
        $existingProgram->petugas()->attach($staff->id, ['honor' => 0, 'status_honor' => 'belum']);

        $response = $this->post(route('program.store'), [
            'mitra_id' => $mitra->id,
            'jenis' => 'pelatihan',
            'nama' => 'Jadwal baru',
            'tanggal_mulai' => '2027-01-11',
            'tanggal_selesai' => '2027-01-13',
            'jam_mulai' => '10:00',
            'jam_selesai' => '15:00',
            'petugas_ids' => [$staff->id],
            'skema' => 2,
            'nilai_kontrak' => 1000000,
        ]);

        $response->assertSessionHasErrors('petugas_ids');
        $this->assertDatabaseMissing('programs', ['nama' => 'Jadwal baru']);
    }

    public function test_petugas_role_cannot_be_changed_away_from_an_active_assignment(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Role', 'jenis' => 'Perusahaan']);
        $staff = Petugas::create(['nama' => 'Petugas Peran', 'peran' => 'instruktur']);
        $program = $this->createProgram($mitra, 'Pelatihan aktif');
        $program->petugas()->attach($staff->id, ['honor' => 0, 'status_honor' => 'belum']);

        $response = $this->put(route('petugas.update', $staff), [
            'nama' => $staff->nama,
            'peran' => ['asesor'],
            'kontak' => '',
            'email' => '',
            'password' => '',
        ]);

        $response->assertSessionHasErrors('peran');
        $this->assertSame('instruktur', $staff->fresh()->peran);
    }

    public function test_payment_updates_existing_terms_by_id_and_increments_its_version(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra C', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program C');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 1,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 100000,
            'version' => 0,
        ]);
        $term = $payment->termin()->create([
            'nama' => 'Termin awal',
            'nominal' => 100000,
            'status' => 'belum',
        ]);

        $response = $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment, [
            ['id' => $term->id, 'nama' => 'Uang muka', 'nominal' => 150000, 'status' => 'belum'],
        ]));

        $response->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]));
        $this->assertSame(1, $payment->fresh()->version);
        $this->assertSame(1, TerminPembayaran::where('pembayaran_id', $payment->id)->count());
        $this->assertSame($term->id, $payment->termin()->firstOrFail()->id);
        $this->assertSame('Uang muka', $payment->termin()->firstOrFail()->nama);
        $this->assertSame('150000.00', $payment->termin()->firstOrFail()->nominal);
    }

    public function test_new_terms_survive_save_alongside_updated_and_removed_terms(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Termin', 'jenis' => 'Perusahaan']), 'Program Termin');
        $payment = Pembayaran::create(['program_id' => $program->id, 'skema' => 2, 'nilai_kontrak' => 1000000, 'nominal_dp' => 0, 'version' => 0]);
        $kept = $payment->termin()->create(['nama' => 'Tetap', 'nominal' => 100000, 'status' => 'belum']);
        $removed = $payment->termin()->create(['nama' => 'Hapus', 'nominal' => 100000, 'status' => 'belum']);

        $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment, [
            ['id' => $kept->id, 'nama' => 'Diperbarui', 'nominal' => 200000],
            ['nama' => 'Termin baru', 'nominal' => 800000],
        ]))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('termin_pembayarans', ['id' => $kept->id, 'nama' => 'Diperbarui']);
        $this->assertDatabaseMissing('termin_pembayarans', ['id' => $removed->id]);
        $this->assertDatabaseHas('termin_pembayarans', ['pembayaran_id' => $payment->id, 'nama' => 'Termin baru', 'nominal' => 800000]);

        $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment->fresh(), [
            ['nama' => 'Pengganti', 'nominal' => 1000000],
        ]))->assertSessionHasNoErrors();
        $this->assertSame(['Pengganti'], $payment->termin()->pluck('nama')->all());
        $this->get(route('pembayaran.index', ['program_id' => $program->id]))->assertOk()
            ->assertSee('Pembayaran dari mitra')->assertSee('Sudah diterima')->assertSee('Buat termin dari skema');
    }

    public function test_omitting_the_terms_array_without_an_explicit_removal_marker_preserves_existing_terms(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra D', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program D');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 3,
        ]);
        $term = $payment->termin()->create([
            'nama' => 'Tagihan lama',
            'nominal' => 100000,
            'status' => 'belum',
        ]);
        $payload = $this->paymentPayload($program, $payment);
        unset($payload['termin_present']);

        $this->post(route('pembayaran.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('termin_pembayarans', [
            'id' => $term->id,
            'pembayaran_id' => $payment->id,
            'nama' => 'Tagihan lama',
        ]);
    }

    public function test_omitted_term_is_deleted_only_when_the_form_marks_the_term_list_as_present(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra Removal', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program Removal');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 1,
        ]);
        $keptTerm = $payment->termin()->create(['nama' => 'Tetap ada', 'nominal' => 400000, 'status' => 'belum']);
        $removedTerm = $payment->termin()->create(['nama' => 'Dihapus eksplisit', 'nominal' => 600000, 'status' => 'belum']);

        $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment, [
            ['id' => $keptTerm->id, 'nama' => 'Tetap ada', 'nominal' => 400000],
        ]))->assertRedirect();

        $this->assertDatabaseHas('termin_pembayarans', ['id' => $keptTerm->id]);
        $this->assertDatabaseMissing('termin_pembayarans', ['id' => $removedTerm->id]);
    }

    public function test_dp_cannot_exceed_the_contract_amount(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra DP', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program DP');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 1,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 100000,
            'version' => 0,
        ]);
        $payload = $this->paymentPayload($program, $payment);
        $payload['nominal_dp'] = 1000001;

        $this->post(route('pembayaran.store'), $payload)->assertSessionHasErrors('nominal_dp');
        $this->assertSame('100000.00', $payment->fresh()->nominal_dp);
    }

    public function test_stale_payment_form_does_not_overwrite_newer_data(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra E', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program E');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 4,
        ]);

        $response = $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment, [], 3));

        $response->assertSessionHas('info');
        $this->assertSame('1000000.00', $payment->fresh()->nilai_kontrak);
        $this->assertSame(4, $payment->fresh()->version);
    }

    public function test_paid_term_requires_a_payment_date(): void
    {
        $this->actingAs($this->createAdmin());
        $mitra = Mitra::create(['nama' => 'Mitra F', 'jenis' => 'Perusahaan']);
        $program = $this->createProgram($mitra, 'Program F');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 0,
        ]);

        $response = $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment, [
            ['nama' => 'Pelunasan', 'nominal' => 1000000, 'status' => 'lunas'],
        ]));

        $response->assertSessionHasErrors('termin.0.tanggal_dibayar');
        $this->assertDatabaseMissing('termin_pembayarans', ['pembayaran_id' => $payment->id]);
    }

    public function test_unpaid_term_discards_a_manually_submitted_payment_date(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Status Termin', 'jenis' => 'Perusahaan']), 'Program Status Termin');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 0,
        ]);
        $term = $payment->termin()->create([
            'nama' => 'Termin lunas',
            'nominal' => 250000,
            'status' => 'lunas',
            'tanggal_dibayar' => '2027-01-05',
        ]);

        $this->post(route('pembayaran.store'), $this->paymentPayload($program, $payment, [[
            'id' => $term->id,
            'nama' => 'Termin lunas',
            'nominal' => 250000,
            'status' => 'belum',
            'tanggal_dibayar' => '2027-01-06',
        ]]))->assertRedirect();

        $this->assertDatabaseHas('termin_pembayarans', [
            'id' => $term->id,
            'status' => 'belum',
            'tanggal_dibayar' => null,
        ]);
    }

    public function test_unpaid_honor_discards_a_manually_submitted_payment_date(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Status Honor', 'jenis' => 'Perusahaan']), 'Program Status Honor');
        $staff = Petugas::create(['nama' => 'Petugas Status Honor', 'peran' => 'instruktur']);
        $program->petugas()->attach($staff->id, [
            'honor' => 300000,
            'status_honor' => 'terbayar',
            'honor_tanggal_dibayar' => '2027-01-05',
        ]);
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 0,
        ]);
        $payload = $this->paymentPayload($program, $payment);
        $payload['honor'] = [$staff->id => 300000];
        $payload['status_honor'] = [$staff->id => 'belum'];
        $payload['honor_tanggal_dibayar'] = [$staff->id => '2027-01-06'];

        $this->post(route('pembayaran.store'), $payload)->assertRedirect();

        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'status_honor' => 'belum',
            'honor_tanggal_dibayar' => null,
        ]);
    }

    public function test_paid_honor_requires_a_payment_date(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Honor Wajib Tanggal', 'jenis' => 'Perusahaan']), 'Program Honor Wajib Tanggal');
        $staff = Petugas::create(['nama' => 'Petugas Honor Wajib Tanggal', 'peran' => 'instruktur']);
        $program->petugas()->attach($staff->id, ['honor' => 300000, 'status_honor' => 'belum']);
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 0,
        ]);
        $payload = $this->paymentPayload($program, $payment);
        $payload['honor'] = [$staff->id => 300000];
        $payload['status_honor'] = [$staff->id => 'terbayar'];
        $payload['honor_tanggal_dibayar'] = [$staff->id => null];

        $this->post(route('pembayaran.store'), $payload)->assertSessionHasErrors("honor_tanggal_dibayar.{$staff->id}");
        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'status_honor' => 'belum',
            'honor_tanggal_dibayar' => null,
        ]);
    }

    public function test_deleting_payment_removes_terms_but_keeps_staff_honor(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Hapus Pembayaran', 'jenis' => 'Perusahaan']), 'Program Hapus Pembayaran');
        $staff = Petugas::create(['nama' => 'Petugas Tetap', 'peran' => 'instruktur']);
        $program->petugas()->attach($staff->id, [
            'honor' => 450000,
            'status_honor' => 'terbayar',
            'honor_tanggal_dibayar' => '2027-01-05',
        ]);
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 2,
        ]);
        $payment->termin()->create(['nama' => 'Termin 1', 'nominal' => 400000, 'status' => 'belum']);
        $payment->termin()->create(['nama' => 'Termin 2', 'nominal' => 600000, 'status' => 'belum']);

        $this->get(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSee('Hapus pembayaran dan 2 termin? Tindakan tidak bisa dibatalkan.');

        $this->delete(route('pembayaran.destroy', $payment), ['pembayaran_version' => 2])
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]));

        $this->assertDatabaseMissing('pembayarans', ['id' => $payment->id]);
        $this->assertDatabaseMissing('termin_pembayarans', ['pembayaran_id' => $payment->id]);
        $this->assertDatabaseHas('program_petugas', [
            'program_id' => $program->id,
            'petugas_id' => $staff->id,
            'honor' => 450000,
            'status_honor' => 'terbayar',
            'honor_tanggal_dibayar' => '2027-01-05',
        ]);
    }

    public function test_deleting_payment_rejects_a_stale_version(): void
    {
        $this->actingAs($this->createAdmin());
        $program = $this->createProgram(Mitra::create(['nama' => 'Mitra Konflik Hapus', 'jenis' => 'Perusahaan']), 'Program Konflik Hapus');
        $payment = Pembayaran::create([
            'program_id' => $program->id,
            'skema' => 2,
            'nilai_kontrak' => 1000000,
            'nominal_dp' => 0,
            'version' => 4,
        ]);
        $term = $payment->termin()->create(['nama' => 'Termin tetap', 'nominal' => 1000000, 'status' => 'belum']);

        $this->delete(route('pembayaran.destroy', $payment), ['pembayaran_version' => 3])
            ->assertRedirect(route('pembayaran.index', ['program_id' => $program->id]))
            ->assertSessionHas('info', 'Data pembayaran sudah diubah oleh pengguna lain. Periksa data terbaru sebelum menyimpan kembali.');

        $this->assertDatabaseHas('pembayarans', ['id' => $payment->id, 'version' => 4]);
        $this->assertDatabaseHas('termin_pembayarans', ['id' => $term->id, 'pembayaran_id' => $payment->id]);
    }

    private function createAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        return $admin;
    }

    private function createProgram(
        Mitra $mitra,
        string $name,
        string $start = '2027-01-10',
        string $end = '2027-01-10',
        ?string $time = null,
    ): Program {
        return Program::create([
            'mitra_id' => $mitra->id,
            'jenis' => 'pelatihan',
            'nama' => $name,
            'tanggal_mulai' => $start,
            'tanggal_selesai' => $end,
            'jam' => $time,
            'status' => 'direncanakan',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $terms
     * @return array<string, mixed>
     */
    private function paymentPayload(Program $program, Pembayaran $payment, array $terms = [], ?int $version = null): array
    {
        $payload = [
            'program_id' => $program->id,
            'skema' => $payment->skema,
            'nilai_kontrak' => $payment->nilai_kontrak,
            'nominal_dp' => $payment->nominal_dp,
            'pembayaran_version' => $version ?? $payment->version,
            'termin_present' => '1',
        ];

        if ($terms !== []) {
            $payload['termin'] = array_map(fn (array $term): array => [
                'nama' => $term['nama'],
                'id' => $term['id'] ?? null,
                'jatuh_tempo' => $term['jatuh_tempo'] ?? null,
                'tanggal_dibayar' => $term['tanggal_dibayar'] ?? null,
                'nominal' => $term['nominal'] ?? 0,
                'status' => $term['status'] ?? 'belum',
            ], $terms);
        }

        return $payload;
    }
}
