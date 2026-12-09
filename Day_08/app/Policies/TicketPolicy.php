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
        return $user->isActive();
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $user->isActive();
    }

    public function create(User $user, int $departmentId): bool
    {
        return ! $user->isStaff() || $user->department_id === $departmentId;
    }

    public function assign(User $user, Ticket $ticket, ?User $assignee = null): bool
    {
        return ($user->isAdmin() || ($user->isStaff() && $user->department_id === $ticket->department_id))
            && ($assignee === null || $assignee->department_id === $ticket->department_id);
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isStaff()) {
            return $user->department_id === $ticket->department_id;
        }

        return $ticket->creator_id === $user->id || $ticket->assignee_id === $user->id;
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $user->isActive();
    }
}
