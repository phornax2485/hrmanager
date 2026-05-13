<?php

namespace App\Services;

use App\Enums\HolidayRequestStatus;
use App\Enums\VacationRequestStatus;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\Holiday;
use App\Models\HolidayRequest;
use App\Models\VacationRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class VacationCalculatorService
{
    public function calculateEndDate(CarbonInterface $startDate, int $daysRequested, Employee $employee): Carbon
    {
        $currentDate = $startDate->copy();
        $businessDays = 0;

        while ($businessDays < $daysRequested) {
            if ($this->isBusinessDay($currentDate, $employee)) {
                $businessDays++;
            }

            if ($businessDays < $daysRequested) {
                $currentDate->addDay();
            }
        }

        return $currentDate;
    }

    public function isBusinessDay(CarbonInterface $date, Employee $employee): bool
    {
        if ($date->isWeekend()) {
            return false;
        }

        if (Holiday::query()->whereDate('date', $date)->exists()) {
            return false;
        }

        return ! HolidayRequest::query()
            ->where('user_id', $employee->user_id)
            ->whereDate('requested_date', $date)
            ->whereIn('status', [
                HolidayRequestStatus::Approved,
                HolidayRequestStatus::Confirmed,
                HolidayRequestStatus::Taken,
            ])
            ->exists();
    }

    public function availableDays(Employee $employee, int $periodYear, ?VacationRequest $ignoreRequest = null): int
    {
        $period = EmployeeVacationPeriod::query()
            ->where('employee_id', $employee->id)
            ->where('period_year', $periodYear)
            ->where('is_active', true)
            ->first();

        if (! $period) {
            return 0;
        }

        $reservedDays = VacationRequest::query()
            ->where('employee_id', $employee->id)
            ->where('employee_vacation_period_id', $period->id)
            ->when($ignoreRequest, fn ($query) => $query->whereKeyNot($ignoreRequest->getKey()))
            ->where('status', '!=', VacationRequestStatus::Cancelled)
            ->sum('days_requested');

        return max($period->total_days - $reservedDays, 0);
    }

    public function validateAvailableDays(Employee $employee, EmployeeVacationPeriod $period, int $daysRequested, ?VacationRequest $ignoreRequest = null): array
    {
        $available = $this->availableDays($employee, $period->period_year, $ignoreRequest);

        if ($daysRequested > $available) {
            return [
                'valid' => false,
                'available' => $available,
                'message' => "Only {$available} days are available for this period.",
            ];
        }

        return [
            'valid' => true,
            'available' => $available,
            'message' => '',
        ];
    }

    public function validateVacationDates(CarbonInterface $startDate, int $daysRequested, Employee $employee, ?VacationRequest $ignoreRequest = null): array
    {
        $endDate = $this->calculateEndDate($startDate, $daysRequested, $employee);
        $conflicts = [];

        Holiday::query()
            ->whereBetween('date', [$startDate->toDateString(), $endDate->toDateString()])
            ->get()
            ->each(function (Holiday $holiday) use (&$conflicts): void {
                if (! $holiday->weekend()) {
                    $conflicts[] = "Holiday: {$holiday->name} on {$holiday->date->format('m/d/Y')}";
                }
            });

        HolidayRequest::query()
            ->where('user_id', $employee->user_id)
            ->whereBetween('requested_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->whereIn('status', [
                HolidayRequestStatus::Approved,
                HolidayRequestStatus::Confirmed,
                HolidayRequestStatus::Taken,
            ])
            ->with('holiday')
            ->get()
            ->each(function (HolidayRequest $request) use (&$conflicts): void {
                $conflicts[] = "Moved holiday: {$request->holiday->name} to {$request->requested_date->format('m/d/Y')}";
            });

        VacationRequest::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', [
                VacationRequestStatus::Pending,
                VacationRequestStatus::Approved,
            ])
            ->when($ignoreRequest, fn ($query) => $query->whereKeyNot($ignoreRequest->getKey()))
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->get()
            ->each(function (VacationRequest $request) use (&$conflicts): void {
                $status = $request->status instanceof VacationRequestStatus ? $request->status->label() : (string) $request->status;

                $conflicts[] = "Existing {$status} vacation request: {$request->start_date->format('m/d/Y')} to {$request->end_date->format('m/d/Y')}";
            });

        return [
            'valid' => count($conflicts) === 0,
            'conflicts' => $conflicts,
            'message' => count($conflicts) === 0
                ? ''
                : 'The selected vacation dates conflict with holidays, moved holidays, or existing vacation requests.',
        ];
    }
}
