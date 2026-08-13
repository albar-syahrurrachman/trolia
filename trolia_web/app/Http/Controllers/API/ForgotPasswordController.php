<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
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

        $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        DB::table('password_reset_tokens')->insert([
            'email' => $email,
            'token' => $otp,
            'created_at' => Carbon::now(),
        ]);

        $user = User::where('email', $email)->first();
        $namaUser = $user ? $user->name : '';
        $logoUrl = 'https://trolia.coglinetech.com/logo-trolia';

        Mail::html("
<!DOCTYPE html>
<html>
<body style='margin:0;padding:0;background:#f5f5f5;font-family:Arial,sans-serif;'>
  <div style='max-width:520px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #eee;'>
    <div style='background:#2A8A26;padding:28px 32px;text-align:center;'>
      <img src='{$logoUrl}' alt='Trolia' style='height:40px;margin-bottom:10px;' />
      <p style='margin:0;font-size:12px;color:rgba(255,255,255,0.85);letter-spacing:1px;'>RESET KATA SANDI</p>
    </div>
    <div style='padding:32px;'>
      <p style='margin:0 0 8px;font-size:15px;font-weight:bold;color:#222;'>Halo, {$namaUser}</p>
      <p style='margin:0 0 24px;font-size:14px;color:#666;line-height:1.7;'>Kami menerima permintaan untuk mengatur ulang kata sandi akun Trolia Anda. Gunakan kode OTP berikut untuk melanjutkan proses:</p>
      <div style='background:#EAF7E9;border:2px dashed #2A8A26;border-radius:12px;padding:20px;text-align:center;margin-bottom:24px;'>
        <p style='margin:0 0 4px;font-size:12px;color:#2A8A26;letter-spacing:1px;'>KODE OTP ANDA</p>
        <p style='margin:0;font-size:36px;font-weight:bold;color:#2A8A26;letter-spacing:10px;'>{$otp}</p>
        <p style='margin:8px 0 0;font-size:12px;color:#999;'>Berlaku selama <strong>2 menit</strong></p>
      </div>
      <div style='background:#f9f9f9;border-left:3px solid #2A8A26;padding:12px 16px;margin-bottom:24px;'>
        <p style='margin:0;font-size:13px;color:#666;line-height:1.6;'>Jangan bagikan kode ini kepada siapa pun, termasuk tim Trolia. Kami tidak pernah meminta kode OTP Anda.</p>
      </div>
      <p style='margin:0;font-size:13px;color:#999;line-height:1.7;'>Jika Anda tidak merasa melakukan permintaan ini, abaikan email ini. Kata sandi Anda tidak akan berubah.</p>
    </div>
    <div style='border-top:1px solid #eee;padding:20px 32px;text-align:center;'>
      <p style='margin:0 0 4px;font-size:12px;color:#999;'>Salam hangat,</p>
      <p style='margin:0 0 12px;font-size:13px;font-weight:bold;color:#222;'>Tim Trolia</p>
      <p style='margin:0;font-size:11px;color:#bbb;'>&copy; 2026 Trolia. Hak Cipta Dilindungi.</p>
    </div>
  </div>
</body>
</html>
", function ($message) use ($email) {
            $message->to($email)->subject('Kode OTP Reset Kata Sandi Trolia');
        });

        return response()->json(['message' => 'Kode OTP telah dikirim ke email Anda']);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
        ]);

        $email = $request->input('email');
        $token = $request->input('token');

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Kode OTP yang Anda masukkan salah'], 400);
        }

        $createdAt = Carbon::parse($record->created_at);

        if ($createdAt->addMinutes(2)->lt(Carbon::now())) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            return response()->json(['message' => 'Kode OTP sudah kadaluarsa, silakan kirim ulang kode'], 400);
        }

        return response()->json(['message' => 'Kode OTP valid']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        $email = $request->input('email');
        $token = $request->input('token');
        $password = $request->input('password');

        $record = DB::table('password_reset_tokens')
            ->where('email', $email)
            ->where('token', $token)
            ->first();

        if (!$record) {
            return response()->json(['message' => 'Kode OTP tidak valid atau sudah kadaluarsa'], 400);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json(['message' => 'Email tidak terdaftar'], 404);
        }

        $user->password = Hash::make($password);
        $user->save();

        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return response()->json(['message' => 'Kata sandi berhasil diubah']);
    }
}