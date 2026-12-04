<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payment Receipt - {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        .header { border-bottom: 2px solid #0f766e; padding-bottom: 12px; margin-bottom: 18px; }
        .title { font-size: 20px; font-weight: bold; color: #0f766e; margin: 0; }
        .badge-paid { display: inline-block; background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 4px; font-weight: bold; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f8fafc; width: 35%; }
        .footer { margin-top: 28px; font-size: 10px; color: #64748b; border-top: 1px solid #e2e8f0; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">{{ $samity['name'] }}</p>
        <div>{{ $samity['tagline'] }}</div>
        <div>{{ $samity['address'] }} · Phone: {{ $samity['phone'] }} · {{ $samity['email'] }}</div>
    </div>

    <table style="border:none; margin-top:0;">
        <tr>
            <td style="border:none; padding:0;">
                <strong style="font-size:15px;">OFFICIAL DEPOSIT RECEIPT</strong><br>
                Receipt No: <strong>{{ $payment->receipt_number }}</strong>
            </td>
            <td style="border:none; padding:0; text-align:right;">
                <span class="badge-paid">PAID &amp; VERIFIED</span><br>
                Date: {{ ($payment->paid_at ?? $payment->payment_date)->format('d M Y, h:i A') }}
            </td>
        </tr>
    </table>

    <table>
        <tr><th>Member ID</th><td><strong>{{ $payment->member->member_code }}</strong></td></tr>
        <tr><th>Member Name</th><td>{{ $payment->member->full_name }}</td></tr>
        <tr><th>Mobile Number</th><td>{{ $payment->member->mobile }}</td></tr>
        <tr><th>Payment Month</th><td>{{ $payment->monthlyDue ? format_due_month($payment->monthlyDue->due_month) : '-' }}</td></tr>
        <tr><th>Payment Number</th><td>{{ $payment->payment_number }}</td></tr>
        <tr><th>Transaction ID</th><td>{{ $payment->transaction_id }}</td></tr>
        <tr><th>Payment Method</th><td>{{ $payment->paymentMethod->name }} ({{ ucfirst($payment->payment_mode) }})</td></tr>
        @if($payment->reference_no || $payment->gateway_val_id)
        <tr><th>Gateway / Reference No</th><td>{{ $payment->reference_no ?: $payment->gateway_val_id }}</td></tr>
        @endif
        <tr><th>Amount Paid (BDT)</th><td><strong style="font-size:14px; color:#0f766e;">BDT {{ number_format((float)$payment->amount, 2) }}</strong></td></tr>
    </table>

    <div class="footer">
        This is a system-generated verified receipt from {{ $samity['name'] }}. No physical signature is required.
    </div>
</body>
</html>
