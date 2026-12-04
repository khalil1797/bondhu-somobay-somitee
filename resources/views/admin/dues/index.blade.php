@extends('layouts.app')

@section('title', 'Monthly Dues')
@section('page_title', 'Monthly Deposit Dues Management')
@section('page_subtitle', 'Auto-generate monthly dues without duplicates and manage authorized adjustments')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-calendar-plus text-success me-1"></i> Generate Monthly Dues</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.dues.generate') }}" class="d-flex gap-2 align-items-end">
                    @csrf
                    <div class="flex-grow-1">
                        <label class="form-label small fw-semibold">Select Month (YYYY-MM)</label>
                        <input type="month" name="due_month" value="{{ $currentMonth }}" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-success"><i class="bi bi-lightning-charge me-1"></i> Generate</button>
                </form>
                <small class="text-muted d-block mt-2">Creates dues for all Active members using each member's current deposit rate. Duplicate dues are prevented automatically.</small>
                <hr class="my-2">
                <form method="POST" action="{{ route('admin.dues.process-overdue') }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning btn-sm w-100">
                        <i class="bi bi-whatsapp me-1"></i> Check Overdue &amp; Send Auto WhatsApp Alerts
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Filter Dues</div>
            <div class="card-body">
                <form method="GET" class="row g-2 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Month</label>
                        <input type="month" name="due_month" value="{{ $dueMonth }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Member</label>
                        <select name="member_id" class="form-select">
                            <option value="">All Members</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" @selected($memberId == $m->id)>{{ $m->member_code }} - {{ $m->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All</option>
                            @foreach(['unpaid','partial','pending','paid','overdue','waived'] as $st)
                                <option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 d-flex gap-1">
                        <button type="submit" class="btn btn-primary w-100">Filter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Member</th>
                    <th>Month</th>
                    <th>Due Date</th>
                    <th>Due Amount</th>
                    <th>Paid</th>
                    <th>Remaining</th>
                    <th>Status</th>
                    <th class="text-end">Adjust</th>
                </tr>
            </thead>
            <tbody>
                @forelse($dues as $due)
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $due->member->member_code }} - {{ $due->member->full_name }}</div>
                    </td>
                    <td class="fw-semibold">{{ format_due_month($due->due_month) }}</td>
                    <td>{{ $due->due_date->format('d M Y') }}</td>
                    <td>{{ format_bdt($due->amount) }}</td>
                    <td class="text-success">{{ format_bdt($due->paid_amount) }}</td>
                    <td class="fw-bold">{{ format_bdt($due->remainingAmount()) }}</td>
                    <td>@include('partials.status-badge', ['status' => $due->status])</td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#adjustDueModal{{ $due->id }}">
                            <i class="bi bi-sliders"></i> Adjust
                        </button>
                    </td>
                </tr>

                <div class="modal fade" id="adjustDueModal{{ $due->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" action="{{ route('admin.dues.adjust', $due) }}" class="modal-content">
                            @csrf @method('PATCH')
                            <div class="modal-header">
                                <h6 class="modal-title">Adjust Due: {{ $due->member->member_code }} ({{ format_due_month($due->due_month) }})</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Due Amount (৳)</label>
                                    <input type="number" step="0.01" min="0" name="amount" value="{{ $due->amount }}" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Status</label>
                                    <select name="status" class="form-select" required>
                                        @foreach(['unpaid','partial','paid','overdue','waived'] as $st)
                                            <option value="{{ $st }}" @selected($due->status === $st)>{{ ucfirst($st) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="mb-0">
                                    <label class="form-label small fw-semibold">Audit Reason / Notes *</label>
                                    <textarea name="notes" class="form-control" rows="2" required placeholder="Explain why this due is being adjusted...">{{ $due->notes }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                                <button type="submit" class="btn btn-primary btn-sm">Save Adjustment</button>
                            </div>
                        </form>
                    </div>
                </div>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No monthly dues found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($dues->hasPages())<div class="card-footer bg-white">{{ $dues->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
