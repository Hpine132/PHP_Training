<?php

namespace App\Listeners;

use App\Events\TicketAssigned;
use App\Events\TicketCommented;
use App\Events\TicketStatusChanged;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketWorkflowNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class SendTicketNotification implements ShouldQueue
{
    public function handleTicketAssigned(TicketAssigned $event): void
    {
        $recipients = $this->resolveRecipients($event->ticket, excludeUserId: $event->actor->id);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new TicketWorkflowNotification(
                ticket: $event->ticket,
                subject: "Ticket #{$event->ticket->id} assigned",
                summary: "{$event->actor->name} assigned the ticket to {$event->assignee->name}.",
            ),
        );
    }

    public function handleTicketStatusChanged(TicketStatusChanged $event): void
    {
        $recipients = $this->resolveRecipients($event->ticket, excludeUserId: $event->actor->id);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new TicketWorkflowNotification(
                ticket: $event->ticket,
                subject: "Ticket #{$event->ticket->id} status updated",
                summary: "{$event->actor->name} changed status from {$event->oldStatus->value} to {$event->newStatus->value}.",
            ),
        );
    }

    public function handleTicketCommented(TicketCommented $event): void
    {
        $recipients = $this->resolveRecipients($event->ticket, excludeUserId: $event->author->id);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send(
            $recipients,
            new TicketWorkflowNotification(
                ticket: $event->ticket,
                subject: "New comment on Ticket #{$event->ticket->id}",
                summary: "{$event->author->name} commented on the ticket.",
            ),
        );
    }

    /**
     * @return Collection<int, User>
     */
    private function resolveRecipients(Ticket $ticket, int $excludeUserId): Collection
    {
        $ticket->loadMissing(['creator', 'assignee']);

        return collect([$ticket->creator, $ticket->assignee])
            ->filter(fn (?User $user): bool => $user !== null && $user->isActive() && $user->id !== $excludeUserId)
            ->unique('id')
            ->values();
    }
}
