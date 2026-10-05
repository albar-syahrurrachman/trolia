<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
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

    public function verifyOtpEmail(string $email, string $otp): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/verify-otp/email'), [
                'email' => $email,
                'otp' => $otp,
            ]);

            if ($response->status() === 200 && $response->json('success') === true) {
                return [
                    'success' => true,
                    'message' => (string) $response->json('message', 'Kode OTP valid.'),
                ];
            }

            return [
                'success' => false,
                'status_code' => $response->status() === 422 || $response->successful() ? 422 : 503,
                'message' => (string) $response->json('message', 'Kode OTP salah atau telah kadaluarsa.'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('verifyOtpEmail', $e, [
                'email' => $email,
            ]);

            return [
                'success' => false,
                'status_code' => 503,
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

    public function requestEmailChange(string $identifier, string $password, string $newEmail): array
    {
        try {
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/request-email-change'), [
                    'identifier' => $identifier,
                    'password' => $password,
                    'new_email' => $newEmail,
                ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                ];
            }

            return [
                'success' => false,
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('requestEmailChange', $e, [
                'identifier' => $identifier,
                'new_email' => $newEmail,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function requestPhoneChange(
        string $email,
        string $currentPassword,
        string $newPhone
    ): array {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/request-phone-change'), [
                'email' => $email,
                'current_password' => $currentPassword,
                'new_phone' => $newPhone,
            ]);

            return [
                'status_code' => $response->status(),
                'body' => $response->json(),
            ];
        } catch (Throwable $e) {
            $this->logFailure('requestPhoneChange', $e, ['email' => $email]);

            return [
                'status_code' => 503,
                'body' => [
                    'success' => false,
                    'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
                ],
            ];
        }
    }

    public function confirmPhoneChange(string $email, string $newPhone, string $otp): array
    {
        try {
            $response = Http::timeout(10)->post($this->endpoint('/api/v1/confirm-phone-change'), [
                'email' => $email,
                'new_phone' => $newPhone,
                'otp' => $otp,
            ]);

            return [
                'status_code' => $response->status(),
                'body' => $response->json(),
            ];
        } catch (Throwable $e) {
            $this->logFailure('confirmPhoneChange', $e, ['email' => $email]);

            return [
                'status_code' => 503,
                'body' => [
                    'success' => false,
                    'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
                ],
            ];
        }
    }

    public function confirmEmailChange(string $identifier, string $newEmail, string $otp): array
    {
        try {
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/confirm-email-change'), [
                    'identifier' => $identifier,
                    'new_email' => $newEmail,
                    'otp' => $otp,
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
            $this->logFailure('confirmEmailChange', $e, [
                'identifier' => $identifier,
                'new_email' => $newEmail,
            ]);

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

    public function updateProfile(string $uuid, array $fields): array
    {
        try {
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/update-profile'), array_merge($fields, [
                    'user_uuid' => $uuid,
                ]));

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'message' => (string) $response->json('message', 'Profil berhasil diperbarui'),
                ];
            }

            return [
                'success' => false,
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('updateProfile', $e, [
                'user_uuid' => $uuid,
                'fields' => $fields,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function updateAvatarFromPath(string $uuid, string $localFilePath, string $filename, bool $onlyIfEmpty = false): array
    {
        try {
            $disk = Storage::disk('public');
            if (!$disk->exists($localFilePath)) {
                return [
                    'success' => false,
                    'message' => 'File tidak ditemukan: ' . $localFilePath,
                ];
            }

            $fileContents = $disk->get($localFilePath);
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->attach('photo', $fileContents, $filename)
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/update-avatar'), [
                    'user_uuid' => $uuid,
                    'only_if_empty' => $onlyIfEmpty ? '1' : '0',
                ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'message' => (string) $response->json('message', 'Foto profil berhasil diperbarui'),
                ];
            }

            return [
                'success' => false,
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('updateAvatarFromPath', $e, [
                'user_uuid' => $uuid,
                'local_file_path' => $localFilePath,
                'filename' => $filename,
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function updateAvatarFromUploadedFile(string $uuid, UploadedFile $photo): array
    {
        try {
            $headers = [];
            $internalSecret = env('HUB_AUTH_INTERNAL_SECRET');
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->attach('photo', $photo->get(), $photo->getClientOriginalName())
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/update-avatar'), [
                    'user_uuid' => $uuid,
                    'only_if_empty' => '0',
                ]);

            $responseData = $response->json();
            Log::info('HubAuth Upload Response:', is_array($responseData) ? $responseData : ['response' => $responseData]);

            if ($response->status() === 200) {
                $avatarUrl = null;
                foreach ([
                    data_get($responseData, 'data.avatar'),
                    data_get($responseData, 'data.photo_url'),
                    data_get($responseData, 'data.avatar_url'),
                    data_get($responseData, 'data.url'),
                    data_get($responseData, 'photo_url'),
                    data_get($responseData, 'avatar_url'),
                    data_get($responseData, 'url'),
                ] as $candidate) {
                    if (is_string($candidate)) {
                        $avatarUrl = $this->normalizeAvatarUrl($candidate);
                        if ($avatarUrl !== null) {
                            break;
                        }
                    }
                }

                if ($avatarUrl !== null) {
                    return [
                        'success' => true,
                        'avatar_url' => $avatarUrl,
                        'message' => (string) $response->json('message', 'Foto profil berhasil diperbarui'),
                    ];
                }

                Log::warning('HubAuthService@updateAvatarFromUploadedFile returned no avatar URL', [
                    'user_uuid' => $uuid,
                    'status' => $response->status(),
                ]);

                return [
                    'success' => false,
                    'message' => 'Hub-auth-api tidak mengembalikan URL foto profil.',
                ];
            }

            $message = $response->json('message');
            if (!is_string($message) || $message === '') {
                $message = 'Hub-auth-api gagal memperbarui foto profil (HTTP ' . $response->status() . ').';
            }

            Log::warning('HubAuthService@updateAvatarFromUploadedFile failed', [
                'user_uuid' => $uuid,
                'status' => $response->status(),
                'message' => $message,
            ]);

            return [
                'success' => false,
                'message' => $message,
            ];
        } catch (Throwable $e) {
            $this->logFailure('updateAvatarFromUploadedFile', $e, [
                'user_uuid' => $uuid,
                'filename' => $photo->getClientOriginalName(),
            ]);

            return [
                'success' => false,
                'message' => 'Gagal menghubungi hub-auth-api untuk memperbarui foto profil.',
            ];
        }
    }

    private function normalizeAvatarUrl(string $avatarUrl): ?string
    {
        $avatarUrl = trim($avatarUrl);
        if ($avatarUrl === '') {
            return null;
        }

        if (str_starts_with($avatarUrl, '//')) {
            return 'https:' . $avatarUrl;
        }

        if (preg_match('~^https?://~i', $avatarUrl)) {
            return preg_replace('~^https?://~i', 'https://', $avatarUrl);
        }

        if (preg_match('~^(?:[a-z0-9-]+\.)+[a-z]{2,}(?::\d+)?(?:/|$)~i', $avatarUrl)) {
            return 'https://' . $avatarUrl;
        }

        $hubHost = parse_url(
            config('services.hub_auth.base_url', 'https://hubauth.cgn.my.id'),
            PHP_URL_HOST
        );

        return $hubHost
            ? 'https://' . $hubHost . '/' . ltrim($avatarUrl, '/')
            : null;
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
