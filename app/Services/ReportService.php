<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\FundTransaction;
use App\Models\Income;
use App\Models\Member;
use App\Models\MonthlyDue;
use App\Models\Payment;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    public function __construct(
        private readonly AccountingService $accountingService
    ) {}

    public function build(string $type, array $filters): array
    {
        $from = $filters['date_from'] ?? Carbon::now('Asia/Dhaka')->startOfMonth()->toDateString();
        $to = $filters['date_to'] ?? Carbon::now('Asia/Dhaka')->endOfMonth()->toDateString();
        $memberId = $filters['member_id'] ?? null;
        $methodId = $filters['payment_method_id'] ?? null;
        $status = $filters['status'] ?? null;
        $year = (int) ($filters['year'] ?? Carbon::now('Asia/Dhaka')->year);

        return match ($type) {
            'monthly_collection' => $this->monthlyCollectionReport($from, $to, $memberId, $methodId),
            'yearly_collection' => $this->yearlyCollectionReport($year, $memberId, $methodId),
            'member_wise_deposit' => $this->memberWiseDepositReport($memberId),
            'due_report' => $this->dueReport($memberId, $status),
            'pending_payment' => $this->pendingPaymentReport($from, $to, $memberId, $methodId),
            'payment_method' => $this->paymentMethodReport($from, $to),
            'income_report' => $this->incomeReport($from, $to),
            'expense_report' => $this->expenseReport($from, $to),
            'financial_summary' => $this->financialSummaryReport($from, $to),
            'member_statement' => $this->memberStatementReport($memberId, $from, $to),
            default => $this->monthlyCollectionReport($from, $to, $memberId, $methodId),
        };
    }

    public function exportPdf(string $type, array $filters): Response
    {
        $report = $this->build($type, $filters);

        $pdf = Pdf::loadView('pdf.report', [
            'report' => $report,
            'filters' => $filters,
            'samityName' => Setting::getValue('samity_name', config('samity.name')),
            'generatedAt' => Carbon::now('Asia/Dhaka')->format('d M Y, h:i A'),
        ])->setPaper('a4', 'landscape');

        return $pdf->download("smart-samity-{$type}-".now('Asia/Dhaka')->format('Ymd').'.pdf');
    }

    public function exportExcel(string $type, array $filters): StreamedResponse
    {
        $report = $this->build($type, $filters);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', Setting::getValue('samity_name', config('samity.name')));
        $sheet->setCellValue('A2', $report['title']);
        $sheet->setCellValue('A3', 'Generated: '.Carbon::now('Asia/Dhaka')->format('d M Y, h:i A'));

        $rowIndex = 5;
        $colIndex = 1;
        foreach ($report['columns'] as $header) {
            $sheet->setCellValue([$colIndex, $rowIndex], $header);
            $colIndex++;
        }

        $rowIndex++;
        foreach ($report['rows'] as $row) {
            $colIndex = 1;
            foreach ($row as $cell) {
                $sheet->setCellValue([$colIndex, $rowIndex], $cell);
                $colIndex++;
            }
            $rowIndex++;
        }

        if (! empty($report['totals'])) {
            $rowIndex++;
            foreach ($report['totals'] as $label => $val) {
                $sheet->setCellValue([1, $rowIndex], $label);
                $sheet->setCellValue([2, $rowIndex], $val);
                $rowIndex++;
            }
        }

        $filename = "smart-samity-{$type}-".now('Asia/Dhaka')->format('Ymd').'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function monthlyCollectionReport(string $from, string $to, ?string $memberId, ?string $methodId): array
    {
        $payments = Payment::query()
            ->with(['member', 'monthlyDue', 'paymentMethod'])
            ->where('status', Payment::STATUS_PAID)
            ->whereBetween('payment_date', [$from, $to])
            ->when($memberId, fn ($q) => $q->where('member_id', $memberId))
            ->when($methodId, fn ($q) => $q->where('payment_method_id', $methodId))
            ->orderByDesc('payment_date')
            ->get();

        $rows = $payments->map(fn (Payment $p) => [
            $p->payment_date->format('d M Y'),
            $p->payment_number,
            $p->member->member_code.' - '.$p->member->full_name,
            $p->monthlyDue ? format_due_month($p->monthlyDue->due_month) : '-',
            $p->paymentMethod->name,
            $p->transaction_id,
            number_format((float) $p->amount, 2, '.', ''),
        ])->all();

        return [
            'title' => "Monthly Collection Report ({$from} to {$to})",
            'columns' => ['Date', 'Payment No', 'Member', 'Due Month', 'Method', 'Transaction ID', 'Amount (BDT)'],
            'rows' => $rows,
            'totals' => [
                'Total Verified Collection' => format_bdt($payments->sum('amount')),
                'Total Transactions' => $payments->count(),
            ],
        ];
    }

    private function yearlyCollectionReport(int $year, ?string $memberId, ?string $methodId): array
    {
        $rows = [];
        $grandTotal = 0;

        for ($m = 1; $m <= 12; $m++) {
            $query = Payment::query()
                ->where('status', Payment::STATUS_PAID)
                ->whereYear('payment_date', $year)
                ->whereMonth('payment_date', $m)
                ->when($memberId, fn ($q) => $q->where('member_id', $memberId))
                ->when($methodId, fn ($q) => $q->where('payment_method_id', $methodId));

            $count = (clone $query)->count();
            $sum = (float) (clone $query)->sum('amount');
            $grandTotal += $sum;

            $rows[] = [
                Carbon::create($year, $m, 1)->format('F Y'),
                $count,
                number_format($sum, 2, '.', ''),
            ];
        }

        return [
            'title' => "Yearly Collection Report ({$year})",
            'columns' => ['Month', 'Verified Payments', 'Total Collected (BDT)'],
            'rows' => $rows,
            'totals' => [
                "Total Collected ({$year})" => format_bdt($grandTotal),
            ],
        ];
    }

    private function memberWiseDepositReport(?string $memberId): array
    {
        $members = Member::query()
            ->when($memberId, fn ($q) => $q->whereKey($memberId))
            ->orderBy('member_code')
            ->get();

        $rows = [];
        $totalDeposited = 0;
        $totalDue = 0;

        foreach ($members as $member) {
            $dep = $member->totalDeposited();
            $due = $member->totalOutstandingDue();
            $totalDeposited += $dep;
            $totalDue += $due;

            $rows[] = [
                $member->member_code,
                $member->full_name,
                ucfirst($member->status),
                number_format((float) $member->monthly_deposit_amount, 2, '.', ''),
                $member->totalPaidMonths(),
                number_format($dep, 2, '.', ''),
                number_format($due, 2, '.', ''),
            ];
        }

        return [
            'title' => 'Member-wise Deposit Summary Report',
            'columns' => ['Member ID', 'Full Name', 'Status', 'Monthly Rate', 'Paid Months', 'Total Deposited', 'Outstanding Due'],
            'rows' => $rows,
            'totals' => [
                'Total Deposited (All Listed)' => format_bdt($totalDeposited),
                'Total Outstanding Dues' => format_bdt($totalDue),
            ],
        ];
    }

    private function dueReport(?string $memberId, ?string $status): array
    {
        $dues = MonthlyDue::query()
            ->with('member')
            ->when($memberId, fn ($q) => $q->where('member_id', $memberId))
            ->when($status, fn ($q) => $q->where('status', $status), fn ($q) => $q->whereIn('status', [
                MonthlyDue::STATUS_UNPAID,
                MonthlyDue::STATUS_PARTIAL,
                MonthlyDue::STATUS_PENDING,
                MonthlyDue::STATUS_OVERDUE,
            ]))
            ->orderByDesc('due_month')
            ->get();

        $rows = $dues->map(fn (MonthlyDue $d) => [
            $d->member->member_code.' - '.$d->member->full_name,
            format_due_month($d->due_month),
            $d->due_date->format('d M Y'),
            number_format((float) $d->amount, 2, '.', ''),
            number_format((float) $d->paid_amount, 2, '.', ''),
            number_format($d->remainingAmount(), 2, '.', ''),
            ucfirst($d->status),
        ])->all();

        $totalRemaining = $dues->sum(fn (MonthlyDue $d) => $d->remainingAmount());

        return [
            'title' => 'Outstanding & Monthly Due Report',
            'columns' => ['Member', 'Month', 'Due Date', 'Due Amount', 'Paid', 'Remaining', 'Status'],
            'rows' => $rows,
            'totals' => [
                'Total Remaining Due' => format_bdt($totalRemaining),
                'Records' => $dues->count(),
            ],
        ];
    }

    private function pendingPaymentReport(string $from, string $to, ?string $memberId, ?string $methodId): array
    {
        $payments = Payment::query()
            ->with(['member', 'monthlyDue', 'paymentMethod'])
            ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_PROCESSING])
            ->whereBetween('payment_date', [$from, $to])
            ->when($memberId, fn ($q) => $q->where('member_id', $memberId))
            ->when($methodId, fn ($q) => $q->where('payment_method_id', $methodId))
            ->orderByDesc('created_at')
            ->get();

        $rows = $payments->map(fn (Payment $p) => [
            $p->payment_date->format('d M Y'),
            $p->payment_number,
            $p->member->member_code.' - '.$p->member->full_name,
            $p->paymentMethod->name,
            $p->reference_no ?: $p->transaction_id,
            number_format((float) $p->amount, 2, '.', ''),
            ucfirst($p->status),
        ])->all();

        return [
            'title' => 'Pending Payment Verification Report',
            'columns' => ['Date', 'Payment No', 'Member', 'Method', 'Reference / TrxID', 'Amount (BDT)', 'Status'],
            'rows' => $rows,
            'totals' => [
                'Total Pending Amount (Not Counted in Balance)' => format_bdt($payments->sum('amount')),
                'Pending Count' => $payments->count(),
            ],
        ];
    }

    private function paymentMethodReport(string $from, string $to): array
    {
        $rows = Payment::query()
            ->selectRaw('payment_method_id, COUNT(*) as tx_count, SUM(amount) as total_amount')
            ->with('paymentMethod')
            ->where('status', Payment::STATUS_PAID)
            ->whereBetween('payment_date', [$from, $to])
            ->groupBy('payment_method_id')
            ->get()
            ->map(fn ($item) => [
                $item->paymentMethod?->name ?? 'Unknown',
                ucfirst($item->paymentMethod?->type ?? '-'),
                $item->tx_count,
                number_format((float) $item->total_amount, 2, '.', ''),
            ])->all();

        $total = array_sum(array_map(fn ($r) => (float) $r[3], $rows));

        return [
            'title' => "Payment Method Breakdown ({$from} to {$to})",
            'columns' => ['Payment Method', 'Type', 'Verified Transactions', 'Total Amount (BDT)'],
            'rows' => $rows,
            'totals' => [
                'Total Verified' => format_bdt($total),
            ],
        ];
    }

    private function incomeReport(string $from, string $to): array
    {
        $transactions = FundTransaction::query()
            ->where('type', FundTransaction::TYPE_INCOME)
            ->whereBetween('transaction_date', [$from, $to])
            ->orderByDesc('transaction_date')
            ->get();

        $categories = config('samity.income_categories');

        $rows = $transactions->map(fn (FundTransaction $t) => [
            $t->transaction_date->format('d M Y'),
            $t->voucher_no,
            $categories[$t->category] ?? ucfirst(str_replace('_', ' ', $t->category)),
            $t->description,
            number_format((float) $t->amount, 2, '.', ''),
        ])->all();

        return [
            'title' => "Verified Income Report ({$from} to {$to})",
            'columns' => ['Date', 'Voucher No', 'Category', 'Description', 'Amount (BDT)'],
            'rows' => $rows,
            'totals' => [
                'Total Verified Income (Period)' => format_bdt($transactions->sum('amount')),
            ],
        ];
    }

    private function expenseReport(string $from, string $to): array
    {
        $expenses = Expense::query()
            ->whereBetween('expense_date', [$from, $to])
            ->orderByDesc('expense_date')
            ->get();

        $categories = config('samity.expense_categories');

        $rows = $expenses->map(fn (Expense $e) => [
            $e->expense_date->format('d M Y'),
            $e->expense_no,
            $categories[$e->category] ?? ucfirst(str_replace('_', ' ', $e->category)),
            $e->title,
            number_format((float) $e->amount, 2, '.', ''),
        ])->all();

        return [
            'title' => "Expense Report ({$from} to {$to})",
            'columns' => ['Date', 'Expense No', 'Category', 'Title', 'Amount (BDT)'],
            'rows' => $rows,
            'totals' => [
                'Total Expenses (Period)' => format_bdt($expenses->sum('amount')),
            ],
        ];
    }

    private function financialSummaryReport(string $from, string $to): array
    {
        $periodDeposits = (float) FundTransaction::query()
            ->where('type', FundTransaction::TYPE_INCOME)
            ->where('category', 'monthly_deposit')
            ->whereBetween('transaction_date', [$from, $to])
            ->sum('amount');

        $periodOtherIncome = (float) FundTransaction::query()
            ->where('type', FundTransaction::TYPE_INCOME)
            ->where('category', '!=', 'monthly_deposit')
            ->whereBetween('transaction_date', [$from, $to])
            ->sum('amount');

        $periodExpenses = (float) FundTransaction::query()
            ->where('type', FundTransaction::TYPE_EXPENSE)
            ->whereBetween('transaction_date', [$from, $to])
            ->sum('amount');

        $periodNet = $periodDeposits + $periodOtherIncome - $periodExpenses;

        $rows = [
            ['Verified Monthly Deposits (Period)', 'Income', number_format($periodDeposits, 2, '.', '')],
            ['Other Verified Income (Period)', 'Income', number_format($periodOtherIncome, 2, '.', '')],
            ['Total Verified Income (Period)', 'Income Subtotal', number_format($periodDeposits + $periodOtherIncome, 2, '.', '')],
            ['Total Operating Expenses (Period)', 'Expense', number_format($periodExpenses, 2, '.', '')],
            ['Net Surplus / Deficit (Period)', 'Net', number_format($periodNet, 2, '.', '')],
            ['Cumulative Verified Income (All Time)', 'All Time', number_format($this->accountingService->verifiedTotalIncome(), 2, '.', '')],
            ['Cumulative Total Expenses (All Time)', 'All Time', number_format($this->accountingService->totalExpenses(), 2, '.', '')],
            ['Current Available Samity Balance', 'Balance', number_format($this->accountingService->availableBalance(), 2, '.', '')],
        ];

        return [
            'title' => "Financial Summary & Profit/Loss Statement ({$from} to {$to})",
            'columns' => ['Line Item', 'Classification', 'Amount (BDT)'],
            'rows' => $rows,
            'totals' => [
                'Available Samity Balance' => format_bdt($this->accountingService->availableBalance()),
            ],
        ];
    }

    private function memberStatementReport(?string $memberId, string $from, string $to): array
    {
        $member = $memberId
            ? Member::query()->find($memberId)
            : Member::query()->orderBy('member_code')->first();

        if (! $member) {
            return [
                'title' => 'Individual Member Statement',
                'columns' => ['Date', 'Payment No', 'Month', 'Method', 'Transaction ID', 'Status', 'Amount (BDT)'],
                'rows' => [],
                'totals' => [],
            ];
        }

        $payments = Payment::query()
            ->with(['monthlyDue', 'paymentMethod'])
            ->where('member_id', $member->id)
            ->whereBetween('payment_date', [$from, $to])
            ->orderByDesc('payment_date')
            ->get();

        $rows = $payments->map(fn (Payment $p) => [
            $p->payment_date->format('d M Y'),
            $p->payment_number,
            $p->monthlyDue ? format_due_month($p->monthlyDue->due_month) : '-',
            $p->paymentMethod->name,
            $p->transaction_id,
            ucfirst($p->status),
            number_format((float) $p->amount, 2, '.', ''),
        ])->all();

        return [
            'title' => "Member Statement: {$member->member_code} - {$member->full_name} ({$from} to {$to})",
            'columns' => ['Date', 'Payment No', 'Month', 'Method', 'Transaction ID', 'Status', 'Amount (BDT)'],
            'rows' => $rows,
            'totals' => [
                'Total Verified Deposited (All Time)' => format_bdt($member->totalDeposited()),
                'Current Outstanding Due' => format_bdt($member->totalOutstandingDue()),
            ],
        ];
    }
}
