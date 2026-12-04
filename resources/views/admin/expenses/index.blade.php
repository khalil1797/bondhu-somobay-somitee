@extends('layouts.app')

@section('title', 'Expense Management')
@section('page_title', 'Samity Expense Management')
@section('page_subtitle', 'Track society operating expenses with supporting documents and audit history')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <small class="text-muted">Total Expenses</small>
            <h4 class="fw-bold text-danger mb-0 mt-1">{{ format_bdt($totalExpenses) }}</h4>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card"><div class="card-body">
            <small class="text-muted">Available Samity Balance</small>
            <h4 class="fw-bold text-primary mb-0 mt-1">{{ format_bdt($availableBalance) }}</h4>
        </div></div>
    </div>
    <div class="col-md-4 d-flex align-items-center justify-content-md-end">
        <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#addExpenseModal"><i class="bi bi-upload me-1"></i> Upload Expense &amp; Voucher</button>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr><th>Date</th><th>Expense No</th><th>Category</th><th>Title</th><th>Amount</th><th>Voucher</th><th class="text-end">Edit</th></tr>
            </thead>
            <tbody>
                @forelse($expenses as $expense)
                <tr>
                    <td>{{ $expense->expense_date->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $expense->expense_no }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $categories[$expense->category] ?? $expense->category }}</span></td>
                    <td>
                        <div class="fw-semibold">{{ $expense->title }}</div>
                        @if($expense->description)<small class="text-muted">{{ $expense->description }}</small>@endif
                    </td>
                    <td class="fw-bold text-danger">{{ format_bdt($expense->amount) }}</td>
                    <td>
                        @if($expense->attachment_path)
                            <a href="{{ asset('storage/' . $expense->attachment_path) }}" target="_blank" class="btn btn-xs btn-outline-secondary py-0 px-2">View</a>
                        @else - @endif
                    </td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editExpenseModal{{ $expense->id }}" title="Edit"><i class="bi bi-pencil"></i></button>
                        <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" class="d-inline" onsubmit="return confirm('Delete expense {{ $expense->expense_no }} and restore balance?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                <div class="modal fade" id="editExpenseModal{{ $expense->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" action="{{ route('admin.expenses.update', $expense) }}" enctype="multipart/form-data" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header"><h6 class="modal-title">Edit Expense {{ $expense->expense_no }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold">Category</label>
                                    <select name="category" class="form-select" required>
                                        @foreach($categories as $k => $lbl)<option value="{{ $k }}" @selected($expense->category === $k)>{{ $lbl }}</option>@endforeach
                                    </select>
                                </div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Title</label><input type="text" name="title" value="{{ $expense->title }}" class="form-control" required></div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6"><label class="form-label small fw-semibold">Amount (৳)</label><input type="number" step="0.01" min="1" name="amount" value="{{ $expense->amount }}" class="form-control" required></div>
                                    <div class="col-6"><label class="form-label small fw-semibold">Date</label><input type="date" name="expense_date" value="{{ $expense->expense_date->toDateString() }}" class="form-control" required></div>
                                </div>
                                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2">{{ $expense->description }}</textarea></div>
                                <div><label class="form-label small fw-semibold">Replace Attachment</label><input type="file" name="attachment" class="form-control"></div>
                            </div>
                            <div class="modal-footer"><button type="submit" class="btn btn-primary btn-sm">Update Expense</button></div>
                        </form>
                    </div>
                </div>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No expense records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($expenses->hasPages())<div class="card-footer bg-white">{{ $expenses->links('pagination::bootstrap-5') }}</div>@endif
</div>

<div class="modal fade" id="addExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.expenses.store') }}" enctype="multipart/form-data" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title">Record New Expense</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
                    <div class="col-6"><label class="form-label small fw-semibold">Expense Date *</label><input type="date" name="expense_date" value="{{ now('Asia/Dhaka')->toDateString() }}" class="form-control" required></div>
                </div>
                <div class="mb-2"><label class="form-label small fw-semibold">Description</label><textarea name="description" class="form-control" rows="2"></textarea></div>
                <div><label class="form-label small fw-semibold">Supporting Document (Optional)</label><input type="file" name="attachment" class="form-control"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-danger btn-sm">Save Expense</button></div>
        </form>
    </div>
</div>
@endsection
