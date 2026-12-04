<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MonthlyDue;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DueService
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly WhatsAppService $whatsAppService
    ) {}

    /**
     * Generate monthly dues for all active members for the given YYYY-MM month.
     * Enforces uniqueness per (member_id, due_month) and skips existing dues.
     *
     * @return array{created:int, skipped:int, overdue_updated:int}
     */
    public function generateForMonth(string $dueMonth, ?int $actorId = null): array
    {
        $monthStart = Carbon::createFromFormat('Y-m', $dueMonth, 'Asia/Dhaka')->startOfMonth();
        $dueDay = max(1, min(28, (int) Setting::getValue('monthly_due_day', 10)));
        $dueDate = $monthStart->copy()->day($dueDay);

        $activeMembers = Member::query()
            ->where('status', Member::STATUS_ACTIVE)
            ->orderBy('id')
            ->get();

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($activeMembers, $dueMonth, $monthStart, $dueDate, &$created, &$skipped): void {
            foreach ($activeMembers as $member) {
                if ($member->joining_date && $member->joining_date->gt($monthStart->copy()->endOfMonth())) {
                    $skipped++;
                    continue;
                }

                $exists = MonthlyDue::query()
                    ->where('member_id', $member->id)
                    ->where('due_month', $dueMonth)
                    ->exists();

                if ($exists) {
                    $skipped++;
                    continue;
                }

                $initialStatus = $dueDate->lt(Carbon::today('Asia/Dhaka'))
                    ? MonthlyDue::STATUS_OVERDUE
                    : MonthlyDue::STATUS_UNPAID;

                MonthlyDue::query()->create([
                    'member_id' => $member->id,
                    'due_month' => $dueMonth,
                    'due_year' => $monthStart->year,
                    'due_month_num' => $monthStart->month,
                    'amount' => $member->monthly_deposit_amount,
                    'paid_amount' => 0,
                    'status' => $initialStatus,
                    'due_date' => $dueDate->toDateString(),
                ]);

                $created++;
            }
        });

        $overdueUpdated = $this->markOverdueDues();
        $overdueNotified = $this->whatsAppService->queueOverdueDueNotifications(true);

        if ($created > 0) {
            $this->auditLogService->log(
                'dues.generated',
                null,
                "Generated {$created} monthly due(s) for {$dueMonth} (skipped {$skipped}).",
                null,
                ['due_month' => $dueMonth, 'created' => $created, 'skipped' => $skipped],
                $actorId
            );
        }

        return [
            'created' => $created,
            'skipped' => $skipped,
            'overdue_updated' => $overdueUpdated,
            'overdue_notified' => $overdueNotified,
        ];
    }

    /**
     * Mark all past-due unpaid/partial dues as overdue and queue WhatsApp reminders.
     *
     * @return array{overdue_updated:int, overdue_notified:int}
     */
    public function processOverdueAndNotify(bool $respectAutoSetting = true): array
    {
        $overdueUpdated = $this->markOverdueDues();
        $overdueNotified = $this->whatsAppService->queueOverdueDueNotifications($respectAutoSetting);

        return [
            'overdue_updated' => $overdueUpdated,
            'overdue_notified' => $overdueNotified,
        ];
    }

    public function markOverdueDues(): int
    {
        return MonthlyDue::query()
            ->whereIn('status', [MonthlyDue::STATUS_UNPAID, MonthlyDue::STATUS_PARTIAL])
            ->whereDate('due_date', '<', Carbon::today('Asia/Dhaka')->toDateString())
            ->whereColumn('paid_amount', '<', 'amount')
            ->update(['status' => MonthlyDue::STATUS_OVERDUE]);
    }

    public function adjustDue(MonthlyDue $due, float $newAmount, string $status, ?string $notes, int $actorId): MonthlyDue
    {
        return DB::transaction(function () use ($due, $newAmount, $status, $notes, $actorId): MonthlyDue {
            $locked = MonthlyDue::query()->lockForUpdate()->findOrFail($due->id);

            $oldValues = [
                'amount' => (float) $locked->amount,
                'paid_amount' => (float) $locked->paid_amount,
                'status' => $locked->status,
                'notes' => $locked->notes,
            ];

            $resolvedStatus = $status;
            if ($resolvedStatus !== MonthlyDue::STATUS_WAIVED) {
                $paid = (float) $locked->paid_amount;
                if ($paid >= $newAmount && $newAmount > 0) {
                    $resolvedStatus = MonthlyDue::STATUS_PAID;
                } elseif ($paid > 0 && $paid < $newAmount) {
                    $resolvedStatus = MonthlyDue::STATUS_PARTIAL;
                } elseif ($locked->due_date->lt(Carbon::today('Asia/Dhaka'))) {
                    $resolvedStatus = MonthlyDue::STATUS_OVERDUE;
                } else {
                    $resolvedStatus = MonthlyDue::STATUS_UNPAID;
                }
            }

            $locked->update([
                'amount' => $newAmount,
                'status' => $resolvedStatus,
                'notes' => $notes,
                'paid_at' => $resolvedStatus === MonthlyDue::STATUS_PAID ? ($locked->paid_at ?? now()) : null,
            ]);

            $this->auditLogService->log(
                'due.adjusted',
                $locked,
                "Adjusted due {$locked->due_month} for {$locked->member->member_code}.",
                $oldValues,
                [
                    'amount' => (float) $locked->amount,
                    'paid_amount' => (float) $locked->paid_amount,
                    'status' => $locked->status,
                    'notes' => $locked->notes,
                ],
                $actorId
            );

            return $locked->fresh();
        });
    }
}
