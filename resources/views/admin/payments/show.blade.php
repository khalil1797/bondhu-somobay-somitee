@extends('layouts.app')

@section('title', 'Payment ' . $payment->payment_number)
@section('page_title', 'Payment Details: ' . $payment->payment_number)
@section('page_subtitle', 'Verify submission details, gateway logs, and approve or reject manual payments')

@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Payment Summary</span>
                @include('partials.status-badge', ['status' => $payment->status])
            </div>
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-sm-4 text-muted">Member</dt>
                    <dd class="col-sm-8 fw-semibold">
                        <a href="{{ route('admin.members.show', $payment->member) }}">{{ $payment->member->member_code }} - {{ $payment->member->full_name }}</a>
                    </dd>
                    <dt class="col-sm-4 text-muted">Due Month</dt>
                    <dd class="col-sm-8">{{ $payment->monthlyDue ? format_due_month($payment->monthlyDue->due_month) : '-' }}</dd>
                    <dt class="col-sm-4 text-muted">Payment Method</dt>
                    <dd class="col-sm-8">{{ $payment->paymentMethod->name }} ({{ ucfirst($payment->payment_mode) }})</dd>
                    <dt class="col-sm-4 text-muted">Amount</dt>
                    <dd class="col-sm-8 fw-bold fs-5 text-success">{{ format_bdt($payment->amount) }}</dd>
                    <dt class="col-sm-4 text-muted">Internal Transaction ID</dt>
                    <dd class="col-sm-8"><code>{{ $payment->transaction_id }}</code></dd>
                    <dt class="col-sm-4 text-muted">Reference / Bank / TrxID</dt>
                    <dd class="col-sm-8"><code>{{ $payment->reference_no ?: ($payment->gateway_val_id ?: '-') }}</code></dd>
                    <dt class="col-sm-4 text-muted">Sender Mobile / Account</dt>
                    <dd class="col-sm-8">{{ $payment->sender_number ?: '-' }} {{ $payment->sender_account ? "({$payment->sender_account})" : '' }}</dd>
                    <dt class="col-sm-4 text-muted">Payment Date</dt>
                    <dd class="col-sm-8">{{ $payment->payment_date->format('d M Y') }}</dd>
                    <dt class="col-sm-4 text-muted">Receipt Number</dt>
                    <dd class="col-sm-8">{{ $payment->receipt_number ?: 'Generated upon verification' }}</dd>
                    <dt class="col-sm-4 text-muted">Remarks</dt>
                    <dd class="col-sm-8">{{ $payment->remarks ?: '-' }}</dd>
                    @if($payment->rejection_reason)
                    <dt class="col-sm-4 text-danger">Rejection Reason</dt>
                    <dd class="col-sm-8 text-danger">{{ $payment->rejection_reason }}</dd>
                    @endif
                </dl>
            </div>
            @if($payment->isPaid())
            <div class="card-footer bg-white">
                <a href="{{ route('admin.payments.receipt', $payment) }}" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Download Official Receipt PDF</a>
            </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Payment Transaction & Gateway Logs</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0 small">
                    <thead><tr><th>Time</th><th>Event</th><th>Status</th><th>Verified</th><th>Gateway Ref</th></tr></thead>
                    <tbody>
                        @foreach($payment->transactions as $tx)
                        <tr>
                            <td>{{ $tx->created_at->format('d M Y H:i') }}</td>
                            <td><code>{{ $tx->event_type }}</code></td>
                            <td>{{ $tx->status }}</td>
                            <td>{!! $tx->is_verified ? '<span class="badge bg-success">Yes</span>' : '<span class="badge bg-secondary">No</span>' !!}</td>
                            <td><code>{{ $tx->gateway_tran_id ?: '-' }}</code></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        @if($payment->screenshot_path)
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Uploaded Payment Proof</div>
            <div class="card-body text-center">
                <a href="{{ asset('storage/' . $payment->screenshot_path) }}" target="_blank">
                    <img src="{{ asset('storage/' . $payment->screenshot_path) }}" class="img-fluid rounded border" style="max-height: 360px;" alt="Payment Screenshot">
                </a>
            </div>
        </div>
        @endif

        @if($payment->isPending())
        <div class="card border-warning mb-3">
            <div class="card-header bg-warning-subtle fw-semibold">Admin Verification Decision</div>
            <div class="card-body">
                <p class="small text-muted">Manual personal bKash/Nagad/Bank transfers cannot be auto-verified. Please confirm you received <strong>{{ format_bdt($payment->amount) }}</strong> with Reference <code>{{ $payment->reference_no }}</code> before approving.</p>

                <form method="POST" action="{{ route('admin.payments.approve', $payment) }}" class="mb-3" onsubmit="return confirm('Approve this payment and post to the Samity ledger?');">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Approval Remarks (Optional)</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Verified against bKash/bank statement">
                    </div>
                    <button type="submit" class="btn btn-success w-100"><i class="bi bi-check-circle me-1"></i> Approve & Generate Receipt</button>
                </form>

                <hr>

                <form method="POST" action="{{ route('admin.payments.reject', $payment) }}" onsubmit="return confirm('Reject this payment submission?');">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold text-danger">Rejection Reason *</label>
                        <input type="text" name="rejection_reason" class="form-control form-control-sm" required placeholder="e.g., TrxID not found or amount mismatch">
                    </div>
                    <button type="submit" class="btn btn-outline-danger w-100"><i class="bi bi-x-circle me-1"></i> Reject Submission</button>
                </form>
            </div>
        </div>
        @endif

        <div class="card">
            <div class="card-header bg-white fw-semibold">WhatsApp Notification Logs</div>
            <div class="card-body small">
                @forelse($payment->notificationLogs as $nlog)
                    <div class="border rounded p-2 mb-2">
                        <div class="d-flex justify-content-between">
                            <strong>{{ ucfirst($nlog->recipient_type) }} ({{ $nlog->recipient_phone }})</strong>
                            @include('partials.status-badge', ['status' => $nlog->status])
                        </div>
                        @if($nlog->error_message)
                            <div class="text-danger mt-1">{{ $nlog->error_message }}</div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted">No WhatsApp notifications triggered yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
