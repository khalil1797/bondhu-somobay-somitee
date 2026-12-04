<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {}

    public function index(): View
    {
        $settings = Setting::query()->orderBy('group')->orderBy('id')->get();
        $grouped = $settings->groupBy('group');
        $paymentMethods = PaymentMethod::query()->orderBy('sort_order')->get();

        return view('admin.settings.index', compact('grouped', 'paymentMethods'));
    }

    public function update(Request $request): RedirectResponse
    {
        $settings = Setting::query()->get();

        foreach ($settings as $setting) {
            $key = $setting->key;

            if ($setting->type === 'boolean') {
                Setting::setValue($key, $request->boolean("settings.{$key}") ? '1' : '0');
                continue;
            }

            if (! $request->has("settings.{$key}")) {
                continue;
            }

            $incoming = $request->input("settings.{$key}");

            // Do not overwrite secret fields with blank unless explicitly provided
            if ($setting->is_encrypted && ($incoming === null || trim((string) $incoming) === '')) {
                continue;
            }

            Setting::setValue($key, trim((string) $incoming));
        }

        $this->auditLogService->log(
            'settings.updated',
            null,
            'Updated Samity, Payment Gateway, or WhatsApp Cloud API settings.'
        );

        return back()->with('success', 'System settings saved securely.');
    }

    public function updatePaymentMethod(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'account_name' => ['nullable', 'string', 'max:150'],
            'account_number' => ['nullable', 'string', 'max:80'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'branch_name' => ['nullable', 'string', 'max:150'],
            'routing_number' => ['nullable', 'string', 'max:40'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $paymentMethod->update([
            'name' => $validated['name'],
            'account_name' => $validated['account_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'branch_name' => $validated['branch_name'] ?? null,
            'routing_number' => $validated['routing_number'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        $this->auditLogService->log(
            'payment_method.updated',
            $paymentMethod,
            "Updated payment method {$paymentMethod->name}."
        );

        return back()->with('success', "Payment method '{$paymentMethod->name}' updated.");
    }
}
