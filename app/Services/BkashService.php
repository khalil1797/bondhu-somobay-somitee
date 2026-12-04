<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class BkashService
{
    public function isConfigured(): bool
    {
        return $this->appKey() !== ''
            && $this->appSecret() !== ''
            && $this->username() !== ''
            && $this->password() !== '';
    }

    public function grantToken(): string
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('bKash Merchant API credentials (App Key, App Secret, Username, Password) are not configured in Admin Settings.');
        }

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'username' => $this->username(),
            'password' => $this->password(),
        ])->timeout(20)->post($this->baseUrl().'/tokenized/checkout/token/grant', [
            'app_key' => $this->appKey(),
            'app_secret' => $this->appSecret(),
        ]);

        $data = $response->json() ?? [];
        if (! $response->successful() || empty($data['id_token'])) {
            throw new \RuntimeException($data['statusMessage'] ?? 'Unable to obtain bKash grant token.');
        }

        return $data['id_token'];
    }

    public function initiate(Payment $payment): array
    {
        $idToken = $this->grantToken();

        $payload = [
            'mode' => '0011',
            'payerReference' => $payment->member->member_code,
            'callbackURL' => route('webhooks.bkash.callback'),
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'intent' => 'sale',
            'merchantInvoiceNumber' => $payment->transaction_id,
        ];

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => $idToken,
            'X-APP-Key' => $this->appKey(),
        ])->timeout(25)->post($this->baseUrl().'/tokenized/checkout/create', $payload);

        $data = $response->json() ?? [];
        if (! $response->successful() || empty($data['bkashURL'])) {
            throw new \RuntimeException($data['statusMessage'] ?? 'Unable to create bKash checkout session.');
        }

        return [
            'gateway_url' => $data['bkashURL'],
            'payment_id' => $data['paymentID'] ?? null,
            'request_payload' => $payload,
            'response_payload' => $data,
        ];
    }

    public function executeAndVerify(string $bkashPaymentId, Payment $payment): array
    {
        $idToken = $this->grantToken();

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Authorization' => $idToken,
            'X-APP-Key' => $this->appKey(),
        ])->timeout(25)->post($this->baseUrl().'/tokenized/checkout/execute', [
            'paymentID' => $bkashPaymentId,
        ]);

        $data = $response->json() ?? [];
        $status = (string) ($data['transactionStatus'] ?? '');
        $invoiceMatches = ($data['merchantInvoiceNumber'] ?? '') === $payment->transaction_id;
        $amountMatches = abs((float) ($data['amount'] ?? 0) - (float) $payment->amount) < 0.01;
        $currencyMatches = strtoupper((string) ($data['currency'] ?? 'BDT')) === 'BDT';

        return [
            'verified' => $response->successful() && $status === 'Completed' && $invoiceMatches && $amountMatches && $currencyMatches,
            'gateway_tran_id' => $data['trxID'] ?? $bkashPaymentId,
            'status' => $status ?: 'FAILED',
            'payload' => $data,
        ];
    }

    private function baseUrl(): string
    {
        $sandbox = filter_var(
            Setting::getValue('bkash_sandbox', config('services.bkash.sandbox', true)),
            FILTER_VALIDATE_BOOLEAN
        );

        return $sandbox
            ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta'
            : 'https://tokenized.pay.bka.sh/v1.2.0-beta';
    }

    private function appKey(): string
    {
        return trim((string) Setting::getValue('bkash_app_key', config('services.bkash.app_key', '')));
    }

    private function appSecret(): string
    {
        return trim((string) Setting::getValue('bkash_app_secret', config('services.bkash.app_secret', '')));
    }

    private function username(): string
    {
        return trim((string) Setting::getValue('bkash_username', config('services.bkash.username', '')));
    }

    private function password(): string
    {
        return trim((string) Setting::getValue('bkash_password', config('services.bkash.password', '')));
    }
}
