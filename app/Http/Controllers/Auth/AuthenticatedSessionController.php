<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function create(): View|RedirectResponse
    {
        if (Auth::check()) {
            return $this->redirectToDashboard(Auth::user());
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string', 'max:120'],
            'login_role' => ['nullable', 'in:admin,member'],
        ]);

        $throttleKey = Str::transliterate(Str::lower($validated['login']).'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Too many login attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $loginInput = trim($validated['login']);
        $user = $this->resolveUser($loginInput);

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'login' => 'Invalid credentials. Please check your login ID and password.',
            ]);
        }

        if (! empty($validated['login_role']) && $user->role !== $validated['login_role']) {
            $expectedTab = $user->isAdmin() ? 'Admin Login' : 'Member Login';
            throw ValidationException::withMessages([
                'login' => "This account belongs to {$expectedTab}. Please switch to the {$expectedTab} tab.",
            ]);
        }

        if (! $user->is_active || ($user->isMember() && $user->member && ! $user->member->isActive())) {
            throw ValidationException::withMessages([
                'login' => 'Your account is currently inactive. Please contact the Samity Administrator.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditLogService->log('auth.login', $user, "{$user->name} ({$user->role}) logged in.");

        return $this->redirectToDashboard($user);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->auditLogService->log('auth.logout', $user, "{$user->name} logged out.");
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been signed out securely.');
    }

    private function resolveUser(string $login): ?User
    {
        $user = User::query()
            ->where('email', $login)
            ->orWhere('phone', $login)
            ->first();

        if ($user) {
            return $user;
        }

        $normalizedCode = strtoupper(preg_replace('/\s+/', '', $login));
        $member = Member::query()
            ->where('member_code', $normalizedCode)
            ->with('user')
            ->first();

        return $member?->user;
    }

    private function redirectToDashboard(User $user): RedirectResponse
    {
        return $user->isAdmin()
            ? redirect()->intended(route('admin.dashboard'))
            : redirect()->intended(route('member.dashboard'));
    }
}
