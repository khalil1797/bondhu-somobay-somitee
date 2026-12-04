<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class NagadService
{
    public function isConfigured(): bool
    {
        return $this->merchantId() !== ''
            && $this->publicKey() !== ''
            && $this->privateKey() !== '';
    }

    public function initiate(Payment $payment): array
    {
        if (! $this->isConfigured()) {
            throw new \RuntimeException('Nagad Merchant API credentials (Merchant ID, Public Key, Private Key) are not configured in Admin Settings.');
        }

        $dateTime = now('Asia/Dhaka')->format('YmdHis');
        $orderId = preg_replace('/[^A-Za-z0-9]/', '', $payment->transaction_id);

        $sensitiveData = [
            'merchantId' => $this->merchantId(),
            'datetime' => $dateTime,
            'orderId' => $orderId,
            'challenge' => bin2hex(random_bytes(16)),
        ];

        $encrypted = $this->encryptWithPublicKey(json_encode($sensitiveData));
        $signature = $this->signWithPrivateKey(json_encode($sensitiveData));

        $initUrl = $this->baseUrl()."/api/dfs/check-out/initialize/{$this->merchantId()}/{$orderId}";

        $initRes = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-KM-Api-Version' => 'v-0.2.0',
            'X-KM-IP-V4' => request()->ip() ?? '127.0.0.1',
            'X-KM-Client-Type' => 'PC_WEB',
        ])->timeout(25)->post($initUrl, [
            'accountNumber' => $this->merchantNumber(),
            'dateTime' => $dateTime,
            'sensitiveData' => $encrypted,
            'signature' => $signature,
        ]);

        $initData = $initRes->json() ?? [];
        if (! $initRes->successful() || empty($initData['sensitiveData'])) {
            throw new \RuntimeException($initData['message'] ?? 'Nagad initialization failed.');
        }

        $decrypted = json_decode($this->decryptWithPrivateKey($initData['sensitiveData']), true) ?? [];
        $paymentReferenceId = $decrypted['paymentReferenceId'] ?? null;
        $challenge = $decrypted['challenge'] ?? '';

        if (! $paymentReferenceId) {
            throw new \RuntimeException('Invalid Nagad paymentReferenceId response.');
        }

        $completeSensitive = [
            'merchantId' => $this->merchantId(),
            'orderId' => $orderId,
            'currencyCode' => '050',
            'amount' => number_format((float) $payment->amount, 2, '.', ''),
            'challenge' => $challenge,
        ];

        $completeRes = Http::withHeaders([
            'Content-Type' => 'application/json',
            'X-KM-Api-Version' => 'v-0.2.0',
            'X-KM-IP-V4' => request()->ip() ?? '127.0.0.1',
            'X-KM-Client-Type' => 'PC_WEB',
        ])->timeout(25)->post($this->baseUrl()."/api/dfs/check-out/complete/{$paymentReferenceId}", [
            'sensitiveData' => $this->encryptWithPublicKey(json_encode($completeSensitive)),
            'signature' => $this->signWithPrivateKey(json_encode($completeSensitive)),
            'merchantCallbackURL' => route('webhooks.nagad.callback'),
            'additionalMerchantInfo' => [
                'payment_id' => $payment->id,
                'member_code' => $payment->member->member_code,
            ],
        ]);

        $completeData = $completeRes->json() ?? [];
        if (! $completeRes->successful() || empty($completeData['callBackUrl'])) {
            throw new \RuntimeException($completeData['message'] ?? 'Nagad checkout completion failed.');
        }

        return [
            'gateway_url' => $completeData['callBackUrl'],
            'payment_reference_id' => $paymentReferenceId,
            'request_payload' => ['orderId' => $orderId, 'amount' => $payment->amount],
            'response_payload' => $completeData,
        ];
    }

    public function verifyPayment(string $paymentRefId, Payment $payment): array
    {
        $response = Http::withHeaders([
            'X-KM-Api-Version' => 'v-0.2.0',
            'X-KM-IP-V4' => request()->ip() ?? '127.0.0.1',
            'X-KM-Client-Type' => 'PC_WEB',
        ])->timeout(25)->get($this->baseUrl()."/api/dfs/verify/payment/{$paymentRefId}");

        $data = $response->json() ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));
        $amountMatches = abs((float) ($data['amount'] ?? 0) - (float) $payment->amount) < 0.01;
        $orderMatches = ($data['orderId'] ?? '') === preg_replace('/[^A-Za-z0-9]/', '', $payment->transaction_id);

        return [
            'verified' => $response->successful() && $status === 'SUCCESS' && $amountMatches && $orderMatches,
            'gateway_tran_id' => $data['issuerPaymentRefNo'] ?? $paymentRefId,
            'status' => $status ?: 'FAILED',
            'payload' => $data,
        ];
    }

    private function encryptWithPublicKey(string $plainText): string
    {
        $pem = $this->formatPem($this->publicKey(), 'PUBLIC KEY');
        $key = openssl_pkey_get_public($pem);
        if (! $key || ! openssl_public_encrypt($plainText, $encrypted, $key)) {
            throw new \RuntimeException('Invalid Nagad public key for encryption.');
        }

        return base64_encode($encrypted);
    }

    private function decryptWithPrivateKey(string $cipherBase64): string
    {
        $pem = $this->formatPem($this->privateKey(), 'RSA PRIVATE KEY');
        $key = openssl_pkey_get_private($pem);
        if (! $key || ! openssl_private_decrypt(base64_decode($cipherBase64), $decrypted, $key)) {
            throw new \RuntimeException('Invalid Nagad private key for decryption.');
        }

        return $decrypted;
    }

    private function signWithPrivateKey(string $data): string
    {
        $pem = $this->formatPem($this->privateKey(), 'RSA PRIVATE KEY');
        $key = openssl_pkey_get_private($pem);
        if (! $key || ! openssl_sign($data, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('Unable to sign Nagad payload.');
        }

        return base64_encode($signature);
    }

    private function formatPem(string $rawKey, string $type): string
    {
        if (Str::contains($rawKey, 'BEGIN ')) {
            return $rawKey;
        }

        $wrapped = chunk_split(preg_replace('/\s+/', '', $rawKey), 64, "\n");

        return "-----BEGIN {$type}-----\n{$wrapped}-----END {$type}-----\n";
    }

    private function baseUrl(): string
    {
        $sandbox = filter_var(
            Setting::getValue('nagad_sandbox', config('services.nagad.sandbox', true)),
            FILTER_VALIDATE_BOOLEAN
        );

        return $sandbox ? 'https://sandbox.mynagad.com:10080/remote-payment-gateway-1.0' : 'https://api.mynagad.com/remote-payment-gateway-1.0';
    }

    private function merchantId(): string
    {
        return trim((string) Setting::getValue('nagad_merchant_id', config('services.nagad.merchant_id', '')));
    }

    private function merchantNumber(): string
    {
        return trim((string) Setting::getValue('nagad_merchant_number', config('services.nagad.merchant_number', '')));
    }

    private function publicKey(): string
    {
        return trim((string) Setting::getValue('nagad_public_key', config('services.nagad.public_key', '')));
    }

    private function privateKey(): string
    {
        return trim((string) Setting::getValue('nagad_private_key', config('services.nagad.private_key', '')));
    }
}
