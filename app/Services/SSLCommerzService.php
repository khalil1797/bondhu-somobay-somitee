<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;

class SSLCommerzService
{
    public function isConfigured(): bool
    {
        return $this->storeId() !== '' && $this->storePassword() !== '';
    }

    public function initiate(Payment $payment): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('SSLCommerz Store ID and Store Password are not configured in Admin Settings.');
        }

        $payment->loadMissing(['member', 'monthlyDue']);
        $member = $payment->member;

        $payload = [
            'store_id' => $this->storeId(),
            'store_passwd' => $this->storePassword(),
            'total_amount' => number_format((float) $payment->amount, 2, '.', ''),
            'currency' => 'BDT',
            'tran_id' => $payment->transaction_id,
            'success_url' => route('webhooks.sslcommerz.success'),
            'fail_url' => route('webhooks.sslcommerz.fail'),
            'cancel_url' => route('webhooks.sslcommerz.cancel'),
            'ipn_url' => route('webhooks.sslcommerz.ipn'),
            'cus_name' => $member->full_name,
            'cus_email' => $member->email ?: 'member@smartsamity.local',
            'cus_add1' => $member->address,
            'cus_city' => 'Dhaka',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $member->mobile,
            'shipping_method' => 'NO',
            'product_name' => 'Monthly Deposit '.($payment->monthlyDue?->due_month ?? ''),
            'product_category' => 'Cooperative Savings',
            'product_profile' => 'general',
            'value_a' => (string) $payment->id,
            'value_b' => $member->member_code,
        ];

        $response = Http::asForm()
            ->timeout(25)
            ->post($this->baseUrl().'/gwprocess/v4/api.php', $payload);

        $data = $response->json() ?? [];

        if (! $response->successful() || ($data['status'] ?? '') !== 'SUCCESS' || empty($data['GatewayPageURL'])) {
            throw new \RuntimeException($data['failedreason'] ?? 'Unable to initiate SSLCommerz payment session.');
        }

        return [
            'gateway_url' => $data['GatewayPageURL'],
            'sessionkey' => $data['sessionkey'] ?? null,
            'request_payload' => collect($payload)->except(['store_passwd'])->all(),
            'response_payload' => $data,
        ];
    }

    /**
     * Server-to-server transaction validation using SSLCommerz Validation API.
     * Never trust redirect parameters alone.
     */
    public function verifyTransaction(string $valId, Payment $payment): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('SSLCommerz credentials are not configured.');
        }

        $response = Http::timeout(25)->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
            'val_id' => $valId,
            'store_id' => $this->storeId(),
            'store_passwd' => $this->storePassword(),
            'format' => 'json',
        ]);

        $data = $response->json() ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));
        $validStatus = in_array($status, ['VALID', 'VALIDATED'], true);
        $tranMatches = ($data['tran_id'] ?? '') === $payment->transaction_id;
        $currencyMatches = strtoupper((string) ($data['currency'] ?? 'BDT')) === 'BDT';
        $amountMatches = abs((float) ($data['amount'] ?? 0) - (float) $payment->amount) < 0.01;

        return [
            'verified' => $response->successful() && $validStatus && $tranMatches && $currencyMatches && $amountMatches,
            'gateway_tran_id' => $data['bank_tran_id'] ?? $valId,
            'status' => $status ?: 'INVALID',
            'payload' => $data,
        ];
    }

    private function isSandbox(): bool
    {
        return filter_var(
            Setting::getValue('sslcommerz_sandbox', config('services.sslcommerz.sandbox', true)),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    private function baseUrl(): string
    {
        return $this->isSandbox()
            ? 'https://sandbox.sslcommerz.com'
            : 'https://securepay.sslcommerz.com';
    }

    private function storeId(): string
    {
        return trim((string) Setting::getValue('sslcommerz_store_id', config('services.sslcommerz.store_id', '')));
    }

    private function storePassword(): string
    {
        return trim((string) Setting::getValue('sslcommerz_store_password', config('services.sslcommerz.store_password', '')));
    }
}
