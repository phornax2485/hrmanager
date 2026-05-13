<?php

namespace Tests\Unit;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Enums\VacationRequestStatus;
use App\Filament\Resources\VacationRequests\VacationRequestResource;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\JobTitle;
use App\Models\User;
use App\Models\VacationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class VacationRequestResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_rejects_requests_that_start_before_today(): void
    {
        Carbon::setTestNow('2026-05-13 12:00:00');

        $employee = $this->makeEmployeeWithSupervisor();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        $this->actingAs($employee->user);

        try {
            TestVacationRequestResource::saveEmployeeRequestForTest([
                'employee_vacation_period_id' => $period->id,
                'start_date' => '2026-05-12',
                'days_requested' => 2,
                'reason' => 'Family trip',
            ]);

            $this->fail('Expected a validation exception for a past start date.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The start date cannot be earlier than today.',
                $exception->errors()['start_date'][0]
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_a_request_is_cancellable_when_it_started_before_today(): void
    {
        Carbon::setTestNow('2026-05-13 12:00:00');

        $employee = $this->makeEmployeeWithSupervisor();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        $request = VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-05-12',
            'end_date' => '2026-05-14',
            'days_requested' => 3,
            'status' => VacationRequestStatus::Approved,
        ]);

        $this->assertTrue($request->cancellable());

        Carbon::setTestNow();
    }

    public function test_a_rejected_request_is_cancellable(): void
    {
        $employee = $this->makeEmployeeWithSupervisor();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        $request = VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-12',
            'days_requested' => 3,
            'status' => VacationRequestStatus::Rejected,
        ]);

        $this->assertTrue($request->cancellable());
    }

    public function test_editing_a_rejected_request_resubmits_it_as_pending(): void
    {
        Carbon::setTestNow('2026-05-13 12:00:00');

        $employee = $this->makeEmployeeWithSupervisor();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        $request = VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => '2026-06-10',
            'end_date' => '2026-06-12',
            'days_requested' => 3,
            'reason' => 'Old reason',
            'status' => VacationRequestStatus::Rejected,
            'rejection_reason' => 'Old rejection',
        ]);

        $this->actingAs($employee->user);

        $updatedRequest = TestVacationRequestResource::saveEmployeeRequestForTest([
            'employee_vacation_period_id' => $period->id,
            'start_date' => '2026-06-15',
            'days_requested' => 8,
            'reason' => 'Updated reason',
        ], $request);

        $this->assertTrue($updatedRequest->is($request));
        $this->assertSame(VacationRequestStatus::Pending, $updatedRequest->status);
        $this->assertSame('2026-06-15', $updatedRequest->start_date->toDateString());
        $this->assertSame(8, $updatedRequest->days_requested);
        $this->assertSame('Updated reason', $updatedRequest->reason);
        $this->assertNull($updatedRequest->rejection_reason);

        Carbon::setTestNow();
    }

    public function test_it_rejects_a_new_request_that_overlaps_a_pending_request(): void
    {
        Carbon::setTestNow('2026-05-13 12:00:00');

        $employee = $this->makeEmployeeWithSupervisor();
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

        $this->actingAs($employee->user);

        try {
            TestVacationRequestResource::saveEmployeeRequestForTest([
                'employee_vacation_period_id' => $period->id,
                'start_date' => '2026-06-10',
                'days_requested' => 2,
                'reason' => 'Duplicate range',
            ]);

            $this->fail('Expected a validation exception for overlapping vacation requests.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString(
                'The selected vacation dates conflict with holidays, moved holidays, or existing vacation requests.',
                $exception->errors()['start_date'][0]
            );
            $this->assertStringContainsString(
                'Existing Pending vacation request',
                $exception->errors()['start_date'][0]
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_it_rejects_a_new_request_when_rejected_pending_and_approved_days_exceed_the_limit(): void
    {
        Carbon::setTestNow('2026-05-13 12:00:00');

        $employee = $this->makeEmployeeWithSupervisor();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => 2026,
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
        ]);

        foreach ([
            ['2026-06-01', '2026-06-02', 2, VacationRequestStatus::Rejected],
            ['2026-06-03', '2026-06-05', 3, VacationRequestStatus::Pending],
            ['2026-06-08', '2026-06-10', 3, VacationRequestStatus::Approved],
        ] as [$startDate, $endDate, $daysRequested, $status]) {
            VacationRequest::query()->create([
                'employee_vacation_period_id' => $period->id,
                'employee_id' => $employee->id,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'days_requested' => $daysRequested,
                'status' => $status,
            ]);
        }

        $this->actingAs($employee->user);

        try {
            TestVacationRequestResource::saveEmployeeRequestForTest([
                'employee_vacation_period_id' => $period->id,
                'start_date' => '2026-06-15',
                'days_requested' => 3,
                'reason' => 'Too many days',
            ]);

            $this->fail('Expected a validation exception for exceeding available days.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Only 2 days are available for this period.',
                $exception->errors()['days_requested'][0]
            );
        } finally {
            Carbon::setTestNow();
        }
    }

    private function makeEmployeeWithSupervisor(): Employee
    {
        $jobTitle = JobTitle::query()->create(['name' => 'Developer']);
        $supervisorJobTitle = JobTitle::query()->create(['name' => 'Supervisor']);

        $supervisorUser = User::factory()->create(['role' => UserRole::Supervisor]);
        $supervisor = Employee::query()->create([
            'user_id' => $supervisorUser->id,
            'job_title_id' => $supervisorJobTitle->id,
            'hire_date' => now()->subYears(2)->toDateString(),
            'status' => EmployeeStatus::Active,
        ]);

        $user = User::factory()->create(['role' => UserRole::Employee]);

        return Employee::query()->create([
            'user_id' => $user->id,
            'job_title_id' => $jobTitle->id,
            'supervisor_id' => $supervisor->id,
            'hire_date' => now()->subYear()->toDateString(),
            'status' => EmployeeStatus::Active,
        ])->load('user', 'supervisor');
    }
}

class TestVacationRequestResource extends VacationRequestResource
{
    public static function saveEmployeeRequestForTest(array $data, ?VacationRequest $record = null): VacationRequest
    {
        return static::saveEmployeeRequest($data, $record);
    }
}
