<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'job_title_id',
        'supervisor_id',
        'hire_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'hire_date' => 'date',
            'status' => EmployeeStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'supervisor_id');
    }

    public function vacationPeriods(): HasMany
    {
        return $this->hasMany(EmployeeVacationPeriod::class);
    }

    public function vacationRequests(): HasMany
    {
        return $this->hasMany(VacationRequest::class);
    }

    public function approvedVacationRequests(): HasMany
    {
        return $this->hasMany(VacationRequest::class, 'approved_by_id');
    }

    public function holidayRequestsToApprove(): HasMany
    {
        return $this->hasMany(HolidayRequest::class, 'supervisor_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EmployeeStatus::Active);
    }

    public function ceo(): bool
    {
        return str($this->jobTitle?->name)->lower()->value() === 'ceo';
    }

    public function isActive(): bool
    {
        return $this->status === EmployeeStatus::Active;
    }
}
