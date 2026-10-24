<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthLoginJitProvisioningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', 'https://hubauth.cgn.my.id');
    }

    public function test_it_provisions_a_new_local_user_after_hub_auth_login(): void
    {
        Role::create(['name' => 'pelanggan', 'guard_name' => 'api']);
        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/login' => Http::response([
                'success' => true,
                'data' => [
                    'user_uuid' => 'hub-user-uuid',
                    'name' => 'Pengguna Hub',
                    'email' => 'user@example.com',
                    'phone' => '081234567890',
                ],
            ], 200),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'hub-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'Login successful')
            ->assertJsonPath('user.uuid', 'hub-user-uuid')
            ->assertJsonPath('user.status', 'aktif')
            ->assertJsonPath('roles.0', 'pelanggan');

        $this->assertDatabaseHas('users', [
            'uuid' => 'hub-user-uuid',
            'email' => 'user@example.com',
            'whatsapp' => '081234567890',
            'status' => 'aktif',
            'member_tier' => 'bronze',
        ]);
    }

    public function test_it_allows_offline_login_when_hub_auth_is_unavailable(): void
    {
        $user = User::factory()->create([
            'email' => 'user@example.com',
            'password' => Hash::make('local-password'),
        ]);
        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/login' => Http::response([], 503),
        ]);

        $this->postJson('/api/login', [
            'email' => 'user@example.com',
            'password' => 'local-password',
        ])->assertOk()
            ->assertJsonPath('message', 'Login successful');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_it_registers_a_legacy_local_user_with_hub_auth_after_local_password_verification(): void
    {
        $user = User::factory()->create([
            'email' => 'legacy@example.com',
            'password' => Hash::make('local-password'),
        ]);
        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/login' => Http::response([], 401),
            'https://hubauth.cgn.my.id/api/v1/internal/register-existing' => Http::response([
                'success' => true,
                'data' => ['user_uuid' => 'new-hub-uuid'],
            ], 201),
        ]);

        $this->postJson('/api/login', [
            'email' => 'legacy@example.com',
            'password' => 'local-password',
        ])->assertOk()
            ->assertJsonPath('message', 'Login successful');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'uuid' => 'new-hub-uuid',
        ]);
    }
}
