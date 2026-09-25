<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\HubAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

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
            'password' => ['required', 'string', 'min:6'],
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
                'uuid' => $hubResult['uuid'] ?? null,
            ]);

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

        if (!$user) {
            return response()->json([
                'message' => 'Email tidak ditemukan',
            ], 404);
        }

        $hubAuthService = app(HubAuthService::class);

        if (empty($user->uuid)) {
            if (!Hash::check($validated['password'], $user->password)) {
                return response()->json([
                    'message' => 'Kata sandi salah',
                ], 401);
            }

            $hubResult = $hubAuthService->registerExisting([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->whatsapp,
                'password' => $user->password,
            ]);

            if (($hubResult['success'] ?? false) === true) {
                $user->uuid = $hubResult['uuid'] ?? null;
                $user->save();
            } else {
                Log::error('AuthController@login registerExisting failed for local user', [
                    'user_id' => $user->id,
                    'email' => $user->email,
                    'result' => $hubResult,
                ]);
            }
        } else {
            $hubResult = $hubAuthService->login($validated['email'], $validated['password']);

            if (($hubResult['success'] ?? false) !== true) {
                if (($hubResult['reason'] ?? null) === 'invalid_credentials') {
                    return response()->json([
                        'message' => 'Kata sandi salah',
                    ], 401);
                }

                return response()->json([
                    'message' => 'Layanan autentikasi terpusat sedang tidak tersedia, silakan coba lagi nanti',
                ], 503);
            }

            $user->password = Hash::make($validated['password']);
            $user->save();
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
}