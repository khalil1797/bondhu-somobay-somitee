@extends('layouts.app')

@section('title', 'Local Sandbox Checkout')
@section('page_title', 'Local Development Sandbox Checkout')
@section('page_subtitle', 'Simulated gateway test page (active only when APP_ENV=local and live/sandbox merchant keys are empty)')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="card border-info">
            <div class="card-header bg-info-subtle fw-bold text-info-emphasis">
                <i class="bi bi-terminal me-1"></i> Sandbox Gateway Simulator ({{ strtoupper($payment->payment_channel) }})
            </div>
            <div class="card-body p-4">
                <p class="small text-muted">
                    Configure real <strong>SSLCommerz / bKash / Nagad</strong> credentials in <strong>Admin Settings</strong> to connect to the live/official sandbox gateway URL. Meanwhile, you can test the full server-side verification, ledger update, receipt PDF, and WhatsApp queue workflow here.
                </p>

                <dl class="row small bg-light p-3 rounded mb-4">
                    <dt class="col-5">Member</dt><dd class="col-7">{{ $payment->member->member_code }} - {{ $payment->member->full_name }}</dd>
                    <dt class="col-5">Payment No</dt><dd class="col-7">{{ $payment->payment_number }}</dd>
                    <dt class="col-5">Transaction ID</dt><dd class="col-7"><code>{{ $payment->transaction_id }}</code></dd>
                    <dt class="col-5">Due Month</dt><dd class="col-7">{{ $payment->monthlyDue ? format_due_month($payment->monthlyDue->due_month) : '-' }}</dd>
                    <dt class="col-5">Amount</dt><dd class="col-7 fw-bold text-success">{{ format_bdt($payment->amount) }}</dd>
                </dl>

                <form method="POST" action="{{ route('member.payments.sandbox-complete', $payment) }}" class="d-grid gap-2">
                    @csrf
                    <button type="submit" name="outcome" value="success" class="btn btn-success"><i class="bi bi-check-circle me-1"></i> Simulate Verified Payment Success</button>
                    <button type="submit" name="outcome" value="fail" class="btn btn-outline-danger">Simulate Payment Failure</button>
                    <button type="submit" name="outcome" value="cancel" class="btn btn-outline-secondary">Simulate User Cancellation</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
