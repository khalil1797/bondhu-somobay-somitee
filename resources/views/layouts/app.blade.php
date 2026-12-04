<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - {{ \App\Models\Setting::getValue('samity_name', config('samity.name')) }}</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --samity-primary: #0f766e;
            --samity-primary-dark: #0d5d57;
            --samity-sidebar-bg: #0f172a;
            --samity-sidebar-hover: #1e293b;
            --samity-bg: #f1f5f9;
        }
        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--samity-bg);
            color: #1e293b;
        }
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: var(--samity-sidebar-bg);
            color: #cbd5e1;
            transition: transform 0.25s ease;
        }
        .sidebar .brand {
            padding: 1.25rem 1.25rem;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .sidebar .nav-link {
            color: #94a3b8;
            padding: 0.65rem 1rem;
            border-radius: 0.5rem;
            margin: 0.15rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
            font-size: 0.92rem;
        }
        .sidebar .nav-link:hover {
            background: var(--samity-sidebar-hover);
            color: #f8fafc;
        }
        .sidebar .nav-link.active {
            background: var(--samity-primary);
            color: #ffffff;
        }
        .sidebar-heading {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            padding: 0.9rem 1.5rem 0.35rem;
            font-weight: 700;
        }
        .topbar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 0.75rem 1.5rem;
        }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .kpi-card {
            transition: transform 0.15s ease;
        }
        .kpi-card:hover {
            transform: translateY(-2px);
        }
        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 0.65rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
        .btn-primary {
            background-color: var(--samity-primary);
            border-color: var(--samity-primary);
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--samity-primary-dark);
            border-color: var(--samity-primary-dark);
        }
        .table thead th {
            background-color: #f8fafc;
            font-size: 0.78rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #475569;
            font-weight: 600;
        }
        @media (max-width: 991.98px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                z-index: 1045;
                transform: translateX(-100%);
            }
            .sidebar.show {
                transform: translateX(0);
            }
        }
        @media print {
            .sidebar, .topbar, .no-print {
                display: none !important;
            }
            body {
                background: #fff !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
<div class="d-flex">
    @auth
    <aside id="appSidebar" class="sidebar flex-shrink-0 d-flex flex-column">
        <div class="brand d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-success-subtle text-success p-2 rounded-3">
                    <i class="bi bi-bank2 fs-5"></i>
                </span>
                <div>
                    <div class="fw-bold text-white lh-sm">{{ \App\Models\Setting::getValue('samity_name', 'Smart Samity') }}</div>
                    <small class="text-secondary" style="font-size: 0.72rem;">{{ auth()->user()->isAdmin() ? 'Admin Portal' : 'Member Portal' }}</small>
                </div>
            </div>
            <button class="btn btn-sm btn-outline-secondary d-lg-none" type="button" onclick="toggleSidebar()">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="flex-grow-1 overflow-auto py-2">
            @if(auth()->user()->isAdmin())
                <div class="sidebar-heading">Overview</div>
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>

                <div class="sidebar-heading">Society & Deposits</div>
                <a href="{{ route('admin.members.index') }}" class="nav-link {{ request()->routeIs('admin.members.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> Members
                </a>
                <a href="{{ route('admin.dues.index') }}" class="nav-link {{ request()->routeIs('admin.dues.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar2-check"></i> Monthly Dues
                </a>
                <a href="{{ route('admin.payments.index') }}" class="nav-link {{ request()->routeIs('admin.payments.*') ? 'active' : '' }}">
                    <i class="bi bi-credit-card"></i> Payments
                    @php $pendingBadge = \App\Models\Payment::where('status', 'pending')->count(); @endphp
                    @if($pendingBadge > 0)
                        <span class="badge bg-warning text-dark ms-auto">{{ $pendingBadge }}</span>
                    @endif
                </a>

                <div class="sidebar-heading">Accounting & Reports</div>
                <a href="{{ route('admin.incomes.index') }}" class="nav-link {{ request()->routeIs('admin.incomes.*') ? 'active' : '' }}">
                    <i class="bi bi-graph-up-arrow"></i> Income
                </a>
                <a href="{{ route('admin.expenses.index') }}" class="nav-link {{ request()->routeIs('admin.expenses.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt"></i> Expenses
                </a>
                <a href="{{ route('admin.reports.index') }}" class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> Reports & Exports
                </a>

                <div class="sidebar-heading">System</div>
                <a href="{{ route('admin.notifications.index') }}" class="nav-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
                    <i class="bi bi-whatsapp"></i> WhatsApp Logs
                </a>
                <a href="{{ route('admin.audit-logs.index') }}" class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i> Audit Logs
                </a>
                <a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
                    <i class="bi bi-gear"></i> Settings
                </a>
            @else
                <div class="sidebar-heading">Member Menu</div>
                <a href="{{ route('member.dashboard') }}" class="nav-link {{ request()->routeIs('member.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-house-door"></i> My Dashboard
                </a>
                <a href="{{ route('member.payments.create') }}" class="nav-link {{ request()->routeIs('member.payments.create') ? 'active' : '' }}">
                    <i class="bi bi-wallet2"></i> Pay Monthly Deposit
                </a>
                <a href="{{ route('member.payments.index') }}" class="nav-link {{ request()->routeIs('member.payments.index') ? 'active' : '' }}">
                    <i class="bi bi-clock-history"></i> Payment & Due History
                </a>
                <a href="{{ route('member.profile') }}" class="nav-link {{ request()->routeIs('member.profile') ? 'active' : '' }}">
                    <i class="bi bi-person-badge"></i> Profile & Notifications
                </a>
            @endif
        </div>

        <div class="p-3 border-top border-secondary border-opacity-25">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100 d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-right"></i> Sign Out
                </button>
            </form>
        </div>
    </aside>
    @endauth

    <div class="flex-grow-1 min-w-0 d-flex flex-column">
        @auth
        <header class="topbar d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="toggleSidebar()">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h5 class="mb-0 fw-semibold">@yield('page_title', 'Dashboard')</h5>
                    @hasSection('page_subtitle')
                        <small class="text-muted">@yield('page_subtitle')</small>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-light text-dark border d-none d-md-inline-flex align-items-center gap-1">
                    <i class="bi bi-clock text-primary"></i>
                    {{ now('Asia/Dhaka')->format('d M Y, h:i A') }} (BDT)
                </span>

                <div class="dropdown">
                    <button class="btn btn-light border btn-sm dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span>{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="dropdown-header small text-muted">
                            Role: {{ ucfirst(auth()->user()->role) }}
                            @if(auth()->user()->member)
                                ({{ auth()->user()->member->member_code }})
                            @endif
                        </li>
                        @if(auth()->user()->isMember())
                            <li><a class="dropdown-item" href="{{ route('member.profile') }}"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        @else
                            <li><a class="dropdown-item" href="{{ route('admin.settings.index') }}"><i class="bi bi-gear me-2"></i>Settings</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>
        @endauth

        <main class="p-3 p-md-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
                    <i class="bi bi-info-circle-fill me-2"></i>{{ session('warning') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon me-1"></i>Please fix the following issues:</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
    function toggleSidebar() {
        document.getElementById('appSidebar')?.classList.toggle('show');
    }
</script>
@stack('scripts')
</body>
</html>
