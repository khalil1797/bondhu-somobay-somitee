@extends('layouts.app')

@section('title', $member->member_code . ' - ' . $member->full_name)
@section('page_title', $member->full_name . ' (' . $member->member_code . ')')
@section('page_subtitle', 'Member details, monthly deposit dues, and complete financial history')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-3">
                    @if($member->profile_photo)
                        <img src="{{ asset('storage/' . $member->profile_photo) }}" class="rounded-circle object-fit-cover" width="64" height="64" alt="Photo">
                    @else
                        <div class="rounded-circle bg-primary-subtle text-primary d-flex align-items-center justify-content-center fw-bold fs-4" style="width:64px;height:64px;">
                            {{ strtoupper(substr($member->full_name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <h5 class="mb-0 fw-bold">{{ $member->full_name }}</h5>
                        <div class="text-primary fw-semibold">{{ $member->member_code }}</div>
                        @include('partials.status-badge', ['status' => $member->status])
                    </div>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Father's Name</dt><dd class="col-7">{{ $member->father_name }}</dd>
                    <dt class="col-5 text-muted">Mother's Name</dt><dd class="col-7">{{ $member->mother_name ?: '-' }}</dd>
                    <dt class="col-5 text-muted">Mobile</dt><dd class="col-7">{{ $member->mobile ?: 'Not added yet' }}</dd>
                    <dt class="col-5 text-muted">WhatsApp</dt><dd class="col-7">{{ $member->whatsapp_number ?: 'Not added yet' }}</dd>
                    <dt class="col-5 text-muted">Email</dt><dd class="col-7">{{ $member->email ?: '-' }}</dd>
                    <dt class="col-5 text-muted">Joining Date</dt><dd class="col-7">{{ $member->joining_date->format('d M Y') }}</dd>
                    <dt class="col-5 text-muted">Address</dt><dd class="col-7">{{ $member->address }}</dd>
                    <dt class="col-5 text-muted">Account Setup</dt>
                    <dd class="col-7">
                        @if($member->isAccountClaimed())
                            <span class="badge bg-success-subtle text-success">Activated</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis">Ready for Member Self-Setup</span>
                        @endif
                    </dd>
                </dl>
                <div class="mt-3 d-flex flex-wrap gap-2">
                    <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-sm btn-primary flex-fill"><i class="bi bi-pencil me-1"></i> Edit Profile</a>
                    <a href="{{ route('admin.reports.index', ['type' => 'member_statement', 'member_id' => $member->id]) }}" class="btn btn-sm btn-outline-secondary flex-fill"><i class="bi bi-file-text me-1"></i> Statement</a>
                    @if($member->isAccountClaimed())
                        <form method="POST" action="{{ route('admin.members.reset-activation', $member) }}" class="w-100" onsubmit="return confirm('Allow {{ $member->member_code }} to re-create their password & mobile on the setup page?');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-warning w-100"><i class="bi bi-key me-1"></i> Allow Member Self-Setup</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-md-3">
                <div class="card"><div class="card-body">
                    <small class="text-muted">Monthly Deposit</small>
                    <h5 class="fw-bold mb-0 mt-1">{{ format_bdt($member->monthly_deposit_amount) }}</h5>
                </div></div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card"><div class="card-body">
                    <small class="text-muted">Total Deposited</small>
                    <h5 class="fw-bold text-success mb-0 mt-1">{{ format_bdt($stats['total_deposited']) }}</h5>
                </div></div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card"><div class="card-body">
                    <small class="text-muted">Paid Months</small>
                    <h5 class="fw-bold mb-0 mt-1">{{ $stats['paid_months'] }}</h5>
                </div></div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div class="card"><div class="card-body">
                    <small class="text-muted">Outstanding Due</small>
                    <h5 class="fw-bold text-danger mb-0 mt-1">{{ format_bdt($stats['outstanding_due']) }}</h5>
                </div></div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Month-wise Deposit Dues</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead>
                        <tr><th>Month</th><th>Due Date</th><th>Amount</th><th>Paid</th><th>Remaining</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @forelse($dues as $due)
                        <tr>
                            <td class="fw-semibold">{{ format_due_month($due->due_month) }}</td>
                            <td>{{ $due->due_date->format('d M Y') }}</td>
                            <td>{{ format_bdt($due->amount) }}</td>
                            <td>{{ format_bdt($due->paid_amount) }}</td>
                            <td class="fw-semibold">{{ format_bdt($due->remainingAmount()) }}</td>
                            <td>@include('partials.status-badge', ['status' => $due->status])</td>
                        </tr>
                        @empty
                        <tr><td colspan="6" class="text-center py-3 text-muted">No dues generated yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($dues->hasPages())<div class="card-footer bg-white">{{ $dues->links('pagination::bootstrap-5') }}</div>@endif
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold">Payment History</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0 small">
                    <thead>
                        <tr><th>Date</th><th>Payment No</th><th>Method</th><th>Transaction ID</th><th>Amount</th><th>Status</th><th>Receipt</th></tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $p)
                        <tr>
                            <td>{{ $p->payment_date->format('d M Y') }}</td>
                            <td><a href="{{ route('admin.payments.show', $p) }}">{{ $p->payment_number }}</a></td>
                            <td>{{ $p->paymentMethod->name }}</td>
                            <td><code>{{ $p->transaction_id }}</code></td>
                            <td class="fw-semibold">{{ format_bdt($p->amount) }}</td>
                            <td>@include('partials.status-badge', ['status' => $p->status])</td>
                            <td>
                                @if($p->isPaid())
                                    <a href="{{ route('admin.payments.receipt', $p) }}" class="btn btn-xs btn-outline-success py-0 px-2"><i class="bi bi-download"></i></a>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="7" class="text-center py-3 text-muted">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($payments->hasPages())<div class="card-footer bg-white">{{ $payments->links('pagination::bootstrap-5') }}</div>@endif
        </div>
    </div>
</div>
@endsection
