@extends('layouts.app')

@section('title', 'Admin Dashboard')
@section('page_title', 'Samity Financial Dashboard')
@section('page_subtitle', 'Real-time overview of member savings, collections, dues, and verified balance')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Total / Active Members</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ $summary['total_members'] }} <small class="text-success fs-6">({{ $summary['active_members'] }} active)</small></h4>
                </div>
                <span class="kpi-icon bg-primary-subtle text-primary"><i class="bi bi-people-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Total Verified Deposits</div>
                    <h4 class="fw-bold mb-0 mt-1 text-success">{{ format_bdt($summary['total_deposits']) }}</h4>
                </div>
                <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-piggy-bank-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Current Month Collection</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ format_bdt($summary['current_month_collection']) }}</h4>
                </div>
                <span class="kpi-icon bg-info-subtle text-info"><i class="bi bi-calendar-check-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Available Samity Balance</div>
                    <h4 class="fw-bold mb-0 mt-1 text-primary">{{ format_bdt($summary['available_balance']) }}</h4>
                </div>
                <span class="kpi-icon bg-success-subtle text-success"><i class="bi bi-safe2-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Total Outstanding Due</div>
                    <h4 class="fw-bold mb-0 mt-1 text-danger">{{ format_bdt($summary['total_due']) }}</h4>
                </div>
                <span class="kpi-icon bg-danger-subtle text-danger"><i class="bi bi-exclamation-circle-fill"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Pending Payment Approvals</div>
                    <h4 class="fw-bold mb-0 mt-1 text-warning-emphasis">
                        {{ $summary['pending_payments_count'] }}
                        <small class="fs-6 text-muted">({{ format_bdt($summary['pending_payments_amount']) }})</small>
                    </h4>
                </div>
                <span class="kpi-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-medium">Total Expenses</div>
                    <h4 class="fw-bold mb-0 mt-1">{{ format_bdt($summary['total_expenses']) }}</h4>
                </div>
                <span class="kpi-icon bg-secondary-subtle text-secondary"><i class="bi bi-cash-stack"></i></span>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="card kpi-card h-100 bg-dark text-white">
            <div class="card-body d-flex flex-column justify-content-between">
                <div class="small text-secondary">Quick Actions</div>
                <div class="d-flex gap-2 mt-2">
                    <a href="{{ route('admin.members.create') }}" class="btn btn-sm btn-success flex-fill"><i class="bi bi-person-plus"></i> Member</a>
                    <a href="{{ route('admin.expenses.index') }}" class="btn btn-sm btn-danger flex-fill"><i class="bi bi-upload"></i> Expense</a>
                    <a href="{{ route('admin.dues.index') }}" class="btn btn-sm btn-outline-light flex-fill"><i class="bi bi-calendar-plus"></i> Dues</a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Charts Row -->
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Monthly Deposit Collection (Last 6 Months)</div>
            <div class="card-body"><canvas id="depositChart" height="140"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Monthly Income vs Expense</div>
            <div class="card-body"><canvas id="incomeExpenseChart" height="140"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Payment Method Distribution</div>
            <div class="card-body d-flex align-items-center justify-content-center">
                <canvas id="methodChart" style="max-height: 240px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header bg-white fw-semibold">Top Member Deposit Summary</div>
            <div class="card-body"><canvas id="memberChart" height="140"></canvas></div>
        </div>
    </div>
</div>

<!-- Recent Activities -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Pending Payment Approvals</span>
                <a href="{{ route('admin.payments.index', ['status' => 'pending']) }}" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Method</th>
                            <th>Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pendingApprovals as $item)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $item->member->full_name }}</div>
                                <div class="text-muted">{{ $item->member->member_code }} · {{ $item->reference_no }}</div>
                            </td>
                            <td>{{ $item->paymentMethod->name }}</td>
                            <td class="fw-semibold">{{ format_bdt($item->amount) }}</td>
                            <td>
                                <a href="{{ route('admin.payments.show', $item) }}" class="btn btn-sm btn-warning">Review</a>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No pending payment approvals.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Payments</span>
                <a href="{{ route('admin.payments.index') }}" class="btn btn-sm btn-outline-primary">All Payments</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Member</th>
                            <th>Month</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentPayments as $p)
                        <tr>
                            <td>
                                <a href="{{ route('admin.payments.show', $p) }}" class="fw-semibold text-decoration-none">{{ $p->member->member_code }}</a>
                                <div class="text-muted">{{ $p->member->full_name }}</div>
                            </td>
                            <td>{{ $p->monthlyDue ? format_due_month($p->monthlyDue->due_month) : '-' }}</td>
                            <td class="fw-semibold">{{ format_bdt($p->amount) }}</td>
                            <td>@include('partials.status-badge', ['status' => $p->status])</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No payments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recently Added Members</span>
                <a href="{{ route('admin.members.index') }}" class="btn btn-sm btn-outline-primary">All Members</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Monthly Deposit</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentMembers as $m)
                        <tr>
                            <td class="fw-semibold">{{ $m->member_code }}</td>
                            <td><a href="{{ route('admin.members.show', $m) }}" class="text-decoration-none">{{ $m->full_name }}</a></td>
                            <td>{{ format_bdt($m->monthly_deposit_amount) }}</td>
                            <td>@include('partials.status-badge', ['status' => $m->status])</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Expenses</span>
                <a href="{{ route('admin.expenses.index') }}" class="btn btn-sm btn-outline-primary">Manage Expenses</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentExpenses as $exp)
                        <tr>
                            <td>{{ $exp->expense_date->format('d M Y') }}</td>
                            <td>{{ $exp->title }}</td>
                            <td><span class="badge bg-light text-dark border">{{ config('samity.expense_categories')[$exp->category] ?? $exp->category }}</span></td>
                            <td class="fw-semibold text-danger">{{ format_bdt($exp->amount) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-muted py-3">No expenses recorded.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const labels = @json($chartLabels);
    const depositData = @json($depositSeries);
    const incomeData = @json($incomeSeries);
    const expenseData = @json($expenseSeries);

    new Chart(document.getElementById('depositChart'), {
        type: 'bar',
        data: {
            labels,
            datasets: [{
                label: 'Verified Deposits (BDT)',
                data: depositData,
                backgroundColor: '#0f766e',
                borderRadius: 6
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });

    new Chart(document.getElementById('incomeExpenseChart'), {
        type: 'line',
        data: {
            labels,
            datasets: [
                { label: 'Verified Income', data: incomeData, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.1)', fill: true, tension: 0.3 },
                { label: 'Expenses', data: expenseData, borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.1)', fill: true, tension: 0.3 }
            ]
        },
        options: { responsive: true }
    });

    new Chart(document.getElementById('methodChart'), {
        type: 'doughnut',
        data: {
            labels: @json($methodDistribution->pluck('payment_channel')->map(fn($c) => strtoupper($c))),
            datasets: [{
                data: @json($methodDistribution->pluck('total')->map(fn($v) => (float)$v)),
                backgroundColor: ['#0f766e', '#e11d48', '#ea580c', '#2563eb', '#7c3aed']
            }]
        },
        options: { responsive: true }
    });

    new Chart(document.getElementById('memberChart'), {
        type: 'bar',
        data: {
            labels: @json($topMembers->pluck('member_code')),
            datasets: [{
                label: 'Total Deposited (BDT)',
                data: @json($topMembers->pluck('total_paid')->map(fn($v) => (float)($v ?? 0))),
                backgroundColor: '#2563eb',
                borderRadius: 6
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
</script>
@endpush
