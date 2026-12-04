<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\FundTransaction;
use App\Models\Member;
use App\Models\Payment;
use App\Services\AccountingService;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AccountingService $accountingService
    ) {}

    public function index(): View
    {
        $summary = [
            'total_members' => Member::query()->count(),
            'active_members' => Member::query()->where('status', Member::STATUS_ACTIVE)->count(),
            'total_deposits' => $this->accountingService->totalDeposits(),
            'current_month_collection' => $this->accountingService->currentMonthCollection(),
            'total_due' => $this->accountingService->totalOutstandingDues(),
            'pending_payments_count' => Payment::query()->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_PROCESSING])->count(),
            'pending_payments_amount' => $this->accountingService->pendingPaymentsTotal(),
            'total_expenses' => $this->accountingService->totalExpenses(),
            'available_balance' => $this->accountingService->availableBalance(),
        ];

        // 6-month chart data (Asia/Dhaka)
        $chartLabels = [];
        $depositSeries = [];
        $incomeSeries = [];
        $expenseSeries = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now('Asia/Dhaka')->subMonths($i);
            $chartLabels[] = $month->format('M Y');

            $depositSeries[] = (float) Payment::query()
                ->where('status', Payment::STATUS_PAID)
                ->whereYear('payment_date', $month->year)
                ->whereMonth('payment_date', $month->month)
                ->sum('amount');

            $incomeSeries[] = (float) FundTransaction::query()
                ->where('type', FundTransaction::TYPE_INCOME)
                ->whereYear('transaction_date', $month->year)
                ->whereMonth('transaction_date', $month->month)
                ->sum('amount');

            $expenseSeries[] = (float) FundTransaction::query()
                ->where('type', FundTransaction::TYPE_EXPENSE)
                ->whereYear('transaction_date', $month->year)
                ->whereMonth('transaction_date', $month->month)
                ->sum('amount');
        }

        $methodDistribution = Payment::query()
            ->selectRaw('payment_channel, SUM(amount) as total')
            ->where('status', Payment::STATUS_PAID)
            ->groupBy('payment_channel')
            ->get();

        $topMembers = Member::query()
            ->where('status', Member::STATUS_ACTIVE)
            ->withSum(['payments as total_paid' => fn ($q) => $q->where('status', Payment::STATUS_PAID)], 'amount')
            ->orderByDesc('total_paid')
            ->limit(8)
            ->get();

        $recentPayments = Payment::query()
            ->with(['member', 'monthlyDue', 'paymentMethod'])
            ->latest()
            ->limit(6)
            ->get();

        $pendingApprovals = Payment::query()
            ->with(['member', 'monthlyDue', 'paymentMethod'])
            ->where('status', Payment::STATUS_PENDING)
            ->latest()
            ->limit(6)
            ->get();

        $recentMembers = Member::query()->latest()->limit(5)->get();
        $recentExpenses = Expense::query()->latest('expense_date')->limit(5)->get();

        return view('admin.dashboard', compact(
            'summary',
            'chartLabels',
            'depositSeries',
            'incomeSeries',
            'expenseSeries',
            'methodDistribution',
            'topMembers',
            'recentPayments',
            'pendingApprovals',
            'recentMembers',
            'recentExpenses'
        ));
    }
}
