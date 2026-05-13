<?php

namespace App\Models;

use App\Enums\VacationRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class VacationRequest extends Model
{
    protected $fillable = [
        'uuid',
        'employee_vacation_period_id',
        'employee_id',
        'start_date',
        'end_date',
        'days_requested',
        'reason',
        'status',
        'approved_by_id',
        'approved_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'approved_at' => 'datetime',
            'status' => VacationRequestStatus::class,
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (VacationRequest $request): void {
            $request->uuid ??= (string) Str::uuid();
        });
    }

    public function vacationPeriod(): BelongsTo
    {
        return $this->belongsTo(EmployeeVacationPeriod::class, 'employee_vacation_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'approved_by_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', VacationRequestStatus::Pending);
    }

    public function cancellable(): bool
    {
        return in_array($this->status, [
            VacationRequestStatus::Pending,
            VacationRequestStatus::Approved,
            VacationRequestStatus::Rejected,
        ], true);
    }
}
