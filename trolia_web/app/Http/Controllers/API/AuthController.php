<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $email = $request->input('email');
        $whatsapp = $request->input('whatsapp');

        if ($email && User::where('email', $email)->exists()) {
            return response()->json([
                'message' => 'Email sudah terdaftar, silakan gunakan email lain',
            ], 409);
        }

        if ($whatsapp && User::where('whatsapp', $whatsapp)->exists()) {
            return response()->json([
                'message' => 'Nomor WhatsApp sudah terdaftar, silakan gunakan nomor lain',
            ], 409);
        }

        $validated = $request->validate([
            'nama'     => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'regex:/^08[0-9]{8,11}$/', 'unique:users,whatsapp'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role'     => ['required', 'string', 'in:pelanggan,mitra'],
        ]);

        $hubAuthService = app(HubAuthService::class);
        $hubResult = $hubAuthService->register([
            'name' => $validated['nama'],
            'email' => $validated['email'],
            'phone' => $validated['whatsapp'],
            'password' => $validated['password'],
            'password_confirmation' => $validated['password'],
        ]);

        if ($hubResult['success'] ?? false) {
            if (!empty($hubResult['hub_auth_token'])) {
                $hubAuthService->revokeToken($hubResult['hub_auth_token']);
            }

            $memberTier = match ($validated['role']) {
                'mitra' => 'silver',
                'pelanggan' => 'bronze',
                default => 'bronze',
            };

            $user = User::create([
                'name' => $validated['nama'],
                'whatsapp' => $validated['whatsapp'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'member_tier' => $memberTier,
            ]);
            $user->uuid = $hubResult['uuid'] ?? null;
            $user->save();

            $user->assignRole(
                \Spatie\Permission\Models\Role::where('name', $validated['role'])
                    ->where('guard_name', 'api')
                    ->firstOrFail()
            );

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message'      => 'Register successful',
                'access_token' => $token,
                'token_type'   => 'Bearer',
                'user'         => array_merge($user->toArray(), [
                    'member_tier' => $user->member_tier ?? 'bronze',
                ]),
                'roles'        => $user->getRoleNames(),
            ]);
        }

        if (($hubResult['already_registered'] ?? false) === true) {
            return response()->json([
                'message' => $hubResult['message'] ?? 'Email atau nomor WhatsApp sudah terdaftar di layanan autentikasi terpusat',
            ], 409);
        }

        return response()->json([
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti',
        ], 503);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'email'    => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        $hubAuthService = app(HubAuthService::class);
        $hubResult = $hubAuthService->login($validated['email'], $validated['password']);

        if (!empty($hubResult['hub_auth_token'])) {
            $hubAuthService->revokeToken($hubResult['hub_auth_token']);
        }

        if (($hubResult['success'] ?? false) === true) {
            $hubUser = is_array($hubResult['data'] ?? null) ? $hubResult['data'] : [];
            $hubUuid = $hubUser['user_uuid'] ?? null;

            if (!$user && $hubUuid) {
                $user = User::where('uuid', $hubUuid)->first();
            }

            if (!$user && !empty($hubUser['phone'])) {
                $user = User::where('whatsapp', $hubUser['phone'])->first();
            }

            if (!$user) {
                $user = User::create([
                    'uuid' => $hubUuid,
                    'name' => $hubUser['name'] ?? 'Pengguna Trolia',
                    'email' => $hubUser['email'] ?? $validated['email'],
                    'whatsapp' => $hubUser['phone'] ?? null,
                    'password' => Hash::make($validated['password']),
                    'status' => 'aktif',
                    'member_tier' => 'bronze',
                ]);

                if (method_exists($user, 'assignRole')) {
                    $role = \Spatie\Permission\Models\Role::where('name', 'pelanggan')
                        ->where('guard_name', 'api')
                        ->first();
                    if ($role) {
                        $user->assignRole($role);
                    }
                }
            } else {
                $user->uuid = $hubUuid;
                if (!empty($hubUser['name'])) {
                    $user->name = $hubUser['name'];
                }
                if (!empty($hubUser['phone'])) {
                    $user->whatsapp = $hubUser['phone'];
                }
                if (!empty($hubUser['avatar'])) {
                    $user->foto_profil = $hubUser['avatar'];
                }
                $user->password = Hash::make($validated['password']);
                $user->save();
            }
        } elseif (($hubResult['reason'] ?? null) === 'invalid_credentials') {
            if ($user && !empty($user->uuid)) {
                $profileResult = $hubAuthService->getProfileByUuid((string) $user->uuid);
                if (($profileResult['status'] ?? null) === 404) {
                    $user->tokens()->delete();
                    $user->delete();

                    return response()->json([
                        'message' => 'Akun tidak ditemukan atau telah dihapus.',
                    ], 404);
                }

                return response()->json([
                    'message' => $hubResult['message'] ?? 'Kata sandi yang Anda masukkan salah.',
                ], 401);
            }

            if ($user && empty($user->uuid) && Hash::check($validated['password'], $user->password)) {
                if ($errorResponse = $this->migrateLocalUserToHub($user, $hubAuthService)) {
                    return $errorResponse;
                }
            } else {
                return response()->json([
                    'message' => $hubResult['message'] ?? 'Kata sandi yang Anda masukkan salah.',
                ], 401);
            }
        } elseif (($hubResult['reason'] ?? null) === 'user_not_found') {
            if ($user && empty($user->uuid)) {
                if (!Hash::check($validated['password'], $user->password)) {
                    return response()->json([
                        'message' => 'Kata sandi yang Anda masukkan salah.',
                    ], 401);
                }

                if ($errorResponse = $this->migrateLocalUserToHub($user, $hubAuthService)) {
                    return $errorResponse;
                }
            } else {
                return response()->json([
                    'message' => $hubResult['message'] ?? 'Email atau nomor WhatsApp belum terdaftar. Silakan daftar terlebih dahulu.',
                ], 404);
            }
        } elseif (($hubResult['reason'] ?? null) === 'service_unavailable') {
            if (!$user || !Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'message' => 'Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti',
                ], 503);
            }
        } else {
            return response()->json([
                'message' => 'Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti',
            ], 503);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'      => 'Login successful',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => array_merge($user->toArray(), [
                'member_tier' => $user->member_tier ?? 'bronze',
            ]),
            'roles'        => $user->getRoleNames(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout successful',
        ]);
    }

    public function purgeUserInternal(Request $request)
    {
        $configuredSecret = config('services.hub_auth.internal_secret')
            ?: env('HUB_AUTH_INTERNAL_SECRET');
        $providedSecret = $request->header('X-Internal-Secret');

        if (!is_string($configuredSecret)
            || $configuredSecret === ''
            || !is_string($providedSecret)
            || $providedSecret === ''
            || !hash_equals($configuredSecret, $providedSecret)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized: Invalid internal secret',
            ], 403);
        }

        $validated = $request->validate([
            'uuid' => ['required', 'string'],
        ]);

        $user = User::where('uuid', $validated['uuid'])->first();
        if (!$user) {
            return response()->json([
                'success' => true,
                'message' => 'User tidak ditemukan di Trolia (sudah bersih).',
            ]);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'User lokal Trolia berhasil dibersihkan.',
        ]);
    }

    public function logoutAll(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();

        if (!empty($user->uuid)) {
            $hubAuthService->logoutAllByUuid((string) $user->uuid);
        }

        $user->tokens()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari semua perangkat',
        ]);
    }

    public function createSsoTicket(Request $request, HubAuthService $hubAuthService)
    {
        $user = $request->user();
        if (empty($user->uuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun belum terhubung dengan Hub Auth.',
            ], 400);
        }

        $result = $hubAuthService->createSsoTicketByUuid((string) $user->uuid);

        if (!($result['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Gagal membuat tiket SSO.',
            ], $result['status'] ?? 500);
        }

        return response()->json([
            'success' => true,
            'ticket' => $result['ticket'],
            'expires_in' => $result['expires_in'] ?? 120,
            'message' => 'Tiket SSO berhasil dibuat',
        ]);
    }

    public function loginViaSso(Request $request, HubAuthService $hubAuthService)
    {
        $request->validate([
            'ticket' => 'required|string',
        ]);

        $hubResult = $hubAuthService->validateSsoTicket($request->ticket);

        if (!($hubResult['success'] ?? false)) {
            return response()->json([
                'success' => false,
                'message' => $hubResult['message'] ?? 'Tiket SSO tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        $payload = $hubResult['data'] ?? [];
        $hubUser = $payload['user'] ?? [];
        $hubUuid = $hubUser['uuid'] ?? null;
        $temporaryHubToken = $payload['token'] ?? null;

        if (empty($hubUuid)) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengguna dari tiket SSO tidak valid.',
            ], 422);
        }

        $user = User::where('uuid', $hubUuid)->first();

        if (!$user && !empty($hubUser['email'])) {
            $user = User::where('email', $hubUser['email'])->first();
        }
        if (!$user && !empty($hubUser['phone'])) {
            $user = User::where('whatsapp', $hubUser['phone'])->first();
        }

        if (!$user) {
            $user = User::create([
                'uuid' => $hubUuid,
                'name' => $hubUser['name'] ?? 'Pengguna Trolia',
                'email' => $hubUser['email'] ?? ($hubUuid . '@hub.cgn.my.id'),
                'whatsapp' => $hubUser['phone'] ?? null,
                'password' => Hash::make(Str::random(32)),
                'status' => 'aktif',
            ]);

            if (method_exists($user, 'assignRole')) {
                $user->assignRole(
                    \Spatie\Permission\Models\Role::where('name', 'pelanggan')
                        ->where('guard_name', 'api')
                        ->firstOrFail()
                );
            }
        } else {
            $user->uuid = $hubUuid;
            if (!empty($hubUser['name'])) {
                $user->name = $hubUser['name'];
            }
            if (!empty($hubUser['email'])) {
                $user->email = $hubUser['email'];
            }
            if (!empty($hubUser['phone'])) {
                $user->whatsapp = $hubUser['phone'];
            }
            if (!empty($hubUser['avatar'])) {
                $user->foto_profil = $hubUser['avatar'];
            }
            $user->save();
        }

        if (!empty($temporaryHubToken) && is_string($temporaryHubToken)) {
            $hubAuthService->revokeToken($temporaryHubToken);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login SSO berhasil',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => array_merge($user->toArray(), [
                'member_tier' => $user->member_tier ?? 'bronze',
            ]),
            'roles' => method_exists($user, 'getRoleNames') ? $user->getRoleNames() : ['pelanggan'],
        ]);
    }

    public function verifyOtpEmail(Request $request, HubAuthService $hubAuthService)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $result = $hubAuthService->verifyOtpEmail(
            (string) $request->input('email'),
            (string) $request->input('otp')
        );

        if (($result['success'] ?? false) === true) {
            return response()->json([
                'success' => true,
                'status' => 'success',
                'message' => $result['message'] ?? 'Kode OTP valid.',
            ], 200);
        }

        return response()->json([
            'success' => false,
            'status' => 'error',
            'message' => $result['message'] ?? 'Kode OTP salah atau telah kadaluarsa.',
        ], $result['status_code'] ?? 503);
    }

    public function requestPhoneChange(Request $request, HubAuthService $hubAuthService)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'current_password' => ['required', 'string'],
            'new_phone' => ['required', 'string'],
        ]);

        $result = $hubAuthService->requestPhoneChange(
            $validated['email'],
            $validated['current_password'],
            $validated['new_phone']
        );

        return response()->json($result['body'], $result['status_code']);
    }

    public function confirmPhoneChange(Request $request, HubAuthService $hubAuthService)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'new_phone' => ['required', 'string'],
            'otp' => ['required', 'string'],
        ]);

        $result = $hubAuthService->confirmPhoneChange(
            $validated['email'],
            $validated['new_phone'],
            $validated['otp']
        );

        return response()->json($result['body'], $result['status_code']);
    }

    /**
     * Sinkronkan user lokal yang belum memiliki Hub Auth UUID ke layanan autentikasi terpusat.
     */
    private function migrateLocalUserToHub(User $user, HubAuthService $hubAuthService): ?\Illuminate\Http\JsonResponse
    {
        $hubPhone = preg_replace('/^0/', '62', (string) $user->whatsapp);
        $hubResult = $hubAuthService->registerExisting([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $hubPhone,
            'password' => $user->password,
        ]);

        if (($hubResult['success'] ?? false) === true) {
            $user->uuid = $hubResult['uuid'] ?? null;
            $user->save();

            return null;
        }

        Log::error('AuthController@login registerExisting failed for local user', [
            'user_id' => $user->id,
            'email' => $user->email,
            'result' => $hubResult,
        ]);

        return response()->json([
            'message' => 'Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti',
        ], 503);
    }
}