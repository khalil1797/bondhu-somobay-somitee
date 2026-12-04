@extends('layouts.app')

@section('title', 'Members')
@section('page_title', 'Member Management')
@section('page_subtitle', 'Manage cooperative society members, monthly deposit rates, and account status')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Search</label>
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Search by Member ID (BSS-001), name, mobile, email...">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" @selected($status === 'active')>Active</option>
                    <option value="inactive" @selected($status === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search me-1"></i> Filter</button>
                <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary">Reset</a>
                <a href="{{ route('admin.members.create') }}" class="btn btn-success ms-auto"><i class="bi bi-person-plus me-1"></i> Add Member</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Member ID</th>
                    <th>Name & Father</th>
                    <th>Mobile / WhatsApp</th>
                    <th>Joining Date</th>
                    <th>Monthly Deposit</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($members as $member)
                <tr>
                    <td class="fw-bold text-primary">{{ $member->member_code }}</td>
                    <td>
                        <div class="fw-semibold">{{ $member->full_name }}</div>
                        <small class="text-muted">S/O: {{ $member->father_name }}</small>
                    </td>
                    <td>
                        @if($member->mobile)
                            <div>{{ $member->mobile }}</div>
                            <small class="text-success"><i class="bi bi-whatsapp"></i> {{ $member->whatsapp_number }}</small>
                        @else
                            <span class="badge bg-warning-subtle text-warning-emphasis">Pending Self-Setup</span>
                        @endif
                    </td>
                    <td>{{ $member->joining_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ format_bdt($member->monthly_deposit_amount) }}</td>
                    <td>@include('partials.status-badge', ['status' => $member->status])</td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('admin.members.show', $member) }}" class="btn btn-outline-primary" title="View Details"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('admin.members.edit', $member) }}" class="btn btn-outline-secondary" title="Edit"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('admin.members.toggle-status', $member) }}" class="d-inline" onsubmit="return confirm('Are you sure you want to change status for {{ $member->member_code }}? Financial history will be preserved.');">
                                @csrf
                                <button type="submit" class="btn btn-outline-{{ $member->isActive() ? 'danger' : 'success' }}" title="{{ $member->isActive() ? 'Deactivate' : 'Activate' }}">
                                    <i class="bi bi-{{ $member->isActive() ? 'person-dash' : 'person-check' }}"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No members found matching your filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($members->hasPages())
        <div class="card-footer bg-white">{{ $members->links('pagination::bootstrap-5') }}</div>
    @endif
</div>
@endsection
