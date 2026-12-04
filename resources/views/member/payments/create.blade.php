@extends('layouts.app')

@section('title', 'Pay Monthly Deposit')
@section('page_title', 'Pay Monthly Deposit')
@section('page_subtitle', 'Pay online via gateway or submit a manual bKash, Nagad, or Bank transfer reference')

@section('content')
@if($payableDues->isEmpty())
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-check-circle-fill text-success fs-1"></i>
            <h5 class="mt-3 fw-bold">All Monthly Dues Are Paid!</h5>
            <p class="text-muted">You currently have no unpaid or overdue monthly deposits.</p>
            <a href="{{ route('member.dashboard') }}" class="btn btn-primary">Back to Dashboard</a>
        </div>
    </div>
@else
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('member.payments.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">1. Select Due Month *</label>
                        <select name="monthly_due_id" id="dueSelect" class="form-select" required>
                            @foreach($payableDues as $due)
                                <option value="{{ $due->id }}" data-remaining="{{ $due->remainingAmount() }}" @selected(old('monthly_due_id', $selectedDueId) == $due->id)>
                                    {{ format_due_month($due->due_month) }} — Payable: {{ format_bdt($due->remainingAmount()) }} ({{ ucfirst($due->status) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">2. Payable Amount (BDT ৳) *</label>
                        <input type="number" step="0.01" min="1" name="amount" id="amountInput" value="{{ old('amount', $payableDues->firstWhere('id', $selectedDueId)?->remainingAmount() ?? $payableDues->first()->remainingAmount()) }}" class="form-control fw-bold" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">3. Select Payment Method *</label>
                        <select name="payment_method_id" id="methodSelect" class="form-select" required>
                            @foreach($methods as $method)
                                <option value="{{ $method->id }}"
                                    data-online="{{ $method->is_online ? '1' : '0' }}"
                                    data-name="{{ $method->name }}"
                                    data-account-name="{{ $method->account_name }}"
                                    data-account-number="{{ $method->account_number }}"
                                    data-bank-name="{{ $method->bank_name }}"
                                    data-branch-name="{{ $method->branch_name }}"
                                    data-routing="{{ $method->routing_number }}"
                                    data-instructions="{{ $method->instructions }}"
                                    @selected(old('payment_method_id') == $method->id)>
                                    {{ $method->name }} {{ $method->is_online ? '(Instant Gateway)' : '(Manual Verification)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div id="manualFields" class="border rounded p-3 bg-light mb-3" style="display: none;">
                        <h6 class="fw-semibold mb-3"><i class="bi bi-receipt me-1"></i> Manual Transfer Submission Details</h6>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Transaction ID / Bank Reference *</label>
                                <input type="text" name="reference_no" id="refInput" value="{{ old('reference_no') }}" class="form-control" placeholder="e.g., BKS8H2K9L1">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Sender Mobile / Account No *</label>
                                <input type="text" name="sender_number" id="senderInput" value="{{ old('sender_number', $member->mobile) }}" class="form-control" placeholder="017XXXXXXXX">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Payment Date *</label>
                                <input type="date" name="payment_date" id="dateInput" value="{{ old('payment_date', now('Asia/Dhaka')->toDateString()) }}" max="{{ now('Asia/Dhaka')->toDateString() }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Payment Screenshot (Optional)</label>
                                <input type="file" name="screenshot" class="form-control" accept="image/*">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">Remarks (Optional)</label>
                                <input type="text" name="remarks" value="{{ old('remarks') }}" class="form-control" placeholder="Any helpful note for admin verification">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" id="submitBtn">
                        Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-primary-subtle">
            <div class="card-header bg-primary-subtle fw-semibold text-primary-emphasis">
                <i class="bi bi-info-circle me-1"></i> Official Samity Payment Instructions
            </div>
            <div class="card-body" id="methodInfoBox">
                <h6 class="fw-bold" id="infoName">-</h6>
                <p class="small text-muted mb-3" id="infoInstructions">-</p>
                <div id="infoAccountBlock" class="bg-light rounded p-3 small" style="display: none;">
                    <div><strong>Account Title:</strong> <span id="infoAccName">-</span></div>
                    <div><strong>Account / Wallet No:</strong> <code class="fs-6" id="infoAccNum">-</code></div>
                    <div id="infoBankRow" style="display:none;"><strong>Bank:</strong> <span id="infoBank">-</span> (<span id="infoBranch">-</span>)</div>
                    <div id="infoRoutingRow" style="display:none;"><strong>Routing No:</strong> <span id="infoRouting">-</span></div>
                </div>
                <div class="alert alert-light border small mt-3 mb-0">
                    <i class="bi bi-shield-lock text-success me-1"></i>
                    Online gateway payments are verified server-side before marking your due Paid. Manual submissions require Admin verification.
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold small">Bondhu Somobay Somitee – Official Accounts</div>
            <div class="card-body small">
                <div class="mb-2">
                    <div class="fw-bold text-primary">Payment Method 01 – Mobile Banking</div>
                    <div>bKash / Nagad: <code>01764645093</code></div>
                </div>
                <div>
                    <div class="fw-bold text-primary">Payment Method 02 – Bank</div>
                    <div>Dutch-Bangla Bank</div>
                    <div>Account Name: <strong>Yeasin Arafat</strong></div>
                    <div>Account No: <code>2111030541527</code></div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
    const dueSelect = document.getElementById('dueSelect');
    const amountInput = document.getElementById('amountInput');
    const methodSelect = document.getElementById('methodSelect');
    const manualFields = document.getElementById('manualFields');
    const submitBtn = document.getElementById('submitBtn');
    const refInput = document.getElementById('refInput');
    const senderInput = document.getElementById('senderInput');
    const dateInput = document.getElementById('dateInput');

    function syncDueAmount() {
        const opt = dueSelect?.selectedOptions[0];
        if (opt && opt.dataset.remaining) {
            amountInput.value = parseFloat(opt.dataset.remaining).toFixed(2);
            amountInput.max = opt.dataset.remaining;
        }
    }

    function syncMethodUI() {
        const opt = methodSelect?.selectedOptions[0];
        if (!opt) return;

        const isOnline = opt.dataset.online === '1';
        manualFields.style.display = isOnline ? 'none' : 'block';
        refInput.required = !isOnline;
        senderInput.required = !isOnline;
        dateInput.required = !isOnline;

        submitBtn.innerHTML = isOnline
            ? '<i class="bi bi-lock-fill me-1"></i> Proceed to Online Payment Gateway'
            : '<i class="bi bi-send-check me-1"></i> Submit Manual Payment for Verification';

        document.getElementById('infoName').textContent = opt.dataset.name || '';
        document.getElementById('infoInstructions').textContent = opt.dataset.instructions || '';

        const accBlock = document.getElementById('infoAccountBlock');
        if (!isOnline && opt.dataset.accountNumber) {
            accBlock.style.display = 'block';
            document.getElementById('infoAccName').textContent = opt.dataset.accountName || '-';
            document.getElementById('infoAccNum').textContent = opt.dataset.accountNumber || '-';

            const hasBank = Boolean(opt.dataset.bankName);
            document.getElementById('infoBankRow').style.display = hasBank ? 'block' : 'none';
            document.getElementById('infoBank').textContent = opt.dataset.bankName || '';
            document.getElementById('infoBranch').textContent = opt.dataset.branchName || '';

            const hasRouting = Boolean(opt.dataset.routing);
            document.getElementById('infoRoutingRow').style.display = hasRouting ? 'block' : 'none';
            document.getElementById('infoRouting').textContent = opt.dataset.routing || '';
        } else {
            accBlock.style.display = 'none';
        }
    }

    dueSelect?.addEventListener('change', syncDueAmount);
    methodSelect?.addEventListener('change', syncMethodUI);
    syncMethodUI();
</script>
@endpush
