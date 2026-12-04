<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status', '');

        $members = Member::query()
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('member_code', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($status, [Member::STATUS_ACTIVE, Member::STATUS_INACTIVE], true), fn ($q) => $q->where('status', $status))
            ->orderBy('member_code')
            ->paginate(15)
            ->withQueryString();

        return view('admin.members.index', compact('members', 'search', 'status'));
    }

    public function create(): View
    {
        $nextCode = $this->generateNextMemberCode();

        return view('admin.members.create', compact('nextCode'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'father_name' => ['required', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['nullable', 'string', 'max:20', Rule::unique('members', 'mobile'), Rule::unique('users', 'phone')],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('members', 'email'), Rule::unique('users', 'email')],
            'address' => ['required', 'string', 'max:500'],
            'joining_date' => ['required', 'date'],
            'monthly_deposit_amount' => ['required', 'numeric', 'min:100', 'max:1000000'],
            'status' => ['required', Rule::in([Member::STATUS_ACTIVE, Member::STATUS_INACTIVE])],
            'password' => ['nullable', 'string', 'min:6', 'max:60'],
            'activation_code' => ['nullable', 'string', 'max:20'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $photoPath = $request->hasFile('profile_photo')
            ? $request->file('profile_photo')->store('uploads/members', 'public')
            : null;

        $member = DB::transaction(function () use ($validated, $photoPath): Member {
            $memberCode = $this->generateNextMemberCode();
            $hasPassword = ! empty($validated['password']);
            $mobile = ! empty($validated['mobile']) ? trim($validated['mobile']) : null;
            $whatsapp = ! empty($validated['whatsapp_number'])
                ? (normalize_bd_phone($validated['whatsapp_number']) ?? $validated['whatsapp_number'])
                : ($mobile ? normalize_bd_phone($mobile) : null);

            $user = null;
            if ($hasPassword) {
                $user = User::query()->create([
                    'name' => $validated['full_name'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $mobile,
                    'role' => User::ROLE_MEMBER,
                    'is_active' => $validated['status'] === Member::STATUS_ACTIVE,
                    'password' => Hash::make($validated['password']),
                ]);
            }

            $member = Member::query()->create([
                'user_id' => $user?->id,
                'member_code' => $memberCode,
                'full_name' => $validated['full_name'],
                'father_name' => $validated['father_name'],
                'mother_name' => $validated['mother_name'] ?? null,
                'mobile' => $mobile,
                'whatsapp_number' => $whatsapp,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'joining_date' => $validated['joining_date'],
                'monthly_deposit_amount' => $validated['monthly_deposit_amount'],
                'status' => $validated['status'],
                'profile_photo' => $photoPath,
                'notes' => $validated['notes'] ?? null,
                'activation_code' => ! empty($validated['activation_code']) ? trim($validated['activation_code']) : null,
                'credentials_claimed_at' => $hasPassword ? now() : null,
            ]);

            $this->auditLogService->log(
                'member.created',
                $member,
                "Created member {$member->member_code} ({$member->full_name}) with monthly deposit ".format_bdt($member->monthly_deposit_amount),
                null,
                $member->only(['member_code', 'full_name', 'mobile', 'monthly_deposit_amount', 'status'])
            );

            return $member;
        });

        return redirect()
            ->route('admin.members.show', $member)
            ->with('success', "Member {$member->member_code} created successfully.");
    }

    public function show(Member $member): View
    {
        $member->load(['user']);
        $dues = $member->monthlyDues()->orderByDesc('due_month')->paginate(12, ['*'], 'dues_page');
        $payments = $member->payments()->with(['monthlyDue', 'paymentMethod'])->latest()->paginate(12, ['*'], 'payments_page');

        $stats = [
            'total_deposited' => $member->totalDeposited(),
            'outstanding_due' => $member->totalOutstandingDue(),
            'paid_months' => $member->totalPaidMonths(),
        ];

        return view('admin.members.show', compact('member', 'dues', 'payments', 'stats'));
    }

    public function edit(Member $member): View
    {
        return view('admin.members.edit', compact('member'));
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'father_name' => ['required', 'string', 'max:150'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mobile' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('members', 'mobile')->ignore($member->id),
                Rule::unique('users', 'phone')->ignore($member->user_id),
            ],
            'whatsapp_number' => ['nullable', 'string', 'max:20'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('members', 'email')->ignore($member->id),
                Rule::unique('users', 'email')->ignore($member->user_id),
            ],
            'address' => ['required', 'string', 'max:500'],
            'joining_date' => ['required', 'date'],
            'monthly_deposit_amount' => ['required', 'numeric', 'min:100', 'max:1000000'],
            'status' => ['required', Rule::in([Member::STATUS_ACTIVE, Member::STATUS_INACTIVE])],
            'password' => ['nullable', 'string', 'min:6', 'max:60'],
            'profile_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldValues = $member->only(['full_name', 'mobile', 'monthly_deposit_amount', 'status']);

        if ($request->hasFile('profile_photo')) {
            if ($member->profile_photo) {
                Storage::disk('public')->delete($member->profile_photo);
            }
            $photoPath = $request->file('profile_photo')->store('uploads/members', 'public');
        } else {
            $photoPath = $member->profile_photo;
        }

        $mobile = ! empty($validated['mobile']) ? trim($validated['mobile']) : null;
        $whatsapp = ! empty($validated['whatsapp_number'])
            ? (normalize_bd_phone($validated['whatsapp_number']) ?? $validated['whatsapp_number'])
            : ($mobile ? normalize_bd_phone($mobile) : null);

        DB::transaction(function () use ($member, $validated, $photoPath, $oldValues, $mobile, $whatsapp): void {
            $member->update([
                'full_name' => $validated['full_name'],
                'father_name' => $validated['father_name'],
                'mother_name' => $validated['mother_name'] ?? null,
                'mobile' => $mobile,
                'whatsapp_number' => $whatsapp,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'],
                'joining_date' => $validated['joining_date'],
                'monthly_deposit_amount' => $validated['monthly_deposit_amount'],
                'status' => $validated['status'],
                'profile_photo' => $photoPath,
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($member->user) {
                $userUpdates = [
                    'name' => $validated['full_name'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $mobile,
                    'is_active' => $validated['status'] === Member::STATUS_ACTIVE,
                ];
                if (! empty($validated['password'])) {
                    $userUpdates['password'] = Hash::make($validated['password']);
                }
                $member->user->update($userUpdates);
            } elseif (! empty($validated['password'])) {
                $user = User::query()->create([
                    'name' => $validated['full_name'],
                    'email' => $validated['email'] ?? null,
                    'phone' => $mobile,
                    'role' => User::ROLE_MEMBER,
                    'is_active' => $validated['status'] === Member::STATUS_ACTIVE,
                    'password' => Hash::make($validated['password']),
                ]);
                $member->update(['user_id' => $user->id, 'credentials_claimed_at' => now()]);
            }

            $this->auditLogService->log(
                'member.updated',
                $member,
                "Updated member {$member->member_code} ({$member->full_name}).",
                $oldValues,
                $member->only(['full_name', 'mobile', 'monthly_deposit_amount', 'status'])
            );
        });

        return redirect()
            ->route('admin.members.show', $member)
            ->with('success', "Member {$member->member_code} updated successfully. Existing financial records remain unchanged.");
    }

    public function resetActivation(Member $member): RedirectResponse
    {
        $member->update(['credentials_claimed_at' => null]);

        $this->auditLogService->log(
            'member.activation_reset',
            $member,
            "Admin enabled self-setup (password & mobile creation) for member {$member->member_code}."
        );

        return back()->with('success', "Self-setup enabled for {$member->member_code}. The member can now add their mobile number and create a new password on the activation page.");
    }

    public function toggleStatus(Member $member): RedirectResponse
    {
        $newStatus = $member->isActive() ? Member::STATUS_INACTIVE : Member::STATUS_ACTIVE;
        $oldStatus = $member->status;

        DB::transaction(function () use ($member, $newStatus, $oldStatus): void {
            $member->update(['status' => $newStatus]);
            if ($member->user) {
                $member->user->update(['is_active' => $newStatus === Member::STATUS_ACTIVE]);
            }

            $this->auditLogService->log(
                'member.status_changed',
                $member,
                "Changed member {$member->member_code} status from {$oldStatus} to {$newStatus}.",
                ['status' => $oldStatus],
                ['status' => $newStatus]
            );
        });

        return back()->with('success', "Member {$member->member_code} is now {$newStatus}. All financial history is preserved.");
    }

    private function generateNextMemberCode(): string
    {
        $prefix = strtoupper((string) Setting::getValue('member_id_prefix', config('samity.member_prefix', 'BSS')));
        $codes = Member::withTrashed()
            ->where('member_code', 'like', "{$prefix}-%")
            ->pluck('member_code');

        $maxNum = 0;
        foreach ($codes as $code) {
            if (preg_match('/-(\d+)$/', $code, $m)) {
                $maxNum = max($maxNum, (int) $m[1]);
            }
        }

        return sprintf('%s-%03d', $prefix, $maxNum + 1);
    }
}
