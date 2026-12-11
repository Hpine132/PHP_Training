<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\WorkflowDatabaseTestCase;

class AccountProvisioningTest extends WorkflowDatabaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack(0));
    }

    public function test_default_seeder_does_not_add_demo_data_in_production(): void
    {
        $before = $this->fixtureCounts();
        $this->app->detectEnvironment(fn () => 'production');

        $this->artisan('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true])
            ->assertSuccessful();

        self::assertSame($before, $this->fixtureCounts());
    }

    public function test_demo_seeder_refuses_to_run_in_production_before_writing_data(): void
    {
        $before = $this->fixtureCounts();
        $this->app->detectEnvironment(fn () => 'production');

        try {
            $this->app->make(DemoSeeder::class)->run();
            self::fail('Expected production demo seeding to be rejected.');
        } catch (RuntimeException $error) {
            self::assertSame('DemoSeeder is only available in local and testing environments.', $error->getMessage());
        }

        self::assertSame($before, $this->fixtureCounts());
    }

    public function test_demo_seeder_creates_test_fixtures_and_can_be_rerun(): void
    {
        $this->artisan('db:seed', ['--class' => DemoSeeder::class])->assertSuccessful();
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        self::assertSame(UserRole::ADMIN, $admin->role);
        self::assertSame(UserStatus::ACTIVE, $admin->status);
        $this->assertDatabaseHas('departments', ['code' => 'IT']);
        $this->assertDatabaseHas('tickets', ['title' => 'VPN connection drops frequently']);

        $before = $this->fixtureCounts();
        $this->artisan('db:seed', ['--class' => DemoSeeder::class])->assertSuccessful();
        self::assertSame($before, $this->fixtureCounts());
    }

    public function test_command_creates_an_active_admin_with_a_hashed_password(): void
    {
        $password = 'A long test passphrase';

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', '  New Administrator  ')
            ->expectsQuestion('Email', ' New.Admin@example.test ')
            ->expectsQuestion('Password', $password)
            ->expectsQuestion('Confirm password', $password)
            ->expectsOutput('Administrator account created.')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'new.admin@example.test')->firstOrFail();
        self::assertSame('New Administrator', $admin->name);
        self::assertSame(UserRole::ADMIN, $admin->role);
        self::assertSame(UserStatus::ACTIVE, $admin->status);
        self::assertNotSame($password, $admin->password);
        self::assertTrue(Hash::check($password, $admin->password));
    }

    public function test_command_does_not_modify_an_existing_account(): void
    {
        $existing = User::factory()->inactive()->create();
        $before = $existing->getRawOriginal();

        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Another Administrator')
            ->expectsQuestion('Email', strtoupper($existing->email))
            ->expectsOutput('The email has already been taken.')
            ->assertFailed();

        $existing->refresh();
        self::assertSame($before['password'], $existing->password);
        self::assertSame($before['name'], $existing->name);
        self::assertSame(UserRole::USER, $existing->role);
        self::assertSame(UserStatus::INACTIVE, $existing->status);
    }

    public function test_command_rejects_mismatched_passwords(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Another Administrator')
            ->expectsQuestion('Email', 'mismatch@example.test')
            ->expectsQuestion('Password', 'A long test passphrase')
            ->expectsQuestion('Confirm password', 'A different test passphrase')
            ->expectsOutput('The passwords do not match.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'mismatch@example.test']);
    }

    public function test_command_rejects_a_short_password(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Name', 'Another Administrator')
            ->expectsQuestion('Email', 'short@example.test')
            ->expectsQuestion('Password', 'too short')
            ->expectsOutput('The password must be at least 16 characters, at most 72 bytes, and contain no NUL bytes.')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'short@example.test']);
    }

    public function test_command_refuses_noninteractive_input(): void
    {
        $before = User::query()->count();

        $this->artisan('app:create-admin', ['--no-interaction' => true])
            ->expectsOutput('Run this command in an interactive terminal.')
            ->assertFailed();

        self::assertSame($before, User::query()->count());
    }

    private function fixtureCounts(): array
    {
        return [Department::query()->count(), User::query()->count(), Ticket::query()->count()];
    }
}
