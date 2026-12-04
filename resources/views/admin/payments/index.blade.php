@extends('layouts.app')

@section('title', 'Payments')
@section('page_title', 'Payments & Manual Verification')
@section('page_subtitle', 'Verify manual bKash/Nagad/Bank submissions and inspect gateway transactions')

@section('content')
@if($pendingCount > 0)
<div class="alert alert-warning d-flex align-items-center justify-content-between">
    <div><i class="bi bi-hourglass-split me-2"></i><strong>{{ $pendingCount }}</strong> manual payment(s) awaiting your verification. Pending payments are NOT counted toward Samity balance until approved.</div>
    <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="btn btn-sm btn-warning fw-semibold">Filter Pending</a>
</div>
@endif

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Payment No, TrxID, Reference...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Member</label>
                <select name="member_id" class="form-select">
                    <option value="">All Members</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected($memberId == $m->id)>{{ $m->member_code }} - {{ $m->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Method</label>
                <select name="payment_method_id" class="form-select">
                    <option value="">All</option>
                    @foreach($methods as $method)
                        <option value="{{ $method->id }}" @selected($methodId == $method->id)>{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    @foreach(['pending','processing','paid','rejected','failed','cancelled'] as $st)
                        <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-primary flex-fill">Filter</button>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Payment No</th>
                    <th>Member</th>
                    <th>Due Month</th>
                    <th>Method</th>
                    <th>Reference / TrxID</th>
                    <th>Date</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($payments as $p)
                <tr>
                    <td class="fw-semibold">{{ $p->payment_number }}</td>
                    <td>
                        <div>{{ $p->member->member_code }}</div>
                        <small class="text-muted">{{ $p->member->full_name }}</small>
                    </td>
                    <td>{{ $p->monthlyDue ? format_due_month($p->monthlyDue->due_month) : '-' }}</td>
                    <td>
                        <div>{{ $p->paymentMethod->name }}</div>
                        <small class="text-muted">{{ ucfirst($p->payment_mode) }}</small>
                    </td>
                    <td>
                        <code>{{ $p->reference_no ?: $p->transaction_id }}</code>
                        @if($p->sender_number)<div class="text-muted">From: {{ $p->sender_number }}</div>@endif
                    </td>
                    <td>{{ $p->payment_date->format('d M Y') }}</td>
                    <td class="fw-bold">{{ format_bdt($p->amount) }}</td>
                    <td>@include('partials.status-badge', ['status' => $p->status])</td>
                    <td class="text-end">
                        <a href="{{ route('admin.payments.show', $p) }}" class="btn btn-sm btn-{{ $p->isPending() ? 'warning' : 'outline-primary' }}">
                            {{ $p->isPending() ? 'Review' : 'Details' }}
                        </a>
                        @if($p->isPaid())
                            <a href="{{ route('admin.payments.receipt', $p) }}" class="btn btn-sm btn-outline-success" title="Receipt PDF"><i class="bi bi-file-earmark-pdf"></i></a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-4 text-muted">No payment records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($payments->hasPages())<div class="card-footer bg-white">{{ $payments->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
