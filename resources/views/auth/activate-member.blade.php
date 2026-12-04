<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Member Account Setup - {{ \App\Models\Setting::getValue('samity_name', 'Bondhu Somobay Somitee') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #0f172a 0%, #0f766e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .setup-card {
            max-width: 490px;
            width: 100%;
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
    </style>
</head>
<body class="p-3">
<div class="card setup-card">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-4 p-3 mb-2">
                <i class="bi bi-person-plus-fill fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">{{ \App\Models\Setting::getValue('samity_name', 'Bondhu Somobay Somitee') }}</h4>
            <p class="text-muted small mb-0">Activate Your Member ID, Add Mobile Number & Create Password</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger small py-2">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('member.activate.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold small">Member ID *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-card-heading"></i></span>
                    <input type="text" name="member_code" id="memberCodeInput" value="{{ old('member_code') }}" class="form-control text-uppercase fw-semibold" placeholder="BSS-001" required autofocus>
                </div>
                <div id="lookupFeedback" class="small mt-1"></div>
            </div>

            <div class="mb-3" id="pinWrapper" style="display: none;">
                <label class="form-label fw-semibold small">Activation PIN (Provided by Admin) *</label>
                <input type="text" name="activation_code" id="pinInput" value="{{ old('activation_code') }}" class="form-control" placeholder="Enter PIN">
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold small">Your Mobile Number *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-phone"></i></span>
                    <input type="text" name="mobile" id="mobileInput" value="{{ old('mobile') }}" class="form-control" placeholder="017XXXXXXXX" required>
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center">
                    <label class="form-label fw-semibold small mb-1">WhatsApp Number</label>
                    <div class="form-check form-check-inline small m-0">
                        <input class="form-check-input" type="checkbox" id="sameAsMobile" checked>
                        <label class="form-check-label text-muted" for="sameAsMobile">Same as mobile</label>
                    </div>
                </div>
                <div class="input-group">
                    <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                    <input type="text" name="whatsapp_number" id="whatsappInput" value="{{ old('whatsapp_number') }}" class="form-control" placeholder="017XXXXXXXX">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold small">Email (Optional)</label>
                <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="you@example.com">
            </div>

            <div class="row g-2 mb-4">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Create Password *</label>
                    <input type="password" name="password" class="form-control" minlength="6" placeholder="Min 6 chars" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Confirm Password *</label>
                    <input type="password" name="password_confirmation" class="form-control" minlength="6" placeholder="Repeat password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-check-circle me-1"></i> Save Mobile & Create My Password
            </button>
        </form>

        <div class="mt-3 text-center">
            <a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i> Back to Login</a>
        </div>
    </div>
</div>

<script>
    const codeInput = document.getElementById('memberCodeInput');
    const feedback = document.getElementById('lookupFeedback');
    const pinWrapper = document.getElementById('pinWrapper');
    const pinInput = document.getElementById('pinInput');
    const mobileInput = document.getElementById('mobileInput');
    const whatsappInput = document.getElementById('whatsappInput');
    const sameCheck = document.getElementById('sameAsMobile');

    function syncWhatsapp() {
        if (sameCheck.checked) {
            whatsappInput.value = mobileInput.value;
            whatsappInput.readOnly = true;
        } else {
            whatsappInput.readOnly = false;
        }
    }

    mobileInput.addEventListener('input', syncWhatsapp);
    sameCheck.addEventListener('change', syncWhatsapp);
    syncWhatsapp();

    let lookupTimer;
    codeInput.addEventListener('input', function () {
        clearTimeout(lookupTimer);
        const val = codeInput.value.trim();
        if (val.length < 4) {
            feedback.innerHTML = '';
            return;
        }
        lookupTimer = setTimeout(async () => {
            try {
                const res = await fetch(`{{ route('member.activate.lookup') }}?member_code=${encodeURIComponent(val)}`);
                const data = await res.json();
                if (!data.found) {
                    feedback.innerHTML = '<span class="text-danger"><i class="bi bi-x-circle me-1"></i>Member ID not found</span>';
                    pinWrapper.style.display = 'none';
                    pinInput.required = false;
                } else if (!data.is_active) {
                    feedback.innerHTML = `<span class="text-danger">${data.full_name} (${data.member_code}) — Inactive account</span>`;
                } else if (data.is_claimed) {
                    feedback.innerHTML = `<span class="text-warning-emphasis"><i class="bi bi-info-circle me-1"></i>${data.full_name} (${data.member_code}) already set a password. Please sign in.</span>`;
                    pinWrapper.style.display = 'none';
                } else {
                    feedback.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Found: ${data.full_name} (${data.member_code}) — Ready for setup!</span>`;
                    pinWrapper.style.display = data.requires_pin ? 'block' : 'none';
                    pinInput.required = Boolean(data.requires_pin);
                }
            } catch (e) {}
        }, 300);
    });
</script>
</body>
</html>
