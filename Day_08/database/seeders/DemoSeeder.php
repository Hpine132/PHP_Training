<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a small set of accounts and sample tickets for workflow testing.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('DemoSeeder is only available in local and testing environments.');
        }

        DB::transaction(fn () => $this->seedDemoData());
    }

    private function seedDemoData(): void
    {
        $itDepartment = Department::query()->firstOrCreate(
            ['code' => 'IT'],
            ['name' => 'IT Support', 'description' => 'Hỗ trợ kỹ thuật'],
        );

        $hrDepartment = Department::query()->firstOrCreate(
            ['code' => 'HR'],
            ['name' => 'Human Resources', 'description' => 'Nhân sự'],
        );

        User::query()->firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Regular User',
                'password' => 'password',
                'role' => UserRole::USER,
                'status' => UserStatus::ACTIVE,
                'department_id' => $itDepartment->id,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'staff@example.com'],
            [
                'name' => 'Staff User',
                'password' => 'password',
                'role' => UserRole::STAFF,
                'status' => UserStatus::ACTIVE,
                'department_id' => $itDepartment->id,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'staff.hr@example.com'],
            [
                'name' => 'HR Staff User',
                'password' => 'password',
                'role' => UserRole::STAFF,
                'status' => UserStatus::ACTIVE,
                'department_id' => $hrDepartment->id,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'password' => 'password',
                'role' => UserRole::ADMIN,
                'status' => UserStatus::ACTIVE,
                'department_id' => $itDepartment->id,
                'email_verified_at' => now(),
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'inactive@example.com'],
            [
                'name' => 'Inactive User',
                'password' => 'password',
                'role' => UserRole::USER,
                'status' => UserStatus::INACTIVE,
                'department_id' => $itDepartment->id,
                'email_verified_at' => now(),
            ],
        );

        $this->call(TicketSeeder::class);
    }
}
