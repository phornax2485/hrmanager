<?php

namespace Database\Seeders;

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
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $year = now()->year;

        [
            $adminEmployee,
            $sarahEmployee,
            $jamesEmployee,
            $emilyEmployee,
            $michaelEmployee,
            $annaEmployee,
        ] = $this->seedUsersAndEmployees();

        [
            $adminPeriod,
            $sarahPeriod,
            $jamesPeriod,
            $emilyPeriod,
            $michaelPeriod,
            $annaPeriod,
        ] = $this->seedVacationPeriods(
            $year,
            $adminEmployee, $sarahEmployee, $jamesEmployee,
            $emilyEmployee, $michaelEmployee, $annaEmployee,
        );

        $this->seedVacationRequests(
            $adminEmployee, $sarahEmployee, $jamesEmployee, $emilyEmployee, $michaelEmployee, $annaEmployee,
            $adminPeriod, $sarahPeriod, $jamesPeriod, $emilyPeriod, $michaelPeriod, $annaPeriod,
        );

        $this->seedHolidayRequests(
            $jamesEmployee, $emilyEmployee, $michaelEmployee, $annaEmployee, $sarahEmployee,
        );
    }

    private function seedUsersAndEmployees(): array
    {
        $ceoTitle = JobTitle::firstOrCreate(['name' => 'CEO']);
        $managerTitle = JobTitle::firstOrCreate(['name' => 'Manager']);
        $devTitle = JobTitle::firstOrCreate(['name' => 'Software Developer']);
        $designerTitle = JobTitle::firstOrCreate(['name' => 'Product Designer']);
        $hrTitle = JobTitle::firstOrCreate(['name' => 'HR Specialist']);

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Alex Rivera',
                'role' => UserRole::Admin,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $adminEmployee = Employee::firstOrCreate(
            ['user_id' => $adminUser->id],
            [
                'job_title_id' => $ceoTitle->id,
                'hire_date' => now()->subYears(3)->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        $sarahUser = User::firstOrCreate(
            ['email' => 'sarah@example.com'],
            [
                'name' => 'Sarah Mitchell',
                'role' => UserRole::Supervisor,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $sarahEmployee = Employee::firstOrCreate(
            ['user_id' => $sarahUser->id],
            [
                'job_title_id' => $managerTitle->id,
                'supervisor_id' => $adminEmployee->id,
                'hire_date' => now()->subYears(2)->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        $jamesUser = User::firstOrCreate(
            ['email' => 'james@example.com'],
            [
                'name' => 'James Parker',
                'role' => UserRole::Employee,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $jamesEmployee = Employee::firstOrCreate(
            ['user_id' => $jamesUser->id],
            [
                'job_title_id' => $devTitle->id,
                'supervisor_id' => $sarahEmployee->id,
                'hire_date' => now()->subMonths(18)->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        $emilyUser = User::firstOrCreate(
            ['email' => 'emily@example.com'],
            [
                'name' => 'Emily Chen',
                'role' => UserRole::Employee,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $emilyEmployee = Employee::firstOrCreate(
            ['user_id' => $emilyUser->id],
            [
                'job_title_id' => $designerTitle->id,
                'supervisor_id' => $sarahEmployee->id,
                'hire_date' => now()->subMonths(8)->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        $michaelUser = User::firstOrCreate(
            ['email' => 'michael@example.com'],
            [
                'name' => 'Michael Torres',
                'role' => UserRole::Employee,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $michaelEmployee = Employee::firstOrCreate(
            ['user_id' => $michaelUser->id],
            [
                'job_title_id' => $devTitle->id,
                'supervisor_id' => $sarahEmployee->id,
                'hire_date' => now()->subYears(3)->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        $annaUser = User::firstOrCreate(
            ['email' => 'anna@example.com'],
            [
                'name' => 'Anna Kowalski',
                'role' => UserRole::Employee,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $annaEmployee = Employee::firstOrCreate(
            ['user_id' => $annaUser->id],
            [
                'job_title_id' => $hrTitle->id,
                'supervisor_id' => $sarahEmployee->id,
                'hire_date' => now()->subYear()->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        return [$adminEmployee, $sarahEmployee, $jamesEmployee, $emilyEmployee, $michaelEmployee, $annaEmployee];
    }

    private function seedVacationPeriods(
        int $year,
        Employee $admin, Employee $sarah, Employee $james,
        Employee $emily, Employee $michael, Employee $anna,
    ): array {
        return [
            $this->createPeriod($admin->id, $year, 15),
            $this->createPeriod($sarah->id, $year, 20),
            $this->createPeriod($james->id, $year, 15),
            $this->createPeriod($emily->id, $year, 10),
            $this->createPeriod($michael->id, $year, 20),
            $this->createPeriod($anna->id, $year, 15),
        ];
    }

    private function createPeriod(int $employeeId, int $year, int $totalDays): EmployeeVacationPeriod
    {
        return EmployeeVacationPeriod::firstOrCreate(
            ['employee_id' => $employeeId, 'period_year' => $year],
            [
                'total_days' => $totalDays,
                'days_used' => 0,
                'days_available' => $totalDays,
                'is_active' => true,
            ],
        );
    }

    private function seedVacationRequests(
        Employee $admin, Employee $sarah, Employee $james, Employee $emily,
        Employee $michael, Employee $anna,
        EmployeeVacationPeriod $adminPeriod, EmployeeVacationPeriod $sarahPeriod,
        EmployeeVacationPeriod $jamesPeriod, EmployeeVacationPeriod $emilyPeriod,
        EmployeeVacationPeriod $michaelPeriod, EmployeeVacationPeriod $annaPeriod,
    ): void {
        // James Parker
        if ($jamesPeriod->vacationRequests()->count() === 0) {
            $this->createRequest($jamesEmployee = $james, $jamesPeriod, [
                'start_date' => $this->monday(-12),
                'end_date' => $this->monday(-12)->addDays(3),
                'days_requested' => 4,
                'status' => VacationRequestStatus::Taken,
                'approved_by_id' => $admin->id,
                'approved_at' => $this->monday(-12)->subDays(3),
                'reason' => 'Family trip to the mountains',
            ]);

            $this->createRequest($james, $jamesPeriod, [
                'start_date' => $this->monday(-4),
                'end_date' => $this->monday(-4)->addDays(2),
                'days_requested' => 3,
                'status' => VacationRequestStatus::Approved,
                'approved_by_id' => $sarah->id,
                'approved_at' => $this->monday(-4)->subDays(5),
                'reason' => 'Personal time',
            ]);

            $this->createRequest($james, $jamesPeriod, [
                'start_date' => $this->monday(-8),
                'end_date' => $this->monday(-8)->addDays(2),
                'days_requested' => 3,
                'status' => VacationRequestStatus::Rejected,
                'approved_by_id' => $sarah->id,
                'approved_at' => $this->monday(-8)->subDays(2),
                'rejection_reason' => 'Team at full capacity during this period',
            ]);

            $this->createRequest($james, $jamesPeriod, [
                'start_date' => $this->monday(4),
                'end_date' => $this->monday(4)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Pending,
                'reason' => 'Summer vacation',
            ]);

            $jamesPeriod->refreshAvailability();
        }

        // Emily Chen
        if ($emilyPeriod->vacationRequests()->count() === 0) {
            $this->createRequest($emily, $emilyPeriod, [
                'start_date' => $this->monday(-3),
                'end_date' => $this->monday(-3)->addDays(2),
                'days_requested' => 3,
                'status' => VacationRequestStatus::Approved,
                'approved_by_id' => $sarah->id,
                'approved_at' => $this->monday(-3)->subDays(4),
                'reason' => 'Doctor appointments and errands',
            ]);

            $this->createRequest($emily, $emilyPeriod, [
                'start_date' => $this->monday(-7),
                'end_date' => $this->monday(-7)->addDays(3),
                'days_requested' => 4,
                'status' => VacationRequestStatus::Rejected,
                'approved_by_id' => $sarah->id,
                'approved_at' => $this->monday(-7)->subDays(3),
                'rejection_reason' => 'Conflicts with product launch deadline',
            ]);

            $this->createRequest($emily, $emilyPeriod, [
                'start_date' => $this->monday(6),
                'end_date' => $this->monday(6)->addDays(3),
                'days_requested' => 4,
                'status' => VacationRequestStatus::Pending,
                'reason' => 'Annual leave',
            ]);

            $emilyPeriod->refreshAvailability();
        }

        // Michael Torres
        if ($michaelPeriod->vacationRequests()->count() === 0) {
            $this->createRequest($michael, $michaelPeriod, [
                'start_date' => $this->monday(-16),
                'end_date' => $this->monday(-16)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Taken,
                'approved_by_id' => $admin->id,
                'approved_at' => $this->monday(-16)->subDays(7),
                'reason' => 'International travel',
            ]);

            $this->createRequest($michael, $michaelPeriod, [
                'start_date' => $this->monday(-6),
                'end_date' => $this->monday(-6)->addDays(2),
                'days_requested' => 3,
                'status' => VacationRequestStatus::Cancelled,
                'reason' => 'Change of plans',
            ]);

            $this->createRequest($michael, $michaelPeriod, [
                'start_date' => $this->monday(2),
                'end_date' => $this->monday(2)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Approved,
                'approved_by_id' => $sarah->id,
                'approved_at' => now()->subDays(2),
                'reason' => 'Extended weekend trip',
            ]);

            $this->createRequest($michael, $michaelPeriod, [
                'start_date' => $this->monday(10),
                'end_date' => $this->monday(10)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Pending,
                'reason' => 'End-of-summer vacation',
            ]);

            $michaelPeriod->refreshAvailability();
        }

        // Anna Kowalski
        if ($annaPeriod->vacationRequests()->count() === 0) {
            $this->createRequest($anna, $annaPeriod, [
                'start_date' => $this->monday(-5),
                'end_date' => $this->monday(-5)->addDays(3),
                'days_requested' => 4,
                'status' => VacationRequestStatus::Approved,
                'approved_by_id' => $sarah->id,
                'approved_at' => $this->monday(-5)->subDays(6),
                'reason' => 'Personal leave',
            ]);

            $this->createRequest($anna, $annaPeriod, [
                'start_date' => $this->monday(8),
                'end_date' => $this->monday(8)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Pending,
                'reason' => 'Summer holiday',
            ]);

            $annaPeriod->refreshAvailability();
        }

        // Sarah Mitchell
        if ($sarahPeriod->vacationRequests()->count() === 0) {
            $this->createRequest($sarah, $sarahPeriod, [
                'start_date' => $this->monday(-20),
                'end_date' => $this->monday(-20)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Taken,
                'approved_by_id' => $admin->id,
                'approved_at' => $this->monday(-20)->subDays(5),
                'reason' => 'Annual leave',
            ]);

            $this->createRequest($sarah, $sarahPeriod, [
                'start_date' => $this->monday(-2),
                'end_date' => $this->monday(-2)->addDays(2),
                'days_requested' => 3,
                'status' => VacationRequestStatus::Approved,
                'approved_by_id' => $admin->id,
                'approved_at' => $this->monday(-2)->subDays(4),
            ]);

            $this->createRequest($sarah, $sarahPeriod, [
                'start_date' => $this->monday(3),
                'end_date' => $this->monday(3)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Pending,
                'reason' => 'Family event',
            ]);

            $sarahPeriod->refreshAvailability();
        }

        // Admin
        if ($adminPeriod->vacationRequests()->count() === 0) {
            $this->createRequest($admin, $adminPeriod, [
                'start_date' => $this->monday(-24),
                'end_date' => $this->monday(-24)->addDays(4),
                'days_requested' => 5,
                'status' => VacationRequestStatus::Taken,
                'approved_by_id' => $admin->id,
                'approved_at' => $this->monday(-24)->subDays(7),
                'reason' => 'Company offsite',
            ]);

            $adminPeriod->refreshAvailability();
        }
    }

    private function createRequest(Employee $employee, EmployeeVacationPeriod $period, array $attributes): VacationRequest
    {
        return VacationRequest::create(array_merge([
            'employee_id' => $employee->id,
            'employee_vacation_period_id' => $period->id,
            'status' => VacationRequestStatus::Pending,
            'approved_by_id' => null,
            'approved_at' => null,
            'rejection_reason' => null,
            'reason' => null,
        ], $attributes));
    }

    private function seedHolidayRequests(
        Employee $james, Employee $emily, Employee $michael, Employee $anna, Employee $sarah,
    ): void {
        $holidays = Holiday::query()
            ->whereYear('date', now()->year)
            ->where('is_movable', true)
            ->orderBy('date')
            ->limit(8)
            ->get();

        if ($holidays->isEmpty()) {
            $this->command?->warn('No movable holidays found. Skipping holiday requests.');

            return;
        }

        $sarahSupervisorId = $sarah->supervisor_id ?? $sarah->id;

        $assignments = [
            [$james, HolidayRequestStatus::Requested, $sarah->id, 7],
            [$james, HolidayRequestStatus::Approved, $sarah->id, -7],
            [$emily, HolidayRequestStatus::Confirmed, $sarah->id, 5],
            [$emily, HolidayRequestStatus::Rejected, $sarah->id, -14],
            [$michael, HolidayRequestStatus::Approved, $sarah->id, 10],
            [$michael, HolidayRequestStatus::Taken, $sarah->id, -21],
            [$anna, HolidayRequestStatus::Requested, $sarah->id, 14],
            [$sarah, HolidayRequestStatus::Requested, $sarahSupervisorId, 7],
        ];

        foreach ($assignments as $index => [$employee, $status, $supervisorId, $dateOffset]) {
            $holiday = $holidays[$index] ?? $holidays->last();
            $user = $employee->user;

            if (! $user) {
                continue;
            }

            $alreadyExists = HolidayRequest::query()
                ->where('user_id', $user->id)
                ->where('holiday_id', $holiday->id)
                ->exists();

            if ($alreadyExists) {
                continue;
            }

            $requestedDate = $holiday->date->copy()->addDays($dateOffset);

            if ($requestedDate->isWeekend()) {
                $requestedDate = $requestedDate->nextWeekday();
            }

            HolidayRequest::create([
                'user_id' => $user->id,
                'holiday_id' => $holiday->id,
                'requested_date' => $requestedDate->toDateString(),
                'status' => $status,
                'supervisor_id' => $supervisorId,
            ]);
        }
    }

    private function monday(int $weekOffset): Carbon
    {
        return now()->addWeeks($weekOffset)->startOfWeek(Carbon::MONDAY)->startOfDay();
    }
}
