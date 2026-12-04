@extends('layouts.app')

@section('title', 'Add Member')
@section('page_title', 'Register New Member')
@section('page_subtitle', 'Assign Member ID (BSS-XXX); member can add their own mobile & create password themselves')

@section('content')
<div class="card">
    <div class="card-body p-4">
        <div class="alert alert-info small">
            <i class="bi bi-info-circle me-1"></i>
            <strong>Member Self-Setup:</strong> If you leave Mobile Number and Password blank, the member can visit the <strong>Member Account Setup</strong> page on login, enter their Member ID (<code>{{ $nextCode }}</code>), add their own mobile number, and create their own password.
        </div>

        <form method="POST" action="{{ route('admin.members.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Auto-Generated Member ID</label>
                    <input type="text" class="form-control bg-light fw-bold text-primary" value="{{ $nextCode }}" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Full Name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Father's Name *</label>
                    <input type="text" name="father_name" value="{{ old('father_name') }}" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mother's Name (Optional)</label>
                    <input type="text" name="mother_name" value="{{ old('mother_name') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mobile Number (Optional - member can add)</label>
                    <input type="text" name="mobile" value="{{ old('mobile') }}" class="form-control" placeholder="017XXXXXXXX">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">WhatsApp Number (Optional)</label>
                    <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}" class="form-control" placeholder="017XXXXXXXX">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Email (Optional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Joining Date *</label>
                    <input type="date" name="joining_date" value="{{ old('joining_date', now('Asia/Dhaka')->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Monthly Deposit Amount (৳) *</label>
                    <input type="number" step="0.01" min="100" name="monthly_deposit_amount" value="{{ old('monthly_deposit_amount', '1000') }}" class="form-control" required>
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Address *</label>
                    <input type="text" name="address" value="{{ old('address') }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Account Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="active" @selected(old('status', 'active') === 'active')>Active</option>
                        <option value="inactive" @selected(old('status') === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Initial Password (Optional — leave blank for self-setup)</label>
                    <input type="password" name="password" class="form-control" minlength="6" placeholder="Leave blank if member creates own">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Activation PIN (Optional security PIN)</label>
                    <input type="text" name="activation_code" value="{{ old('activation_code') }}" class="form-control" placeholder="Optional e.g. 4829">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Profile Photo (Optional)</label>
                    <input type="file" name="profile_photo" class="form-control" accept="image/*">
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i> Create Member</button>
                <a href="{{ route('admin.members.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
