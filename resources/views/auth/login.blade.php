<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - {{ \App\Models\Setting::getValue('samity_name', 'Bondhu Somobay Somitee') }}</title>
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
        .login-card {
            max-width: 460px;
            width: 100%;
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .role-pills .nav-link {
            color: #475569;
            font-weight: 600;
            border-radius: 0.6rem;
        }
        .role-pills .nav-link.active {
            background-color: #0f766e;
            color: #ffffff;
        }
    </style>
</head>
<body class="p-3">
<div class="card login-card">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center bg-success-subtle text-success rounded-4 p-3 mb-3">
                <i class="bi bi-bank2 fs-2"></i>
            </div>
            <h4 class="fw-bold mb-1">{{ \App\Models\Setting::getValue('samity_name', 'Bondhu Somobay Somitee') }}</h4>
            <p class="text-muted small mb-0">Monthly Deposit &amp; Financial Management System</p>
        </div>

        @if(session('status'))
            <div class="alert alert-info small py-2">{{ session('status') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger small py-2">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger small py-2">
                {{ $errors->first() }}
            </div>
        @endif

        @php $activeTab = old('login_role', 'member'); @endphp

        <ul class="nav nav-pills nav-fill bg-light p-1 rounded-3 mb-4 role-pills" id="loginRoleTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'member' ? 'active' : '' }}" id="member-tab" data-bs-toggle="pill" data-bs-target="#member-pane" type="button" role="tab">
                    <i class="bi bi-person-badge me-1"></i> Member Login
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ $activeTab === 'admin' ? 'active' : '' }}" id="admin-tab" data-bs-toggle="pill" data-bs-target="#admin-pane" type="button" role="tab">
                    <i class="bi bi-shield-lock me-1"></i> Admin Login
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Member Login -->
            <div class="tab-pane fade {{ $activeTab === 'member' ? 'show active' : '' }}" id="member-pane" role="tabpanel">
                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <input type="hidden" name="login_role" value="member">

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Member ID or Mobile Number</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-vcard"></i></span>
                            <input type="text" name="login" value="{{ $activeTab === 'member' ? old('login') : '' }}" class="form-control" placeholder="e.g., BSS-001 or 017XXXXXXXX" required autofocus>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="rememberMember">
                        <label class="form-check-label small" for="rememberMember">Keep me signed in</label>
                    </div>

                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In as Member
                    </button>
                </form>

                <div class="mt-3 text-center">
                    <a href="{{ route('member.activate') }}" class="btn btn-outline-primary btn-sm w-100 py-2 fw-semibold">
                        <i class="bi bi-person-check me-1"></i> First-Time Member? Add Mobile &amp; Create Password
                    </a>
                </div>
            </div>

            <!-- Admin Login -->
            <div class="tab-pane fade {{ $activeTab === 'admin' ? 'show active' : '' }}" id="admin-pane" role="tabpanel">
                <form method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <input type="hidden" name="login_role" value="admin">

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Admin Email or Mobile</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-shield-check"></i></span>
                            <input type="text" name="login" value="{{ $activeTab === 'admin' ? old('login') : '' }}" class="form-control" placeholder="Enter admin email or mobile" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Admin Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-key"></i></span>
                            <input type="password" name="password" class="form-control" placeholder="Enter admin password" required>
                        </div>
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="rememberAdmin">
                        <label class="form-check-label small" for="rememberAdmin">Keep me signed in</label>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Sign In as Admin
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
