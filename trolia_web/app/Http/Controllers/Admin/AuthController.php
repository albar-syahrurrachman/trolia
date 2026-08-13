<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }
        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        // Validasi input
        $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Rate limiting — max 5 percobaan per IP+email per 1 menit
        $key = 'login.' . Str::lower($request->email) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        // Cek credentials
        $credentials = $request->only('email', 'password');
        $remember    = $request->boolean('remember');

        // Cek user exist dulu
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            RateLimiter::hit($key, 60); // tambah counter, reset setelah 60 detik
            return back()
                ->withErrors(['email' => 'Email tidak terdaftar di sistem.'])
                ->withInput($request->only('email'));
        }

        if (!Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($key, 60); // tambah counter, reset setelah 60 detik
            return back()
                ->withErrors(['password' => 'Password yang Anda masukkan salah.'])
                ->withInput($request->only('email'));
        }

        // Cek role admin
        if (!$user->hasRole('admin')) {
            Auth::logout();
            RateLimiter::hit($key, 60);
            return back()
                ->withErrors(['email' => 'Akun ini tidak memiliki akses admin.'])
                ->withInput($request->only('email'));
        }

        // Login berhasil — clear rate limiter & regenerate session
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('admin.login');
    }
}