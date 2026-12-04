<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\BkashService;
use App\Services\NagadService;
use App\Services\PaymentService;
use App\Services\SSLCommerzService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class PaymentWebhookController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly SSLCommerzService $sslCommerzService,
        private readonly BkashService $bkashService,
        private readonly NagadService $nagadService,
    ) {}

    public function sslcommerzSuccess(Request $request): RedirectResponse
    {
        $tranId = (string) $request->input('tran_id');
        $valId = (string) $request->input('val_id');

        $payment = Payment::query()->where('transaction_id', $tranId)->first();
        if (! $payment) {
            return $this->redirectAfterCallback(null, 'error', 'Payment transaction not found.');
        }

        if (! $payment->isPaid() && $valId !== '') {
            try {
                $verification = $this->sslCommerzService->verifyTransaction($valId, $payment);
                $payment = $this->paymentService->confirmVerifiedOnlinePayment(
                    $payment,
                    'callback',
                    $verification['gateway_tran_id'],
                    $verification['payload'],
                    $verification['verified']
                );
            } catch (\Throwable $e) {
                return $this->redirectAfterCallback($payment, 'error', 'Payment verification error: '.$e->getMessage());
            }
        }

        return $payment->isPaid()
            ? $this->redirectAfterCallback($payment, 'success', 'Payment verified and confirmed successfully!')
            : $this->redirectAfterCallback($payment, 'error', 'Payment could not be verified on the server.');
    }

    public function sslcommerzFail(Request $request): RedirectResponse
    {
        $payment = Payment::query()->where('transaction_id', (string) $request->input('tran_id'))->first();
        if ($payment) {
            $this->paymentService->markOnlinePaymentAborted($payment, Payment::STATUS_FAILED, $request->all());
        }

        return $this->redirectAfterCallback($payment, 'error', 'Payment failed at SSLCommerz gateway.');
    }

    public function sslcommerzCancel(Request $request): RedirectResponse
    {
        $payment = Payment::query()->where('transaction_id', (string) $request->input('tran_id'))->first();
        if ($payment) {
            $this->paymentService->markOnlinePaymentAborted($payment, Payment::STATUS_CANCELLED, $request->all());
        }

        return $this->redirectAfterCallback($payment, 'warning', 'Payment was cancelled.');
    }

    public function sslcommerzIpn(Request $request): Response
    {
        $tranId = (string) $request->input('tran_id');
        $valId = (string) $request->input('val_id');

        $payment = Payment::query()->where('transaction_id', $tranId)->first();
        if (! $payment) {
            return response('Transaction not found', 404);
        }

        if ($valId !== '') {
            try {
                $verification = $this->sslCommerzService->verifyTransaction($valId, $payment);
                $this->paymentService->confirmVerifiedOnlinePayment(
                    $payment,
                    'ipn',
                    $verification['gateway_tran_id'],
                    $verification['payload'],
                    $verification['verified']
                );
            } catch (\Throwable $e) {
                return response('Verification failed: '.$e->getMessage(), 422);
            }
        }

        return response('IPN processed', 200);
    }

    public function bkashCallback(Request $request): RedirectResponse
    {
        $bkashPaymentId = (string) $request->query('paymentID');
        $status = strtolower((string) $request->query('status'));

        $payment = Payment::query()->where('gateway_val_id', $bkashPaymentId)->first();
        if (! $payment) {
            return $this->redirectAfterCallback(null, 'error', 'bKash payment session not found.');
        }

        if ($status !== 'success') {
            $mapped = $status === 'cancel' ? Payment::STATUS_CANCELLED : Payment::STATUS_FAILED;
            $this->paymentService->markOnlinePaymentAborted($payment, $mapped, $request->query());

            return $this->redirectAfterCallback($payment, 'warning', 'bKash payment was not completed ('.$status.').');
        }

        try {
            $verification = $this->bkashService->executeAndVerify($bkashPaymentId, $payment);
            $payment = $this->paymentService->confirmVerifiedOnlinePayment(
                $payment,
                'callback',
                $verification['gateway_tran_id'],
                $verification['payload'],
                $verification['verified']
            );
        } catch (\Throwable $e) {
            return $this->redirectAfterCallback($payment, 'error', 'bKash execution error: '.$e->getMessage());
        }

        return $payment->isPaid()
            ? $this->redirectAfterCallback($payment, 'success', 'bKash payment verified and received!')
            : $this->redirectAfterCallback($payment, 'error', 'bKash payment verification failed.');
    }

    public function nagadCallback(Request $request): RedirectResponse
    {
        $paymentRefId = (string) $request->query('payment_ref_id');
        $orderId = (string) $request->query('order_id');
        $status = strtoupper((string) $request->query('status'));

        $payment = Payment::query()
            ->where('transaction_id', $orderId)
            ->orWhereRaw("REPLACE(transaction_id, '-', '') = ?", [$orderId])
            ->first();

        if (! $payment) {
            return $this->redirectAfterCallback(null, 'error', 'Nagad payment record not found.');
        }

        if ($status !== 'SUCCESS' || $paymentRefId === '') {
            $this->paymentService->markOnlinePaymentAborted(
                $payment,
                $status === 'ABORTED' ? Payment::STATUS_CANCELLED : Payment::STATUS_FAILED,
                $request->query()
            );

            return $this->redirectAfterCallback($payment, 'warning', 'Nagad payment was cancelled or failed.');
        }

        try {
            $verification = $this->nagadService->verifyPayment($paymentRefId, $payment);
            $payment = $this->paymentService->confirmVerifiedOnlinePayment(
                $payment,
                'callback',
                $verification['gateway_tran_id'],
                $verification['payload'],
                $verification['verified']
            );
        } catch (\Throwable $e) {
            return $this->redirectAfterCallback($payment, 'error', 'Nagad verification error: '.$e->getMessage());
        }

        return $payment->isPaid()
            ? $this->redirectAfterCallback($payment, 'success', 'Nagad payment verified and received!')
            : $this->redirectAfterCallback($payment, 'error', 'Nagad payment verification failed.');
    }

    private function redirectAfterCallback(?Payment $payment, string $flashType, string $message): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isMember()) {
            return redirect()->route('member.payments.index')->with($flashType, $message);
        }

        return redirect()->route('login')->with($flashType, $message);
    }
}
