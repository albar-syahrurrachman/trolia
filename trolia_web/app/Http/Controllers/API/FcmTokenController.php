<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\FcmToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FcmTokenController extends Controller
{
    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'token' => ['required', 'string'],
                'device_type' => ['nullable', 'string'],
            ]);

            $user = $request->user();
            if (! $user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak ditemukan',
                ], 401);
            }

            FcmToken::updateOrCreate(
                ['token' => $validated['token']],
                [
                    'user_id' => $user->id,
                    'token' => $validated['token'],
                    'device_type' => $validated['device_type'] ?? 'android',
                ],
            );

            return response()->json([
                'success' => true,
                'message' => 'Token berhasil disimpan',
            ]);
        } catch (\Throwable $e) {
            Log::error('FcmTokenController@store error: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
