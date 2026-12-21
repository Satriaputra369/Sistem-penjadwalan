<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PetugasProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'petugas' && $user->petugas, 403);

        return view('petugas.profile', ['petugas' => $user->petugas, 'user' => $user]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->role === 'petugas' && $user->petugas, 403);

        $data = $request->validate([
            'current_password' => [Rule::requiredIf($request->filled('password')), 'nullable', 'current_password'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'foto_profil' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $petugas = $user->petugas;
        $oldPhotoPath = $petugas->foto_profil;
        $newPhotoPath = $request->file('foto_profil')?->storePublicly('petugas/'.$petugas->id.'/profil', 'public');

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
            $user->save();
        }

        if ($newPhotoPath) {
            $petugas->foto_profil = $newPhotoPath;
            $petugas->save();

            if ($oldPhotoPath) {
                Storage::disk('public')->delete($oldPhotoPath);
            }
        }

        return redirect()->route('petugas.profile.edit')->with('info', 'Profil berhasil diperbarui.');
    }
}
