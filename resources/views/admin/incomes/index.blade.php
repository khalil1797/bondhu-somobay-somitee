@extends('layouts.app')

@section('title', 'Income Management')
@section('page_title', 'Samity Income Management')
@section('page_subtitle', 'Record non-deposit income (admission fees, bank profit, donations) into verified ledger')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <small class="text-muted">Total Verified Income (All Sources)</small>
            <h4 class="fw-bold text-success mb-0 mt-1">{{ format_bdt($totalVerifiedIncome) }}</h4>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <small class="text-muted">Other Income (Non-Deposit)</small>
            <h4 class="fw-bold mb-0 mt-1">{{ format_bdt($totalOtherIncome) }}</h4>
        </div></div>
    </div>
    <div class="col-md-4 d-flex align-items-center justify-content-md-end">
        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addIncomeModal"><i class="bi bi-plus-circle me-1"></i> Add Income Record</button>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr><th>Date</th><th>Income No</th><th>Category</th><th>Title</th><th>Amount</th><th>Document</th><th class="text-end">Edit</th></tr>
            </thead>
            <tbody>
                @forelse($incomes as $income)
                <tr>
                    <td>{{ $income->income_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $income->income_no }}</td>
                    <td><span class="badge bg-success-subtle text-success">{{ $categories[$income->category] ?? $income->category }}</span></td>
                    <td>
                        <div class="fw-semibold">{{ $income->title }}</div>
                        @if($income->description)<small class="text-muted">{{ $income->description }}</small>@endif
                    </td>
                    <td class="fw-bold text-success">{{ format_bdt($income->amount) }}</td>
                    <td>
                        @if($income->attachment_path)
                            <a href="{{ asset('storage/' . $income->attachment_path) }}" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2">View</a>
                        @else - @endif
                    </td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editIncomeModal{{ $income->id }}"><i class="bi bi-pencil"></i></button>
                    </td>
                </tr>

                <div class="modal fade" id="editIncomeModal{{ $income->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" action="{{ route('admin.incomes.update', $income) }}" enctype="multipart/form-data" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit Income {{ $income->income_no }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Category</label>
                                    <select name="category" class="form-select" required>
                                        @foreach($categories as $k => $lbl)<option value="{{ $k }}" @selected($income->category === $k)>{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Title</label><input type="text" name="title" value="{{ $income->title }}" class="form-control" required></div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6"><label class="form-label small fw-semibold">Amount (৳)</label><input type="number" step="0.01" min="1" name="amount" value="{{ $income->amount }}" class="form-control" required></div>
                                    <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="income_date" value="{{ $income->income_date->toDateString() }}" class="form-control" required></div>
                                </div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2">{{ $income->description }}</textarea></div>
                                <div><label class="form-label small fw-semibold">Replace Attachment</label><input type="file" name="attachment" class="form-control"></div>
                            </div>
                            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Income</button></div>
                        </form>
                    </div>
                </div>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No additional income records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($incomes->hasPages())<div class="card-footer bg-white">{{ $incomes->links('pagination::bootstrap-5') }}</div>@endif
</div>

<div class="modal fade" id="addIncomeModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.incomes.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title">Add Verified Income Record</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Category *</label>
                    <select name="category" class="form-select" required>
                        @foreach($categories as $k => $lbl)<option value="{{ $k }}">{{ $lbl }}</option>@endforeach
                    </select>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Title *</label><input type="text" name="title" class="form-control" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-6"><label class="form-label small fw-semibold">Amount (৳) *</label><input type="number" step="0.01" min="1" name="amount" class="form-control" required></div>
                    <div class="col-6"><label class="form-label small fw-semibold">Income Date *</label><input type="date" name="income_date" value="{{ now('Asia/Dhaka')->toDateString() }}" class="form-control" required></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div><label class="form-label small fw-semibold">Supporting Document (Optional)</label><input type="file" name="attachment" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success btn-sm">Save Income</button></div>
        </form>
    </div>
</div>
@endsection
