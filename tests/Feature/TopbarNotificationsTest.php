<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\HolidayRequestStatus;
use App\Enums\VacationRequestStatus;
use App\Models\Employee;
use App\Models\EmployeeVacationPeriod;
use App\Models\Holiday;
use App\Models\HolidayRequest;
use App\Models\JobTitle;
use App\Models\User;
use App\Models\VacationRequest;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class TopbarNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_vacation_approval_creates_a_database_notification_and_marks_it_as_read_on_open(): void
    {
        Mail::fake();

        [$user, $employee] = $this->createEmployeeUser();
        $period = EmployeeVacationPeriod::query()->create([
            'employee_id' => $employee->id,
            'period_year' => (int) now()->format('Y'),
            'total_days' => 10,
            'days_used' => 0,
            'days_available' => 10,
            'is_active' => true,
            'activated_at' => now()->toDateString(),
        ]);

        $vacationRequest = VacationRequest::query()->create([
            'employee_vacation_period_id' => $period->id,
            'employee_id' => $employee->id,
            'start_date' => now()->addWeek()->toDateString(),
            'end_date' => now()->addWeeks(2)->toDateString(),
            'days_requested' => 5,
            'status' => VacationRequestStatus::Approved,
        ]);

        app(NotificationService::class)->vacationApproved($vacationRequest->fresh(['employee.user', 'vacationPeriod']));

        $notification = $user->notifications()->latest()->first();

        $this->assertNotNull($notification);
        $this->assertSame('Vacation request approved', $notification->data['title']);
        $this->assertNull($notification->read_at);

        $this->actingAs($user)
            ->get(route('notifications.open', $notification))
            ->assertRedirect('/employee/vacation-requests');

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_holiday_rejection_creates_a_database_notification(): void
    {
        Mail::fake();

        [$user, $employee] = $this->createEmployeeUser();
        $holiday = Holiday::query()->create([
            'year' => (int) now()->format('Y'),
            'date' => now()->addMonth()->toDateString(),
            'name' => 'Memorial Day',
            'holiday_type' => 'movable',
        ]);

        $holidayRequest = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $holiday->id,
            'requested_date' => now()->addMonth()->addDay()->toDateString(),
            'status' => HolidayRequestStatus::Rejected,
            'supervisor_id' => $employee->id,
        ]);

        $holidayRequest->notes()->create([
            'user_id' => $user->id,
            'message' => 'Date overlaps another team event.',
        ]);

        app(NotificationService::class)->holidayRejected($holidayRequest->fresh(['user', 'holiday', 'notes']));

        $notification = $user->notifications()->latest()->first();

        $this->assertNotNull($notification);
        $this->assertSame('Holiday request rejected', $notification->data['title']);
        $this->assertStringContainsString('Date overlaps another team event.', $notification->data['body']);
        $this->assertSame(url('/employee/holidays'), $notification->data['url']);
    }

    /**
     * @return array{0: User, 1: Employee}
     */
    protected function createEmployeeUser(): array
    {
        $user = User::factory()->create();
        $jobTitle = JobTitle::query()->create(['name' => 'Employee']);
        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'job_title_id' => $jobTitle->id,
            'hire_date' => now()->subYear()->toDateString(),
            'status' => EmployeeStatus::Active,
        ]);

        return [$user, $employee];
    }
}
