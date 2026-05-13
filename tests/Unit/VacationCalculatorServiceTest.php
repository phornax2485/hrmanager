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
use App\Services\VacationCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class VacationCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_day_excludes_holidays_and_moved_holidays(): void
    {
        $employee = $this->makeEmployee();

        Holiday::query()->create([
            'year' => 2026,
            'date' => '2026-05-01',
            'name' => 'Labor Day',
            'is_movable' => false,
        ]);

        HolidayRequest::query()->create([
            'user_id' => $employee->user_id,
            'holiday_id' => Holiday::query()->first()->id,
            'requested_date' => '2026-05-04',
            'status' => HolidayRequestStatus::Approved,
            'supervisor_id' => null,
        ]);

        $service = app(VacationCalculatorService::class);

        $this->assertFalse($service->isBusinessDay(Carbon::parse('2026-05-01'), $employee));
        $this->assertFalse($service->isBusinessDay(Carbon::parse('2026-05-04'), $employee));
        $this->assertTrue($service->isBusinessDay(Carbon::parse('2026-05-05'), $employee));
    }

    public function test_available_days_subtracts_rejected_pending_and_approved_requests(): void
    {
        $employee = $this->makeEmployee();

        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        $employee->vacationRequests()->create([
            'employee_vacation_period_id' => $period->id,
            'start_date' => '2026-06-01',
            'end_date' => '2026-06-05',
            'days_requested' => 5,
            'status' => 'pending',
        ]);

        $employee->vacationRequests()->create([
            'employee_vacation_period_id' => $period->id,
            'start_date' => '2026-06-08',
            'end_date' => '2026-06-09',
            'days_requested' => 2,
            'status' => 'rejected',
        ]);

        $service = app(VacationCalculatorService::class);

        $this->assertSame(3, $service->availableDays($employee, 2026));
    }

    public function test_vacation_dates_reject_overlapping_pending_or_approved_requests(): void
    {
        $employee = $this->makeEmployee();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-12',
            'days_requested' => 3,
            'status' => VacationRequestStatus::Pending,
        ]);

        $service = app(VacationCalculatorService::class);
        $validation = $service->validateVacationDates(Carbon::parse('2026-06-10'), 2, $employee);

        $this->assertFalse($validation['valid']);
        $this->assertStringContainsString('existing vacation requests', $validation['message']);
        $this->assertStringContainsString('Existing Pending vacation request', $validation['conflicts'][0]);
    }

    private function makeEmployee(): Employee
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $jobTitle = JobTitle::query()->create(['name' => 'Developer']);

        return Employee::query()->create([
            'user_id' => $user->id,
            'job_title_id' => $jobTitle->id,
            'hire_date' => now()->subYear()->toDateString(),
            'status' => EmployeeStatus::Active,
        ]);
    }
}
