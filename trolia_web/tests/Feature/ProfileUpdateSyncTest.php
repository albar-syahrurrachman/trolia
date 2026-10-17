<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileUpdateSyncTest extends TestCase
{
    use RefreshDatabase;

    private string $hubAuthUrl = 'https://hubauth.cgn.my.id/api/v1/internal/update-profile';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', 'https://hubauth.cgn.my.id');
        Config::set('services.hub_auth.internal_secret', 'test-internal-secret');
    }

    public function test_it_fetches_latest_hub_auth_profile_and_refreshes_local_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Cache',
            'whatsapp' => '081234567890',
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
            'status_pernikahan' => 'Sudah menikah',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/internal/users/19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36' => Http::response([
                'success' => true,
                'data' => [
                    'name' => 'Nama Baru dari Hub',
                    'phone' => '6281234567890',
                    'date_of_birth' => '2007-11-07',
                    'gender' => 'female',
                    'marital_status' => 'single',
                ],
            ], 200),
        ]);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Baru dari Hub')
            ->assertJsonPath('data.tanggal_lahir', '2007-11-07')
            ->assertJsonPath('data.jenis_kelamin', 'Perempuan')
            ->assertJsonPath('data.status_pernikahan', 'Belum menikah');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === 'https://hubauth.cgn.my.id/api/v1/internal/users/19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36'
            && $request->method() === 'GET'
            && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
            && !$request->hasHeader('Authorization')
        );
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru dari Hub',
            'whatsapp' => '6281234567890',
            'jenis_kelamin' => 'Perempuan',
            'status_pernikahan' => 'Belum menikah',
        ]);
        $this->assertSame('2007-11-07', $user->fresh()->tanggal_lahir?->format('Y-m-d'));
    }

    public function test_it_updates_hub_auth_before_persisting_profile_changes(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'whatsapp' => '081234567891',
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->hubAuthUrl => Http::response([
                'success' => true,
                'message' => 'Profil berhasil diperbarui',
            ], 200),
        ]);

        $this->putJson('/api/profile', [
            'name' => 'Nama Baru',
            'tanggal_lahir' => '2007-11-07',
            'jenis_kelamin' => 'Perempuan',
        ])
            ->assertOk()
            ->assertJsonPath('data.tanggal_lahir', '2007-11-07')
            ->assertJsonPath('data.jenis_kelamin', 'Perempuan');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->hubAuthUrl
            && $request->method() === 'POST'
            && $request->hasHeader('X-Internal-Secret', 'test-internal-secret')
            && !$request->hasHeader('Authorization')
            && $request['user_uuid'] === '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36'
            && $request['date_of_birth'] === '2007-11-07'
            && $request['gender'] === 'Perempuan'
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'jenis_kelamin' => 'Perempuan',
        ]);
        $this->assertSame('2007-11-07', $user->fresh()->tanggal_lahir?->format('Y-m-d'));
    }

    public function test_it_does_not_persist_profile_changes_when_hub_auth_fails(): void
    {
        $user = User::factory()->create([
            'whatsapp' => '081234567892',
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            $this->hubAuthUrl => Http::response([
                'success' => false,
                'message' => 'Hub Auth tidak tersedia',
            ], 200),
        ]);

        $this->putJson('/api/profile', [
            'tanggal_lahir' => '2007-11-07',
            'jenis_kelamin' => 'Perempuan',
        ])
            ->assertStatus(502)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Hub Auth tidak tersedia');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'jenis_kelamin' => 'Laki-laki',
        ]);
        $this->assertSame('2000-01-19', $user->fresh()->tanggal_lahir?->format('Y-m-d'));
    }

    public function test_profile_show_returns_local_data_when_hub_auth_fails(): void
    {
        $user = User::factory()->create([
            'name' => 'Local Name',
            'whatsapp' => '081234567893',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            'https://hubauth.cgn.my.id/api/v1/internal/users/*' => Http::response([
                'success' => false,
                'message' => 'Hub Auth tidak tersedia',
            ], 503),
        ]);

        $this->getJson('/api/profile?refresh=1')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Local Name');
    }

    public function test_profile_show_returns_local_data_when_cache_throws(): void
    {
        $user = User::factory()->create([
            'name' => 'Local Name',
            'whatsapp' => '081234567894',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->save();
        Sanctum::actingAs($user);
        Cache::shouldReceive('add')->once()->andThrow(new \RuntimeException('cache unavailable'));
        Http::fake();

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Local Name');

        Http::assertNothingSent();
    }

    public function test_profile_sync_is_throttled_but_refresh_one_bypasses_the_throttle(): void
    {
        $user = User::factory()->create([
            'name' => 'Local Name',
            'whatsapp' => '081234567895',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->save();
        Sanctum::actingAs($user);
        Cache::flush();

        $endpoint = 'https://hubauth.cgn.my.id/api/v1/internal/users/19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        Http::fake([
            $endpoint => Http::sequence()
                ->push(['success' => true, 'data' => ['name' => 'First Hub Name']], 200)
                ->push(['success' => true, 'data' => ['name' => 'Refreshed Hub Name']], 200),
        ]);

        $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.name', 'First Hub Name');
        $this->getJson('/api/profile')->assertOk()->assertJsonPath('data.name', 'First Hub Name');
        $this->getJson('/api/profile?refresh=1')->assertOk()->assertJsonPath('data.name', 'Refreshed Hub Name');

        $requests = Http::recorded(fn (ClientRequest $request): bool => $request->url() === $endpoint);
        $this->assertCount(2, $requests);
    }
}
