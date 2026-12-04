@extends('layouts.app')

@section('title', 'System Settings')
@section('page_title', 'Samity, Gateway & WhatsApp Settings')
@section('page_subtitle', 'Configure society profile, encrypted API credentials, and official payment accounts')

@section('content')
<div class="row g-4">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('admin.settings.update') }}">
            @csrf
            @foreach(['samity' => 'Samity Profile & Rules', 'payment' => 'Payment Gateway Credentials (SSLCommerz / bKash / Nagad)', 'whatsapp' => 'Meta WhatsApp Cloud API Configuration'] as $groupKey => $groupTitle)
            <div class="card mb-4">
                <div class="card-header bg-white fw-semibold">{{ $groupTitle }}</div>
                <div class="card-body">
                    <div class="row g-3">
                        @foreach($grouped->get($groupKey, collect()) as $setting)
                        <div class="col-md-6">
                            @if($setting->type === 'boolean')
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" id="set_{{ $setting->key }}" name="settings[{{ $setting->key }}]" value="1" @checked($setting->getDecryptedValue() == '1')>
                                    <label class="form-check-label small fw-semibold" for="set_{{ $setting->key }}">{{ $setting->label }}</label>
                                </div>
                            @elseif($setting->type === 'text')
                                <label class="form-label small fw-semibold">{{ $setting->label }}</label>
                                <textarea name="settings[{{ $setting->key }}]" class="form-control form-control-sm" rows="2" placeholder="{{ $setting->is_encrypted ? 'Encrypted (leave blank to keep existing)' : '' }}">{{ $setting->is_encrypted ? '' : $setting->getDecryptedValue() }}</textarea>
                            @elseif($setting->is_encrypted || $setting->type === 'secret')
                                <label class="form-label small fw-semibold">{{ $setting->label }}</label>
                                <input type="password" name="settings[{{ $setting->key }}]" class="form-control form-control-sm" placeholder="{{ $setting->value ? '••••••• (Saved encrypted)' : 'Enter secret token/key' }}">
                            @else
                                <label class="form-label small fw-semibold">{{ $setting->label }}</label>
                                <input type="text" name="settings[{{ $setting->key }}]" value="{{ $setting->getDecryptedValue() }}" class="form-control form-control-sm">
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endforeach

            <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Save All Settings</button>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header bg-white fw-semibold">Payment Methods & Official Account Details</div>
            <div class="card-body">
                @foreach($paymentMethods as $pm)
                <form method="POST" action="{{ route('admin.settings.payment-methods.update', $pm) }}" class="border rounded p-3 mb-3">
                    @csrf @method('PUT')
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge bg-{{ $pm->is_online ? 'primary' : 'secondary' }}">{{ strtoupper($pm->type) }}</span>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" @checked($pm->is_active) id="pm_{{ $pm->id }}">
                            <label class="form-check-label small" for="pm_{{ $pm->id }}">Active</label>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Display Name</label>
                        <input type="text" name="name" value="{{ $pm->name }}" class="form-control form-control-sm" required>
                    </div>
                    @if(!$pm->is_online)
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small">Account Name</label>
                            <input type="text" name="account_name" value="{{ $pm->account_name }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label small">Account / Wallet No</label>
                            <input type="text" name="account_number" value="{{ $pm->account_number }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    @if($pm->channel === 'bank_transfer')
                    <div class="row g-2 mb-2">
                        <div class="col-6"><input type="text" name="bank_name" value="{{ $pm->bank_name }}" placeholder="Bank Name" class="form-control form-control-sm"></div>
                        <div class="col-6"><input type="text" name="branch_name" value="{{ $pm->branch_name }}" placeholder="Branch" class="form-control form-control-sm"></div>
                    </div>
                    @endif
                    @endif
                    <div class="mb-2">
                        <label class="form-label small">Member Instructions</label>
                        <textarea name="instructions" class="form-control form-control-sm" rows="2">{{ $pm->instructions }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">Update {{ $pm->code }}</button>
                </form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
