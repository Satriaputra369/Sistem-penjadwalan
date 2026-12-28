<?php

namespace App\Http\Controllers;

use App\Models\Mitra;
use App\Services\MitraContractSummaryService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MitraController extends Controller
{
    public function index(Request $request, MitraContractSummaryService $contractSummary): View
    {
        $query = Mitra::with('programs.pembayaran.termin')->latest();
        $search = is_string($request->query('q')) ? mb_substr(trim($request->query('q')), 0, 100) : '';
        $contractStatus = $request->query('status_kontrak');
        $contractStatus = is_string($contractStatus) && in_array($contractStatus, ['lunas', 'belum_lunas', 'belum_ada'], true)
            ? $contractStatus
            : '';
        if ($search !== '') {
            $query->where(fn ($builder) => $builder->where('nama', 'like', '%'.$search.'%')->orWhere('pic', 'like', '%'.$search.'%'));
        }
        $daftarMitra = $query->get()->map(function (Mitra $mitra) use ($contractSummary): Mitra {
            $summary = $contractSummary->summarize($mitra);
            $mitra->setAttribute('contract_status', $summary['status']);
            $mitra->setAttribute('contract_unpaid_amount', $summary['unpaid_amount']);

            return $mitra;
        });
        if ($contractStatus !== '') {
            $daftarMitra = $daftarMitra->where('contract_status', $contractStatus);
        }

        return view('mitra.index', [
            'daftarMitra' => $daftarMitra,
            'mitraDetail' => $request->integer('detail')
                ? Mitra::with('programs')->find($request->integer('detail'))
                : null,
            'search' => $search,
            'contractStatus' => $contractStatus,
            'editing' => $request->integer('edit') ? Mitra::find($request->integer('edit')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Mitra::create($this->validated($request));

        return redirect()->route('mitra.index')->with('info', 'Mitra berhasil disimpan.');
    }

    public function update(Request $request, Mitra $mitra): RedirectResponse
    {
        $mitra->update($this->validated($request));

        return redirect()->route('mitra.index')->with('info', 'Data mitra berhasil diperbarui.');
    }

    public function destroy(Mitra $mitra): RedirectResponse
    {
        try {
            $mitra->delete();
        } catch (QueryException) {
            return back()->with('info', 'Mitra masih dipakai program. Hapus atau pindahkan program terkait terlebih dahulu.');
        }

        return redirect()->route('mitra.index')->with('info', 'Mitra berhasil dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:Sekolah,Perusahaan,Instansi'],
            'pic' => ['nullable', 'string', 'max:150'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
