<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Status;
use App\Interfaces\NotificationServiceInterface;
use App\Models\Ticket;
use App\Models\User;

final class ConsoleNotificationService implements NotificationServiceInterface
{
    public function notifyTicketCreated(Ticket $ticket): void
    {
        echo sprintf(
            "[Notify] Ticket #%s created: %s (Priority: %s)" . PHP_EOL,
            $ticket->getId(),
            $ticket->getTitle(),
            $ticket->getPriority()->value
        );
    }

    public function notifyTicketAssigned(Ticket $ticket, User $assignee): void
    {
        echo sprintf(
            "[Notify] Ticket #%s assigned to %s (%s)" . PHP_EOL,
            $ticket->getId(),
            $assignee->getName(),
            $assignee->getId()
        );
    }

    public function notifyStatusChanged(Ticket $ticket, Status $oldStatus, Status $newStatus): void
    {
        echo sprintf(
            "[Notify] Ticket #%s status changed: %s -> %s" . PHP_EOL,
            $ticket->getId(),
            $oldStatus->value,
            $newStatus->value
        );
    }
}
