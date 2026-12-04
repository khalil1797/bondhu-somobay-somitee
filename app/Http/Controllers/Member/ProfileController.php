<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function show(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403);
        $notifications = $member->notificationLogs()->latest()->paginate(15);

        return view('member.profile', compact('member', 'notifications'));
    }

    public function updateContact(Request $request): RedirectResponse
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403);

        $validated = $request->validate([
            'mobile' => [
                'required',
                'string',
                'min:11',
                'max:20',
                Rule::unique('members', 'mobile')->ignore($member->id),
                Rule::unique('users', 'phone')->ignore($request->user()->id),
            ],
            'whatsapp_number' => ['nullable', 'string', 'min:11', 'max:20'],
            'email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('members', 'email')->ignore($member->id),
                Rule::unique('users', 'email')->ignore($request->user()->id),
            ],
        ]);

        $mobile = trim($validated['mobile']);
        $whatsapp = trim((string) ($validated['whatsapp_number'] ?: $mobile));
        $email = ! empty($validated['email']) ? trim($validated['email']) : null;

        DB::transaction(function () use ($member, $request, $mobile, $whatsapp, $email): void {
            $oldValues = $member->only(['mobile', 'whatsapp_number', 'email']);

            $member->update([
                'mobile' => $mobile,
                'whatsapp_number' => normalize_bd_phone($whatsapp) ?? $whatsapp,
                'email' => $email,
            ]);

            $request->user()->update([
                'phone' => $mobile,
                'email' => $email,
            ]);

            $this->auditLogService->log(
                'member.contact_updated',
                $member,
                "Member {$member->member_code} updated own mobile/contact details.",
                $oldValues,
                $member->only(['mobile', 'whatsapp_number', 'email'])
            );
        });

        return back()->with('success', 'Your mobile number, WhatsApp number, and email have been updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', 'Your login password has been updated securely.');
    }
}
