<?php

namespace Database\Seeders;

use App\Models\Comment;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo accounts (all use the password "password"):
     * admin@example.com, it.staff@example.com, hr.staff@example.com,
     * it.user@example.com, hr.user@example.com
     */
    public function run(): void
    {
        $it = Department::query()->create(['code' => 'IT', 'name' => 'Information Technology']);
        $hr = Department::query()->create(['code' => 'HR', 'name' => 'Human Resources']);

        $admin = User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
        $itStaff = User::factory()->staff($it->id)->create(['name' => 'IT Staff', 'email' => 'it.staff@example.com']);
        $hrStaff = User::factory()->staff($hr->id)->create(['name' => 'HR Staff', 'email' => 'hr.staff@example.com']);
        $itUser = User::factory()->create(['name' => 'IT User', 'email' => 'it.user@example.com', 'department_id' => $it->id]);
        $hrUser = User::factory()->create(['name' => 'HR User', 'email' => 'hr.user@example.com', 'department_id' => $hr->id]);

        $scenarios = [
            [$it, $itUser, $itStaff],
            [$hr, $hrUser, $hrStaff],
        ];

        foreach ($scenarios as [$department, $creator, $staff]) {
            foreach (Ticket::STATUSES as $status) {
                $ticket = Ticket::factory()
                    ->status($status)
                    ->state([
                        'department_id' => $department->id,
                        'creator_id' => $creator->id,
                        'assignee_id' => $status === Ticket::STATUS_OPEN ? null : $staff->id,
                        'resolved_at' => in_array($status, [Ticket::STATUS_RESOLVED, Ticket::STATUS_CLOSED], true) ? now() : null,
                    ])
                    ->create();

                if ($ticket->assignee_id !== null) {
                    TicketHistory::query()->create([
                        'ticket_id' => $ticket->id,
                        'actor_id' => $admin->id,
                        'action' => TicketHistory::ACTION_ASSIGNED,
                        'old_value' => null,
                        'new_value' => (string) $staff->id,
                        'created_at' => now(),
                    ]);
                }

                Comment::factory()->create(['ticket_id' => $ticket->id, 'user_id' => $creator->id]);
            }
        }
    }
}
