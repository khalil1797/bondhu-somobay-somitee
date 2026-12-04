@extends('layouts.app')

@section('title', 'Member Dashboard')
@section('page_title', 'Welcome, ' . $member->full_name)
@section('page_subtitle', 'Member ID: ' . $member->member_code . ' · Personal Savings & Payment Summary')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <small class="text-muted">Member ID & Monthly Rate</small>
                <h5 class="fw-bold text-primary mb-0 mt-1">{{ $member->member_code }}</h5>
                <div class="small fw-semibold mt-1">{{ format_bdt($summary['monthly_deposit']) }} / month</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <small class="text-muted">Total Deposited Amount</small>
                <h4 class="fw-bold text-success mb-0 mt-1">{{ format_bdt($summary['total_deposited']) }}</h4>
                <small class="text-muted">{{ $summary['paid_months'] }} paid month(s)</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card h-100">
            <div class="card-body">
                <small class="text-muted">Outstanding Due</small>
                <h4 class="fw-bold text-danger mb-0 mt-1">{{ format_bdt($summary['outstanding_due']) }}</h4>
                <small class="text-muted">Verified payments only</small>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card kpi-card h-100 bg-primary text-white">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <small class="opacity-75">Latest Payment Status</small>
                    <div class="fw-bold mt-1">
                        @if($summary['latest_payment'])
                            {{ ucfirst($summary['latest_payment']->status) }} ({{ format_bdt($summary['latest_payment']->amount) }})
                        @else
                            No payments yet
                        @endif
                    </div>
                </div>
                <a href="{{ route('member.payments.create') }}" class="btn btn-light btn-sm fw-semibold mt-2">
                    <i class="bi bi-wallet2 me-1"></i> Pay Now
                </a>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Monthly Deposit History</span>
                <a href="{{ route('member.payments.index') }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>Month</th><th>Due Amount</th><th>Paid</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                    <tbody>
                        @forelse($dues as $due)
                        <tr>
                            <td class="fw-semibold">{{ format_due_month($due->due_month) }}</td>
                            <td>{{ format_bdt($due->amount) }}</td>
                            <td class="text-success">{{ format_bdt($due->paid_amount) }}</td>
                            <td>@include('partials.status-badge', ['status' => $due->status])</td>
                            <td class="text-end">
                                @if($due->isPayable())
                                    <a href="{{ route('member.payments.create', ['due_id' => $due->id]) }}" class="btn btn-xs btn-primary py-0 px-2">Pay</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="text-center py-3 text-muted">No monthly dues generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Payments & Receipts</span>
                <a href="{{ route('member.payments.index') }}" class="btn btn-sm btn-outline-primary">Full History</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>Date</th><th>Month</th><th>Method</th><th>Amount</th><th>Status</th><th>Receipt</th></tr></thead>
                    <tbody>
                        @forelse($recentPayments as $p)
                        <tr>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td>{{ $p->monthlyDue ? format_due_month($p->monthlyDue->due_month) : '-' }}</td>
                            <td>{{ $p->paymentMethod->name }}</td>
                            <td class="fw-semibold">{{ format_bdt($p->amount) }}</td>
                            <td>@include('partials.status-badge', ['status' => $p->status])</td>
                            <td>
                                @if($p->isPaid())
                                    <a href="{{ route('member.payments.receipt', $p) }}" class="btn btn-xs btn-outline-success py-0 px-2" title="Download PDF"><i class="bi bi-download"></i></a>
                                @else - @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-3 text-muted">No payments found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
