<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MemberActivationController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function show(): View
    {
        return view('auth.activate-member');
    }

    public function lookup(Request $request): JsonResponse
    {
        $code = $this->normalizeCode((string) $request->query('member_code', ''));
        if ($code === '') {
            return response()->json(['found' => false]);
        }

        $member = Member::query()->where('member_code', $code)->first();
        if (! $member) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'member_code' => $member->member_code,
            'full_name' => $member->full_name,
            'is_active' => $member->isActive(),
            'is_claimed' => $member->isAccountClaimed(),
            'requires_pin' => ! empty($member->activation_code),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $throttleKey = 'member-activate|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'member_code' => "Too many attempts. Please try again in {$seconds} seconds.",
            ]);
        }

        $validated = $request->validate([
            'member_code' => ['required', 'string', 'max:30'],
            'activation_code' => ['nullable', 'string', 'max:20'],
            'mobile' => ['required', 'string', 'min:11', 'max:20'],
            'whatsapp_number' => ['nullable', 'string', 'min:11', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:6', 'max:60', 'confirmed'],
        ]);

        $memberCode = $this->normalizeCode($validated['member_code']);
        $member = Member::query()->where('member_code', $memberCode)->with('user')->first();

        if (! $member) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'member_code' => "Member ID '{$memberCode}' was not found. Please check with the Samity Admin.",
            ]);
        }

        if (! $member->isActive()) {
            throw ValidationException::withMessages([
                'member_code' => 'This member account is currently inactive. Please contact Admin.',
            ]);
        }

        if ($member->isAccountClaimed()) {
            throw ValidationException::withMessages([
                'member_code' => 'This Member ID already has a password set. Please sign in on the Login page.',
            ]);
        }

        if (! empty($member->activation_code) && hash_equals((string) $member->activation_code, trim((string) ($validated['activation_code'] ?? ''))) === false) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'activation_code' => 'Invalid Activation PIN for this Member ID.',
            ]);
        }

        // Validate uniqueness of mobile and email excluding this member/user
        $request->validate([
            'mobile' => [
                Rule::unique('members', 'mobile')->ignore($member->id),
                Rule::unique('users', 'phone')->ignore($member->user_id),
            ],
            'email' => [
                'nullable',
                Rule::unique('members', 'email')->ignore($member->id),
                Rule::unique('users', 'email')->ignore($member->user_id),
            ],
        ]);

        $mobile = trim($validated['mobile']);
        $whatsapp = trim((string) ($validated['whatsapp_number'] ?: $mobile));
        $email = ! empty($validated['email']) ? trim($validated['email']) : $member->email;

        $user = DB::transaction(function () use ($member, $mobile, $whatsapp, $email, $validated): User {
            if ($member->user) {
                $user = $member->user;
                $user->update([
                    'name' => $member->full_name,
                    'email' => $email,
                    'phone' => $mobile,
                    'is_active' => true,
                    'password' => Hash::make($validated['password']),
                ]);
            } else {
                $user = User::query()->create([
                    'name' => $member->full_name,
                    'email' => $email,
                    'phone' => $mobile,
                    'role' => User::ROLE_MEMBER,
                    'is_active' => true,
                    'password' => Hash::make($validated['password']),
                    'email_verified_at' => now(),
                ]);
            }

            $member->update([
                'user_id' => $user->id,
                'mobile' => $mobile,
                'whatsapp_number' => normalize_bd_phone($whatsapp) ?? $whatsapp,
                'email' => $email,
                'activation_code' => null,
                'credentials_claimed_at' => now(),
            ]);

            $this->auditLogService->log(
                'member.self_activated',
                $member,
                "Member {$member->member_code} added own mobile number ({$mobile}) and created login password.",
                null,
                ['mobile' => $mobile, 'member_code' => $member->member_code],
                $user->id
            );

            return $user;
        });

        RateLimiter::clear($throttleKey);
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()
            ->route('member.dashboard')
            ->with('success', "Welcome {$member->full_name}! Your Member ID ({$member->member_code}), mobile number, and password are now active.");
    }

    private function normalizeCode(string $raw): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($raw)));
    }
}
