<?php

namespace App\Services;

use App\Models\Member;
use App\Models\MonthlyDue;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly AccountingService $accountingService,
        private readonly WhatsAppService $whatsAppService,
        private readonly AuditLogService $auditLogService,
        private readonly SSLCommerzService $sslCommerzService,
        private readonly BkashService $bkashService,
        private readonly NagadService $nagadService,
    ) {}

    public function submitManualPayment(
        Member $member,
        MonthlyDue $due,
        PaymentMethod $method,
        array $data,
        ?string $screenshotPath,
        int $actorId
    ): Payment {
        if ($method->is_online) {
            throw new \InvalidArgumentException('Selected payment method is an online gateway, not a manual method.');
        }

        if ($due->member_id !== $member->id || ! $due->isPayable()) {
            throw new \RuntimeException('This monthly due is not payable.');
        }

        $payableAmount = (float) $data['amount'];
        $remaining = $due->remainingAmount();
        if ($payableAmount <= 0 || $payableAmount > $remaining) {
            throw new \RuntimeException('Payment amount must be greater than 0 and cannot exceed remaining due ('.format_bdt($remaining).').');
        }

        return DB::transaction(function () use ($member, $due, $method, $data, $screenshotPath, $actorId, $payableAmount): Payment {
            $lockedDue = MonthlyDue::query()->lockForUpdate()->findOrFail($due->id);

            $hasPending = Payment::query()
                ->where('monthly_due_id', $lockedDue->id)
                ->whereIn('status', [Payment::STATUS_PENDING, Payment::STATUS_PROCESSING])
                ->exists();

            if ($hasPending) {
                throw new \RuntimeException('A pending payment already exists for this month. Please wait for verification.');
            }

            $tranId = 'MAN-'.Carbon::now('Asia/Dhaka')->format('YmdHis').'-'.strtoupper(Str::random(6));

            $payment = Payment::query()->create([
                'payment_number' => $this->nextPaymentNumber(),
                'member_id' => $member->id,
                'monthly_due_id' => $lockedDue->id,
                'payment_method_id' => $method->id,
                'payment_channel' => $method->channel,
                'payment_mode' => 'manual',
                'transaction_id' => $tranId,
                'sender_number' => $data['sender_number'] ?? null,
                'sender_account' => $data['sender_account'] ?? null,
                'reference_no' => trim((string) $data['reference_no']),
                'amount' => $payableAmount,
                'currency' => 'BDT',
                'payment_date' => $data['payment_date'],
                'screenshot_path' => $screenshotPath,
                'status' => Payment::STATUS_PENDING,
                'remarks' => $data['remarks'] ?? null,
                'submitted_by' => $actorId,
            ]);

            $lockedDue->update(['status' => MonthlyDue::STATUS_PENDING]);

            PaymentTransaction::query()->create([
                'payment_id' => $payment->id,
                'gateway' => $method->channel,
                'transaction_id' => $payment->transaction_id,
                'event_type' => 'manual_submit',
                'status' => 'PENDING',
                'amount' => $payment->amount,
                'currency' => 'BDT',
                'request_payload' => [
                    'reference_no' => $payment->reference_no,
                    'sender_number' => $payment->sender_number,
                    'payment_date' => $payment->payment_date->toDateString(),
                ],
                'ip_address' => request()?->ip(),
                'is_verified' => false,
            ]);

            $this->auditLogService->log(
                'payment.manual_submitted',
                $payment,
                "Manual payment {$payment->payment_number} submitted by {$member->member_code} ({$method->name}).",
                null,
                ['amount' => (float) $payment->amount, 'reference_no' => $payment->reference_no],
                $actorId
            );

            return $payment;
        });
    }

    /**
     * Initiate an online gateway payment (SSLCommerz, Official bKash, Official Nagad).
     *
     * @return array{payment:Payment, gateway_url:string, is_local_sandbox_fallback?:bool}
     */
    public function initiateOnlinePayment(
        Member $member,
        MonthlyDue $due,
        PaymentMethod $method,
        float $amount,
        int $actorId
    ): array {
        if (! $method->is_online) {
            throw new \InvalidArgumentException('Selected method is not an online payment gateway.');
        }

        if ($due->member_id !== $member->id || ! $due->isPayable()) {
            throw new \RuntimeException('This monthly due is not eligible for payment.');
        }

        $remaining = $due->remainingAmount();
        if ($amount <= 0 || $amount > $remaining) {
            throw new \RuntimeException('Invalid payment amount.');
        }

        $payment = DB::transaction(function () use ($member, $due, $method, $amount, $actorId): Payment {
            $tranId = 'SS'.Carbon::now('Asia/Dhaka')->format('YmdHis').strtoupper(Str::random(6));

            return Payment::query()->create([
                'payment_number' => $this->nextPaymentNumber(),
                'member_id' => $member->id,
                'monthly_due_id' => $due->id,
                'payment_method_id' => $method->id,
                'payment_channel' => $method->channel,
                'payment_mode' => 'online',
                'transaction_id' => $tranId,
                'amount' => $amount,
                'currency' => 'BDT',
                'payment_date' => Carbon::today('Asia/Dhaka')->toDateString(),
                'status' => Payment::STATUS_PROCESSING,
                'remarks' => 'Online deposit for '.format_due_month($due->due_month),
                'submitted_by' => $actorId,
            ]);
        });

        try {
            $gatewayResult = match ($method->code) {
                'sslcommerz' => $this->sslCommerzService->initiate($payment),
                'bkash_api' => $this->bkashService->initiate($payment),
                'nagad_api' => $this->nagadService->initiate($payment),
                default => throw new \RuntimeException("Unsupported online gateway: {$method->code}"),
            };

            if (! empty($gatewayResult['payment_id'])) {
                $payment->update(['gateway_val_id' => $gatewayResult['payment_id']]);
            }

            PaymentTransaction::query()->create([
                'payment_id' => $payment->id,
                'gateway' => $method->channel,
                'transaction_id' => $payment->transaction_id,
                'event_type' => 'initiate',
                'status' => 'INITIATED',
                'amount' => $payment->amount,
                'currency' => 'BDT',
                'request_payload' => $gatewayResult['request_payload'] ?? [],
                'response_payload' => $gatewayResult['response_payload'] ?? [],
                'ip_address' => request()?->ip(),
                'is_verified' => false,
            ]);

            return [
                'payment' => $payment,
                'gateway_url' => $gatewayResult['gateway_url'],
            ];
        } catch (\Throwable $e) {
            // In local development, if merchant keys are not configured yet, route to explicit sandbox checkout simulator
            if (app()->environment('local') && str_contains($e->getMessage(), 'not configured')) {
                PaymentTransaction::query()->create([
                    'payment_id' => $payment->id,
                    'gateway' => $method->channel,
                    'transaction_id' => $payment->transaction_id,
                    'event_type' => 'initiate',
                    'status' => 'LOCAL_SANDBOX_CHECKOUT',
                    'amount' => $payment->amount,
                    'currency' => 'BDT',
                    'response_payload' => ['note' => $e->getMessage()],
                    'ip_address' => request()?->ip(),
                    'is_verified' => false,
                ]);

                return [
                    'payment' => $payment,
                    'gateway_url' => route('member.payments.sandbox-checkout', $payment),
                    'is_local_sandbox_fallback' => true,
                ];
            }

            $payment->update([
                'status' => Payment::STATUS_FAILED,
                'rejection_reason' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Confirm an online payment ONLY after server-side gateway verification.
     * Idempotent under duplicate callbacks/webhooks via lockForUpdate().
     */
    public function confirmVerifiedOnlinePayment(
        Payment $payment,
        string $eventType,
        string $gatewayTranId,
        array $gatewayPayload,
        bool $isVerified
    ): Payment {
        return DB::transaction(function () use ($payment, $eventType, $gatewayTranId, $gatewayPayload, $isVerified): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            PaymentTransaction::query()->create([
                'payment_id' => $locked->id,
                'gateway' => $locked->payment_channel,
                'transaction_id' => $locked->transaction_id,
                'gateway_tran_id' => $gatewayTranId,
                'event_type' => $eventType,
                'status' => $isVerified ? 'VERIFIED' : 'VERIFICATION_FAILED',
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'response_payload' => $gatewayPayload,
                'ip_address' => request()?->ip(),
                'is_verified' => $isVerified,
            ]);

            // Prevent duplicate accounting on repeated callbacks / IPNs
            if ($locked->isPaid()) {
                return $locked;
            }

            if (! $isVerified) {
                $locked->update([
                    'status' => Payment::STATUS_FAILED,
                    'rejection_reason' => 'Gateway server verification failed or amount/currency mismatch.',
                ]);

                return $locked;
            }

            $locked->update([
                'status' => Payment::STATUS_PAID,
                'gateway_val_id' => $gatewayTranId,
                'receipt_number' => $locked->receipt_number ?: $this->nextReceiptNumber(),
                'verified_at' => now(),
                'paid_at' => now(),
            ]);

            $this->applyPaymentToDue($locked);
            $this->accountingService->recordPaymentIncome($locked);
            $this->auditLogService->log(
                'payment.gateway_verified',
                $locked,
                "Online payment {$locked->payment_number} verified via {$locked->payment_channel}.",
                null,
                ['gateway_tran_id' => $gatewayTranId, 'amount' => (float) $locked->amount]
            );

            $this->whatsAppService->queuePaymentNotifications($locked);

            return $locked->fresh();
        });
    }

    public function markOnlinePaymentAborted(Payment $payment, string $status, array $payload = []): Payment
    {
        return DB::transaction(function () use ($payment, $status, $payload): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->isPaid()) {
                return $locked;
            }

            $targetStatus = $status === Payment::STATUS_CANCELLED
                ? Payment::STATUS_CANCELLED
                : Payment::STATUS_FAILED;

            $locked->update(['status' => $targetStatus]);

            PaymentTransaction::query()->create([
                'payment_id' => $locked->id,
                'gateway' => $locked->payment_channel,
                'transaction_id' => $locked->transaction_id,
                'event_type' => 'callback',
                'status' => strtoupper($targetStatus),
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'response_payload' => $payload,
                'ip_address' => request()?->ip(),
                'is_verified' => false,
            ]);

            return $locked;
        });
    }

    public function approveManualPayment(Payment $payment, int $adminId, ?string $remarks = null): Payment
    {
        return DB::transaction(function () use ($payment, $adminId, $remarks): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->isPaid()) {
                return $locked;
            }

            if (! $locked->isPending()) {
                throw new \RuntimeException('Only pending payments can be approved.');
            }

            $locked->update([
                'status' => Payment::STATUS_PAID,
                'receipt_number' => $locked->receipt_number ?: $this->nextReceiptNumber(),
                'verified_by' => $adminId,
                'verified_at' => now(),
                'paid_at' => now(),
                'remarks' => $remarks ?: $locked->remarks,
            ]);

            PaymentTransaction::query()->create([
                'payment_id' => $locked->id,
                'gateway' => $locked->payment_channel,
                'transaction_id' => $locked->transaction_id,
                'gateway_tran_id' => $locked->reference_no,
                'event_type' => 'manual_approve',
                'status' => 'APPROVED',
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'response_payload' => ['approved_by' => $adminId, 'remarks' => $remarks],
                'ip_address' => request()?->ip(),
                'is_verified' => true,
            ]);

            $this->applyPaymentToDue($locked);
            $this->accountingService->recordPaymentIncome($locked, $adminId);

            $this->auditLogService->log(
                'payment.manual_approved',
                $locked,
                "Admin approved manual payment {$locked->payment_number} ({$locked->member->member_code}).",
                ['status' => Payment::STATUS_PENDING],
                ['status' => Payment::STATUS_PAID, 'receipt_number' => $locked->receipt_number],
                $adminId
            );

            $this->whatsAppService->queuePaymentNotifications($locked);

            return $locked->fresh();
        });
    }

    public function rejectManualPayment(Payment $payment, int $adminId, string $reason): Payment
    {
        return DB::transaction(function () use ($payment, $adminId, $reason): Payment {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($locked->isPaid()) {
                throw new \RuntimeException('Cannot reject an already verified/paid payment.');
            }

            if (! $locked->isPending()) {
                throw new \RuntimeException('Only pending payments can be rejected.');
            }

            $locked->update([
                'status' => Payment::STATUS_REJECTED,
                'rejection_reason' => $reason,
                'verified_by' => $adminId,
                'verified_at' => now(),
            ]);

            if ($locked->monthlyDue) {
                $due = MonthlyDue::query()->lockForUpdate()->find($locked->monthly_due_id);
                if ($due) {
                    $this->recomputeDueStatus($due);
                }
            }

            PaymentTransaction::query()->create([
                'payment_id' => $locked->id,
                'gateway' => $locked->payment_channel,
                'transaction_id' => $locked->transaction_id,
                'event_type' => 'manual_reject',
                'status' => 'REJECTED',
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'response_payload' => ['rejected_by' => $adminId, 'reason' => $reason],
                'ip_address' => request()?->ip(),
                'is_verified' => false,
            ]);

            $this->auditLogService->log(
                'payment.manual_rejected',
                $locked,
                "Admin rejected manual payment {$locked->payment_number}: {$reason}",
                ['status' => Payment::STATUS_PENDING],
                ['status' => Payment::STATUS_REJECTED, 'reason' => $reason],
                $adminId
            );

            return $locked->fresh();
        });
    }

    private function applyPaymentToDue(Payment $payment): void
    {
        if (! $payment->monthly_due_id) {
            return;
        }

        $due = MonthlyDue::query()->lockForUpdate()->find($payment->monthly_due_id);
        if (! $due) {
            return;
        }

        $verifiedSum = (float) Payment::query()
            ->where('monthly_due_id', $due->id)
            ->where('status', Payment::STATUS_PAID)
            ->sum('amount');

        $due->paid_amount = min((float) $due->amount, round($verifiedSum, 2));
        $this->recomputeDueStatus($due);
    }

    private function recomputeDueStatus(MonthlyDue $due): void
    {
        $paid = (float) $due->paid_amount;
        $total = (float) $due->amount;

        if ($paid >= $total && $total > 0) {
            $due->status = MonthlyDue::STATUS_PAID;
            $due->paid_at = $due->paid_at ?? now();
        } elseif ($paid > 0) {
            $due->status = MonthlyDue::STATUS_PARTIAL;
        } elseif ($due->due_date->lt(Carbon::today('Asia/Dhaka'))) {
            $due->status = MonthlyDue::STATUS_OVERDUE;
        } else {
            $due->status = MonthlyDue::STATUS_UNPAID;
        }

        $due->save();
    }

    public function nextPaymentNumber(): string
    {
        $ym = Carbon::now('Asia/Dhaka')->format('Ym');
        $count = Payment::query()->where('payment_number', 'like', "PAY-{$ym}-%")->count() + 1;

        do {
            $candidate = sprintf('PAY-%s-%04d', $ym, $count);
            $count++;
        } while (Payment::query()->where('payment_number', $candidate)->exists());

        return $candidate;
    }

    public function nextReceiptNumber(): string
    {
        $ym = Carbon::now('Asia/Dhaka')->format('Ym');
        $count = Payment::query()->where('receipt_number', 'like', "RCP-{$ym}-%")->count() + 1;

        do {
            $candidate = sprintf('RCP-%s-%04d', $ym, $count);
            $count++;
        } while (Payment::query()->where('receipt_number', $candidate)->exists());

        return $candidate;
    }
}
