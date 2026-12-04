@extends('layouts.app')

@section('title', 'Edit Member')
@section('page_title', 'Edit Member: ' . $member->member_code)
@section('page_subtitle', 'Update profile or monthly deposit rate (past financial records remain unchanged)')

@section('content')
<div class="card">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('admin.members.update', $member) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Member ID</label>
                    <input type="text" class="form-control bg-light fw-bold" value="{{ $member->member_code }}" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Full Name *</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $member->full_name) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Father's Name *</label>
                    <input type="text" name="father_name" value="{{ old('father_name', $member->father_name) }}" class="form-control" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mother's Name</label>
                    <input type="text" name="mother_name" value="{{ old('mother_name', $member->mother_name) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Mobile Number</label>
                    <input type="text" name="mobile" value="{{ old('mobile', $member->mobile) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">WhatsApp Number</label>
                    <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $member->whatsapp_number) }}" class="form-control">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Email</label>
                    <input type="email" name="email" value="{{ old('email', $member->email) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Joining Date *</label>
                    <input type="date" name="joining_date" value="{{ old('joining_date', $member->joining_date->toDateString()) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Monthly Deposit Amount (৳) *</label>
                    <input type="number" step="0.01" min="100" name="monthly_deposit_amount" value="{{ old('monthly_deposit_amount', $member->monthly_deposit_amount) }}" class="form-control" required>
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold small">Address *</label>
                    <input type="text" name="address" value="{{ old('address', $member->address) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Status *</label>
                    <select name="status" class="form-select" required>
                        <option value="active" @selected(old('status', $member->status) === 'active')>Active</option>
                        <option value="inactive" @selected(old('status', $member->status) === 'inactive')>Inactive</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Reset Password (Leave blank to keep current)</label>
                    <input type="password" name="password" class="form-control" minlength="6">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Replace Profile Photo</label>
                    <input type="file" name="profile_photo" class="form-control" accept="image/*">
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small">Notes</label>
                    <input type="text" name="notes" value="{{ old('notes', $member->notes) }}" class="form-control">
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save Changes</button>
                <a href="{{ route('admin.members.show', $member) }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
