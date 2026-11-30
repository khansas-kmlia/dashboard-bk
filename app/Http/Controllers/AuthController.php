<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Display the login view.
     */
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request using NIP and password.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'nip' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'nip.required' => 'NIP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        if (Auth::attempt(['nip' => trim($credentials['nip']), 'password' => $credentials['password']], $remember)) {
            $request->session()->regenerate();

            $user = $request->user();

            return redirect()
                ->intended(route('bk.dashboard'))
                ->with('success', "Selamat datang kembali, {$user->name} (Hak Akses: {$user->role->label()}).");
        }

        return back()
            ->withErrors([
                'nip' => 'NIP atau kata sandi yang Anda masukkan tidak sesuai.',
            ])
            ->onlyInput('nip');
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
