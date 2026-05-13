<?php

namespace Tests\Unit;

use App\Enums\EmployeeStatus;
use App\Enums\HolidayRequestStatus;
use App\Enums\UserRole;
use App\Enums\VacationRequestStatus;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\Holiday;
use App\Models\HolidayRequest;
use App\Models\JobTitle;
use App\Models\User;
use App\Models\VacationRequest;
use App\Services\DashboardInsightsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DashboardInsightsServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_scopes_pending_approvals_to_a_supervisors_team(): void
    {
        $supervisor = $this->makeEmployee('Supervisor', UserRole::Supervisor);
        $teamMember = $this->makeEmployee('Developer', UserRole::Employee, supervisor: $supervisor);
        $outsiderSupervisor = $this->makeEmployee('Other Supervisor', UserRole::Supervisor);
        $outsider = $this->makeEmployee('Designer', UserRole::Employee, supervisor: $outsiderSupervisor);

        $period = $this->makeVacationPeriod($teamMember);
        $outsiderPeriod = $this->makeVacationPeriod($outsider);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $teamMember->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-03',
            'days_requested' => 3,
            'status' => VacationRequestStatus::Pending,
        ]);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $outsiderPeriod->id,
            'employee_id' => $outsider->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-03',
            'days_requested' => 3,
            'status' => VacationRequestStatus::Pending,
        ]);

        $holiday = Holiday::query()->create([
            'date' => '2026-06-09',
            'name' => 'Flag Day',
            'is_movable' => true,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $teamMember->user_id,
            'holiday_id' => $holiday->id,
            'requested_date' => '2026-06-11',
            'status' => HolidayRequestStatus::Requested,
            'supervisor_id' => $supervisor->id,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $outsider->user_id,
            'holiday_id' => $holiday->id,
            'requested_date' => '2026-06-12',
            'status' => HolidayRequestStatus::Requested,
            'supervisor_id' => $outsiderSupervisor->id,
        ]);

        $service = app(DashboardInsightsService::class);

        $this->assertSame(1, $service->pendingVacationCount($supervisor->user));
        $this->assertSame(1, $service->pendingHolidayCount($supervisor->user));
    }

    public function test_it_builds_today_absences_without_duplicate_employees(): void
    {
        Carbon::setTestNow('2026-05-13 09:00:00');

        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $employee = $this->makeEmployee('Developer', UserRole::Employee);
        $employeeWithHolidayOnly = $this->makeEmployee('Analyst', UserRole::Employee);

        $period = $this->makeVacationPeriod($employee);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-05-12',
            'end_date' => '2026-05-15',
            'days_requested' => 4,
            'status' => VacationRequestStatus::Approved,
        ]);

        $holiday = Holiday::query()->create([
            'date' => '2026-05-13',
            'name' => 'Memorial Day',
            'is_movable' => true,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $employee->user_id,
            'holiday_id' => $holiday->id,
            'requested_date' => '2026-05-13',
            'status' => HolidayRequestStatus::Approved,
            'supervisor_id' => null,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $employeeWithHolidayOnly->user_id,
            'holiday_id' => $holiday->id,
            'requested_date' => '2026-05-13',
            'status' => HolidayRequestStatus::Confirmed,
            'supervisor_id' => null,
        ]);

        $items = app(DashboardInsightsService::class)->todayAbsences($admin);

        $this->assertCount(2, $items);
        $this->assertSame('Vacation', $items->firstWhere('employee_name', $employee->user->name)['reason']);
        $this->assertSame('Holiday day', $items->firstWhere('employee_name', $employeeWithHolidayOnly->user->name)['reason']);

        Carbon::setTestNow();
    }

    public function test_it_returns_employee_metrics_and_next_events(): void
    {
        Carbon::setTestNow('2026-05-13 09:00:00');

        $employee = $this->makeEmployee('Developer', UserRole::Employee);
        $period = $this->makeVacationPeriod($employee);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-03',
            'days_requested' => 3,
            'status' => VacationRequestStatus::Approved,
        ]);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-11',
            'days_requested' => 2,
            'status' => VacationRequestStatus::Rejected,
        ]);

        $holiday = Holiday::query()->create([
            'date' => '2026-05-29',
            'name' => 'Founders Day',
            'is_movable' => true,
        ]);

        $otherHoliday = Holiday::query()->create([
            'date' => '2026-05-30',
            'name' => 'Civic Day',
            'is_movable' => true,
        ]);

        $thirdHoliday = Holiday::query()->create([
            'date' => '2026-05-31',
            'name' => 'Bridge Day',
            'is_movable' => true,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $employee->user_id,
            'holiday_id' => $holiday->id,
            'requested_date' => '2026-05-29',
            'status' => HolidayRequestStatus::Confirmed,
            'supervisor_id' => null,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $employee->user_id,
            'holiday_id' => $otherHoliday->id,
            'requested_date' => '2026-05-30',
            'status' => HolidayRequestStatus::Rejected,
            'supervisor_id' => null,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $employee->user_id,
            'holiday_id' => $thirdHoliday->id,
            'requested_date' => '2026-05-31',
            'status' => HolidayRequestStatus::Rejected,
            'supervisor_id' => null,
        ]);

        $service = app(DashboardInsightsService::class);

        $this->assertSame(5, $service->availableVacationDays($employee->user));
        $this->assertSame(3, $service->employeeNeedsAttentionCount($employee->user));
        $this->assertCount(2, $service->employeeNextEvents($employee->user));

        Carbon::setTestNow();
    }

    private function makeEmployee(string $jobTitleName, UserRole $role, ?Employee $supervisor = null): Employee
    {
        $user = User::factory()->create(['role' => $role]);
        $jobTitle = JobTitle::query()->create(['name' => $jobTitleName]);

        return Employee::query()->create([
            'user_id' => $user->id,
            'job_title_id' => $jobTitle->id,
            'supervisor_id' => $supervisor?->id,
            'hire_date' => now()->subYear()->toDateString(),
            'status' => EmployeeStatus::Active,
        ])->load('user', 'supervisor');
    }

    private function makeVacationPeriod(Employee $employee): EmployeeVacationPeriod
    {
        return EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);
    }
}
