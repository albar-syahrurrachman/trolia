<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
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
    }

    public function test_it_fetches_latest_hub_auth_profile_and_refreshes_local_profile(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Cache',
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
            'status_pernikahan' => 'Sudah menikah',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->hub_auth_token = 'active-hub-token';
        $user->save();
        Sanctum::actingAs($user);

        Http::fake([
            'https://hubauth.cgn.my.id/api/profile' => Http::response([
                'success' => true,
                'data' => [
                    'name' => 'Nama Baru dari Hub',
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
            $request->url() === 'https://hubauth.cgn.my.id/api/profile'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Bearer active-hub-token')
        );
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru dari Hub',
            'tanggal_lahir' => '2007-11-07',
            'jenis_kelamin' => 'Perempuan',
            'status_pernikahan' => 'Belum menikah',
        ]);
    }

    public function test_it_updates_hub_auth_before_persisting_profile_changes(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->hub_auth_token = 'active-hub-token';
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
            && $request->hasHeader('Authorization', 'Bearer active-hub-token')
            && $request['user_uuid'] === '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36'
            && $request['date_of_birth'] === '2007-11-07'
            && $request['gender'] === 'Perempuan'
        );

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'tanggal_lahir' => '2007-11-07',
            'jenis_kelamin' => 'Perempuan',
        ]);
    }

    public function test_it_does_not_persist_profile_changes_when_hub_auth_fails(): void
    {
        $user = User::factory()->create([
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
        ]);
        $user->uuid = '19f6f839-c9e8-4ef1-a239-9ab9ce3a1b36';
        $user->hub_auth_token = 'active-hub-token';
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
            'tanggal_lahir' => '2000-01-19',
            'jenis_kelamin' => 'Laki-laki',
        ]);
    }
}
