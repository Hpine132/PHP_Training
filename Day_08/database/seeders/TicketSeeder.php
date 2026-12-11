<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Comment;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        if (Ticket::query()->exists()) {
            return;
        }

        $itDepartment = Department::query()->where('code', 'IT')->firstOrFail();
        $hrDepartment = Department::query()->where('code', 'HR')->firstOrFail();

        $user = User::query()->where('email', 'user@example.com')->firstOrFail();
        $staffIt = User::query()->where('email', 'staff@example.com')->firstOrFail();
        $staffHr = User::query()->where('email', 'staff.hr@example.com')->firstOrFail();
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        // 1. Open ticket (IT)
        $openTicket = Ticket::query()->create([
            'title' => 'VPN connection drops frequently',
            'description' => 'My corporate VPN disconnects every 15 minutes when working remotely.',
            'status' => TicketStatus::OPEN,
            'priority' => TicketPriority::HIGH,
            'creator_id' => $user->id,
            'assignee_id' => null,
            'department_id' => $itDepartment->id,
        ]);
        TicketHistory::query()->create([
            'ticket_id' => $openTicket->id,
            'user_id' => $user->id,
            'action' => 'created',
            'field' => 'status',
            'old_value' => null,
            'new_value' => TicketStatus::OPEN->value,
        ]);

        // 2. In-progress ticket (IT) with assignee & comment
        $inProgressTicket = Ticket::query()->create([
            'title' => 'Request access to staging database',
            'description' => 'Need read-only access to the staging database for debugging report queries.',
            'status' => TicketStatus::IN_PROGRESS,
            'priority' => TicketPriority::MEDIUM,
            'creator_id' => $user->id,
            'assignee_id' => $staffIt->id,
            'department_id' => $itDepartment->id,
        ]);
        TicketHistory::query()->create([
            'ticket_id' => $inProgressTicket->id,
            'user_id' => $user->id,
            'action' => 'created',
            'field' => 'status',
            'old_value' => null,
            'new_value' => TicketStatus::OPEN->value,
        ]);
        TicketHistory::query()->create([
            'ticket_id' => $inProgressTicket->id,
            'user_id' => $staffIt->id,
            'action' => 'assigned',
            'field' => 'assignee_id',
            'old_value' => null,
            'new_value' => (string) $staffIt->id,
        ]);
        TicketHistory::query()->create([
            'ticket_id' => $inProgressTicket->id,
            'user_id' => $staffIt->id,
            'action' => 'status_changed',
            'field' => 'status',
            'old_value' => TicketStatus::OPEN->value,
            'new_value' => TicketStatus::IN_PROGRESS->value,
        ]);
        Comment::query()->create([
            'ticket_id' => $inProgressTicket->id,
            'user_id' => $staffIt->id,
            'content' => 'Checking database permissions with the infra team.',
        ]);

        // 3. Resolved ticket (HR) - useful to test HR department scoping & closing
        $resolvedTicket = Ticket::query()->create([
            'title' => 'Update annual leave balance',
            'description' => 'Annual leave balance after October carryover appears incorrect in portal.',
            'status' => TicketStatus::RESOLVED,
            'priority' => TicketPriority::LOW,
            'creator_id' => $staffHr->id,
            'assignee_id' => $staffHr->id,
            'department_id' => $hrDepartment->id,
            'resolved_at' => now()->subHour(),
        ]);
        TicketHistory::query()->create([
            'ticket_id' => $resolvedTicket->id,
            'user_id' => $staffHr->id,
            'action' => 'status_changed',
            'field' => 'status',
            'old_value' => TicketStatus::IN_PROGRESS->value,
            'new_value' => TicketStatus::RESOLVED->value,
        ]);

        // 4. Closed ticket (IT) - useful to test comment/assign rejection on closed ticket
        $closedTicket = Ticket::query()->create([
            'title' => 'Email password reset completed',
            'description' => 'Unable to sign into company webmail after changing workstation.',
            'status' => TicketStatus::CLOSED,
            'priority' => TicketPriority::MEDIUM,
            'creator_id' => $user->id,
            'assignee_id' => $admin->id,
            'department_id' => $itDepartment->id,
            'resolved_at' => now()->subDay(),
        ]);
        TicketHistory::query()->create([
            'ticket_id' => $closedTicket->id,
            'user_id' => $admin->id,
            'action' => 'status_changed',
            'field' => 'status',
            'old_value' => TicketStatus::RESOLVED->value,
            'new_value' => TicketStatus::CLOSED->value,
        ]);
        Comment::query()->create([
            'ticket_id' => $closedTicket->id,
            'user_id' => $user->id,
            'content' => 'Confirmed working, thank you!',
        ]);
    }
}
