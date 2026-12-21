<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SsoAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.project_a_sso.base_url' => 'https://project-a.test',
            'services.project_a_sso.client_id' => 'project-b',
            'services.project_a_sso.client_secret' => 'server-secret',
            'services.project_a_sso.redirect_uri' => 'http://localhost:8000/sso/callback',
        ]);
    }

    public function test_start_redirects_to_project_a_with_session_state_and_registered_callback(): void
    {
        $response = $this->get(route('sso.start'));
        $response->assertRedirect();

        $authorizationUrl = (string) $response->headers->get('Location');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        $this->assertSame('https://project-a.test/sso/authorize', strtok($authorizationUrl, '?'));
        $this->assertSame('project-b', $query['client_id']);
        $this->assertSame('http://localhost:8000/sso/callback', $query['redirect_uri']);
        $this->assertIsString($query['state']);
        $this->assertSame($query['state'], session('sso.authorization.state'));
        $this->assertArrayNotHasKey('client_secret', $query);
    }

    public function test_callback_rejects_a_state_that_does_not_match_the_session(): void
    {
        Http::fake();
        $this->startSso();

        $this->get(route('sso.callback', ['code' => 'one-time-code', 'state' => 'wrong-state']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('sso_error', 'Permintaan SSO tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_callback_rejects_project_a_authorization_errors_without_token_exchange(): void
    {
        Http::fake();
        $state = $this->startSso();

        $this->get(route('sso.callback', ['error' => 'access_denied', 'state' => $state]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('sso_error', 'Project A menolak proses SSO. Silakan coba lagi atau hubungi administrator.');

        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_callback_rejects_project_a_roles_outside_the_contract(): void
    {
        Http::fake([
            'https://project-a.test/api/sso/token' => Http::response($this->tokenResponse('user'), 200),
        ]);
        $state = $this->startSso();

        $this->get(route('sso.callback', ['code' => 'one-time-code', 'state' => $state]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('sso_error', 'Respons identitas dari Project A tidak valid. Silakan hubungi administrator.');

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_instructor_without_external_id_mapping_is_rejected_even_when_email_matches(): void
    {
        $localUser = $this->createUser('petugas', 'instructor@example.com');
        $localUser->petugas()->create(['nama' => 'Petugas Lokal', 'peran' => 'asesor']);

        Http::fake([
            'https://project-a.test/api/sso/token' => Http::response($this->tokenResponse('instructor', 987), 200),
        ]);
        $state = $this->startSso();

        $this->get(route('sso.callback', ['code' => 'one-time-code', 'state' => $state]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('sso_error', 'Akun instructor belum dipetakan ke data Petugas Project B. Hubungi administrator.');

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $localUser->id, 'sso_external_id' => null]);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://project-a.test/api/sso/token'
            && $request['grant_type'] === 'authorization_code'
            && $request['client_id'] === 'project-b'
            && $request['client_secret'] === 'server-secret'
            && $request['code'] === 'one-time-code'
            && $request['redirect_uri'] === 'http://localhost:8000/sso/callback');
    }

    public function test_admin_email_match_does_not_create_an_external_mapping_automatically(): void
    {
        $admin = $this->createUser('admin', 'admin-from-project-a@example.com');
        Http::fake([
            'https://project-a.test/api/sso/token' => Http::response($this->tokenResponse('admin', 654), 200),
        ]);
        $state = $this->startSso();

        $this->get(route('sso.callback', ['code' => 'one-time-code', 'state' => $state]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('sso_error', 'Akun admin Project A belum ditautkan ke akun admin lokal Project B. Hubungi administrator.');

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'sso_external_id' => null]);
    }

    public function test_mapped_instructor_logs_in_as_local_petugas_without_overwriting_local_profile(): void
    {
        $user = $this->createUser('petugas', 'local-instructor@example.com', '456');
        $petugas = $user->petugas()->create(['nama' => 'Nama Lokal', 'peran' => 'asesor']);

        Http::fake([
            'https://project-a.test/api/sso/token' => Http::response($this->tokenResponse('instructor', 456), 200),
        ]);
        $state = $this->startSso();
        $sessionIdBeforeCallback = $this->app['session']->driver()->getId();

        $this->get(route('sso.callback', [
            'code' => 'one-time-code',
            'state' => $state,
            'role' => 'admin',
            'email' => 'attacker@example.com',
        ]))->assertRedirect(route('petugas.jadwal'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($sessionIdBeforeCallback, $this->app['session']->driver()->getId());
        $this->assertSame('petugas', $user->fresh()->role);
        $this->assertSame('local-instructor@example.com', $user->fresh()->email);
        $this->assertSame('Nama Lokal', $petugas->fresh()->nama);
        $this->assertSame('asesor', $petugas->fresh()->peran);
    }

    public function test_mapped_admin_logs_in_to_dashboard_without_email_based_mapping(): void
    {
        $admin = $this->createUser('admin', 'local-admin@example.com', '123');
        Http::fake([
            'https://project-a.test/api/sso/token' => Http::response($this->tokenResponse('admin', 123), 200),
        ]);
        $state = $this->startSso();

        $this->get(route('sso.callback', ['code' => 'one-time-code', 'state' => $state]))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_validated_state_cannot_be_reused_for_a_second_callback(): void
    {
        $admin = $this->createUser('admin', 'local-admin@example.com', '321');
        Http::fake([
            'https://project-a.test/api/sso/token' => Http::response($this->tokenResponse('admin', 321), 200),
        ]);
        $state = $this->startSso();

        $this->get(route('sso.callback', ['code' => 'one-time-code', 'state' => $state]))
            ->assertRedirect(route('dashboard'));
        $this->get(route('sso.callback', ['code' => 'replayed-code', 'state' => $state]))
            ->assertRedirect(route('login'))
            ->assertSessionHas('sso_error', 'Permintaan SSO tidak valid atau sudah kedaluwarsa. Silakan mulai lagi.');

        $this->assertAuthenticatedAs($admin);
        Http::assertSentCount(1);
    }

    public function test_existing_local_admin_password_login_remains_available(): void
    {
        $admin = $this->createUser('admin', 'local-admin@example.com');

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_console_command_links_only_existing_valid_local_accounts(): void
    {
        $user = $this->createUser('petugas');
        $user->petugas()->create(['nama' => 'Petugas Terhubung', 'peran' => 'instruktur']);

        $this->artisan('sso:link-user', [
            'user_id' => $user->id,
            'external_id' => '789',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'sso_external_id' => '789']);

        $this->artisan('sso:link-user', [
            'user_id' => $user->id,
            'external_id' => '790',
        ])->assertFailed();
    }

    public function test_console_command_rejects_external_ids_longer_than_64_characters_without_linking(): void
    {
        $user = $this->createUser('admin');

        $this->artisan('sso:link-user', [
            'user_id' => $user->id,
            'external_id' => str_repeat('9', 65),
        ])
            ->expectsOutput('ID eksternal Project A tidak boleh lebih dari 64 karakter.')
            ->assertFailed();

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'sso_external_id' => null,
        ]);
    }

    private function startSso(): string
    {
        $response = $this->get(route('sso.start'));
        $authorizationUrl = (string) $response->headers->get('Location');
        parse_str((string) parse_url($authorizationUrl, PHP_URL_QUERY), $query);

        return $query['state'];
    }

    /**
     * @return array{success: bool, data: array{id: int, name: string, email: string, role: string}}
     */
    private function tokenResponse(string $role, int $externalId = 456): array
    {
        return [
            'success' => true,
            'data' => [
                'id' => $externalId,
                'name' => 'Nama dari Project A',
                'email' => 'instructor@example.com',
                'role' => $role,
            ],
        ];
    }

    private function createUser(string $role, string $email = 'person@example.com', ?string $externalId = null): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role = $role;
        $user->forceFill(['sso_external_id' => $externalId])->save();

        return $user;
    }
}
