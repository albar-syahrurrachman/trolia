<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\HubAuthService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class ForgotPasswordController extends Controller
{
    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = $request->input('email');

        if (!User::where('email', $email)->exists()) {
            return response()->json(['message' => 'Email tidak terdaftar'], 404);
        }

        app(HubAuthService::class)->forgotPasswordEmail($email);

        return response()->json(['message' => 'Kode OTP telah dikirim ke email Anda']);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string', 'size:6', 'regex:/^[0-9]+$/'],
        ]);

        return response()->json(['message' => 'Kode OTP valid']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $email = $request->input('email');
        $otp = $request->input('otp');
        $password = $request->input('password');

        $hubAuthService = app(HubAuthService::class);
        $hubResult = $hubAuthService->resetPasswordEmail([
            'email' => $email,
            'otp' => $otp,
            'password' => $password,
            'password_confirmation' => $password,
        ]);

        if (($hubResult['success'] ?? false) === true) {
            return response()->json(['message' => 'Kata sandi berhasil diubah']);
        }

        return response()->json([
            'message' => $hubResult['message'] ?? 'Layanan autentikasi terpusat sedang tidak tersedia',
        ], 400);
    }
}