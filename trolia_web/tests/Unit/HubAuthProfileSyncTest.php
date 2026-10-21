<?php

namespace Tests\Unit;

use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HubAuthProfileSyncTest extends TestCase
{
    private string $hubAuthUrl = 'https://hubauth.cgn.my.id/api/v1/internal/update-profile';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', 'https://hubauth.cgn.my.id');
    }

    public function test_it_sends_canonical_profile_fields_and_active_bearer_token(): void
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
            && $request->hasHeader('Authorization', 'Bearer active-hub-token')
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
}
