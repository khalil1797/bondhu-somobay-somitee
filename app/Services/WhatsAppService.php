<?php

namespace App\Services;

use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\Member;
use App\Models\MonthlyDue;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function queuePaymentNotifications(Payment $payment): void
    {
        if (! $payment->isPaid()) {
            return;
        }

        $payment->loadMissing(['member', 'monthlyDue', 'paymentMethod']);

        $member = $payment->member;
        $monthLabel = $payment->monthlyDue
            ? format_due_month($payment->monthlyDue->due_month)
            : $payment->payment_date->format('F Y');
        $amountFormatted = number_format((float) $payment->amount, 2);

        // 1. Member WhatsApp Notification
        $memberPhone = normalize_bd_phone($member->whatsapp_number ?: $member->mobile);
        if ($memberPhone) {
            $memberBody = "Dear {$member->full_name},\n\n"
                ."Your monthly deposit payment has been successfully received.\n\n"
                ."Member ID: {$member->member_code}\n"
                ."Amount: ৳{$amountFormatted}\n"
                ."Payment Month: {$monthLabel}\n"
                ."Transaction ID: {$payment->transaction_id}\n"
                ."Status: Successful\n\n"
                .'Thank you for being with Smart Samity.';

            $memberLog = NotificationLog::query()->create([
                'channel' => 'whatsapp',
                'recipient_type' => 'member',
                'recipient_phone' => $memberPhone,
                'member_id' => $member->id,
                'payment_id' => $payment->id,
                'template_name' => $this->config('whatsapp_template_member', config('services.whatsapp.template_member')),
                'message_body' => $memberBody,
                'status' => NotificationLog::STATUS_PENDING,
            ]);

            SendWhatsAppNotificationJob::dispatch($memberLog->id)->afterCommit();
        }

        // 2. Admin WhatsApp Notification
        $adminPhone = normalize_bd_phone((string) $this->config('whatsapp_admin_phone', config('services.whatsapp.admin_phone')));
        if ($adminPhone) {
            $methodName = $payment->paymentMethod?->name ?? strtoupper($payment->payment_channel);
            $adminBody = "New payment received!\n\n"
                ."Member: {$member->full_name}\n"
                ."Member ID: {$member->member_code}\n"
                ."Amount: ৳{$amountFormatted}\n"
                ."Payment Method: {$methodName}\n"
                ."Transaction ID: {$payment->transaction_id}";

            $adminLog = NotificationLog::query()->create([
                'channel' => 'whatsapp',
                'recipient_type' => 'admin',
                'recipient_phone' => $adminPhone,
                'member_id' => $member->id,
                'payment_id' => $payment->id,
                'template_name' => $this->config('whatsapp_template_admin', config('services.whatsapp.template_admin')),
                'message_body' => $adminBody,
                'status' => NotificationLog::STATUS_PENDING,
            ]);

            SendWhatsAppNotificationJob::dispatch($adminLog->id)->afterCommit();
        }
    }

    /**
     * Send a logged notification via the official Meta WhatsApp Cloud API.
     */
    public function sendLog(NotificationLog $log): bool
    {
        $enabled = filter_var($this->config('whatsapp_enabled', config('services.whatsapp.enabled')), FILTER_VALIDATE_BOOLEAN);
        $phoneNumberId = (string) $this->config('whatsapp_phone_number_id', config('services.whatsapp.phone_number_id'));
        $accessToken = (string) $this->config('whatsapp_access_token', config('services.whatsapp.access_token'));
        $apiVersion = (string) $this->config('whatsapp_api_version', config('services.whatsapp.api_version', 'v20.0'));
        $useTemplate = filter_var($this->config('whatsapp_use_template', config('services.whatsapp.use_template')), FILTER_VALIDATE_BOOLEAN);

        $log->increment('attempts');

        if (! $enabled || $phoneNumberId === '' || $accessToken === '') {
            $log->update([
                'status' => NotificationLog::STATUS_FAILED,
                'error_message' => 'Meta WhatsApp Cloud API is disabled or credentials (Phone Number ID / Access Token) are not configured in Admin Settings.',
            ]);

            return false;
        }

        $to = normalize_bd_phone($log->recipient_phone);
        $endpoint = "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages";

        $payload = $this->buildCloudApiPayload($log, $to, $useTemplate);

        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->timeout(20)
            ->post($endpoint, $payload);

        $json = $response->json() ?? ['raw' => $response->body()];

        if ($response->successful() && isset($json['messages'][0]['id'])) {
            $log->update([
                'status' => NotificationLog::STATUS_SENT,
                'provider_message_id' => $json['messages'][0]['id'],
                'provider_response' => $json,
                'error_message' => null,
                'sent_at' => now(),
            ]);

            return true;
        }

        $errorMessage = $json['error']['message'] ?? ('Meta Cloud API HTTP '.$response->status());

        $log->update([
            'status' => NotificationLog::STATUS_FAILED,
            'provider_response' => $json,
            'error_message' => $errorMessage,
        ]);

        // Throw on transient 5xx / 429 errors so Laravel Queue retries with backoff
        if ($response->status() === 429 || $response->serverError()) {
            throw new \RuntimeException("Transient Meta WhatsApp Cloud API failure: {$errorMessage}");
        }

        return false;
    }

    /**
     * Automatically queue WhatsApp reminders for active members whose monthly due date has passed.
     */
    public function queueOverdueDueNotifications(bool $respectAutoSetting = true): int
    {
        if ($respectAutoSetting) {
            $autoEnabled = filter_var(
                $this->config('whatsapp_overdue_auto_enabled', true),
                FILTER_VALIDATE_BOOLEAN
            );
            if (! $autoEnabled) {
                return 0;
            }
        }

        $today = Carbon::today('Asia/Dhaka')->toDateString();

        $overdueDues = MonthlyDue::query()
            ->with('member')
            ->whereIn('status', [MonthlyDue::STATUS_UNPAID, MonthlyDue::STATUS_PARTIAL, MonthlyDue::STATUS_OVERDUE])
            ->whereColumn('paid_amount', '<', 'amount')
            ->whereDate('due_date', '<', $today)
            ->whereNull('overdue_notified_at')
            ->whereHas('member', fn ($q) => $q->where('status', Member::STATUS_ACTIVE))
            ->get();

        $queued = 0;
        $samityName = (string) $this->config('samity_name', config('samity.name', 'Bondhu Somobay Somitee'));
        $templateName = (string) $this->config('whatsapp_template_overdue', 'due_overdue_reminder');

        foreach ($overdueDues as $due) {
            $member = $due->member;
            $phone = normalize_bd_phone($member->whatsapp_number ?: $member->mobile);
            if (! $phone) {
                continue;
            }

            $remainingFormatted = number_format($due->remainingAmount(), 2);
            $monthLabel = format_due_month($due->due_month);
            $dueDateLabel = $due->due_date->format('d M Y');

            $body = "Dear {$member->full_name},\n\n"
                ."This is a reminder from {$samityName} that your monthly deposit due date has passed.\n\n"
                ."Member ID: {$member->member_code}\n"
                ."Due Month: {$monthLabel}\n"
                ."Due Date: {$dueDateLabel}\n"
                ."Outstanding Amount: ৳{$remainingFormatted}\n\n"
                .'Please complete your deposit at your earliest convenience. Thank you.';

            DB::transaction(function () use ($due, $member, $phone, $templateName, $body, &$queued): void {
                $lockedDue = MonthlyDue::query()->lockForUpdate()->find($due->id);
                if (! $lockedDue || $lockedDue->overdue_notified_at !== null) {
                    return;
                }

                $lockedDue->update([
                    'status' => MonthlyDue::STATUS_OVERDUE,
                    'overdue_notified_at' => now(),
                ]);

                $log = NotificationLog::query()->create([
                    'channel' => 'whatsapp',
                    'recipient_type' => 'member',
                    'recipient_phone' => $phone,
                    'member_id' => $member->id,
                    'monthly_due_id' => $lockedDue->id,
                    'template_name' => $templateName,
                    'message_body' => $body,
                    'status' => NotificationLog::STATUS_PENDING,
                ]);

                SendWhatsAppNotificationJob::dispatch($log->id)->afterCommit();
                $queued++;
            });
        }

        return $queued;
    }

    private function buildCloudApiPayload(NotificationLog $log, string $to, bool $useTemplate): array
    {
        if ($useTemplate && $log->template_name && $log->monthlyDue) {
            $due = $log->monthlyDue->loadMissing('member');
            $params = [
                ['type' => 'text', 'text' => $due->member->full_name],
                ['type' => 'text', 'text' => $due->member->member_code],
                ['type' => 'text', 'text' => format_due_month($due->due_month)],
                ['type' => 'text', 'text' => $due->due_date->format('d M Y')],
                ['type' => 'text', 'text' => number_format($due->remainingAmount(), 2)],
            ];

            return [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $log->template_name,
                    'language' => ['code' => 'en'],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => $params,
                        ],
                    ],
                ],
            ];
        }

        if ($useTemplate && $log->template_name && $log->payment) {
            $payment = $log->payment->loadMissing(['member', 'monthlyDue', 'paymentMethod']);
            $monthLabel = $payment->monthlyDue
                ? format_due_month($payment->monthlyDue->due_month)
                : $payment->payment_date->format('F Y');
            $amountFormatted = number_format((float) $payment->amount, 2);

            $params = $log->recipient_type === 'member'
                ? [
                    ['type' => 'text', 'text' => $payment->member->full_name],
                    ['type' => 'text', 'text' => $payment->member->member_code],
                    ['type' => 'text', 'text' => $amountFormatted],
                    ['type' => 'text', 'text' => $monthLabel],
                    ['type' => 'text', 'text' => $payment->transaction_id],
                ]
                : [
                    ['type' => 'text', 'text' => $payment->member->full_name],
                    ['type' => 'text', 'text' => $payment->member->member_code],
                    ['type' => 'text', 'text' => $amountFormatted],
                    ['type' => 'text', 'text' => $payment->paymentMethod?->name ?? $payment->payment_channel],
                    ['type' => 'text', 'text' => $payment->transaction_id],
                ];

            return [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $log->template_name,
                    'language' => ['code' => 'en'],
                    'components' => [
                        [
                            'type' => 'body',
                            'parameters' => $params,
                        ],
                    ],
                ],
            ];
        }

        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $log->message_body,
            ],
        ];
    }

    private function config(string $settingKey, mixed $default = null): mixed
    {
        return Setting::getValue($settingKey, $default);
    }
}
