<?php

namespace Tests\Feature;

use App\Enums\HolidayRequestStatus;
use App\Enums\UserRole;
use App\Models\Holiday;
use App\Models\HolidayRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MarkHolidayRequestsAsTakenCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_approved_and_confirmed_requests_with_past_or_current_dates_as_taken(): void
    {
        Carbon::setTestNow('2026-05-18 04:00:00');

        $user = User::factory()->create(['role' => UserRole::Employee]);
        $holiday = $this->createHoliday('2026-05-15');

        $approvedPast = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $holiday->id,
            'requested_date' => '2026-05-15',
            'status' => HolidayRequestStatus::Approved,
        ]);

        $confirmedToday = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $this->createHoliday('2026-05-18')->id,
            'requested_date' => '2026-05-18',
            'status' => HolidayRequestStatus::Confirmed,
        ]);

        $this->artisan('holiday-requests:mark-taken')
            ->assertSuccessful();

        $this->assertSame(HolidayRequestStatus::Taken, $approvedPast->fresh()->status);
        $this->assertSame(HolidayRequestStatus::Taken, $confirmedToday->fresh()->status);
    }

    public function test_it_skips_requests_with_future_dates_or_ineligible_statuses(): void
    {
        Carbon::setTestNow('2026-05-18 04:00:00');

        $user = User::factory()->create(['role' => UserRole::Employee]);

        $futureApproved = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $this->createHoliday('2026-06-01')->id,
            'requested_date' => '2026-06-01',
            'status' => HolidayRequestStatus::Approved,
        ]);

        $pastPending = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $this->createHoliday('2026-05-10')->id,
            'requested_date' => '2026-05-10',
            'status' => HolidayRequestStatus::Pending,
        ]);

        $pastRequested = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $this->createHoliday('2026-05-11')->id,
            'requested_date' => '2026-05-11',
            'status' => HolidayRequestStatus::Requested,
        ]);

        $pastRejected = HolidayRequest::query()->create([
            'user_id' => $user->id,
            'holiday_id' => $this->createHoliday('2026-05-12')->id,
            'requested_date' => '2026-05-12',
            'status' => HolidayRequestStatus::Rejected,
        ]);

        $this->artisan('holiday-requests:mark-taken')
            ->assertSuccessful();

        $this->assertSame(HolidayRequestStatus::Approved, $futureApproved->fresh()->status);
        $this->assertSame(HolidayRequestStatus::Pending, $pastPending->fresh()->status);
        $this->assertSame(HolidayRequestStatus::Requested, $pastRequested->fresh()->status);
        $this->assertSame(HolidayRequestStatus::Rejected, $pastRejected->fresh()->status);
    }

    protected function createHoliday(string $date): Holiday
    {
        return Holiday::query()->create([
            'date' => $date,
            'name' => 'Holiday '.$date,
            'is_movable' => false,
        ]);
    }
}
