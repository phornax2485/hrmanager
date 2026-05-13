<?php

namespace App\Services;

use App\Enums\HolidayRequestStatus;
use App\Enums\VacationRequestStatus;
use App\Filament\Resources\HolidayRequests\HolidayRequestResource;
use App\Filament\Resources\Holidays\HolidayResource;
use App\Filament\Resources\VacationRequests\VacationRequestResource;
use App\Models\EmployeeVacationPeriod;
use App\Models\Holiday;
use App\Models\HolidayRequest;
use App\Models\User;
use App\Models\VacationRequest;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardInsightsService
{
    public function pendingVacationCount(User $user): int
    {
        return $this->reviewableVacationRequestsQuery($user)
            ->count();
    }

    public function pendingHolidayCount(User $user): int
    {
        return $this->reviewableHolidayRequestsQuery($user)
            ->count();
    }

    public function pendingVacationApprovals(User $user, int $limit = 5): Collection
    {
        return $this->reviewableVacationRequestsQuery($user)
            ->with(['employee.user', 'vacationPeriod'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (VacationRequest $request): array => [
                'title' => $request->employee->user->name,
                'subtitle' => "{$request->days_requested} days · {$request->start_date->format('M j')} - {$request->end_date->format('M j')}",
                'meta' => "Period {$request->vacationPeriod->period_year}",
                'url' => VacationRequestResource::getUrl(panel: 'admin'),
                'tone' => 'warning',
            ]);
    }

    public function pendingHolidayApprovals(User $user, int $limit = 5): Collection
    {
        return $this->reviewableHolidayRequestsQuery($user)
            ->with(['user', 'holiday'])
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (HolidayRequest $request): array => [
                'title' => $request->user->name,
                'subtitle' => $request->holiday->name,
                'meta' => "Requested for {$request->requested_date->format('M j, Y')}",
                'url' => HolidayRequestResource::getUrl(panel: 'admin'),
                'tone' => 'primary',
            ]);
    }

    public function todayAbsences(User $user): Collection
    {
        $today = today()->toDateString();
        $entries = collect();

        $this->absenceVacationQuery($user, $today, $today)
            ->with(['employee.user'])
            ->get()
            ->each(function (VacationRequest $request) use ($entries): void {
                $entries->put($request->employee_id, [
                    'employee_name' => $request->employee->user->name,
                    'reason' => 'Vacation',
                    'details' => "{$request->start_date->format('M j')} - {$request->end_date->format('M j')}",
                    'icon' => Heroicon::OutlinedCalendarDays,
                    'tone' => 'success',
                    'url' => VacationRequestResource::getUrl(panel: 'admin'),
                ]);
            });

        $this->absenceHolidayQuery($user, $today, $today)
            ->with(['user.employee', 'holiday'])
            ->get()
            ->each(function (HolidayRequest $request) use ($entries): void {
                $employeeId = $request->user->employee?->id;

                if (blank($employeeId) || $entries->has($employeeId)) {
                    return;
                }

                $entries->put($employeeId, [
                    'employee_name' => $request->user->name,
                    'reason' => 'Holiday day',
                    'details' => $request->holiday->name,
                    'icon' => Heroicon::OutlinedCake,
                    'tone' => 'primary',
                    'url' => HolidayRequestResource::getUrl(panel: 'admin'),
                ]);
            });

        return $entries
            ->values()
            ->sortBy('employee_name')
            ->values();
    }

    public function upcomingAbsences(User $user, int $days = 7): Collection
    {
        $from = today()->toDateString();
        $to = today()->addDays($days)->toDateString();
        $entries = collect();

        $this->absenceVacationQuery($user, $from, $to, upcomingOnly: true)
            ->with(['employee.user'])
            ->get()
            ->each(function (VacationRequest $request) use ($entries): void {
                $key = 'vacation-'.$request->getKey();

                $entries->put($key, [
                    'date' => $request->start_date,
                    'employee_name' => $request->employee->user->name,
                    'reason' => 'Vacation starts',
                    'details' => "{$request->start_date->format('M j')} - {$request->end_date->format('M j')}",
                    'icon' => Heroicon::OutlinedCalendarDays,
                    'tone' => 'success',
                    'url' => VacationRequestResource::getUrl(panel: 'admin'),
                ]);
            });

        $this->absenceHolidayQuery($user, $from, $to, upcomingOnly: true)
            ->with(['user.employee', 'holiday'])
            ->get()
            ->each(function (HolidayRequest $request) use ($entries): void {
                $employeeId = $request->user->employee?->id;

                if (blank($employeeId)) {
                    return;
                }

                $key = 'holiday-'.$employeeId.'-'.$request->requested_date->toDateString();

                if ($entries->has($key)) {
                    return;
                }

                $entries->put($key, [
                    'date' => $request->requested_date,
                    'employee_name' => $request->user->name,
                    'reason' => 'Holiday day',
                    'details' => $request->holiday->name,
                    'icon' => Heroicon::OutlinedCake,
                    'tone' => 'primary',
                    'url' => HolidayRequestResource::getUrl(panel: 'admin'),
                ]);
            });

        return $entries
            ->values()
            ->sortBy(fn (array $entry): string => $entry['date']->format('Ymd').$entry['employee_name'])
            ->values();
    }

    public function monthHolidays(?User $user = null, bool $showPersonalStatus = false): Collection
    {
        $today = today();

        return Holiday::query()
            ->whereYear('date', $today->year)
            ->whereMonth('date', $today->month)
            ->when(
                $showPersonalStatus && $user,
                fn (Builder $query) => $query->with(['requests' => fn ($requestQuery) => $requestQuery->where('user_id', $user->id)]),
            )
            ->orderBy('date')
            ->get()
            ->map(function (Holiday $holiday) use ($showPersonalStatus): array {
                $request = $showPersonalStatus ? $holiday->requests->first() : null;

                return [
                    'name' => $holiday->name,
                    'date' => $holiday->date,
                    'is_movable' => $holiday->is_movable,
                    'is_upcoming' => $holiday->date->between(today(), today()->addDays(7)),
                    'request_status' => $request?->status?->label(),
                    'request_tone' => $this->statusTone($request?->status),
                    'url' => $showPersonalStatus ? HolidayResource::getUrl(panel: 'employee') : HolidayResource::getUrl(panel: 'admin'),
                ];
            });
    }

    public function availableVacationDays(User $user): int
    {
        $period = $this->activeVacationPeriodFor($user);
        $employee = $user->employee;

        if (! $period || ! $employee) {
            return 0;
        }

        return app(VacationCalculatorService::class)
            ->availableDays($employee, $period->period_year);
    }

    public function pendingVacationRequests(User $user): int
    {
        if (! $user->employee) {
            return 0;
        }

        return VacationRequest::query()
            ->where('employee_id', $user->employee->id)
            ->where('status', VacationRequestStatus::Pending)
            ->count();
    }

    public function upcomingHolidaysThisMonthCount(): int
    {
        $today = today();

        return Holiday::query()
            ->whereYear('date', $today->year)
            ->whereMonth('date', $today->month)
            ->whereDate('date', '>=', $today->toDateString())
            ->count();
    }

    public function employeeNeedsAttentionCount(User $user): int
    {
        $vacationCount = $user->employee
            ? VacationRequest::query()
                ->where('employee_id', $user->employee->id)
                ->where('status', VacationRequestStatus::Rejected)
                ->count()
            : 0;

        $holidayCount = HolidayRequest::query()
            ->where('user_id', $user->id)
            ->where('status', HolidayRequestStatus::Rejected)
            ->count();

        return $vacationCount + $holidayCount;
    }

    public function employeeNextEvents(User $user, int $limit = 5): Collection
    {
        $events = collect();

        if ($user->employee) {
            VacationRequest::query()
                ->where('employee_id', $user->employee->id)
                ->whereIn('status', [VacationRequestStatus::Approved, VacationRequestStatus::Taken])
                ->whereDate('end_date', '>=', today()->toDateString())
                ->orderBy('start_date')
                ->get()
                ->each(function (VacationRequest $request) use ($events): void {
                    $isOngoing = $request->start_date->lte(today()) && $request->end_date->gte(today());

                    $events->push([
                        'date' => $isOngoing ? today()->copy() : $request->start_date,
                        'title' => $isOngoing ? 'Vacation in progress' : 'Upcoming vacation',
                        'subtitle' => "{$request->start_date->format('M j')} - {$request->end_date->format('M j')}",
                        'tone' => 'success',
                        'icon' => Heroicon::OutlinedCalendarDays,
                        'url' => VacationRequestResource::getUrl(panel: 'employee'),
                    ]);
                });
        }

        HolidayRequest::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [HolidayRequestStatus::Confirmed, HolidayRequestStatus::Approved, HolidayRequestStatus::Taken])
            ->whereDate('requested_date', '>=', today()->toDateString())
            ->with('holiday')
            ->orderBy('requested_date')
            ->get()
            ->each(function (HolidayRequest $request) use ($events): void {
                $events->push([
                    'date' => $request->requested_date,
                    'title' => 'Upcoming holiday day',
                    'subtitle' => "{$request->holiday->name} · {$request->requested_date->format('M j')}",
                    'tone' => 'primary',
                    'icon' => Heroicon::OutlinedCake,
                    'url' => HolidayResource::getUrl(panel: 'employee'),
                ]);
            });

        return $events
            ->sortBy(fn (array $event): string => $event['date']->format('Ymd').$event['title'])
            ->take($limit)
            ->values();
    }

    public function employeeRecentRequests(User $user, int $limit = 3): array
    {
        $vacationRequests = $user->employee
            ? VacationRequest::query()
                ->where('employee_id', $user->employee->id)
                ->latest()
                ->limit($limit)
                ->get()
                ->map(fn (VacationRequest $request): array => [
                    'title' => "{$request->start_date->format('M j')} - {$request->end_date->format('M j')}",
                    'meta' => "{$request->days_requested} days",
                    'status' => $request->status->label(),
                    'tone' => $this->statusTone($request->status),
                    'url' => VacationRequestResource::getUrl(panel: 'employee'),
                ])
            : collect();

        $holidayRequests = HolidayRequest::query()
            ->where('user_id', $user->id)
            ->with('holiday')
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (HolidayRequest $request): array => [
                'title' => $request->holiday->name,
                'meta' => $request->requested_date->format('M j, Y'),
                'status' => $request->status->label(),
                'tone' => $this->statusTone($request->status),
                'url' => HolidayResource::getUrl(panel: 'employee'),
            ]);

        return [
            'vacations' => $vacationRequests,
            'holidays' => $holidayRequests,
        ];
    }

    public function activeVacationPeriodFor(User $user): ?EmployeeVacationPeriod
    {
        if (! $user->employee) {
            return null;
        }

        return EmployeeVacationPeriod::query()
            ->where('employee_id', $user->employee->id)
            ->where('is_active', true)
            ->orderByDesc('period_year')
            ->first();
    }

    protected function reviewableVacationRequestsQuery(User $user): Builder
    {
        return VacationRequest::query()
            ->pending()
            ->when(
                ! $this->canReviewAll($user),
                fn (Builder $query) => $query->whereHas(
                    'employee',
                    fn (Builder $employeeQuery) => $employeeQuery->where('supervisor_id', $user->employee?->id ?? 0),
                ),
            );
    }

    protected function reviewableHolidayRequestsQuery(User $user): Builder
    {
        return HolidayRequest::query()
            ->where('status', HolidayRequestStatus::Requested)
            ->when(
                ! $this->canReviewAll($user),
                fn (Builder $query) => $query->whereHas(
                    'user.employee',
                    fn (Builder $employeeQuery) => $employeeQuery->where('supervisor_id', $user->employee?->id ?? 0),
                ),
            );
    }

    protected function absenceVacationQuery(User $user, string $from, string $to, bool $upcomingOnly = false): Builder
    {
        return VacationRequest::query()
            ->whereIn('status', [VacationRequestStatus::Approved, VacationRequestStatus::Taken])
            ->when(
                $upcomingOnly,
                fn (Builder $query) => $query->whereBetween('start_date', [$from, $to]),
                fn (Builder $query) => $query
                    ->whereDate('start_date', '<=', $from)
                    ->whereDate('end_date', '>=', $to),
            )
            ->when(
                ! $this->canReviewAll($user),
                fn (Builder $query) => $query->whereHas(
                    'employee',
                    fn (Builder $employeeQuery) => $employeeQuery->where('supervisor_id', $user->employee?->id ?? 0),
                ),
            );
    }

    protected function absenceHolidayQuery(User $user, string $from, string $to, bool $upcomingOnly = false): Builder
    {
        return HolidayRequest::query()
            ->whereIn('status', [HolidayRequestStatus::Confirmed, HolidayRequestStatus::Approved, HolidayRequestStatus::Taken])
            ->when(
                $upcomingOnly,
                fn (Builder $query) => $query->whereBetween('requested_date', [$from, $to]),
                fn (Builder $query) => $query->whereDate('requested_date', $from),
            )
            ->when(
                ! $this->canReviewAll($user),
                fn (Builder $query) => $query->whereHas(
                    'user.employee',
                    fn (Builder $employeeQuery) => $employeeQuery->where('supervisor_id', $user->employee?->id ?? 0),
                ),
            );
    }

    protected function canReviewAll(User $user): bool
    {
        return $user->isAdmin() || $user->employee?->ceo();
    }

    protected function statusTone(mixed $status): string
    {
        return match (true) {
            $status === VacationRequestStatus::Pending,
            $status === HolidayRequestStatus::Pending,
            $status === HolidayRequestStatus::Requested => 'warning',
            $status === VacationRequestStatus::Approved,
            $status === HolidayRequestStatus::Approved => 'success',
            $status === VacationRequestStatus::Rejected,
            $status === HolidayRequestStatus::Rejected => 'danger',
            $status === VacationRequestStatus::Taken,
            $status === HolidayRequestStatus::Taken,
            $status === HolidayRequestStatus::Confirmed => 'primary',
            default => 'gray',
        };
    }
}
