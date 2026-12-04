@extends('layouts.app')

@section('title', 'Payment & Due History')
@section('page_title', 'My Payment & Deposit History')
@section('page_subtitle', 'Track payment verification status and download official PDF receipts')

@section('content')
<div class="d-flex justify-content-end mb-3">
    <a href="{{ route('member.payments.create') }}" class="btn btn-primary"><i class="bi bi-wallet2 me-1"></i> Pay Monthly Deposit</a>
</div>

<div class="card mb-4">
    <div class="card-header bg-white fw-semibold">Payment Submissions & Online Transactions</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr><th>Date</th><th>Payment No</th><th>Month</th><th>Method</th><th>TrxID / Ref</th><th>Amount</th><th>Status</th><th class="text-end">Receipt</th></tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                <tr>
                    <td>{{ $p->payment_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $p->payment_number }}</td>
                    <td>{{ $p->monthlyDue ? format_due_month($p->monthlyDue->due_month) : '-' }}</td>
                    <td>{{ $p->paymentMethod->name }}</td>
                    <td><code>{{ $p->reference_no ?: $p->transaction_id }}</code></td>
                    <td class="fw-bold">{{ format_bdt($p->amount) }}</td>
                    <td>
                        @include('partials.status-badge', ['status' => $p->status])
                        @if($p->rejection_reason)<div class="text-danger small mt-1">{{ $p->rejection_reason }}</div>@endif
                    </td>
                    <td class="text-end">
                        @if($p->isPaid())
                            <a href="{{ route('member.payments.receipt', $p) }}" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-pdf me-1"></i> Receipt</a>
                        @else - @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">You haven't made any payments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())<div class="card-footer bg-white">{{ $payments->links('pagination::bootstrap-5') }}</div>@endif
</div>

<div class="card">
    <div class="card-header bg-white fw-semibold">All Monthly Dues</div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead><tr><th>Month</th><th>Due Date</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($dues as $due)
                <tr>
                    <td class="fw-semibold">{{ format_due_month($due->due_month) }}</td>
                    <td>{{ $due->due_date->format('d M Y') }}</td>
                    <td>{{ format_bdt($due->amount) }}</td>
                    <td>{{ format_bdt($due->paid_amount) }}</td>
                    <td class="fw-bold">{{ format_bdt($due->remainingAmount()) }}</td>
                    <td>@include('partials.status-badge', ['status' => $due->status])</td>
                    <td class="text-end">
                        @if($due->isPayable())
                            <a href="{{ route('member.payments.create', ['due_id' => $due->id]) }}" class="btn btn-sm btn-primary">Pay Now</a>
                        @else - @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-3 text-muted">No dues found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($dues->hasPages())<div class="card-footer bg-white">{{ $dues->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
