<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public const MAX_LOGIN_ATTEMPTS = 5;
    public const LOCKOUT_SECONDS    = 60;

    private function throttleKey(Request $request, string $loginInput): string
    {
        return 'staff-login:' . sha1($loginInput . '|' . $request->ip());
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email'    => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginInput  = strtolower(trim($validated['email']));
        $password    = $validated['password'];
        $remember    = $request->boolean('remember');
        $throttleKey = $this->throttleKey($request, $loginInput);

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = max(1, RateLimiter::availableIn($throttleKey));
            return back()
                ->with('lockout_seconds', $seconds)
                ->withErrors([
                    'email' => "Too many failed login attempts (5/5). Please wait {$seconds} seconds before trying again.",
                ])
                ->onlyInput('email');
        }

        // Resolve user safely by exact email, exact username, or strict alphanumeric email prefix
        $userQuery = \App\Models\User::where(function ($q) use ($loginInput) {
            $q->whereRaw('LOWER(email) = ?', [$loginInput])
              ->orWhereRaw("LOWER(COALESCE(username, '')) = ?", [$loginInput]);

            if (!str_contains($loginInput, '@') && preg_match('/^[a-z0-9._-]+$/', $loginInput)) {
                $escapedPrefix = addcslashes($loginInput, '%_\\');
                $q->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$escapedPrefix . '@%']);
            }
        })->orderByRaw(
            "CASE WHEN LOWER(email) = ? OR LOWER(COALESCE(username, '')) = ? THEN 0 ELSE 1 END",
            [$loginInput, $loginInput]
        );

        $user = $userQuery->first();

        $authenticated = $user && \Illuminate\Support\Facades\Hash::check($password, $user->password);

        if (!$authenticated || !$user) {
            RateLimiter::hit($throttleKey, self::LOCKOUT_SECONDS);
            $remaining = RateLimiter::remaining($throttleKey, self::MAX_LOGIN_ATTEMPTS);

            if ($remaining <= 0) {
                $seconds = max(1, RateLimiter::availableIn($throttleKey));
                return back()
                    ->with('lockout_seconds', $seconds)
                    ->withErrors([
                        'email' => "Too many failed login attempts (5/5). Login locked for {$seconds} seconds.",
                    ])
                    ->onlyInput('email');
            }

            $attemptWord = $remaining === 1 ? 'attempt' : 'attempts';
            return back()->withErrors([
                'email' => "These credentials do not match our records. ({$remaining} {$attemptWord} remaining)",
            ])->onlyInput('email');
        }

        if ($user->is_active === false) {
            return back()->withErrors([
                'email' => 'Your account has been deactivated. Please contact the administrator.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
