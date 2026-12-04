<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    protected $fillable = [
        'user_id',
        'member_code',
        'full_name',
        'father_name',
        'mother_name',
        'mobile',
        'whatsapp_number',
        'email',
        'address',
        'joining_date',
        'monthly_deposit_amount',
        'status',
        'profile_photo',
        'notes',
        'activation_code',
        'credentials_claimed_at',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'monthly_deposit_amount' => 'decimal:2',
            'credentials_claimed_at' => 'datetime',
        ];
    }

    public function isAccountClaimed(): bool
    {
        return $this->credentials_claimed_at !== null;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function monthlyDues(): HasMany
    {
        return $this->hasMany(MonthlyDue::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function fundTransactions(): HasMany
    {
        return $this->hasMany(FundTransaction::class);
    }

    public function notificationLogs(): HasMany
    {
        return $this->hasMany(NotificationLog::class);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function totalDeposited(): float
    {
        return (float) $this->payments()
            ->where('status', Payment::STATUS_PAID)
            ->sum('amount');
    }

    public function totalOutstandingDue(): float
    {
        return (float) $this->monthlyDues()
            ->whereIn('status', [
                MonthlyDue::STATUS_UNPAID,
                MonthlyDue::STATUS_PARTIAL,
                MonthlyDue::STATUS_PENDING,
                MonthlyDue::STATUS_OVERDUE,
            ])
            ->selectRaw('COALESCE(SUM(amount - paid_amount), 0) as total_due')
            ->value('total_due');
    }

    public function totalPaidMonths(): int
    {
        return $this->monthlyDues()
            ->where('status', MonthlyDue::STATUS_PAID)
            ->count();
    }
}
