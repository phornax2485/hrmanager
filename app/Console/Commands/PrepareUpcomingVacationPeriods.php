<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\Setting;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class PrepareUpcomingVacationPeriods extends Command
{
    protected $signature = 'vacation-periods:prepare-upcoming';

    protected $description = 'Create current-year vacation periods for employees with a company anniversary in the next 30 days.';

    public function handle(NotificationService $notificationService): int
    {
        $today = today()->startOfDay();
        $windowEnd = $today->copy()->addDays(30);
        $periodYear = (int) $today->format('Y');
        $vacationDays = (int) Setting::getValue('vacation_days_per_period', 10);
        $createdCount = 0;

        Employee::query()
            ->active()
            ->whereNotNull('hire_date')
            ->with('user')
            ->get()
            ->each(function (Employee $employee) use ($notificationService, $today, $windowEnd, $periodYear, $vacationDays, &$createdCount): void {
                $nextAnniversary = $this->nextAnniversaryDate($employee->hire_date, $today);

                if (! $nextAnniversary) {
                    return;
                }

                if ($nextAnniversary->lt($today) || $nextAnniversary->gt($windowEnd)) {
                    return;
                }

                if ($employee->vacationPeriods()->where('period_year', $periodYear)->exists()) {
                    return;
                }

                $period = EmployeeVacationPeriod::query()->create([
                    'employee_id' => $employee->id,
                    'period_year' => $periodYear,
                    'total_days' => $vacationDays,
                    'days_used' => 0,
                    'days_available' => $vacationDays,
                    'is_active' => true,
                ]);

                $createdCount++;

                if ($employee->user) {
                    $notificationService->vacationPlanningAvailable($period->fresh(['employee.user']));
                }
            });

        $this->info("Created {$createdCount} vacation period(s).");

        return self::SUCCESS;
    }

    protected function nextAnniversaryDate(Carbon $hireDate, Carbon $today): ?Carbon
    {
        $anniversary = $this->anniversaryForYear($hireDate, (int) $today->format('Y'));

        if ($anniversary->lt($today)) {
            $anniversary = $this->anniversaryForYear($hireDate, (int) $today->copy()->addYear()->format('Y'));
        }

        if ($anniversary->year <= $hireDate->year) {
            return null;
        }

        return $anniversary;
    }

    protected function anniversaryForYear(Carbon $hireDate, int $year): Carbon
    {
        $day = min(
            $hireDate->day,
            Carbon::create($year, $hireDate->month, 1)->endOfMonth()->day,
        );

        return Carbon::create($year, $hireDate->month, $day)->startOfDay();
    }
}
