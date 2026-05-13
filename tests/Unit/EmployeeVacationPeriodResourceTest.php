<?php

namespace Tests\Unit;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Filament\Resources\EmployeeVacationPeriods\EmployeeVacationPeriodResource;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeVacationPeriodResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_detects_a_duplicate_period_for_the_same_employee_and_year(): void
    {
        $employee = $this->makeEmployee();

        EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        $this->assertTrue(TestEmployeeVacationPeriodResource::employeePeriodExistsForTest($employee->id, 2026));
        $this->assertFalse(TestEmployeeVacationPeriodResource::employeePeriodExistsForTest($employee->id, 2027));
    }

    public function test_it_ignores_the_current_record_when_editing_an_existing_period(): void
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

        $this->assertFalse(TestEmployeeVacationPeriodResource::employeePeriodExistsForTest($employee->id, 2026, $period));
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

class TestEmployeeVacationPeriodResource extends EmployeeVacationPeriodResource
{
    public static function employeePeriodExistsForTest(int|string|null $employeeId, int|string|null $periodYear, ?EmployeeVacationPeriod $record = null): bool
    {
        return static::employeePeriodExists($employeeId, $periodYear, $record);
    }
}
