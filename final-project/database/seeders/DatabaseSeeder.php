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

        $extraDepartments = collect([
            ['code' => 'FIN', 'name' => 'Finance'],
            ['code' => 'MKT', 'name' => 'Marketing'],
            ['code' => 'OPS', 'name' => 'Operations'],
            ['code' => 'SLS', 'name' => 'Sales'],
            ['code' => 'ENG', 'name' => 'Engineering'],
            ['code' => 'SEC', 'name' => 'Security'],
            ['code' => 'LEG', 'name' => 'Legal'],
            ['code' => 'SUP', 'name' => 'Customer Support'],
        ])->map(fn (array $dept) => Department::query()->create($dept));

        $departments = collect([$it, $hr])->concat($extraDepartments)->values();

        $admin = User::factory()->admin()->create(['name' => 'Admin', 'email' => 'admin@example.com']);
        $itStaff = User::factory()->staff($it->id)->create(['name' => 'IT Staff', 'email' => 'it.staff@example.com']);
        $hrStaff = User::factory()->staff($hr->id)->create(['name' => 'HR Staff', 'email' => 'hr.staff@example.com']);
        $itUser = User::factory()->create(['name' => 'IT User', 'email' => 'it.user@example.com', 'department_id' => $it->id]);
        $hrUser = User::factory()->create(['name' => 'HR User', 'email' => 'hr.user@example.com', 'department_id' => $hr->id]);

        $users = collect([$admin, $itStaff, $hrStaff, $itUser, $hrUser]);

        // Create 15 additional users (total 20 users) across the remaining 8 departments
        foreach ($extraDepartments as $department) {
            $users->push(
                User::factory()->staff($department->id)->create()
            );
        }

        for ($i = 0; $i < 6; $i++) {
            $department = $departments[$i % $departments->count()];
            $users->push(
                User::factory()->create(['department_id' => $department->id])
            );
        }

        $users->push(
            User::factory()->inactive()->create([
                'name' => 'Inactive User',
                'email' => 'inactive.user@example.com',
                'department_id' => $it->id,
            ])
        );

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

        // Seed 992 additional tickets (total 1000 tickets) with comments and histories
        $activeUsers = $users->filter(fn (User $u): bool => $u->isActive())->values();
        $activeStaffByDept = $activeUsers
            ->filter(fn (User $u): bool => $u->department_id !== null)
            ->groupBy('department_id');

        $now = now();
        $ticketRows = [];

        for ($i = 1; $i <= 992; $i++) {
            $department = $departments[$i % $departments->count()];
            $creator = $activeUsers[$i % $activeUsers->count()];
            $status = Ticket::STATUSES[$i % count(Ticket::STATUSES)];
            $priority = Ticket::PRIORITIES[$i % count(Ticket::PRIORITIES)];

            $deptAssignees = $activeStaffByDept->get($department->id, collect());
            $assignee = ($status !== Ticket::STATUS_OPEN && $deptAssignees->isNotEmpty())
                ? $deptAssignees[$i % $deptAssignees->count()]
                : null;

            $createdAt = $now->copy()->subMinutes(1000 - $i);
            $resolvedAt = in_array($status, [Ticket::STATUS_RESOLVED, Ticket::STATUS_CLOSED], true)
                ? $createdAt->copy()->addMinutes(30)
                : null;

            $ticketRows[] = [
                'department_id' => $department->id,
                'creator_id' => $creator->id,
                'assignee_id' => $assignee?->id,
                'title' => "Support request #{$i} ({$department->code})",
                'description' => "Detailed description for seeded helpdesk ticket #{$i} in department {$department->name}.",
                'priority' => $priority,
                'status' => $status,
                'resolved_at' => $resolvedAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ];
        }

        $firstInsertedId = (int) Ticket::query()->max('id') + 1;

        foreach (array_chunk($ticketRows, 250) as $chunk) {
            Ticket::query()->insert($chunk);
        }

        $commentRows = [];
        $historyRows = [];

        foreach ($ticketRows as $offset => $row) {
            $ticketId = $firstInsertedId + $offset;

            $commentRows[] = [
                'ticket_id' => $ticketId,
                'user_id' => $row['creator_id'],
                'content' => "Initial follow-up comment on ticket #{$ticketId}.",
                'created_at' => $row['created_at'],
                'updated_at' => $row['created_at'],
            ];

            if ($row['assignee_id'] !== null) {
                $historyRows[] = [
                    'ticket_id' => $ticketId,
                    'actor_id' => $admin->id,
                    'action' => TicketHistory::ACTION_ASSIGNED,
                    'old_value' => null,
                    'new_value' => (string) $row['assignee_id'],
                    'created_at' => $row['created_at'],
                ];
            }
        }

        foreach (array_chunk($commentRows, 250) as $chunk) {
            Comment::query()->insert($chunk);
        }

        foreach (array_chunk($historyRows, 250) as $chunk) {
            TicketHistory::query()->insert($chunk);
        }
    }
}
