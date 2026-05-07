<?php

namespace Tests\Unit;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_user_options_excludes_users_that_already_have_an_employee_record(): void
    {
        $jobTitle = JobTitle::query()->create(['name' => 'Developer']);
        $linkedUser = User::factory()->create(['name' => 'Linked User', 'role' => UserRole::Employee]);
        $availableUser = User::factory()->create(['name' => 'Available User', 'role' => UserRole::Employee]);

        Employee::query()->create([
            'user_id' => $linkedUser->id,
            'job_title_id' => $jobTitle->id,
            'hire_date' => now()->subYear()->toDateString(),
            'status' => EmployeeStatus::Active,
        ]);

        $options = EmployeeResource::availableUserOptions();

        $this->assertArrayNotHasKey($linkedUser->id, $options);
        $this->assertSame($availableUser->email, $options[$availableUser->id]);
    }

    public function test_available_user_options_include_the_current_record_user_when_editing(): void
    {
        $jobTitle = JobTitle::query()->create(['name' => 'Developer']);
        $user = User::factory()->create(['role' => UserRole::Employee]);

        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'job_title_id' => $jobTitle->id,
            'hire_date' => now()->subYear()->toDateString(),
            'status' => EmployeeStatus::Active,
        ]);

        $options = EmployeeResource::availableUserOptions($employee);

        $this->assertSame($user->email, $options[$user->id]);
    }
}
