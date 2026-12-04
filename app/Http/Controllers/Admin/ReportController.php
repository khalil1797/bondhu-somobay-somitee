<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService
    ) {}

    public function index(Request $request): View
    {
        $type = (string) $request->query('type', 'monthly_collection');
        $filters = [
            'date_from' => $request->query('date_from', Carbon::now('Asia/Dhaka')->startOfMonth()->toDateString()),
            'date_to' => $request->query('date_to', Carbon::now('Asia/Dhaka')->endOfMonth()->toDateString()),
            'member_id' => $request->query('member_id', ''),
            'payment_method_id' => $request->query('payment_method_id', ''),
            'status' => $request->query('status', ''),
            'year' => $request->query('year', (string) Carbon::now('Asia/Dhaka')->year),
        ];

        $report = $this->reportService->build($type, $filters);
        $members = Member::query()->orderBy('member_code')->get(['id', 'member_code', 'full_name']);
        $methods = PaymentMethod::query()->orderBy('sort_order')->get(['id', 'name']);

        $reportTypes = [
            'monthly_collection' => 'Monthly Collection Report',
            'yearly_collection' => 'Yearly Collection Report',
            'member_wise_deposit' => 'Member-wise Deposit Report',
            'due_report' => 'Due Report',
            'pending_payment' => 'Pending Payment Report',
            'payment_method' => 'Payment Method Report',
            'income_report' => 'Income Report',
            'expense_report' => 'Expense Report',
            'financial_summary' => 'Profit/Loss & Financial Summary',
            'member_statement' => 'Individual Member Statement',
        ];

        return view('admin.reports.index', compact('type', 'filters', 'report', 'members', 'methods', 'reportTypes'));
    }

    public function exportPdf(Request $request): Response
    {
        $type = (string) $request->query('type', 'monthly_collection');

        return $this->reportService->exportPdf($type, $request->all());
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $type = (string) $request->query('type', 'monthly_collection');

        return $this->reportService->exportExcel($type, $request->all());
    }
}
