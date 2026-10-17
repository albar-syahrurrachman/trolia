<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HubAuthProfileSyncTest extends TestCase
{
    use RefreshDatabase;

    private string $hubAuthUrl = 'https://hubauth.cgn.my.id/api/v1/internal/update-profile';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', 'https://hubauth.cgn.my.id');
        Config::set('services.hub_auth.internal_secret', 'test-internal-secret');
    }

    public function test_it_sends_canonical_profile_fields_without_a_bearer_token(): void
    {
        Http::fake([
            $this->hubAuthUrl => Http::response(['success' => true], 200),
        ]);

        $result = app(HubAuthService::class)->updateProfile(
            'user-uuid',
            [
                'tanggal_lahir' => '2007-11-07',
                'jenis_kelamin' => 'Perempuan',
                'status_pernikahan' => 'Belum menikah',
            ],
            'active-hub-token',
        );

        $this->assertTrue($result['success']);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->hubAuthUrl
            && !$request->hasHeader('Authorization')
            && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
            && $request['user_uuid'] === 'user-uuid'
            && $request['date_of_birth'] === '2007-11-07'
            && $request['gender'] === 'Perempuan'
            && $request['marital_status'] === 'Belum menikah'
            && !array_key_exists('tanggal_lahir', $request->data())
            && !array_key_exists('jenis_kelamin', $request->data())
        );
    }

    public function test_it_extracts_access_token_from_login_response_data(): void
    {
        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/login' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => 'user-uuid',
                    'access_token' => 'new-hub-token',
                ],
            ], 200),
        ]);

        $result = app(HubAuthService::class)->login('user@example.com', 'password');

        $this->assertTrue($result['success']);
        $this->assertSame('new-hub-token', $result['hub_auth_token']);
    }

    public function test_user_hub_auth_token_is_encrypted_and_hidden_from_serialized_user_data(): void
    {
        $user = new User();
        $user->hub_auth_token = 'active-hub-token';

        $this->assertSame('active-hub-token', $user->hub_auth_token);
        $this->assertNotSame('active-hub-token', $user->getAttributes()['hub_auth_token']);
        $this->assertArrayNotHasKey('hub_auth_token', $user->toArray());
    }

    public function test_it_fetches_latest_profile_using_bearer_token_and_normalizes_hub_fields(): void
    {
        Http::fake([
            'https://hubauth.cgn.my.id/api/profile' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => 'user-uuid',
                    'name' => 'Nama Baru',
                    'date_of_birth' => '2007-11-07',
                    'gender' => 'female',
                    'marital_status' => 'single',
                ],
            ], 200),
        ]);

        $result = app(HubAuthService::class)->getProfile('active-hub-token');

        $this->assertTrue($result['success']);
        $this->assertSame('Nama Baru', $result['data']['name']);
        $this->assertSame('2007-11-07', $result['data']['tanggal_lahir']);
        $this->assertSame('Perempuan', $result['data']['jenis_kelamin']);
        $this->assertSame('Belum menikah', $result['data']['status_pernikahan']);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://hubauth.cgn.my.id/api/profile'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer active-hub-token')
        );
    }

    public function test_it_reports_profile_fetch_failures_instead_of_returning_stale_data(): void
    {
        Http::fake([
            'https://hubauth.cgn.my.id/api/profile' => Http::response([
                'success' => false,
                'message' => 'Token tidak valid',
            ], 401),
        ]);

        $result = app(HubAuthService::class)->getProfile('expired-hub-token');

        $this->assertFalse($result['success']);
        $this->assertSame('Token tidak valid', $result['message']);
    }

    public function test_it_fetches_profile_by_uuid_with_internal_secret_and_without_bearer(): void
    {
        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/internal/users/user-uuid' => Http::response([
                'success' => true,
                'data' => ['user_uuid' => 'user-uuid', 'email' => 'updated@example.com'],
            ], 200),
        ]);

        $result = app(HubAuthService::class)->getProfileByUuid('user-uuid');

        $this->assertTrue($result['success']);
        $this->assertSame('updated@example.com', $result['data']['email']);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->method() === 'GET'
            && $request->url() === 'https://hubauth.cgn.my.id/api/v1/internal/users/user-uuid'
            && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
            && !$request->hasHeader('Authorization')
            && $request->hasHeader('Accept', 'application/json')
        );
    }

    public function test_it_skips_internal_profile_fetch_when_the_secret_is_empty(): void
    {
        Config::set('services.hub_auth.internal_secret', '');
        putenv('HUB_AUTH_INTERNAL_SECRET=');
        $_ENV['HUB_AUTH_INTERNAL_SECRET'] = '';
        $_SERVER['HUB_AUTH_INTERNAL_SECRET'] = '';
        Http::fake();

        $result = app(HubAuthService::class)->getProfileByUuid('user-uuid');

        $this->assertFalse($result['success']);
        $this->assertSame(503, $result['status']);
        $service = app(HubAuthService::class);
        $service->requestEmailChange('user@example.com', 'password', 'next@example.com', 'user-uuid');
        $service->confirmEmailChange('user@example.com', 'next@example.com', '123456', 'user-uuid');
        $service->requestPhoneChangeByUuid('user-uuid', 'password', '081234567890');
        $service->confirmPhoneChangeByUuid('user-uuid', '081234567890', '123456');
        $service->changePasswordByUuid('user-uuid', 'user@example.com', 'old', 'new', 'new');
        Http::assertNothingSent();
    }

    public function test_it_syncs_profile_fields_and_resets_email_verification_when_email_changes(): void
    {
        $user = User::factory()->create([
            'name' => 'Local Name',
            'email' => 'old@example.com',
            'email_verified_at' => now(),
            'whatsapp' => '081234567890',
        ]);

        $changed = app(HubAuthService::class)->syncLocalUser($user, [
            'name' => 'Hub Name',
            'email' => 'new@example.com',
            'phone' => '6281234567890',
            'date_of_birth' => '2007-11-07',
            'gender' => 'female',
            'marital_status' => 'single',
            'avatar' => 'https://hub.example/avatar.png',
        ]);

        $this->assertTrue($changed);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Hub Name',
            'email' => 'new@example.com',
            'email_verified_at' => null,
            'whatsapp' => '6281234567890',
            'jenis_kelamin' => 'Perempuan',
            'status_pernikahan' => 'Belum menikah',
            'foto_profil' => 'https://hub.example/avatar.png',
        ]);
        $this->assertSame('2007-11-07', $user->fresh()->tanggal_lahir?->format('Y-m-d'));
    }

    public function test_it_does_not_overwrite_profile_values_with_empty_null_or_unknown_values(): void
    {
        $user = User::factory()->create([
            'name' => 'Local Name',
            'whatsapp' => '081234567890',
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
            'status_pernikahan' => 'Sudah menikah',
            'foto_profil' => 'local-avatar.png',
        ]);

        app(HubAuthService::class)->syncLocalUser($user, [
            'name' => '',
            'email' => null,
            'phone' => '',
            'date_of_birth' => 'not-a-date',
            'gender' => 'nonbinary',
            'marital_status' => 'widowed',
            'avatar' => null,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Local Name',
            'whatsapp' => '081234567890',
            'jenis_kelamin' => 'Laki-laki',
            'status_pernikahan' => 'Sudah menikah',
            'foto_profil' => 'local-avatar.png',
        ]);
        $this->assertSame('2000-01-19', $user->fresh()->tanggal_lahir?->format('Y-m-d'));
    }

    public function test_it_maps_all_supported_english_gender_and_marital_status_values(): void
    {
        $user = User::factory()->create([
            'whatsapp' => '081234567896',
        ]);
        $service = app(HubAuthService::class);

        $service->syncLocalUser($user, [
            'gender' => 'female',
            'marital_status' => 'divorced',
        ]);
        $this->assertSame('Perempuan', $user->fresh()->jenis_kelamin);
        $this->assertSame('Cerai', $user->fresh()->status_pernikahan);

        $service->syncLocalUser($user, [
            'gender' => 'male',
            'marital_status' => 'married',
        ]);
        $this->assertSame('Laki-laki', $user->fresh()->jenis_kelamin);
        $this->assertSame('Sudah menikah', $user->fresh()->status_pernikahan);

        $service->syncLocalUser($user, [
            'marital_status' => 'single',
        ]);
        $this->assertSame('Belum menikah', $user->fresh()->status_pernikahan);
    }

    public function test_it_skips_email_and_phone_conflicts_but_syncs_other_fields(): void
    {
        $existing = User::factory()->create([
            'email' => 'taken@example.com',
            'whatsapp' => '081111111111',
        ]);
        $user = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'local@example.com',
            'whatsapp' => '082222222222',
        ]);

        app(HubAuthService::class)->syncLocalUser($user, [
            'name' => 'Hub Name',
            'email' => $existing->email,
            'phone' => $existing->whatsapp,
            'gender' => 'male',
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Hub Name',
            'email' => 'local@example.com',
            'whatsapp' => '082222222222',
            'jenis_kelamin' => 'Laki-laki',
        ]);
    }

    public function test_it_revokes_hub_tokens_without_throwing_on_failure(): void
    {
        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/logout' => Http::response(['success' => false], 500),
        ]);

        app(HubAuthService::class)->revokeToken('temporary-token');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->method() === 'POST'
            && $request->url() === 'https://hubauth.cgn.my.id/api/v1/logout'
            && $request->hasHeader('Authorization', 'Bearer temporary-token')
        );
    }

    public function test_password_change_failure_uses_generic_default_for_rate_limit_without_message(): void
    {
        $method = new \ReflectionMethod(HubAuthService::class, 'passwordChangeFailure');
        $method->setAccessible(true);
        $result = $method->invoke(app(HubAuthService::class), 429);

        $this->assertSame(429, $result['status']);
        $this->assertSame(
            'Permintaan tidak dapat diproses saat ini. Coba lagi nanti.',
            $result['message']
        );
    }

    public function test_password_change_failure_uses_generic_default_for_not_found_without_message(): void
    {
        $method = new \ReflectionMethod(HubAuthService::class, 'passwordChangeFailure');
        $method->setAccessible(true);
        $result = $method->invoke(app(HubAuthService::class), 404);

        $this->assertSame(404, $result['status']);
        $this->assertSame(
            'Permintaan tidak dapat diproses saat ini. Coba lagi nanti.',
            $result['message']
        );
    }
}
