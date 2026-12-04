<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403, 'No member profile is linked to this account.');

        $summary = [
            'monthly_deposit' => (float) $member->monthly_deposit_amount,
            'total_deposited' => $member->totalDeposited(),
            'paid_months' => $member->totalPaidMonths(),
            'outstanding_due' => $member->totalOutstandingDue(),
            'latest_payment' => $member->payments()->with('paymentMethod')->latest()->first(),
        ];

        $dues = $member->monthlyDues()->orderByDesc('due_month')->take(12)->get();
        $recentPayments = $member->payments()->with(['monthlyDue', 'paymentMethod'])->latest()->take(8)->get();
        $notifications = $member->notificationLogs()->latest()->take(6)->get();

        return view('member.dashboard', compact('member', 'summary', 'dues', 'recentPayments', 'notifications'));
    }
}
