<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class UserWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.user_webhook.secret');
        $timestamp = (string) $request->header('X-Webhook-Timestamp');
        $signature = (string) $request->header('X-Webhook-Signature');

        abort_unless(
            is_string($secret)
                && $secret !== ''
                && ctype_digit($timestamp)
                && strlen($timestamp) <= 12
                && abs(now()->timestamp - (int) $timestamp) <= 300
                && hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature),
            401
        );

        $data = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'role' => ['nullable', 'string', 'max:64'],
        ]);

        $externalId = (string) $data['id'];
        $user = User::query()->where('sso_external_id', $externalId)->first();
        $canAccessSkillIn = $data['is_active'] && in_array($data['role'] ?? '', ['admin', 'instructor'], true);

        if (! $canAccessSkillIn) {
            if ($user && in_array($user->role, ['admin', 'petugas'], true)) {
                $user->forceFill([
                    'role' => 'nonaktif_'.$user->role,
                    'remember_token' => null,
                ])->save();
            }

            if ($user && config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            }

            return response()->json(['success' => true]);
        }

        if (! is_string($data['name'] ?? null) || trim($data['name']) === ''
            || ! is_string($data['email'] ?? null) || trim($data['email']) === '') {
            return response()->json(['success' => false, 'message' => 'Nama dan email wajib untuk akun aktif.'], 422);
        }

        $email = mb_strtolower(trim($data['email']));
        $localRole = $data['role'] === 'admin' ? 'admin' : 'petugas';

        if (User::query()->where('email', $email)->when($user, fn ($query) => $query->whereKeyNot($user->getKey()))->exists()) {
            Log::warning('User webhook rejected an email conflict.', ['sso_external_id' => $externalId]);

            return response()->json(['success' => false, 'message' => 'Email bentrok.'], 409);
        }

        if (! $user) {
            $user = User::query()->forceCreate([
                'sso_external_id' => $externalId,
                'name' => trim($data['name']),
                'email' => $email,
                'password' => Hash::make(Str::random(64)),
                'role' => $localRole,
            ]);

            if ($localRole === 'petugas') {
                $user->petugas()->create([
                    'nama' => trim($data['name']),
                    'peran' => 'instruktur',
                ]);
            }

            return response()->json(['success' => true]);
        }

        $user->forceFill([
            'name' => trim($data['name']),
            'email' => $email,
            'role' => $localRole,
        ])->save();

        if ($localRole === 'petugas') {
            $petugas = $user->petugas;

            if (! $petugas) {
                $user->petugas()->create([
                    'nama' => trim($data['name']),
                    'peran' => 'instruktur',
                ]);
            } elseif ($petugas->peranList() === []) {
                $petugas->forceFill([
                    'nama' => trim($data['name']),
                    'peran' => 'instruktur',
                ])->save();
            }
        }

        return response()->json(['success' => true]);
    }
}
