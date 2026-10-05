<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PhoneChangeProxyTest extends TestCase
{
    private string $hubAuthBaseUrl = 'https://cgn.my.id/hubauth/api/v1';

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.hub_auth.base_url', 'https://cgn.my.id/hubauth');
    }

    public function test_it_proxies_phone_change_request_and_preserves_success_response(): void
    {
        Http::fake([
            $this->hubAuthBaseUrl . '/request-phone-change' => Http::response([
                'success' => true,
                'message' => 'Kode OTP telah dikirim.',
            ], 200),
        ]);

        $this->postJson('/api/v1/request-phone-change', [
            'email' => 'user@example.com',
            'current_password' => 'secret-password',
            'new_phone' => '081234567890',
        ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Kode OTP telah dikirim.',
            ]);

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->hubAuthBaseUrl . '/request-phone-change'
            && $request['email'] === 'user@example.com'
            && $request['current_password'] === 'secret-password'
            && $request['new_phone'] === '081234567890'
        );
    }

    public function test_it_preserves_unauthorized_response_from_phone_change_request(): void
    {
        Http::fake([
            $this->hubAuthBaseUrl . '/request-phone-change' => Http::response([
                'success' => false,
                'message' => 'Password saat ini salah.',
            ], 401),
        ]);

        $this->postJson('/api/v1/request-phone-change', [
            'email' => 'user@example.com',
            'current_password' => 'wrong-password',
            'new_phone' => '081234567890',
        ])
            ->assertUnauthorized()
            ->assertExactJson([
                'success' => false,
                'message' => 'Password saat ini salah.',
            ]);
    }

    public function test_it_proxies_successful_phone_change_confirmation(): void
    {
        Http::fake([
            $this->hubAuthBaseUrl . '/confirm-phone-change' => Http::response([
                'success' => true,
                'message' => 'Nomor HP berhasil diperbarui.',
            ], 200),
        ]);

        $this->postJson('/api/v1/confirm-phone-change', [
            'email' => 'user@example.com',
            'new_phone' => '081234567890',
            'otp' => '123456',
        ])
            ->assertOk()
            ->assertExactJson([
                'success' => true,
                'message' => 'Nomor HP berhasil diperbarui.',
            ]);
    }

    public function test_it_proxies_phone_change_confirmation_and_preserves_validation_response(): void
    {
        Http::fake([
            $this->hubAuthBaseUrl . '/confirm-phone-change' => Http::response([
                'success' => false,
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.',
            ], 422),
        ]);

        $this->postJson('/api/v1/confirm-phone-change', [
            'email' => 'user@example.com',
            'new_phone' => '081234567890',
            'otp' => '123456',
        ])
            ->assertStatus(422)
            ->assertExactJson([
                'success' => false,
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.',
            ]);

        Http::assertSent(fn (ClientRequest $request): bool =>
            $request->url() === $this->hubAuthBaseUrl . '/confirm-phone-change'
            && $request['email'] === 'user@example.com'
            && $request['new_phone'] === '081234567890'
            && $request['otp'] === '123456'
        );
    }

    public function test_it_rejects_invalid_payloads_without_calling_hub_auth(): void
    {
        Http::fake();

        $this->postJson('/api/v1/request-phone-change', [
            'email' => 'invalid-email',
            'new_phone' => '081234567890',
        ])->assertStatus(422);

        $this->postJson('/api/v1/confirm-phone-change', [
            'email' => 'user@example.com',
            'new_phone' => '081234567890',
        ])->assertStatus(422);

        Http::assertNothingSent();
    }
}