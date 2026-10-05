<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VerifyOtpEmailTest extends TestCase
{
    private string $hubAuthUrl = 'https://cgn.my.id/hubauth/api/v1/verify-otp/email';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', 'https://cgn.my.id/hubauth');
    }

    public function test_it_proxies_valid_otp_and_returns_success(): void
    {
        Http::fake([
            $this->hubAuthUrl => Http::response([
                'success' => true,
                'message' => 'Kode OTP valid.',
            ], 200),
        ]);

        $this->postJson('/api/v1/verify-otp/email', [
            'email' => 'user@example.com',
            'otp' => '123456',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'success');

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->hubAuthUrl
            && $request['email'] === 'user@example.com'
            && $request['otp'] === '123456'
        );
    }

    public function test_it_returns_upstream_invalid_otp_as_unprocessable_entity(): void
    {
        Http::fake([
            $this->hubAuthUrl => Http::response([
                'success' => false,
                'message' => 'Kode OTP salah atau telah kadaluarsa.',
            ], 422),
        ]);

        $this->postJson('/api/v1/verify-otp/email', [
            'email' => 'user@example.com',
            'otp' => '123456',
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Kode OTP salah atau telah kadaluarsa.');
    }

    public function test_it_rejects_invalid_input_without_calling_hub_auth(): void
    {
        Http::fake();

        $this->postJson('/api/v1/verify-otp/email', [
            'email' => 'not-an-email',
            'otp' => '123',
        ])->assertStatus(422);

        Http::assertNothingSent();
    }
}
