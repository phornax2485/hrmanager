<?php

namespace App\Models;

use App\Enums\VacationRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeVacationPeriod extends Model
{
    protected $fillable = [
        'employee_id',
        'period_year',
        'total_days',
        'days_used',
        'days_available',
        'is_active',
        'activated_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'activated_at' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (EmployeeVacationPeriod $period): void {
            if (! $period->exists) {
                $period->days_used ??= 0;
                $period->days_available ??= max($period->total_days - $period->days_used, 0);
            }

            if ($period->is_active && blank($period->activated_at)) {
                $period->activated_at = now()->toDateString();
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function vacationRequests(): HasMany
    {
        return $this->hasMany(VacationRequest::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function refreshAvailability(): void
    {
        $reservedDays = $this->vacationRequests()
            ->whereNotIn('status', [VacationRequestStatus::Rejected, VacationRequestStatus::Cancelled])
            ->sum('days_requested');

        $approvedDays = $this->vacationRequests()
            ->where('status', VacationRequestStatus::Approved)
            ->sum('days_requested');

        $this->forceFill([
            'days_used' => $approvedDays,
            'days_available' => max($this->total_days - $reservedDays, 0),
        ])->save();
    }
}
