<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;

    private const LOCKOUT_DECAY_SECONDS = 60;

    /**
     * Display the login view.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request using NIP and password with brute-force protection.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nip' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:128'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $nip = trim($credentials['nip']);
        $throttleKey = $this->throttleKey($nip, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors([
                    'nip' => "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.",
                ])
                ->onlyInput('nip');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt(['nip' => $nip, 'password' => $credentials['password']], $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            $user = $request->user();

            return redirect()
                ->intended(route('bk.dashboard'))
                ->with('success', "Selamat datang kembali, {$user->name} (Hak Akses: {$user->role->label()}).");
        }

        RateLimiter::hit($throttleKey, self::LOCKOUT_DECAY_SECONDS);

        return back()
            ->withErrors([
                'nip' => 'NIP atau kata sandi yang Anda masukkan tidak sesuai.',
            ])
            ->onlyInput('nip');
    }

    /**
     * Build a normalized rate-limiter key scoped to the NIP and client IP.
     */
    private function throttleKey(string $nip, string $ip): string
    {
        return 'login:'.Str::lower($nip).'|'.$ip;
    }

    /**
     * Destroy an authenticated session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem C-AJI.');
    }
}
