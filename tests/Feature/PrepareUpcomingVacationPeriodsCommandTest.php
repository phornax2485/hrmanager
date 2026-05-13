<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PrepareUpcomingVacationPeriodsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_current_year_vacation_period_and_notifies_eligible_employees(): void
    {
        Carbon::setTestNow('2026-05-11 03:00:00');

        [$user, $employee] = $this->createEmployee('2020-06-01');

        $this->artisan('vacation-periods:prepare-upcoming')
            ->assertSuccessful();

        $period = EmployeeVacationPeriod::query()
            ->where('employee_id', $employee->id)
            ->where('period_year', 2026)
            ->first();

        $this->assertNotNull($period);
        $this->assertSame(10, $period->total_days);
        $this->assertSame(10, $period->days_available);
        $this->assertTrue($period->is_active);

        $notification = $user->notifications()->latest()->first();

        $this->assertNotNull($notification);
        $this->assertSame('Vacation planning available', $notification->data['title']);
        $this->assertSame(url('/employee/vacation-requests'), $notification->data['url']);
        $this->assertSame(2026, $notification->data['period_year']);
    }

    public function test_it_skips_employees_that_already_have_a_current_year_period(): void
    {
        Carbon::setTestNow('2026-05-11 03:00:00');

        [$user, $employee] = $this->createEmployee('2020-06-01');

        EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
            'activated_at' => now()->toDateString(),
        ]);

        $this->artisan('vacation-periods:prepare-upcoming')
            ->assertSuccessful();

        $this->assertSame(
            1,
            EmployeeVacationPeriod::query()
                ->where('employee_id', $employee->id)
                ->where('period_year', 2026)
                ->count()
        );

        $this->assertCount(0, $user->notifications);
    }

    /**
     * @return array{0: User, 1: Employee}
     */
    protected function createEmployee(string $hireDate): array
    {
        $user = User::factory()->create(['role' => UserRole::Employee]);
        $jobTitle = JobTitle::query()->create(['name' => 'Employee']);

        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'job_title_id' => $jobTitle->id,
            'hire_date' => $hireDate,
            'status' => EmployeeStatus::Active,
        ]);

        return [$user, $employee];
    }
}
