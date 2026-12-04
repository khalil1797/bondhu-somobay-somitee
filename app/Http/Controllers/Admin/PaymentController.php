<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\PaymentService;
use App\Services\ReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly ReceiptService $receiptService
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        $methodId = $request->query('payment_method_id', '');
        $memberId = $request->query('member_id', '');
        $search = trim((string) $request->query('search', ''));

        $payments = Payment::query()
            ->with(['member', 'monthlyDue', 'paymentMethod'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($methodId !== '', fn ($q) => $q->where('payment_method_id', $methodId))
            ->when($memberId !== '', fn ($q) => $q->where('member_id', $memberId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('payment_number', 'like', "%{$search}%")
                        ->orWhere('transaction_id', 'like', "%{$search}%")
                        ->orWhere('reference_no', 'like', "%{$search}%")
                        ->orWhere('sender_number', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $methods = PaymentMethod::query()->orderBy('sort_order')->get();
        $members = Member::query()->orderBy('member_code')->get(['id', 'member_code', 'full_name']);
        $pendingCount = Payment::query()->where('status', Payment::STATUS_PENDING)->count();

        return view('admin.payments.index', compact('payments', 'methods', 'members', 'status', 'methodId', 'memberId', 'search', 'pendingCount'));
    }

    public function show(Payment $payment): View
    {
        $payment->load(['member', 'monthlyDue', 'paymentMethod', 'transactions', 'verifiedBy', 'notificationLogs']);

        return view('admin.payments.show', compact('payment'));
    }

    public function approve(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->paymentService->approveManualPayment($payment, $request->user()->id, $validated['remarks'] ?? null);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payment {$payment->payment_number} approved! Due updated, ledger credited, and WhatsApp notification queued.");
    }

    public function reject(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->paymentService->rejectManualPayment($payment, $request->user()->id, $validated['rejection_reason']);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payment {$payment->payment_number} rejected and monthly due restored.");
    }

    public function receipt(Payment $payment): Response
    {
        return $this->receiptService->downloadPdf($payment);
    }
}
