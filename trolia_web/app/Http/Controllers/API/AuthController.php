<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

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

        $user = User::create([
            'name'     => $validated['nama'],
            'whatsapp' => $validated['whatsapp'],
            'email'    => $validated['email'],
            'password' => Hash::make($validated['password']),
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
            'user'         => $user,
            'roles'        => $user->getRoleNames(),
        ]);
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

        if (!Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'message' => 'Kata sandi salah',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'      => 'Login successful',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'user'         => $user,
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