<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public const MAX_LOGIN_ATTEMPTS    = 5;
    public const MAX_IP_LOGIN_ATTEMPTS = 10;
    public const LOCKOUT_SECONDS       = 60;

    /** Pre-computed bcrypt hash used when a user does not exist to prevent timing-based account enumeration. */
    private const DUMMY_BCRYPT_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    private function inputThrottleKey(Request $request, string $loginInput): string
    {
        return 'staff-login:' . sha1($loginInput . '|' . $request->ip());
    }

    private function userThrottleKey(Request $request, int $userId): string
    {
        return 'staff-login-uid:' . $userId . '|' . sha1((string) $request->ip());
    }

    private function ipThrottleKey(Request $request): string
    {
        return 'staff-login-ip:' . sha1((string) $request->ip());
    }

    public function create(Request $request): View
    {
        $ipKey = $this->ipThrottleKey($request);
        if (!session()->has('lockout_seconds') && RateLimiter::tooManyAttempts($ipKey, self::MAX_IP_LOGIN_ATTEMPTS)) {
            $seconds = max(1, RateLimiter::availableIn($ipKey));
            session()->flash('lockout_seconds', $seconds);
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email'    => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:128'],
        ]);

        $loginInput = strtolower(trim($validated['email']));
        $password   = $validated['password'];
        $remember   = $request->boolean('remember');

        $inputKey = $this->inputThrottleKey($request, $loginInput);
        $ipKey    = $this->ipThrottleKey($request);

        // 1. Check IP-wide credential-stuffing limit & input-based 5-attempt lockout first
        if (
            RateLimiter::tooManyAttempts($inputKey, self::MAX_LOGIN_ATTEMPTS) ||
            RateLimiter::tooManyAttempts($ipKey, self::MAX_IP_LOGIN_ATTEMPTS)
        ) {
            $seconds = max(
                1,
                RateLimiter::availableIn($inputKey),
                RateLimiter::availableIn($ipKey)
            );
            Log::warning('Staff login blocked due to active lockout.', [
                'login_input' => $loginInput,
                'ip'          => $request->ip(),
                'retry_after' => $seconds,
            ]);

            return back()
                ->with('lockout_seconds', $seconds)
                ->withErrors([
                    'email' => "Too many failed login attempts (5/5). Please wait {$seconds} seconds before trying again.",
                ])
                ->onlyInput('email');
        }

        // 2. Resolve user safely by exact email, exact username, or strict alphanumeric email prefix
        $user = User::where(function ($q) use ($loginInput) {
            $q->whereRaw('LOWER(email) = ?', [$loginInput])
              ->orWhereRaw("LOWER(COALESCE(username, '')) = ?", [$loginInput]);

            if (!str_contains($loginInput, '@') && preg_match('/^[a-z0-9._-]+$/', $loginInput)) {
                $escapedPrefix = addcslashes($loginInput, '%_\\');
                $q->orWhereRaw("LOWER(email) LIKE ? ESCAPE '\\'", [$escapedPrefix . '@%']);
            }
        })->orderByRaw(
            "CASE WHEN LOWER(email) = ? OR LOWER(COALESCE(username, '')) = ? THEN 0 ELSE 1 END",
            [$loginInput, $loginInput]
        )->first();

        // 3. Enforce unified per-account 5-attempt lockout (prevents bypassing 5 attempts by switching username <-> email)
        $userKey = $user ? $this->userThrottleKey($request, $user->id) : null;
        if ($userKey && RateLimiter::tooManyAttempts($userKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = max(1, RateLimiter::availableIn($userKey));
            Log::warning('Staff account login blocked across username/email alias lockout.', [
                'user_id'     => $user->id,
                'ip'          => $request->ip(),
                'retry_after' => $seconds,
            ]);

            return back()
                ->with('lockout_seconds', $seconds)
                ->withErrors([
                    'email' => "Too many failed login attempts (5/5). Please wait {$seconds} seconds before trying again.",
                ])
                ->onlyInput('email');
        }

        // 4. Constant-time password verification (dummy hash prevents timing-based username enumeration)
        $authenticated = $user
            ? Hash::check($password, $user->password)
            : (Hash::check($password, self::DUMMY_BCRYPT_HASH) && false);

        if (!$authenticated || !$user) {
            RateLimiter::hit($inputKey, self::LOCKOUT_SECONDS);
            RateLimiter::hit($ipKey, self::LOCKOUT_SECONDS);
            if ($userKey) {
                RateLimiter::hit($userKey, self::LOCKOUT_SECONDS);
            }

            $remainingInput = RateLimiter::remaining($inputKey, self::MAX_LOGIN_ATTEMPTS);
            $remainingUser  = $userKey ? RateLimiter::remaining($userKey, self::MAX_LOGIN_ATTEMPTS) : $remainingInput;
            $remainingIp    = RateLimiter::remaining($ipKey, self::MAX_IP_LOGIN_ATTEMPTS);
            $remaining      = min($remainingInput, $remainingUser, $remainingIp);

            Log::warning('Failed staff login attempt.', [
                'login_input' => $loginInput,
                'user_id'     => $user?->id,
                'ip'          => $request->ip(),
                'remaining'   => max(0, $remaining),
            ]);

            if ($remaining <= 0) {
                $seconds = max(
                    1,
                    RateLimiter::availableIn($inputKey),
                    $userKey ? RateLimiter::availableIn($userKey) : 0,
                    RateLimiter::availableIn($ipKey)
                );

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

        // Clear rate-limit counters on valid sign-in and regenerate session ID (prevents session fixation)
        RateLimiter::clear($inputKey);
        if ($userKey) {
            RateLimiter::clear($userKey);
        }
        RateLimiter::clear($ipKey);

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
