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
        return $this->canAccessTicket($user, $ticket);
    }

    public function create(User $user): bool
    {
        return $user->isActive();
    }

    public function assign(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isStaff()
            && $user->department_id !== null
            && $user->department_id === $ticket->department_id;
    }

    public function changeStatus(User $user, Ticket $ticket): bool
    {
        return $this->canAccessTicket($user, $ticket);
    }

    public function comment(User $user, Ticket $ticket): bool
    {
        return $this->canAccessTicket($user, $ticket);
    }

    private function canAccessTicket(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($ticket->creator_id === $user->id || $ticket->assignee_id === $user->id) {
            return true;
        }

        return $user->isStaff()
            && $user->department_id !== null
            && $user->department_id === $ticket->department_id;
    }
}
