<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileHubOperationsTest extends TestCase
{
    use RefreshDatabase;

    private string $baseUrl = 'https://hubauth.cgn.my.id';
    private string $secret = 'test-internal-secret';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', $this->baseUrl);
        Config::set('services.hub_auth.internal_secret', $this->secret);
    }

    public function test_email_change_uses_user_uuid_for_request_and_confirmation(): void
    {
        $user = User::factory()->create([
            'email' => 'old@example.com',
            'email_verified_at' => now(),
            'whatsapp' => '081234567800',
        ]);
        $user->uuid = 'b9373f6a-d81e-4a87-b9be-f0a04de6328c';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->baseUrl . '/api/v1/internal/request-email-change' => Http::response([
                'success' => true,
                'message' => 'Kode OTP telah dikirim ke email baru',
            ], 200),
            $this->baseUrl . '/api/v1/internal/confirm-email-change' => Http::response([
                'success' => true,
                'message' => 'Email berhasil diubah',
                'data' => [
                    'user_uuid' => $user->uuid,
                    'email' => 'new@example.com',
                ],
            ], 200),
        ]);

        $this->postJson('/api/profile/email/request', [
            'email' => 'new@example.com',
            'password' => 'current-password',
        ])->assertOk();

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/internal/request-email-change'
            && $request['user_uuid'] === $user->uuid
            && $request['identifier'] === 'old@example.com'
            && $request->hasHeader('X-Internal-Secret', $this->secret)
            && !$request->hasHeader('Authorization')
        );

        $this->postJson('/api/profile/email/confirm', [
            'email' => 'new@example.com',
            'otp' => '123456',
        ])
            ->assertOk()
            ->assertJsonPath('data.email', 'new@example.com');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/internal/confirm-email-change'
            && $request['user_uuid'] === $user->uuid
            && $request->hasHeader('X-Internal-Secret', $this->secret)
            && !$request->hasHeader('Authorization')
        );
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email' => 'new@example.com',
            'email_verified_at' => null,
        ]);
    }

    public function test_new_phone_change_routes_use_uuid_and_copy_hub_phone_unchanged(): void
    {
        $user = User::factory()->create([
            'whatsapp' => '081234567801',
        ]);
        $user->uuid = 'a45a2d3c-44b1-4a89-b4d3-17b27d90b114';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->baseUrl . '/api/v1/internal/request-phone-change' => Http::response([
                'success' => true,
                'message' => 'Kode OTP telah dikirim ke nomor HP baru',
            ], 200),
            $this->baseUrl . '/api/v1/internal/confirm-phone-change' => Http::response([
                'success' => true,
                'message' => 'Nomor HP berhasil diubah',
                'data' => [
                    'user_uuid' => $user->uuid,
                    'phone' => '62812345678901',
                ],
            ], 200),
        ]);

        $this->postJson('/api/profile/phone/request', [
            'password' => 'current-password',
            'new_phone' => '0812345678901',
        ])->assertOk();

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/internal/request-phone-change'
            && $request['user_uuid'] === $user->uuid
            && $request['password'] === 'current-password'
            && $request['new_phone'] === '0812345678901'
            && $request->hasHeader('X-Internal-Secret', $this->secret)
            && !$request->hasHeader('Authorization')
        );

        $this->postJson('/api/profile/phone/confirm', [
            'new_phone' => '0812345678901',
            'otp' => '123456',
        ])
            ->assertOk()
            ->assertJsonPath('data.whatsapp', '62812345678901');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/internal/confirm-phone-change'
            && $request['user_uuid'] === $user->uuid
            && $request['new_phone'] === '0812345678901'
            && $request->hasHeader('X-Internal-Secret', $this->secret)
            && !$request->hasHeader('Authorization')
        );
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'whatsapp' => '62812345678901',
        ]);
    }

    public function test_password_change_updates_hub_then_local_and_revokes_temporary_token(): void
    {
        $user = User::factory()->create([
            'email' => 'person@example.com',
            'password' => Hash::make('old-password'),
            'whatsapp' => '081234567802',
        ]);
        $user->uuid = 'e96536f9-f8f1-4420-8a1e-f770d8df03c9';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->baseUrl . '/api/v1/internal/users/*' => Http::response([
                'success' => true,
                'data' => ['email' => 'person@example.com'],
            ], 200),
            $this->baseUrl . '/api/v1/login' => Http::response([
                'success' => true,
                'data' => ['token' => 'temporary-hub-token'],
            ], 200),
            $this->baseUrl . '/api/v1/change-password' => Http::response([
                'success' => true,
                'message' => 'Password berhasil diubah',
            ], 200),
            $this->baseUrl . '/api/v1/logout' => Http::response(['success' => true], 200),
        ]);

        $this->postJson('/api/profile/change-password', [
            'old_password' => 'old-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/change-password'
            && $request['identifier'] === 'person@example.com'
            && $request['old_password'] === 'old-password'
            && $request['new_password'] === 'new-password'
            && $request->hasHeader('Authorization', 'Bearer temporary-hub-token')
        );
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/logout'
            && $request->hasHeader('Authorization', 'Bearer temporary-hub-token')
        );
        $this->assertNull($user->fresh()->hub_auth_token);
    }

    public function test_password_change_rejection_does_not_update_local_password(): void
    {
        $user = User::factory()->create([
            'email' => 'person@example.com',
            'password' => Hash::make('old-password'),
            'whatsapp' => '081234567803',
        ]);
        $user->uuid = 'adf307ac-e1d1-4409-b2fc-56043420c7b0';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->baseUrl . '/api/v1/internal/users/*' => Http::response([
                'success' => true,
                'data' => ['email' => 'person@example.com'],
            ], 200),
            $this->baseUrl . '/api/v1/login' => Http::response([
                'success' => false,
                'message' => 'Password salah',
            ], 401),
        ]);

        $this->postJson('/api/profile/change-password', [
            'old_password' => 'wrong-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Password salah');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        Http::assertNotSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/change-password'
        );
    }

    public function test_password_change_returns_gateway_error_when_hub_is_unavailable(): void
    {
        $user = User::factory()->create([
            'email' => 'person@example.com',
            'password' => Hash::make('old-password'),
            'whatsapp' => '081234567804',
        ]);
        $user->uuid = '8ed87364-5647-44cb-b609-1c550d8d885e';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->baseUrl . '/api/v1/internal/users/*' => Http::response([
                'success' => false,
                'message' => 'Unavailable',
            ], 503),
            $this->baseUrl . '/api/v1/login' => Http::response([
                'success' => false,
                'message' => 'Unavailable',
            ], 503),
        ]);

        $this->postJson('/api/profile/change-password', [
            'old_password' => 'old-password',
            'new_password' => 'new-password',
            'new_password_confirmation' => 'new-password',
        ])
            ->assertStatus(502)
            ->assertJsonPath('success', false);

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/login'
            && $request['email_or_phone'] === 'person@example.com'
        );
    }
}
