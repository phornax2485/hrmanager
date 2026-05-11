<?php

namespace Tests\Unit;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Enums\VacationRequestStatus;
use App\Filament\Resources\Holidays\HolidayResource;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\Holiday;
use App\Models\JobTitle;
use App\Models\User;
use App\Models\VacationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class HolidayMoveValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_moving_a_holiday_to_another_holiday_date(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($employee->user);

        $holiday = Holiday::query()->create([
            'date' => now()->addDays(10)->toDateString(),
            'name' => 'Original Holiday',
            'is_movable' => true,
        ]);

        Holiday::query()->create([
            'date' => now()->addDays(11)->toDateString(),
            'name' => 'Conflicting Holiday',
            'is_movable' => false,
        ]);

        try {
            TestHolidayResource::validateMoveRequestForTest($holiday, Carbon::parse(now()->addDays(11)));
            $this->fail('Expected a validation exception for overlapping holidays.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The requested date cannot overlap another holiday.',
                $exception->errors()['requested_date'][0]
            );
        }
    }

    public function test_it_rejects_moving_a_holiday_to_a_date_with_pending_or_approved_vacation(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($employee->user);

        $holiday = Holiday::query()->create([
            'date' => now()->addDays(10)->toDateString(),
            'name' => 'Original Holiday',
            'is_movable' => true,
        ]);

        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => now()->year,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => now()->addDays(14)->toDateString(),
            'end_date' => now()->addDays(16)->toDateString(),
            'days_requested' => 3,
            'status' => VacationRequestStatus::Approved,
        ]);

        try {
            TestHolidayResource::validateMoveRequestForTest($holiday, Carbon::parse(now()->addDays(15)));
            $this->fail('Expected a validation exception for vacation request overlap.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The selected date overlaps a vacation request that is pending, approved, or already taken.',
                $exception->errors()['requested_date'][0]
            );
        }
    }

    public function test_it_rejects_canceling_a_confirmation_for_a_past_holiday_date(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($employee->user);

        $holiday = Holiday::query()->create([
            'date' => now()->subDay()->toDateString(),
            'name' => 'Past Holiday',
            'is_movable' => true,
        ]);

        try {
            TestHolidayResource::validateCancelConfirmationForTest($holiday);
            $this->fail('Expected a validation exception for canceling a past holiday confirmation.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'You cannot cancel the confirmation of a holiday with a date earlier than today.',
                $exception->errors()['holiday'][0]
            );
        }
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
        ])->load('user');
    }
}

class TestHolidayResource extends HolidayResource
{
    public static function validateMoveRequestForTest(Holiday $holiday, Carbon $requestedDate, bool $excludeRejected = false): void
    {
        static::validateMoveRequest($holiday, $requestedDate, $excludeRejected);
    }

    public static function validateCancelConfirmationForTest(Holiday $holiday): void
    {
        static::validateCancelConfirmation($holiday);
    }
}
