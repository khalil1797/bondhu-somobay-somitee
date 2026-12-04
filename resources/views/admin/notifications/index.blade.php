@extends('layouts.app')

@section('title', 'WhatsApp Notification Logs')
@section('page_title', 'Meta WhatsApp Cloud API Logs')
@section('page_subtitle', 'Track sent, pending, and failed WhatsApp alerts and retry failures via Laravel Queue')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">Sent</small><h4 class="fw-bold text-success mb-0">{{ $counts['sent'] }}</h4></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">Pending / Queued</small><h4 class="fw-bold text-warning-emphasis mb-0">{{ $counts['pending'] }}</h4></div></div></div>
    <div class="col-md-4"><div class="card"><div class="card-body"><small class="text-muted">Failed</small><h4 class="fw-bold text-danger mb-0">{{ $counts['failed'] }}</h4></div></div></div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    @foreach(['sent','pending','failed'] as $st)<option value="{{ $st }}" @selected($status === $st)>{{ ucfirst($st) }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Recipient</label>
                <select name="recipient_type" class="form-select">
                    <option value="">All</option>
                    <option value="member" @selected($type === 'member')>Member</option>
                    <option value="admin" @selected($type === 'admin')>Admin</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="{{ route('admin.notifications.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr><th>Time</th><th>Recipient</th><th>Phone</th><th>Message Preview</th><th>Attempts</th><th>Status</th><th class="text-end">Action</th></tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td>{{ $log->created_at->format('d M Y H:i') }}</td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ ucfirst($log->recipient_type) }}</span>
                        @if($log->member)<div class="text-muted">{{ $log->member->member_code }}</div>@endif
                    </td>
                    <td><code>{{ $log->recipient_phone }}</code></td>
                    <td style="max-width: 340px;">
                        <div class="text-truncate" title="{{ $log->message_body }}">{{ $log->message_body }}</div>
                        @if($log->error_message)<small class="text-danger">{{ $log->error_message }}</small>@endif
                    </td>
                    <td>{{ $log->attempts }}</td>
                    <td>@include('partials.status-badge', ['status' => $log->status])</td>
                    <td class="text-end">
                        @if($log->status !== 'sent')
                        <form method="POST" action="{{ route('admin.notifications.retry', $log) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i> Retry</button>
                        </form>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No WhatsApp notification logs yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())<div class="card-footer bg-white">{{ $logs->links('pagination::bootstrap-5') }}</div>@endif
</div>
@endsection
