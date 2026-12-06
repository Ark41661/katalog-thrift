<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class MemberAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (auth()->check()) return redirect()->route('catalog.index');
        return view('member.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('catalog.index'));
        }

        return back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (auth()->check()) return redirect()->route('catalog.index');
        return view('member.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'     => ['required', 'string', 'max:100'],
            'email'    => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => 'member',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('catalog.index')->with('success', 'Selamat datang, ' . $user->name . '!');
    }

    // ─── GOOGLE OAUTH ───────────────────────────────────────────────────────
    private function isGoogleConfigured(): bool
    {
        return filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));
    }

    private function resolveGoogleRedirectUri(Request $request): string
    {
        $configured = trim((string) config('services.google.redirect'));
        $requestHost = strtolower($request->getHost());
        $localHosts = ['localhost', '127.0.0.1'];
        $scheme = in_array($requestHost, $localHosts, true) ? $request->getScheme() : 'https';
        $dynamicCallback = $scheme . '://' . $request->getHttpHost() . '/auth/google/callback';

        if ($configured === '' || str_starts_with($configured, '/')) {
            return $scheme . '://' . $request->getHttpHost() . '/' . ltrim($configured ?: 'auth/google/callback', '/');
        }

        $configuredHost = strtolower((string) parse_url($configured, PHP_URL_HOST));

        // Prevent stale local redirect URI from breaking production hosting
        if (in_array($configuredHost, $localHosts, true) && ! in_array($requestHost, $localHosts, true)) {
            return $dynamicCallback;
        }

        return $configured;
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        if (! $this->isGoogleConfigured()) {
            return redirect()->route('member.login')
                ->withErrors(['email' => 'Login Google belum dikonfigurasi di server ini. Silakan masuk dengan email & password.']);
        }

        return Socialite::driver('google')
            ->redirectUrl($this->resolveGoogleRedirectUri($request))
            ->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        if (! $this->isGoogleConfigured()) {
            return redirect()->route('member.login')
                ->withErrors(['email' => 'Login Google belum dikonfigurasi di server ini.']);
        }

        if ($request->filled('error')) {
            return redirect()->route('member.login')
                ->withErrors(['email' => 'Login dengan Google dibatalkan.']);
        }

        if (! $request->filled('code')) {
            return redirect()->route('member.login')
                ->withErrors(['email' => 'Kode autentikasi Google tidak ditemukan. Silakan coba lagi.']);
        }

        $redirectUri = $this->resolveGoogleRedirectUri($request);

        try {
            try {
                $googleUser = Socialite::driver('google')
                    ->redirectUrl($redirectUri)
                    ->user();
            } catch (InvalidStateException $e) {
                Log::warning('Google OAuth InvalidStateException — retrying stateless', [
                    'redirect_uri' => $redirectUri,
                    'host'         => $request->getHost(),
                ]);

                $googleUser = Socialite::driver('google')
                    ->redirectUrl($redirectUri)
                    ->stateless()
                    ->user();
            }
        } catch (\Throwable $e) {
            Log::error('Google OAuth callback error', [
                'message'      => $e->getMessage(),
                'redirect_uri' => $redirectUri,
            ]);

            $raw = strtolower($e->getMessage());
            $friendly = match (true) {
                str_contains($raw, 'redirect_uri_mismatch') => 'Google Redirect URI tidak cocok (' . $redirectUri . '). Daftarkan URL ini di Google Cloud Console.',
                str_contains($raw, 'invalid_client'), str_contains($raw, 'unauthorized_client') => 'Konfigurasi Google Client ID atau Secret tidak valid.',
                str_contains($raw, 'curl error 60'), str_contains($raw, 'ssl certificate') => 'Gagal verifikasi SSL ke server Google.',
                default => 'Gagal login dengan Google. Silakan coba lagi atau masuk dengan email & password.',
            };

            return redirect()->route('member.login')->withErrors(['email' => $friendly]);
        }

        $email = $googleUser->getEmail();
        if (! $email) {
            return redirect()->route('member.login')
                ->withErrors(['email' => 'Akun Google tidak menyertakan alamat email.']);
        }

        $googleId = (string) $googleUser->getId();
        $avatar = $googleUser->getAvatar();
        $safeAvatar = is_string($avatar) && $avatar !== '' ? Str::limit($avatar, 255, '') : null;

        $user = User::where('google_id', $googleId)->first()
            ?? User::where('email', $email)->first();

        if (! $user) {
            $user = User::create([
                'name'              => $googleUser->getName() ?: $googleUser->getNickname() ?: explode('@', $email)[0],
                'email'             => $email,
                'password'          => Hash::make(Str::random(32)),
                'google_id'         => $googleId,
                'role'              => 'member',
                'avatar'            => $safeAvatar,
                'email_verified_at' => now(),
            ]);
        } else {
            $updates = [];
            if (! $user->google_id && $googleId !== '') {
                $updates['google_id'] = $googleId;
            }
            if (! $user->avatar && $safeAvatar) {
                $updates['avatar'] = $safeAvatar;
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('catalog.index'))->with('success', 'Selamat datang, ' . $user->name . '!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('catalog.index');
    }

    // ─── FORGOT PASSWORD ────────────────────────────────────────────────────
    public function showForgotPassword(): View
    {
        return view('member.forgot-password', [
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'exists:users,email']]);

        if (app()->environment('local')) {
            $token = Str::random(60);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $request->email],
                ['email' => $request->email, 'token' => Hash::make($token), 'created_at' => now()]
            );

            $link = route('member.reset', ['token' => $token, 'email' => $request->email]);

            // Still log the email to storage/logs/laravel.log
            Password::sendResetLink($request->only('email'));

            return back()
                ->with('success', 'Link reset password telah dibuat (mode lokal).')
                ->with('reset_link', $link);
        }

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('success', 'Link reset password telah dikirim ke email Anda.');
        }

        return back()->withErrors(['email' => __($status)]);
    }

    public function showResetForm(Request $request, string $token): View|RedirectResponse
    {
        return view('member.reset-password', [
            'token'     => $token,
            'email'     => $request->email,
            'storeName' => config('catalog.store_name'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $request->validate([
            'token'    => ['required'],
            'email'    => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                ])->save();
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('member.login')->with('success', 'Password berhasil direset. Silakan login.');
        }

        return back()->withErrors(['email' => __($status)]);
    }
}
