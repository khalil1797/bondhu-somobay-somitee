@extends('layouts.app')

@section('title', 'My Profile')
@section('page_title', 'My Profile & Notifications')
@section('page_subtitle', 'Personal membership information, mobile number management, password security, and WhatsApp alerts')

@section('content')
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold">Membership Profile</div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <dt class="col-5 text-muted">Member ID</dt><dd class="col-7 fw-bold text-primary">{{ $member->member_code }}</dd>
                    <dt class="col-5 text-muted">Full Name</dt><dd class="col-7">{{ $member->full_name }}</dd>
                    <dt class="col-5 text-muted">Father's Name</dt><dd class="col-7">{{ $member->father_name }}</dd>
                    <dt class="col-5 text-muted">Mother's Name</dt><dd class="col-7">{{ $member->mother_name ?: '-' }}</dd>
                    <dt class="col-5 text-muted">Mobile</dt><dd class="col-7">{{ $member->mobile ?: 'Not set' }}</dd>
                    <dt class="col-5 text-muted">WhatsApp</dt><dd class="col-7">{{ $member->whatsapp_number ?: 'Not set' }}</dd>
                    <dt class="col-5 text-muted">Email</dt><dd class="col-7">{{ $member->email ?: '-' }}</dd>
                    <dt class="col-5 text-muted">Monthly Deposit</dt><dd class="col-7 fw-semibold">{{ format_bdt($member->monthly_deposit_amount) }}</dd>
                    <dt class="col-5 text-muted">Joining Date</dt><dd class="col-7">{{ $member->joining_date->format('d M Y') }}</dd>
                    <dt class="col-5 text-muted">Address</dt><dd class="col-7">{{ $member->address }}</dd>
                </dl>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-phone me-1 text-primary"></i> Update My Mobile & Contact Info</div>
            <div class="card-body">
                <form method="POST" action="{{ route('member.profile.contact') }}">
                    @csrf @method('PUT')
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Mobile Number *</label>
                        <input type="text" name="mobile" value="{{ old('mobile', $member->mobile) }}" class="form-control form-control-sm" placeholder="017XXXXXXXX" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">WhatsApp Number (Leave blank to match mobile)</label>
                        <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $member->whatsapp_number) }}" class="form-control form-control-sm" placeholder="88017XXXXXXXX">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email (Optional)</label>
                        <input type="email" name="email" value="{{ old('email', $member->email) }}" class="form-control form-control-sm">
                    </div>
                    <button type="submit" class="btn btn-success btn-sm">Save Mobile & Contact Info</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-lock me-1 text-primary"></i> Change Login Password</div>
            <div class="card-body">
                <form method="POST" action="{{ route('member.profile.password') }}">
                    @csrf @method('PUT')
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">New Password</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="password_confirmation" class="form-control form-control-sm" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm">Update Password</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header bg-white fw-semibold">WhatsApp Notification History</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>Date</th><th>WhatsApp To</th><th>Message</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($notifications as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td><code>{{ $log->recipient_phone }}</code></td>
                            <td>{{ $log->message_body }}</td>
                            <td>@include('partials.status-badge', ['status' => $log->status])</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center py-4 text-muted">No notification history yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($notifications->hasPages())<div class="card-footer bg-white">{{ $notifications->links('pagination::bootstrap-5') }}</div>@endif
        </div>
    </div>
</div>
@endsection
