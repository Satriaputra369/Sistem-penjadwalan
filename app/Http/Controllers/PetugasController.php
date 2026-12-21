<?php

namespace App\Http\Controllers;

use App\Models\Petugas;
use App\Models\User;
use App\Services\WhatsAppPhoneNumber;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PetugasController extends Controller
{
    public function index(Request $request): View
    {
        $petugasList = Petugas::orderBy('nama')->get();
        $petugasDetail = $request->integer('detail')
            ? Petugas::with('programs')->find($request->integer('detail'))
            : null;

        return view('petugas.index', [
            'petugasList' => $petugasList,
            'petugasDetail' => $petugasDetail,
            'editing' => $request->integer('edit') ? Petugas::with('user')->find($request->integer('edit')) : null,
        ]);
    }

    public function store(Request $request, WhatsAppPhoneNumber $phoneNumber): RedirectResponse
    {
        $data = $this->validated($request, $phoneNumber);
        $roles = $data['peran'];
        unset($data['peran']);
        $data['peran'] = $roles[0];
        $data['peran_kedua'] = $roles[1] ?? null;

        if ($request->filled('email') && ! $request->filled('password')) {
            throw ValidationException::withMessages(['password' => 'Password wajib diisi untuk membuat akun petugas.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $user = null;
            if ($request->filled('email')) {
                $user = new User([
                    'name' => $data['nama'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->role = 'petugas';
                $user->save();
            }

            unset($data['email'], $data['password']);
            $data['user_id'] = $user?->id;
            Petugas::create($data);
        });

        return redirect()->route('petugas.index')->with('info', 'Petugas berhasil disimpan.');
    }

    public function update(Request $request, Petugas $petugas, WhatsAppPhoneNumber $phoneNumber): RedirectResponse
    {
        $data = $this->validated($request, $phoneNumber, $petugas);
        $roles = $data['peran'];
        unset($data['peran']);
        $data['peran'] = $roles[0];
        $data['peran_kedua'] = $roles[1] ?? null;

        if (! $petugas->user_id && $request->filled('email') && ! $request->filled('password')) {
            throw ValidationException::withMessages(['password' => 'Password wajib diisi untuk membuat akun petugas.']);
        }

        DB::transaction(function () use ($data, $petugas): void {
            Petugas::query()->whereKey($petugas->id)->lockForUpdate()->firstOrFail();
            $roles = array_values(array_filter([$data['peran'], $data['peran_kedua']]));
            $incompatiblePrograms = $petugas->programs()
                ->where('programs.status', '!=', 'selesai')
                ->get()
                ->filter(function ($program) use ($roles): bool {
                    $requiredRole = $program->jenis === 'ujk' ? 'asesor' : 'instruktur';

                    return ! in_array($requiredRole, $roles, true);
                });

            if ($incompatiblePrograms->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'peran' => 'Perubahan peran bertentangan dengan penugasan aktif pada: '.$incompatiblePrograms->pluck('nama')->join(', ').'.',
                ]);
            }

            if ($petugas->user) {
                $petugas->user->update(array_filter([
                    'name' => $data['nama'],
                    'email' => $data['email'] ?? null,
                    'password' => $data['password'] ?? null,
                ], fn ($value): bool => $value !== null && $value !== ''));
            } elseif (! empty($data['email'])) {
                $user = new User([
                    'name' => $data['nama'],
                    'email' => $data['email'],
                    'password' => $data['password'],
                ]);
                $user->role = 'petugas';
                $user->save();
                $petugas->user()->associate($user);
            }

            unset($data['email'], $data['password']);
            $petugas->update($data);
        });

        return redirect()->route('petugas.index')->with('info', 'Data petugas berhasil diperbarui.');
    }

    public function destroy(Petugas $petugas): RedirectResponse
    {
        try {
            DB::transaction(function () use ($petugas): void {
                $user = $petugas->user;
                $petugas->deleteOrFail();
                $user?->deleteOrFail();
            });
        } catch (QueryException) {
            return back()->with('info', 'Petugas masih ditugaskan pada program. Lepaskan penugasan terlebih dahulu.');
        }

        return redirect()->route('petugas.index')->with('info', 'Petugas berhasil dihapus.');
    }

    private function validated(
        Request $request,
        WhatsAppPhoneNumber $phoneNumber,
        ?Petugas $petugas = null,
    ): array {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'peran' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'peran.*' => ['required', 'in:asesor,instruktur', 'distinct'],
            'kontak' => [
                'nullable',
                'string',
                'max:50',
                function (string $attribute, mixed $value, Closure $fail) use ($phoneNumber): void {
                    if ($value !== null && (! is_string($value) || $phoneNumber->normalize($value) === null)) {
                        $fail('Nomor WhatsApp harus nomor Indonesia yang valid.');
                    }
                },
            ],
            'email' => [$petugas ? 'nullable' : 'required', 'email', 'max:255', 'required_with:password', Rule::unique('users', 'email')->ignore($petugas?->user_id)],
            'password' => [$petugas ? 'nullable' : 'required', 'string', 'min:8'],
        ]);

        if (filled($data['kontak'] ?? null)) {
            $data['kontak'] = (int) $phoneNumber->normalize($data['kontak']);
        }

        return $data;
    }
}
