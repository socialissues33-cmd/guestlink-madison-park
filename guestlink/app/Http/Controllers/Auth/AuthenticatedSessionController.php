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

        $loginInput    = trim((string) $validated['email']);
        $throttleIdent = strtolower($loginInput);
        $password      = (string) $validated['password'];
        $remember      = $request->boolean('remember');

        $inputKey = $this->inputThrottleKey($request, $throttleIdent);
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

        // 2. Fetch candidate account cleanly (no partial email-prefix guessing) & require STRICT byte-for-byte exact case match
        $candidates = User::where(function ($q) use ($throttleIdent) {
            $q->whereRaw('LOWER(email) = ?', [$throttleIdent])
              ->orWhereRaw("LOWER(COALESCE(username, '')) = ?", [$throttleIdent]);
        })->get();

        $exactUser = $candidates->first(function (User $u) use ($loginInput): bool {
            $matchesUsername = $u->username !== null && $u->username !== '' && hash_equals((string) $u->username, $loginInput);
            $matchesEmail    = $u->email !== null && $u->email !== '' && hash_equals((string) $u->email, $loginInput);

            return $matchesUsername || $matchesEmail;
        });

        // Unified per-account throttle key tracks both exact hits and wrong-case probes on that account
        $throttleUser = $exactUser ?? $candidates->first();

        // 3. Enforce unified per-account 5-attempt lockout (prevents bypassing 5 attempts by switching username <-> email or case)
        $userKey = $throttleUser ? $this->userThrottleKey($request, $throttleUser->id) : null;
        if ($userKey && RateLimiter::tooManyAttempts($userKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = max(1, RateLimiter::availableIn($userKey));
            Log::warning('Staff account login blocked across username/email alias lockout.', [
                'user_id'     => $throttleUser->id,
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

        // 4. Constant-time exact-case identifier + password verification (dummy hash prevents timing enumeration)
        $authenticated = $exactUser
            ? Hash::check($password, $exactUser->password)
            : (Hash::check($password, self::DUMMY_BCRYPT_HASH) && false);

        if (!$authenticated || !$exactUser) {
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
                'user_id'     => $throttleUser?->id,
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

        if ($exactUser->is_active === false) {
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

        Auth::login($exactUser, $remember);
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
