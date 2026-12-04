<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MonthlyDue;
use App\Services\DueService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MonthlyDueController extends Controller
{
    public function __construct(
        private readonly DueService $dueService
    ) {}

    public function index(Request $request): View
    {
        $dueMonth = $request->query('due_month', '');
        $status = $request->query('status', '');
        $memberId = $request->query('member_id', '');

        $dues = MonthlyDue::query()
            ->with('member')
            ->when($dueMonth !== '', fn ($q) => $q->where('due_month', $dueMonth))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($memberId !== '', fn ($q) => $q->where('member_id', $memberId))
            ->orderByDesc('due_month')
            ->orderBy('member_id')
            ->paginate(20)
            ->withQueryString();

        $members = Member::query()->orderBy('member_code')->get(['id', 'member_code', 'full_name']);
        $currentMonth = Carbon::now('Asia/Dhaka')->format('Y-m');

        return view('admin.dues.index', compact('dues', 'members', 'dueMonth', 'status', 'memberId', 'currentMonth'));
    }

    public function generate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'due_month' => ['required', 'date_format:Y-m'],
        ]);

        $result = $this->dueService->generateForMonth($validated['due_month'], $request->user()->id);

        return back()->with(
            'success',
            "Month {$validated['due_month']}: Created {$result['created']} due(s), skipped {$result['skipped']}, marked {$result['overdue_updated']} overdue, queued {$result['overdue_notified']} WhatsApp reminder(s)."
        );
    }

    public function processOverdue(): RedirectResponse
    {
        $result = $this->dueService->processOverdueAndNotify(false);

        return back()->with(
            'success',
            "Checked overdue dues: marked {$result['overdue_updated']} overdue and queued {$result['overdue_notified']} WhatsApp reminder(s)."
        );
    }

    public function adjust(Request $request, MonthlyDue $due): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'status' => ['required', Rule::in([
                MonthlyDue::STATUS_UNPAID,
                MonthlyDue::STATUS_PARTIAL,
                MonthlyDue::STATUS_PAID,
                MonthlyDue::STATUS_OVERDUE,
                MonthlyDue::STATUS_WAIVED,
            ])],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        $this->dueService->adjustDue(
            $due,
            (float) $validated['amount'],
            $validated['status'],
            $validated['notes'],
            $request->user()->id
        );

        return back()->with('success', "Monthly due {$due->due_month} for {$due->member->member_code} adjusted and logged in audit trail.");
    }
}
