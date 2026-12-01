<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\Status;
use App\Models\Ticket;
use App\Models\User;

interface NotificationServiceInterface
{
    public function notifyTicketCreated(Ticket $ticket): void;

    public function notifyTicketAssigned(Ticket $ticket, User $assignee): void;

    public function notifyStatusChanged(Ticket $ticket, Status $oldStatus, Status $newStatus): void;
}