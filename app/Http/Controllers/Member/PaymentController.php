<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\MonthlyDue;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function index(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403);

        $payments = $member->payments()
            ->with(['monthlyDue', 'paymentMethod'])
            ->latest()
            ->paginate(15);

        $dues = $member->monthlyDues()->orderByDesc('due_month')->paginate(12, ['*'], 'dues_page');

        return view('member.payments.index', compact('member', 'payments', 'dues'));
    }

    public function create(Request $request): View
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403);

        $payableDues = $member->monthlyDues()
            ->whereIn('status', [MonthlyDue::STATUS_UNPAID, MonthlyDue::STATUS_PARTIAL, MonthlyDue::STATUS_OVERDUE])
            ->whereColumn('paid_amount', '<', 'amount')
            ->orderBy('due_month')
            ->get();

        $selectedDueId = (int) $request->query('due_id', $payableDues->first()?->id ?? 0);
        $methods = PaymentMethod::query()->active()->get();

        return view('member.payments.create', compact('member', 'payableDues', 'selectedDueId', 'methods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $member = $request->user()->member;
        abort_unless($member !== null, 403);

        $validated = $request->validate([
            'monthly_due_id' => ['required', 'integer', 'exists:monthly_dues,id'],
            'payment_method_id' => ['required', 'integer', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'sender_number' => ['nullable', 'string', 'max:30'],
            'sender_account' => ['nullable', 'string', 'max:80'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'payment_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'screenshot' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ]);

        $due = MonthlyDue::query()->findOrFail($validated['monthly_due_id']);
        Gate::authorize('pay', $due);

        $method = PaymentMethod::query()->active()->findOrFail($validated['payment_method_id']);

        if ($method->is_online) {
            try {
                $result = $this->paymentService->initiateOnlinePayment(
                    $member,
                    $due,
                    $method,
                    (float) $validated['amount'],
                    $request->user()->id
                );

                return redirect()->away($result['gateway_url']);
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', $e->getMessage());
            }
        }

        // Manual payment validation
        $request->validate([
            'reference_no' => ['required', 'string', 'min:4', 'max:100'],
            'sender_number' => ['required', 'string', 'min:6', 'max:30'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $screenshotPath = $request->hasFile('screenshot')
            ? $request->file('screenshot')->store('uploads/payment-proofs', 'public')
            : null;

        try {
            $payment = $this->paymentService->submitManualPayment(
                $member,
                $due,
                $method,
                [
                    'amount' => $validated['amount'],
                    'sender_number' => $validated['sender_number'],
                    'sender_account' => $validated['sender_account'] ?? null,
                    'reference_no' => $validated['reference_no'],
                    'payment_date' => $validated['payment_date'] ?? Carbon::today('Asia/Dhaka')->toDateString(),
                    'remarks' => $validated['remarks'] ?? null,
                ],
                $screenshotPath,
                $request->user()->id
            );
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('member.payments.index')
            ->with('success', "Manual payment {$payment->payment_number} submitted! Status is Pending until Admin verification.");
    }

    /**
     * Explicit local sandbox simulator ONLY available in APP_ENV=local when merchant keys aren't configured.
     */
    public function sandboxCheckout(Request $request, Payment $payment): View
    {
        abort_unless(app()->environment('local'), 404);
        Gate::authorize('view', $payment);
        $payment->load(['member', 'monthlyDue', 'paymentMethod']);

        return view('member.payments.sandbox-checkout', compact('payment'));
    }

    public function sandboxComplete(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(app()->environment('local'), 404);
        Gate::authorize('view', $payment);

        $action = $request->input('outcome', 'success');

        if ($action === 'success') {
            $this->paymentService->confirmVerifiedOnlinePayment(
                $payment,
                'verify',
                'SANDBOX-VAL-'.strtoupper(substr(md5($payment->transaction_id), 0, 10)),
                ['mode' => 'local_sandbox_test', 'status' => 'VALIDATED', 'amount' => (float) $payment->amount],
                true
            );

            return redirect()
                ->route('member.payments.index')
                ->with('success', "Sandbox payment {$payment->payment_number} verified and receipt generated!");
        }

        $status = $action === 'cancel' ? Payment::STATUS_CANCELLED : Payment::STATUS_FAILED;
        $this->paymentService->markOnlinePaymentAborted($payment, $status, ['mode' => 'local_sandbox_test', 'outcome' => $action]);

        return redirect()
            ->route('member.payments.index')
            ->with('warning', "Sandbox payment marked as {$status}.");
    }
}
