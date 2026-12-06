<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (session('is_admin_authenticated')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $inputUser = trim((string) $credentials['username']);
        $inputPass = (string) $credentials['password'];

        // 1. Check .env configured admin credentials
        $envUser = (string) config('admin.username');
        $envPass = (string) config('admin.password');

        if ($envUser !== '' && $envPass !== '' && hash_equals($envUser, $inputUser) && hash_equals($envPass, $inputPass)) {
            $request->session()->regenerate();
            $request->session()->put('is_admin_authenticated', true);
            $request->session()->put('admin_display_name', $envUser);

            return redirect()->route('admin.dashboard');
        }

        // 2. Also allow seeded / database admin account (role = 'admin') by email
        $adminAccount = User::where('role', 'admin')
            ->where('email', $inputUser)
            ->first();

        if ($adminAccount && Hash::check($inputPass, (string) $adminAccount->password)) {
            Auth::login($adminAccount);
            $request->session()->regenerate();
            $request->session()->put('is_admin_authenticated', true);
            $request->session()->put('admin_display_name', "{$adminAccount->name} ({$adminAccount->email})");

            return redirect()->route('admin.dashboard');
        }

        return back()
            ->withErrors(['username' => 'Username/email atau password admin salah.'])
            ->onlyInput('username');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['is_admin_authenticated', 'admin_display_name']);
        if (auth()->check() && auth()->user()?->isAdmin()) {
            Auth::logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
