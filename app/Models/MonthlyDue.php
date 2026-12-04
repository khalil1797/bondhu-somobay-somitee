<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyDue extends Model
{
    use HasFactory;

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_WAIVED = 'waived';

    protected $fillable = [
        'member_id',
        'due_month',
        'due_year',
        'due_month_num',
        'amount',
        'paid_amount',
        'status',
        'due_date',
        'paid_at',
        'overdue_notified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'overdue_notified_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function remainingAmount(): float
    {
        return max(0.0, round((float) $this->amount - (float) $this->paid_amount, 2));
    }

    public function isPayable(): bool
    {
        return in_array($this->status, [
            self::STATUS_UNPAID,
            self::STATUS_PARTIAL,
            self::STATUS_OVERDUE,
        ], true) && $this->remainingAmount() > 0;
    }

    public function getMonthLabelAttribute(): string
    {
        return format_due_month($this->due_month);
    }
}
