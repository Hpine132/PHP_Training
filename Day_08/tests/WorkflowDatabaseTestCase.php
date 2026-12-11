<?php

namespace Tests;

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class WorkflowDatabaseTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $connection = DB::connection();
        self::assertTrue(
            app()->environment('testing')
                && $connection->getDriverName() === 'mysql'
                && $connection->getDatabaseName() === 'ticket_workflow_test',
            'The workflow suite requires the dedicated MySQL schema ticket_workflow_test.',
        );
        self::assertSame('ticket_workflow_test', $connection->selectOne('SELECT DATABASE() AS schema_name')->schema_name);
    }

    protected function department(): Department
    {
        return Department::create(['name' => 'Test support', 'code' => Str::random(10)]);
    }

    protected function ticket(User $creator, TicketStatus $status = TicketStatus::OPEN): Ticket
    {
        return Ticket::create([
            'title' => 'Test ticket',
            'description' => 'A valid ticket description for the workflow.',
            'priority' => 'medium',
            'status' => $status,
            'department_id' => $creator->department_id,
            'creator_id' => $creator->id,
        ]);
    }
}
