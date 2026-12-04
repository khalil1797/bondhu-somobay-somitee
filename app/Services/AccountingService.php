<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\FundTransaction;
use App\Models\Income;
use App\Models\MonthlyDue;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AccountingService
{
    public function verifiedTotalIncome(): float
    {
        return (float) FundTransaction::query()
            ->where('type', FundTransaction::TYPE_INCOME)
            ->sum('amount');
    }

    public function totalDeposits(): float
    {
        return (float) Payment::query()
            ->where('status', Payment::STATUS_PAID)
            ->sum('amount');
    }

    public function currentMonthCollection(): float
    {
        $now = Carbon::now('Asia/Dhaka');

        return (float) Payment::query()
            ->where('status', Payment::STATUS_PAID)
            ->whereYear('paid_at', $now->year)
            ->whereMonth('paid_at', $now->month)
            ->sum('amount');
    }

    public function totalExpenses(): float
    {
        return (float) FundTransaction::query()
            ->where('type', FundTransaction::TYPE_EXPENSE)
            ->sum('amount');
    }

    public function availableBalance(): float
    {
        return round($this->verifiedTotalIncome() - $this->totalExpenses(), 2);
    }

    public function totalOutstandingDues(): float
    {
        return (float) MonthlyDue::query()
            ->whereIn('status', [
                MonthlyDue::STATUS_UNPAID,
                MonthlyDue::STATUS_PARTIAL,
                MonthlyDue::STATUS_PENDING,
                MonthlyDue::STATUS_OVERDUE,
            ])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total_due')
            ->value('total_due');
    }

    public function pendingPaymentsTotal(): float
    {
        return (float) Payment::query()
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_PROCESSING])
            ->sum('amount');
    }

    /**
     * Record verified payment into immutable fund ledger (idempotent via unique payment_id).
     */
    public function recordPaymentIncome(Payment $payment, ?int $actorId = null): FundTransaction
    {
        if (! $payment->isPaid()) {
            throw new \RuntimeException('Only verified/paid payments can be posted to the financial ledger.');
        }

        return DB::transaction(function () use ($payment, $actorId): FundTransaction {
            $existing = FundTransaction::query()
                ->where('payment_id', $payment->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            $monthText = $payment->monthlyDue
                ? $payment->monthlyDue->due_month
                : Carbon::parse($payment->payment_date)->format('Y-m');

            return FundTransaction::query()->create([
                'voucher_no' => $this->nextVoucherNumber('VCH'),
                'type' => FundTransaction::TYPE_INCOME,
                'category' => 'monthly_deposit',
                'amount' => $payment->amount,
                'transaction_date' => $payment->paid_at?->toDateString() ?? $payment->payment_date->toDateString(),
                'description' => "Monthly Deposit ({$monthText}) - {$payment->member->member_code} ({$payment->member->full_name}) [{$payment->transaction_id}]",
                'member_id' => $payment->member_id,
                'payment_id' => $payment->id,
                'created_by' => $actorId,
            ]);
        });
    }

    public function syncIncomeLedger(Income $income, ?int $actorId = null): FundTransaction
    {
        return FundTransaction::query()->updateOrCreate(
            ['income_id' => $income->id],
            [
                'voucher_no' => $income->fundTransaction?->voucher_no ?? $this->nextVoucherNumber('VCH'),
                'type' => FundTransaction::TYPE_INCOME,
                'category' => $income->category,
                'amount' => $income->amount,
                'transaction_date' => $income->income_date->toDateString(),
                'description' => $income->title.($income->description ? ' - '.$income->description : ''),
                'attachment_path' => $income->attachment_path,
                'created_by' => $income->fundTransaction?->created_by ?? $actorId,
                'updated_by' => $actorId,
            ]
        );
    }

    public function syncExpenseLedger(Expense $expense, ?int $actorId = null): FundTransaction
    {
        return FundTransaction::query()->updateOrCreate(
            ['expense_id' => $expense->id],
            [
                'voucher_no' => $expense->fundTransaction?->voucher_no ?? $this->nextVoucherNumber('VCH'),
                'type' => FundTransaction::TYPE_EXPENSE,
                'category' => $expense->category,
                'amount' => $expense->amount,
                'transaction_date' => $expense->expense_date->toDateString(),
                'description' => $expense->title.($expense->description ? ' - '.$expense->description : ''),
                'attachment_path' => $expense->attachment_path,
                'created_by' => $expense->fundTransaction?->created_by ?? $actorId,
                'updated_by' => $actorId,
            ]
        );
    }

    public function nextVoucherNumber(string $prefix = 'VCH'): string
    {
        $ym = Carbon::now('Asia/Dhaka')->format('Ym');
        $count = FundTransaction::withTrashed()->where('voucher_no', 'like', "{$prefix}-{$ym}-%")->count() + 1;

        do {
            $candidate = sprintf('%s-%s-%04d', $prefix, $ym, $count);
            $count++;
        } while (FundTransaction::withTrashed()->where('voucher_no', $candidate)->exists());

        return $candidate;
    }
}
