<?php

use Illuminate\Support\Carbon;

if (! function_exists('format_bdt')) {
    /**
     * Format a numeric amount in Bangladeshi Taka format: ৳1,000.00
     */
    function format_bdt(float|int|string|null $amount, bool $withSymbol = true): string
    {
        $numeric = (float) ($amount ?? 0);
        $sign = $numeric < 0 ? '-' : '';
        $formatted = number_format(abs($numeric), 2, '.', ',');

        return $withSymbol ? $sign.'৳'.$formatted : $sign.$formatted;
    }
}

if (! function_exists('format_due_month')) {
    /**
     * Convert YYYY-MM into human-readable month label (e.g., November 2026).
     */
    function format_due_month(?string $dueMonth): string
    {
        if (! $dueMonth) {
            return '-';
        }

        try {
            return Carbon::createFromFormat('Y-m', $dueMonth)->format('F Y');
        } catch (\Throwable) {
            return $dueMonth;
        }
    }
}

if (! function_exists('normalize_bd_phone')) {
    /**
     * Normalize Bangladeshi phone numbers to E.164 digits without '+' (e.g., 88017XXXXXXXX).
     */
    function normalize_bd_phone(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);
        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '01') && strlen($digits) === 11) {
            return '88'.$digits;
        }

        if (str_starts_with($digits, '8801') && strlen($digits) === 13) {
            return $digits;
        }

        return $digits;
    }
}
