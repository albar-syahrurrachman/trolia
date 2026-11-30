<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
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
                    'hub_auth_token' => $this->extractAccessToken($response),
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
                    'hub_auth_token' => $this->extractAccessToken($response),
                ];
            }

            if ($response->status() === 404) {
                return [
                    'success' => false,
                    'reason' => 'user_not_found',
                    'message' => $response->json('message') ?? 'Email atau nomor WhatsApp belum terdaftar',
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

    public function revokeToken(string $token): void
    {
        if (trim($token) === '') {
            return;
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(3)
                ->post($this->endpoint('/api/v1/logout'));

            if (!$response->successful()) {
                Log::warning('HubAuthService@revokeToken failed', [
                    'status' => $response->status(),
                ]);
            }
        } catch (Throwable $e) {
            Log::warning('HubAuthService@revokeToken error: ' . $e->getMessage());
        }
    }

    public function logoutAllByUuid(string $uuid): array
    {
        $headers = $this->internalHeaders(true);
        if ($headers === null) {
            return $this->missingInternalSecret('logoutAllByUuid');
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($this->endpoint('/api/v1/internal/logout-all'), [
                    'uuid' => $uuid,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Gagal logout all di Hub Auth.',
            ];
        } catch (Throwable $e) {
            $this->logFailure('logoutAllByUuid', $e, ['user_uuid' => $uuid]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function createSsoTicketByUuid(string $uuid): array
    {
        $headers = $this->internalHeaders(true);
        if ($headers === null) {
            return $this->missingInternalSecret('createSsoTicketByUuid');
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($this->endpoint('/api/v1/internal/sso/create-ticket'), [
                    'uuid' => $uuid,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'ticket' => $response->json('ticket'),
                'expires_in' => $response->json('expires_in', 120),
                'message' => $response->json('message') ?? 'Gagal membuat tiket SSO.',
            ];
        } catch (Throwable $e) {
            $this->logFailure('createSsoTicketByUuid', $e, ['user_uuid' => $uuid]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function validateSsoTicket(string $ticket): array
    {
        $headers = $this->internalHeaders(true);
        if ($headers === null) {
            return $this->missingInternalSecret('validateSsoTicket');
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($this->endpoint('/api/v1/internal/sso/validate-ticket'), [
                    'ticket' => $ticket,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'data' => $response->json(),
                'message' => $response->json('message') ?? 'Tiket SSO tidak valid atau sudah kedaluwarsa.',
            ];
        } catch (Throwable $e) {
            $this->logFailure('validateSsoTicket', $e);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function registerExisting(array $data): array
    {
        try {
            $headers = [];
            $internalSecret = $this->internalSecret();

            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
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
            $internalSecret = $this->internalSecret();
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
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

    public function requestEmailChange(
        string $identifier,
        string $password,
        string $newEmail,
        ?string $userUuid = null
    ): array
    {
        try {
            $headers = $this->internalHeaders($userUuid !== null);
            if ($headers === null) {
                return $this->missingInternalSecret('requestEmailChange');
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/request-email-change'), [
                    'identifier' => $identifier,
                    'password' => $password,
                    'new_email' => $newEmail,
                    ...($userUuid !== null ? ['user_uuid' => $userUuid] : []),
                ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('requestEmailChange', $e, [
                'identifier' => $identifier,
                'new_email' => $newEmail,
            ]);

            return [
                'success' => false,
                'status' => 503,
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

    public function requestPhoneChangeByUuid(string $uuid, string $password, string $newPhone): array
    {
        return $this->internalUserRequest('requestPhoneChangeByUuid', '/api/v1/internal/request-phone-change', [
            'user_uuid' => $uuid,
            'password' => $password,
            'new_phone' => $newPhone,
        ]);
    }

    public function confirmPhoneChangeByUuid(string $uuid, string $newPhone, string $otp): array
    {
        return $this->internalUserRequest('confirmPhoneChangeByUuid', '/api/v1/internal/confirm-phone-change', [
            'user_uuid' => $uuid,
            'new_phone' => $newPhone,
            'otp' => $otp,
        ]);
    }

    public function deleteAccountByUuid(string $uuid, string $password): array
    {
        $headers = $this->internalHeaders(true);
        if ($headers === null) {
            return $this->missingInternalSecret('deleteAccountByUuid');
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders($headers)
                ->post($this->endpoint('/api/v1/internal/delete-account'), [
                    'uuid' => $uuid,
                    'password' => $password,
                ]);

            return [
                'success' => $response->successful() && ($response->json('success') === true),
                'status' => $response->status(),
                'message' => $response->json('message') ?? 'Gagal menghapus akun di Hub Auth.',
            ];
        } catch (Throwable $e) {
            $this->logFailure('deleteAccountByUuid', $e, ['user_uuid' => $uuid]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat tidak dapat dihubungi.',
            ];
        }
    }

    public function confirmEmailChange(
        string $identifier,
        string $newEmail,
        string $otp,
        ?string $userUuid = null
    ): array
    {
        try {
            $headers = $this->internalHeaders($userUuid !== null);
            if ($headers === null) {
                return $this->missingInternalSecret('confirmEmailChange');
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/confirm-email-change'), [
                    'identifier' => $identifier,
                    'new_email' => $newEmail,
                    'otp' => $otp,
                    ...($userUuid !== null ? ['user_uuid' => $userUuid] : []),
                ]);

            if ($response->status() === 200) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'uuid' => $response->json('data.user_uuid'),
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => (string) $response->json('message', 'Layanan autentikasi terpusat sedang tidak tersedia'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('confirmEmailChange', $e, [
                'identifier' => $identifier,
                'new_email' => $newEmail,
            ]);

            return [
                'success' => false,
                'status' => 503,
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

    public function changePasswordByUuid(
        string $uuid,
        string $localEmail,
        string $oldPassword,
        string $newPassword,
        string $newPasswordConfirmation
    ): array {
        if ($this->internalHeaders(true) === null) {
            return $this->missingInternalSecret('changePasswordByUuid');
        }

        $profileResult = $this->getProfileByUuid($uuid);
        if (($profileResult['success'] ?? false) === true) {
            $email = $profileResult['data']['email'] ?? null;
            if (!is_string($email) || trim($email) === '') {
                return $this->passwordChangeFailure(502);
            }
        } elseif (($profileResult['status'] ?? 0) >= 500) {
            $email = $localEmail;
        } else {
            return $this->passwordChangeFailure((int) ($profileResult['status'] ?? 502), $profileResult['message'] ?? null);
        }

        $loginResult = $this->login($email, $oldPassword);
        if (($loginResult['success'] ?? false) !== true) {
            if (($loginResult['reason'] ?? null) === 'invalid_credentials') {
                return $this->passwordChangeFailure(422, 'Password salah');
            }

            return $this->passwordChangeFailure(502);
        }

        $token = $loginResult['hub_auth_token'] ?? null;
        if (!is_string($token) || $token === '') {
            return $this->passwordChangeFailure(502);
        }

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->timeout(5)
                ->post($this->endpoint('/api/v1/change-password'), [
                    'identifier' => $email,
                    'old_password' => $oldPassword,
                    'new_password' => $newPassword,
                    'new_password_confirmation' => $newPasswordConfirmation,
                ]);

            if ($response->successful() && $response->json('success') !== false) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'message' => (string) $response->json('message', 'Kata sandi berhasil diubah'),
                ];
            }

            return $this->passwordChangeFailure(
                $response->status(),
                (string) $response->json('message', ''),
            );
        } catch (Throwable $e) {
            $this->logFailure('changePasswordByUuid', $e, ['user_uuid' => $uuid]);

            return $this->passwordChangeFailure(502);
        } finally {
            $this->revokeToken($token);
        }
    }

    public function updateProfile(string $uuid, array $fields, ?string $hubAuthToken = null): array
    {
        try {
            $headers = $this->internalHeaders(false) ?? [];

            $hubFields = [];
            foreach ([
                'name' => ['name'],
                'date_of_birth' => ['date_of_birth', 'tanggal_lahir'],
                'gender' => ['gender', 'jenis_kelamin'],
                'marital_status' => ['marital_status', 'status_pernikahan'],
            ] as $hubField => $aliases) {
                foreach ($aliases as $alias) {
                    if (array_key_exists($alias, $fields)) {
                        $hubFields[$hubField] = $fields[$alias];
                        break;
                    }
                }
            }
            if (array_key_exists('only_if_empty', $fields)) {
                $hubFields['only_if_empty'] = $fields['only_if_empty'];
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(10)
                ->post($this->endpoint('/api/v1/internal/update-profile'), array_merge($hubFields, [
                    'user_uuid' => $uuid,
                ]));

            if ($response->successful() && $response->json('success') !== false) {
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
                'fields' => array_keys($fields),
            ]);

            return [
                'success' => false,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function getProfileByUuid(string $uuid): array
    {
        try {
            $headers = $this->internalHeaders(true);
            if ($headers === null) {
                return $this->missingInternalSecret('getProfileByUuid');
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(5)
                ->get($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid)));
            $responseData = $response->json();

            if ($response->successful()
                && is_array($responseData)
                && ($responseData['success'] ?? false) === true
                && is_array($responseData['data'] ?? null)
            ) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'data' => $responseData['data'],
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => (string) data_get(
                    $responseData,
                    'message',
                    'Gagal mengambil profil terbaru dari Hub Auth',
                ),
            ];
        } catch (Throwable $e) {
            $this->logFailure('getProfileByUuid', $e, ['user_uuid' => $uuid]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function getUserAddresses(string $uuid): array
    {
        try {
            $headers = $this->internalHeaders(true);
            if ($headers === null) {
                return $this->missingInternalSecret('getUserAddresses');
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(5)
                ->get($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid) . '/addresses'));
            $responseData = $response->json();

            if ($response->successful()
                && is_array($responseData)
                && ($responseData['success'] ?? false) === true
                && is_array($responseData['data'] ?? null)
            ) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'data' => $responseData['data'],
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => (string) data_get($responseData, 'message', 'Gagal memuat alamat dari Hub Auth'),
                'data' => [],
            ];
        } catch (Throwable $e) {
            $this->logFailure('getUserAddresses', $e, ['uuid' => $uuid]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
                'data' => [],
            ];
        }
    }

    public function syncUserAddress(string $uuid, array $addressData): array
    {
        try {
            $headers = $this->internalHeaders(true);
            if ($headers === null) {
                return $this->missingInternalSecret('syncUserAddress');
            }

            $payload = array_merge($addressData, [
                'source_app' => 'trolia',
            ]);

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(5)
                ->post($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid) . '/addresses'), $payload);
            $responseData = $response->json();

            if ($response->successful()
                && is_array($responseData)
                && ($responseData['success'] ?? false) === true
            ) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                    'data' => is_array($responseData['data'] ?? null) ? $responseData['data'] : [],
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => (string) data_get($responseData, 'message', 'Gagal menyinkronkan alamat ke Hub Auth'),
                'data' => [],
            ];
        } catch (Throwable $e) {
            $this->logFailure('syncUserAddress', $e, ['uuid' => $uuid]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
                'data' => [],
            ];
        }
    }

    public function deleteUserAddress(string $uuid, int $hubAddressId): array
    {
        try {
            $headers = $this->internalHeaders(true);
            if ($headers === null) {
                return $this->missingInternalSecret('deleteUserAddress');
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(5)
                ->delete($this->endpoint('/api/v1/internal/users/' . rawurlencode($uuid) . '/addresses/' . $hubAddressId));
            $responseData = $response->json();

            if ($response->successful()) {
                return [
                    'success' => true,
                    'status' => $response->status(),
                ];
            }

            return [
                'success' => false,
                'status' => $response->status(),
                'message' => (string) data_get($responseData, 'message', 'Gagal menghapus alamat dari Hub Auth'),
            ];
        } catch (Throwable $e) {
            $this->logFailure('deleteUserAddress', $e, ['uuid' => $uuid, 'hub_address_id' => $hubAddressId]);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
            ];
        }
    }

    public function syncLocalUser(User $user, ?array $payload = null): bool
    {
        if ($payload === null) {
            $result = $this->getProfileByUuid((string) $user->uuid);
            if (($result['success'] ?? false) !== true) {
                return false;
            }
            $payload = $result['data'];
        } elseif (is_array($payload['data'] ?? null)) {
            $payload = $payload['data'];
        }

        $updates = [];
        $mapString = function (string $localField, array $aliases, int $maxLength) use ($payload, &$updates): void {
            foreach ($aliases as $alias) {
                if (!array_key_exists($alias, $payload)) {
                    continue;
                }

                $value = $payload[$alias];
                if (!is_string($value) || trim($value) === '' || mb_strlen($value) > $maxLength) {
                    return;
                }

                $updates[$localField] = $value;
                return;
            }
        };

        $mapString('name', ['name'], 255);

        foreach ([
            'email' => ['email'],
            'whatsapp' => ['phone', 'whatsapp'],
        ] as $localField => $aliases) {
            foreach ($aliases as $alias) {
                if (!array_key_exists($alias, $payload)) {
                    continue;
                }

                $value = $payload[$alias];
                if (!is_string($value) || trim($value) === '') {
                    break;
                }

                if ($localField === 'email'
                    && (!filter_var($value, FILTER_VALIDATE_EMAIL) || mb_strlen($value) > 255)
                ) {
                    break;
                }
                if ($localField === 'whatsapp' && mb_strlen($value) > 15) {
                    break;
                }

                $duplicateExists = User::where($localField, $value)
                    ->where($user->getKeyName(), '!=', $user->getKey())
                    ->exists();
                if ($duplicateExists) {
                    Log::warning('HubAuthService@syncLocalUser skipped conflicting ' . $localField, [
                        'user_id' => $user->id,
                        $localField => $value,
                    ]);
                    break;
                }

                $updates[$localField] = $value;
                break;
            }
        }

        foreach ([
            'tanggal_lahir' => ['date_of_birth', 'tanggal_lahir'],
        ] as $localField => $aliases) {
            foreach ($aliases as $alias) {
                if (!array_key_exists($alias, $payload)) {
                    continue;
                }

                $value = $payload[$alias];
                if (!is_string($value) || trim($value) === '') {
                    break;
                }

                if (Validator::make(['date' => $value], ['date' => ['required', 'date']])->passes()) {
                    $updates[$localField] = date('Y-m-d', strtotime($value));
                }
                break;
            }
        }

        foreach ([
            'jenis_kelamin' => ['gender', 'jenis_kelamin'],
            'status_pernikahan' => ['marital_status', 'status_pernikahan'],
        ] as $localField => $aliases) {
            foreach ($aliases as $alias) {
                if (!array_key_exists($alias, $payload)) {
                    continue;
                }

                $value = $this->normalizeProfileEnum($localField, $payload[$alias]);
                if ($value !== null) {
                    $updates[$localField] = $value;
                }
                break;
            }
        }

        $mapString('foto_profil', ['avatar'], 255);

        $emailChanged = array_key_exists('email', $updates)
            && $updates['email'] !== $user->email;
        foreach ($updates as $field => $value) {
            if ($user->getAttribute($field) !== $value) {
                $user->setAttribute($field, $value);
            } else {
                unset($updates[$field]);
            }
        }

        if ($emailChanged && array_key_exists('email', $updates)) {
            $user->email_verified_at = null;
            $updates['email_verified_at'] = null;
        }

        if ($updates === []) {
            return false;
        }

        $user->save();

        return true;
    }

    public function getProfile(string $hubAuthToken): array
    {
        try {
            $response = Http::withToken($hubAuthToken)
                ->acceptJson()
                ->timeout(10)
                ->get($this->endpoint('/api/profile'));

            $responseData = $response->json();
            if (!$response->successful()
                || !is_array($responseData)
                || ($responseData['success'] ?? true) === false
            ) {
                return [
                    'success' => false,
                    'message' => (string) data_get(
                        $responseData,
                        'message',
                        'Gagal mengambil profil terbaru dari Hub Auth',
                    ),
                ];
            }

            $profile = $responseData['data']['profile']
                ?? $responseData['data']['user']
                ?? $responseData['profile']
                ?? $responseData['user']
                ?? $responseData['data']
                ?? $responseData;

            if (!is_array($profile)) {
                return [
                    'success' => false,
                    'message' => 'Hub Auth mengembalikan format profil yang tidak valid',
                ];
            }

            $fields = [];
            foreach ([
                'name' => ['name'],
                'whatsapp' => ['phone', 'whatsapp'],
                'tanggal_lahir' => ['date_of_birth', 'tanggal_lahir'],
                'jenis_kelamin' => ['gender', 'jenis_kelamin'],
                'status_pernikahan' => ['marital_status', 'status_pernikahan'],
                'foto_profil' => ['avatar', 'photo_url', 'foto_profil'],
            ] as $localField => $hubAliases) {
                foreach ($hubAliases as $hubField) {
                    if (array_key_exists($hubField, $profile)) {
                        $fields[$localField] = $profile[$hubField];
                        break;
                    }
                }
            }

            if ($fields === []) {
                return [
                    'success' => false,
                    'message' => 'Hub Auth tidak mengembalikan field profil yang dikenali',
                ];
            }

            if (array_key_exists('jenis_kelamin', $fields)) {
                $fields['jenis_kelamin'] = match (strtolower((string) $fields['jenis_kelamin'])) {
                    'male', 'laki-laki' => 'Laki-laki',
                    'female', 'perempuan' => 'Perempuan',
                    default => $fields['jenis_kelamin'],
                };
            }
            if (array_key_exists('status_pernikahan', $fields)) {
                $fields['status_pernikahan'] = match (strtolower((string) $fields['status_pernikahan'])) {
                    'single', 'unmarried', 'belum menikah' => 'Belum menikah',
                    'married', 'sudah menikah' => 'Sudah menikah',
                    'divorced', 'cerai' => 'Cerai',
                    default => $fields['status_pernikahan'],
                };
            }

            return [
                'success' => true,
                'data' => $fields,
            ];
        } catch (Throwable $e) {
            $this->logFailure('getProfile', $e);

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
            $internalSecret = $this->internalSecret();
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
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
            $internalSecret = $this->internalSecret();
            if (!empty($internalSecret)) {
                $headers['X-Internal-Secret'] = $internalSecret;
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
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

    private function internalSecret(): ?string
    {
        $secret = config('services.hub_auth.internal_secret');
        if (!is_string($secret) || trim($secret) === '') {
            $secret = env('HUB_AUTH_INTERNAL_SECRET');
        }

        return is_string($secret) && trim($secret) !== '' ? $secret : null;
    }

    private function internalHeaders(bool $required): ?array
    {
        $secret = $this->internalSecret();
        if ($secret === null) {
            return $required ? null : [];
        }

        return ['X-Internal-Secret' => $secret];
    }

    private function missingInternalSecret(string $operation): array
    {
        Log::warning('HubAuthService@' . $operation . ' skipped: HUB_AUTH_INTERNAL_SECRET is not configured');

        return [
            'success' => false,
            'status' => 503,
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
        ];
    }

    private function internalUserRequest(string $operation, string $path, array $payload): array
    {
        try {
            $headers = $this->internalHeaders(true);
            if ($headers === null) {
                $failure = $this->missingInternalSecret($operation);
                $failure['body'] = [
                    'success' => false,
                    'message' => $failure['message'],
                ];
                return $failure;
            }

            $response = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout(5)
                ->post($this->endpoint($path), $payload);
            $body = $response->json();
            $body = is_array($body) ? $body : [];

            return [
                'success' => $response->successful() && ($body['success'] ?? false) === true,
                'status' => $response->status(),
                'message' => (string) ($body['message'] ?? ''),
                'data' => is_array($body['data'] ?? null) ? $body['data'] : [],
                'body' => $body,
            ];
        } catch (Throwable $e) {
            $this->logFailure($operation, $e, $payload);

            return [
                'success' => false,
                'status' => 503,
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
                'data' => [],
                'body' => [
                    'success' => false,
                    'message' => 'Layanan autentikasi terpusat sedang tidak tersedia',
                ],
            ];
        }
    }

    private function normalizeProfileEnum(string $field, mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        if ($field === 'jenis_kelamin') {
            return match (strtolower(trim($value))) {
                'male' => 'Laki-laki',
                'female' => 'Perempuan',
                'laki-laki' => 'Laki-laki',
                'perempuan' => 'Perempuan',
                default => null,
            };
        }

        return match (strtolower(trim($value))) {
            'single', 'unmarried', 'belum menikah' => 'Belum menikah',
            'married', 'sudah menikah' => 'Sudah menikah',
            'divorced', 'cerai' => 'Cerai',
            default => null,
        };
    }

    private function passwordChangeFailure(int $status, ?string $message = null): array
    {
        $mappedStatus = match ($status) {
            400, 404, 422, 429 => $status,
            401 => 422,
            default => 502,
        };

        return [
            'success' => false,
            'status' => $mappedStatus,
            'message' => match ($mappedStatus) {
                422 => $message !== null && $message !== '' ? $message : 'Password salah',
                400, 404, 429 => $message !== null && $message !== ''
                    ? $message
                    : 'Permintaan tidak dapat diproses saat ini. Coba lagi nanti.',
                default => 'Layanan autentikasi terpusat sedang tidak tersedia',
            },
        ];
    }

    private function extractAccessToken(\Illuminate\Http\Client\Response $response): ?string
    {
        foreach ([
            'data.access_token',
            'data.token',
            'access_token',
            'token',
        ] as $key) {
            $token = $response->json($key);
            if (is_string($token) && trim($token) !== '') {
                return preg_replace('/^Bearer\s+/i', '', trim($token));
            }
        }

        return null;
    }

    private function logFailure(string $method, Throwable $exception, array $context = []): void
    {
        Log::error('HubAuthService@' . $method . ' error: ' . $exception->getMessage(), [
            'context' => $context,
            'trace' => $exception->getTraceAsString(),
        ]);
    }
}
