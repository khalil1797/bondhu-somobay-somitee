@php
    $map = [
        'active' => 'bg-success-subtle text-success border border-success-subtle',
        'inactive' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        'paid' => 'bg-success-subtle text-success border border-success-subtle',
        'sent' => 'bg-success-subtle text-success border border-success-subtle',
        'pending' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'processing' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
        'partial' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle',
        'unpaid' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        'overdue' => 'bg-danger-subtle text-danger border border-danger-subtle',
        'rejected' => 'bg-danger-subtle text-danger border border-danger-subtle',
        'failed' => 'bg-danger-subtle text-danger border border-danger-subtle',
        'cancelled' => 'bg-dark-subtle text-dark border border-dark-subtle',
        'waived' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
    ];
    $cls = $map[strtolower((string) $status)] ?? 'bg-light text-dark border';
@endphp
<span class="badge rounded-pill {{ $cls }} px-2 py-1">{{ ucfirst($status) }}</span>
