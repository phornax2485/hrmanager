<?php

namespace Database\Seeders;

use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $ceoTitle = JobTitle::query()->firstOrCreate(['name' => 'CEO']);
        JobTitle::query()->firstOrCreate(['name' => 'Manager']);
        JobTitle::query()->firstOrCreate(['name' => 'Employee']);

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'System Admin',
                'role' => UserRole::Admin,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        Employee::query()->firstOrCreate(
            ['user_id' => $admin->id],
            [
                'job_title_id' => $ceoTitle->id,
                'hire_date' => now()->subYear()->toDateString(),
                'status' => EmployeeStatus::Active,
            ],
        );

        Setting::putValue('vacation_days_per_period', '10');
        Setting::putValue('default_holiday_country', 'US');
    }
}
