<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        if (! $user->isActive()) {
            return false;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return true;
    }

    public function create(User $user, int $departmentId): bool
    {
        if ($user->isStaff()) {
            return $user->department_id !== null && (int) $user->department_id === $departmentId;
        }

        return true;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStaff()) {
            return $this->isInSameDepartment($user, $ticket);
        }

        return $this->isAssignee($user, $ticket) || $this->isCreatorOfUnassignedOpenTicket($user, $ticket);
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->isAdmin();
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isStaff() && $this->isInSameDepartment($user, $ticket);
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStaff()) {
            return $this->isInSameDepartment($user, $ticket);
        }

        return $this->isAssignee($user, $ticket);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return true;
    }

    private function isInSameDepartment(User $user, Ticket $ticket): bool
    {
        return $user->department_id !== null
            && (int) $user->department_id === (int) $ticket->department_id;
    }

    private function isAssignee(User $user, Ticket $ticket): bool
    {
        return $ticket->assignee_id !== null
            && (int) $ticket->assignee_id === (int) $user->id;
    }

    private function isCreatorOfUnassignedOpenTicket(User $user, Ticket $ticket): bool
    {
        return (int) $ticket->creator_id === (int) $user->id
            && $ticket->assignee_id === null
            && $ticket->status === Ticket::STATUS_OPEN;
    }
}
