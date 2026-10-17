<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthHubTokenLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private string $baseUrl = 'https://hubauth.cgn.my.id';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', $this->baseUrl);
        Role::create(['name' => 'pelanggan', 'guard_name' => 'api']);
    }

    public function test_register_revokes_the_hub_token_without_storing_it_or_logging_in_again(): void
    {
        Http::fake([
            $this->baseUrl . '/api/v1/register' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => 'b1252fef-f22a-46a0-8b55-559e141be583',
                    'access_token' => 'register-hub-token',
                ],
            ], 201),
            $this->baseUrl . '/api/v1/logout' => Http::response(['success' => true], 200),
        ]);

        $this->postJson('/api/register', [
            'nama' => 'New User',
            'whatsapp' => '081234567810',
            'email' => 'new-user@example.com',
            'password' => 'secret-password',
            'role' => 'pelanggan',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Register successful');

        $user = User::where('email', 'new-user@example.com')->firstOrFail();
        $this->assertSame('b1252fef-f22a-46a0-8b55-559e141be583', $user->uuid);
        $this->assertNull($user->hub_auth_token);

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/logout'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Bearer register-hub-token')
        );
        Http::assertNotSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/login'
        );
    }

    public function test_login_revokes_the_hub_token_without_storing_it(): void
    {
        $user = User::factory()->create([
            'email' => 'existing@example.com',
            'whatsapp' => '081234567811',
        ]);
        $user->uuid = 'cb3e0501-556c-41c9-9d67-55e492468af4';
        $user->save();

        Http::fake([
            $this->baseUrl . '/api/v1/login' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => $user->uuid,
                    'name' => 'Hub Name',
                    'phone' => '6281234567890',
                    'token' => 'login-hub-token',
                ],
            ], 200),
            $this->baseUrl . '/api/v1/logout' => Http::response(['success' => true], 200),
        ]);

        $this->postJson('/api/login', [
            'email' => 'existing@example.com',
            'password' => 'hub-password',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Login successful');

        $this->assertNull($user->fresh()->hub_auth_token);
        $this->assertSame('081234567811', $user->fresh()->whatsapp);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/logout'
            && $request->hasHeader('Authorization', 'Bearer login-hub-token')
        );
    }

    public function test_login_with_local_user_does_not_sync_phone_from_hub(): void
    {
        $user = User::factory()->create([
            'email' => 'current@example.com',
            'whatsapp' => '081234567813',
        ]);
        $user->uuid = '2d4828f5-16d4-4706-9833-f73fdca0f5af';
        $user->save();

        Http::fake([
            $this->baseUrl . '/api/v1/login' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => $user->uuid,
                    'phone' => '+628123456789',
                    'access_token' => 'uuid-login-hub-token',
                ],
            ], 200),
            $this->baseUrl . '/api/v1/logout' => Http::response(['success' => true], 200),
        ]);

        $this->postJson('/api/login', [
            'email' => 'current@example.com',
            'password' => 'hub-password',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Login successful')
            ->assertJsonStructure(['access_token']);

        $user->refresh();
        $this->assertSame('current@example.com', $user->email);
        $this->assertSame('081234567813', $user->whatsapp);
        $this->assertNull($user->hub_auth_token);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/logout'
            && $request->hasHeader('Authorization', 'Bearer uuid-login-hub-token')
        );
    }

    public function test_login_with_null_hub_phone_keeps_local_whatsapp_and_returns_sanctum_token(): void
    {
        $this->assertLoginKeepsLocalWhatsappWhenHubReturns('null-phone@example.com', null);
    }

    public function test_login_with_conflicting_hub_phone_keeps_local_whatsapp_and_returns_sanctum_token(): void
    {
        $this->assertLoginKeepsLocalWhatsappWhenHubReturns('conflict-phone@example.com', '081234567899', true);
    }

    public function test_login_of_a_local_user_without_uuid_does_not_login_again_for_a_hub_token(): void
    {
        $user = User::factory()->create([
            'email' => 'local@example.com',
            'whatsapp' => '081234567812',
            'password' => bcrypt('local-password'),
        ]);

        Http::fake([
            $this->baseUrl . '/api/v1/internal/register-existing' => Http::response([
                'success' => true,
                'data' => ['user_uuid' => '5f1a8707-f63b-4552-b23c-871c34d7bd4c'],
            ], 201),
        ]);

        $this->postJson('/api/login', [
            'email' => 'local@example.com',
            'password' => 'local-password',
        ])->assertOk();

        $this->assertSame('5f1a8707-f63b-4552-b23c-871c34d7bd4c', $user->fresh()->uuid);
        $this->assertNull($user->fresh()->hub_auth_token);
        Http::assertNotSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/login'
            || $request->url() === $this->baseUrl . '/api/v1/logout'
        );
    }

    private function assertLoginKeepsLocalWhatsappWhenHubReturns(
        string $email,
        ?string $hubPhone,
        bool $createPhoneConflict = false
    ): void {
        $localWhatsapp = '081234567814';
        $user = User::factory()->create([
            'email' => $email,
            'whatsapp' => $localWhatsapp,
        ]);
        $user->uuid = '2d4828f5-16d4-4706-9833-f73fdca0f5af';
        $user->save();

        if ($createPhoneConflict) {
            User::factory()->create([
                'email' => 'another-user@example.com',
                'whatsapp' => $hubPhone,
            ]);
        }

        Http::fake([
            $this->baseUrl . '/api/v1/login' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => $user->uuid,
                    'phone' => $hubPhone,
                    'token' => 'uuid-login-hub-token',
                ],
            ], 200),
            $this->baseUrl . '/api/v1/logout' => Http::response(['success' => true], 200),
        ]);

        $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'hub-password',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Login successful')
            ->assertJsonStructure(['access_token']);

        $this->assertSame($localWhatsapp, $user->fresh()->whatsapp);
        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->baseUrl . '/api/v1/logout'
        );
    }
}
