<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SsoController extends Controller
{
    private const STATE_LIFETIME_SECONDS = 600;

    public function start(Request $request): RedirectResponse
    {
        $settings = $this->settings();
        $state = Str::random(64);

        $request->session()->put('sso.authorization', [
            'state' => $state,
            'created_at' => now()->timestamp,
        ]);

        $authorizationUrl = $settings['base_url'].'/sso/authorize?'.http_build_query([
            'client_id' => $settings['client_id'],
            'redirect_uri' => $settings['redirect_uri'],
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);

        return redirect()->away($authorizationUrl);
    }

    public function callback(Request $request): RedirectResponse
    {
        $authorization = $request->session()->pull('sso.authorization');
        $state = $request->query('state');

        if (! is_array($authorization)
            || ! is_string($authorization['state'] ?? null)
            || ! is_int($authorization['created_at'] ?? null)
            || ! is_string($state)
            || ! hash_equals($authorization['state'], $state)
            || now()->timestamp - $authorization['created_at'] > self::STATE_LIFETIME_SECONDS
            || now()->timestamp < $authorization['created_at']) {
            return $this->failed('Permintaan SSO tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');
        }

        if ($request->query('error') !== null) {
            return $this->failed('Project A menolak proses SSO. Silakan coba lagi atau hubungi administrator.');
        }

        $code = $request->query('code');
        if (! is_string($code) || trim($code) === '' || mb_strlen($code) > 2048) {
            return $this->failed('Authorization code dari Project A tidak valid. Silakan mulai lagi.');
        }

        $settings = $this->settings();

        try {
            $response = Http::asJson()
                ->acceptJson()
                ->connectTimeout(3)
                ->timeout(10)
                ->post($settings['base_url'].'/api/sso/token', [
                    'grant_type' => 'authorization_code',
                    'client_id' => $settings['client_id'],
                    'client_secret' => $settings['client_secret'],
                    'code' => $code,
                    'redirect_uri' => $settings['redirect_uri'],
                ]);
        } catch (ConnectionException) {
            Log::warning('Project A SSO token exchange could not connect.');

            return $this->failed('Project A tidak dapat dihubungi. Silakan coba lagi.');
        }

        if (! $response->successful()) {
            Log::warning('Project A SSO token exchange returned an unsuccessful status.', [
                'status' => $response->status(),
            ]);

            return $this->failed('Project A tidak dapat memvalidasi login. Silakan coba lagi.');
        }

        $identity = $this->validatedIdentity($response->json());
        if ($identity === null) {
            Log::warning('Project A SSO token exchange returned an invalid identity response.');

            return $this->failed('Respons identitas dari Project A tidak valid. Silakan hubungi administrator.');
        }

        $user = User::query()
            ->with('petugas')
            ->where('sso_external_id', $identity['id'])
            ->first();
        $localRole = $identity['role'] === 'admin' ? 'admin' : 'petugas';

        if (! $user) {
            $userByEmail = User::query()->where('email', $identity['email'])->first();

            if ($userByEmail) {
                return $this->failed('Email akun Jeni sudah digunakan di Satria tetapi belum ditautkan. Hubungi admin.');
            }

            $user = User::query()->forceCreate([
                'name' => $identity['name'],
                'email' => $identity['email'],
                'password' => Hash::make(Str::random(64)),
                'role' => $localRole,
                'sso_external_id' => $identity['id'],
            ]);
        } elseif ($user->role !== $localRole) {
            $user->forceFill(['role' => $localRole])->save();
        }

        if (! in_array($user->role, ['admin', 'petugas'], true)) {
            return $this->failed('Akun lokal tidak memiliki peran yang valid. Hubungi admin.');
        }

        if ($localRole === 'petugas') {
            $petugas = $user->petugas;

            if (! $petugas) {
                $user->petugas()->create([
                    'nama' => $identity['name'],
                    'peran' => 'instruktur',
                ]);
            } elseif ($petugas->peranList() === []) {
                $petugas->forceFill([
                    'nama' => $identity['name'],
                    'peran' => 'instruktur',
                ])->save();
            }
        }

        $user->load('petugas');

        Auth::login($user);
        $request->session()->regenerate();

        if ($user->role === 'admin') {
            return redirect()->route('dashboard');
        }

        return redirect()->route($user->petugas?->peranList() ? 'petugas.jadwal' : 'petugas.menunggu-persetujuan');
    }

    /**
     * @return array{base_url: string, client_id: string, client_secret: string, redirect_uri: string}
     */
    private function settings(): array
    {
        $baseUrl = rtrim((string) config('services.project_a_sso.base_url'), '/');
        $clientId = config('services.project_a_sso.client_id');
        $clientSecret = config('services.project_a_sso.client_secret');
        $redirectUri = config('services.project_a_sso.redirect_uri');
        $baseUrlParts = parse_url($baseUrl);

        abort_unless(
            is_array($baseUrlParts)
                && ((($baseUrlParts['scheme'] ?? null) === 'https') || (app()->environment('local') && ($baseUrlParts['scheme'] ?? null) === 'http' && in_array($baseUrlParts['host'] ?? '', ['127.0.0.1', 'localhost'], true)))
                && isset($baseUrlParts['host'])
                && in_array($baseUrlParts['path'] ?? '', ['', '/'], true)
                && ! isset($baseUrlParts['query'])
                && ! isset($baseUrlParts['fragment'])
                && ! isset($baseUrlParts['user'])
                && ! isset($baseUrlParts['pass'])
                && is_string($clientId) && $clientId !== ''
                && is_string($clientSecret) && $clientSecret !== ''
                && is_string($redirectUri) && filter_var($redirectUri, FILTER_VALIDATE_URL),
            503,
            'Konfigurasi SSO Project A belum lengkap atau tidak aman.'
        );

        return [
            'base_url' => $baseUrl,
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ];
    }

    /**
     * @return array{id: string, name: string, email: string, role: string}|null
     */
    private function validatedIdentity(mixed $response): ?array
    {
        if (! is_array($response) || ($response['success'] ?? null) !== true || ! is_array($response['data'] ?? null)) {
            return null;
        }

        $data = $response['data'];
        $externalId = $this->normalizedExternalId($data['id'] ?? null);
        $name = $data['name'] ?? null;
        $email = $data['email'] ?? null;
        $role = $data['role'] ?? null;

        if ($externalId === null
            || ! is_string($name) || trim($name) === '' || mb_strlen($name) > 255
            || ! is_string($email) || mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || ! is_string($role) || ! in_array($role, ['admin', 'instructor'], true)) {
            return null;
        }

        return [
            'id' => $externalId,
            'name' => trim($name),
            'email' => mb_strtolower(trim($email)),
            'role' => $role,
        ];
    }

    private function normalizedExternalId(mixed $externalId): ?string
    {
        if (is_int($externalId) && $externalId > 0) {
            return (string) $externalId;
        }

        if (is_string($externalId) && preg_match('/^[1-9][0-9]*$/D', $externalId) === 1) {
            return mb_strlen($externalId) <= 64 ? $externalId : null;
        }

        return null;
    }

    private function failed(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('sso_error', $message);
    }
}
