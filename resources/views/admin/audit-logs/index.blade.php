@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page_title', 'Security & Financial Audit Logs')
@section('page_subtitle', 'Immutable activity trail of logins, payment approvals, due adjustments, and accounting changes')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Filter by Action</label>
                <input type="text" name="action" value="{{ $action }}" class="form-control" placeholder="e.g., payment.manual_approved, due.adjusted">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Description</th><th>IP</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap">{{ $log->created_at->format('d M Y H:i:s') }}</td>
                    <td>{{ $log->user?->name ?? 'System / Webhook' }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>
                        <div>{{ $log->description }}</div>
                        @if($log->old_values || $log->new_values)
                            <small class="text-muted">
                                @if($log->old_values) Old: <code>{{ json_encode($log->old_values) }}</code> @endif
                                @if($log->new_values) New: <code>{{ json_encode($log->new_values) }}</code> @endif
                            </small>
                        @endif
                    </td>
                    <td><code>{{ $log->ip_address }}</code></td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center py-4 text-muted">No audit records yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer bg-white">{{ $logs->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
