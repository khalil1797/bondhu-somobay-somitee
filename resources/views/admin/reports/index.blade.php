@extends('layouts.app')

@section('title', 'Reports & Statements')
@section('page_title', 'Financial Reports & Statements')
@section('page_subtitle', 'Generate, print, and export verified financial reports to PDF and Excel')

@section('content')
<div class="card mb-3 no-print">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Report Type</label>
                <select name="type" class="form-select">
                    @foreach($reportTypes as $key => $label)
                        <option value="{{ $key }}" @selected($type === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Date From</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Date To</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" class="form-control">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Year (Yearly)</label>
                <input type="number" name="year" value="{{ $filters['year'] }}" class="form-control">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Member</label>
                <select name="member_id" class="form-select">
                    <option value="">All Members</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" @selected($filters['member_id'] == $m->id)>{{ $m->member_code }} - {{ $m->full_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Payment Method</label>
                <select name="payment_method_id" class="form-select">
                    <option value="">All Methods</option>
                    @foreach($methods as $method)
                        <option value="{{ $method->id }}" @selected($filters['payment_method_id'] == $method->id)>{{ $method->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Due Status</label>
                <select name="status" class="form-select">
                    <option value="">Default</option>
                    @foreach(['unpaid','partial','pending','paid','overdue','waived'] as $st)
                        <option value="{{ $st }}" @selected($filters['status'] === $st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-7 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i> Generate Report</button>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.reports.export.pdf', request()->query()) }}" class="btn btn-outline-danger"><i class="bi bi-file-earmark-pdf me-1"></i> Export PDF</a>
                <a href="{{ route('admin.reports.export.excel', request()->query()) }}" class="btn btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i> Export Excel</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <div>
            <h6 class="mb-0 fw-bold">{{ $report['title'] }}</h6>
            <small class="text-muted">Generated {{ now('Asia/Dhaka')->format('d M Y, h:i A') }}</small>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    @foreach($report['columns'] as $col)
                        <th>{{ $col }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($report['rows'] as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
                @empty
                <tr><td colspan="{{ count($report['columns']) }}" class="text-center py-4 text-muted">No matching records for the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if(!empty($report['totals']))
    <div class="card-footer bg-light d-flex flex-wrap gap-4">
        @foreach($report['totals'] as $label => $value)
            <div><span class="text-muted small">{{ $label }}:</span> <strong class="ms-1">{{ $value }}</strong></div>
        @endforeach
    </div>
    @endif
</div>
@endsection
