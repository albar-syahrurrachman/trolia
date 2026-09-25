<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class HubAuthService
{
    public function register(array $data): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/register'), [
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'] ?? null,
                'password_confirmation' => $data['password_confirmation'] ?? null,
                'app_code' => 'trolia',
            ]);

            if ($response->status() === 201) {
                return [
                    'success' => true,
                    'uuid' => $response->json('data.user_uuid'),
                ];
            }

            $message = (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia');

            if ($response->status() === 422 && str_contains(strtolower($message), 'sudah terdaftar')) {
                return [
                    'success' => false,
                    'already_registered' => true,
                    'message' => $message,
                ];
            }

            return [
                'success' => false,
                'already_registered' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        } catch (Throwable $e) {
            $this->logFailure('register', $e, $data);

            return [
                'success' => false,
                'already_registered' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function login(string $emailOrPhone, string $password): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/login'), [
                'email_or_phone' => $emailOrPhone,
                'password' => $password,
                'app_code' => 'trolia',
            ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'data' => $response->json('data'),
                ];
            }

            if ($response->status() === 401) {
                return [
                    'success' => false,
                    'reason' => 'invalid_credentials',
                ];
            }

            return [
                'success' => false,
                'reason' => 'service_unavailable',
            ];
        } catch (Throwable $e) {
            $this->logFailure('login', $e, [
                'email_or_phone' => $emailOrPhone,
            ]);

            return [
                'success' => false,
                'reason' => 'service_unavailable',
            ];
        }
    }

    public function registerExisting(array $data): array
    {
        try {
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');

            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/register-existing'), [
                    'name' => $data['name'] ?? null,
                    'email' => $data['email'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'password_hash' => $data['password'] ?? null,
                    'app_code' => 'trolia',
                ]);

            if (in_array($response->status(), [200, 201])) {
                return [
                    'success' => true,
                    'uuid' => $response->json('data.user_uuid'),
                ];
            }

            return [
                'success' => false,
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('registerExisting', $e, $data);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function forgotPasswordEmail(string $email): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/forgot-password/email'), [
                'email' => $email,
            ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                ];
            }

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        } catch (Throwable $e) {
            $this->logFailure('forgotPasswordEmail', $e, [
                'email' => $email,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function updateEmail(string $identifier, string $password, string $newEmail): array
    {
        try {
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/update-email'), [
                    'identifier' => $identifier,
                    'password' => $password,
                    'new_email' => $newEmail,
                    'app_code' => 'trolia',
                ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'uuid' => $response->json('data.user_uuid'),
                ];
            }

            return [
                'success' => false,
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('updateEmail', $e, ['identifier' => $identifier, 'new_email' => $newEmail]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function resetPasswordEmail(array $data): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/reset-password/email'), [
                'email' => $data['email'] ?? null,
                'otp' => $data['otp'] ?? null,
                'password' => $data['password'] ?? null,
                'password_confirmation' => $data['password_confirmation'] ?? null,
            ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                ];
            }

            if ($response->status() === 422) {
                return [
                    'success' => false,
                    'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
                ];
            }

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        } catch (Throwable $e) {
            $this->logFailure('resetPasswordEmail', $e, $data);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    private function endpoint(string $path): string
    {
        $baseUrl = rtrim(config('services.hub_auth.base_url', 'https://hubauth.cgn.my.id'), '/');

        return $baseUrl . $path;
    }

    private function logFailure(string $method, Throwable $exception, array $context = []): void
    {
        Log::error('HubAuthService@' . $method . ' error: ' . $exception->getMessage(), [
            'context' => $context,
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
