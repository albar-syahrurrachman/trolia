<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EmailVerificationController extends Controller
{
    /**
     * Send email verification notification to authenticated user
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendVerificationNotification(Request $request)
    {
        $user = $request->user();

        // Check if email already verified
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Email sudah terverifikasi.',
            ], 400);
        }

        // Send verification notification
        $user->sendEmailVerificationNotification();

        return response()->json([
            'success' => true,
            'message' => 'Email verifikasi telah dikirim. Cek inbox kamu.',
        ]);
    }

    /**
     * Verify email via signed URL (accessed from email link)
     *
     * @param Request $request
     * @param mixed $id
     * @param string $hash
     * @return \Illuminate\Http\Response
     */
    public function verify(Request $request, $id, $hash)
    {
        $user = User::find($id);

        // Validate user exists
        if (!$user) {
            return response()->view('email-verification-error', [
                'message' => 'User tidak ditemukan.',
            ], 404);
        }

        // Check if hash is valid
        if (sha1($user->getEmailForVerification()) !== $hash) {
            return response()->view('email-verification-error', [
                'message' => 'Link verifikasi tidak valid.',
            ], 400);
        }

        // Check if already verified
        if ($user->hasVerifiedEmail()) {
            return response()->view('email-verification-success', [
                'message' => 'Email sudah terverifikasi sebelumnya. Silakan kembali ke aplikasi Trolia.',
            ]);
        }

        // Mark email as verified
        $user->markEmailAsVerified();
        event(new Verified($user));

        return response()->view('email-verification-success', [
            'message' => 'Email berhasil diverifikasi! Silakan kembali ke aplikasi Trolia.',
        ]);
    }
}
