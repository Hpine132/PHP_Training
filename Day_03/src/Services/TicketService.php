<?php

declare(strict_types=1);

namespace App\Services;

use App\Interfaces\NotificationServiceInterface;
use App\Interfaces\TicketRepositoryInterface;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\User;
use App\Enums\Priority;
use App\Enums\Status;

final class TicketService
{
    public function __construct(
        private readonly TicketRepositoryInterface $ticketRepository,
        private readonly NotificationServiceInterface $notificationService
    ) {}
    public function createTicket(string $id, string $title, string $description, Priority $priority, User $creator): Ticket {
        $ticket = new Ticket(
            $id,
            $title,
            $description,
            Status::OPEN,
            $priority,
            $creator->getId(),
            $creator->getId()
        );

        $this->ticketRepository->save($ticket);
        $this->notificationService->notifyTicketCreated($ticket);

        return $ticket;
    }

    public function assignTicket(Ticket $ticket, User $assignee): void {
        $ticket->assignTo($assignee);
        $this->ticketRepository->save($ticket);
        $this->notificationService->notifyTicketAssigned($ticket, $assignee);

    }

    public function changeTicketStatus(Ticket $ticket, Status $status): void {
        $oldStatus = $ticket->getStatus();
        $ticket->changeStatus($status);
        $this->ticketRepository->save($ticket);
        $this->notificationService->notifyStatusChanged($ticket, $oldStatus, $status);
    }

    public function addComment(Ticket $ticket, User $author, string $commentId, string $content): Comment
    {
        $comment = new Comment($commentId, $content, $author->getId(), $ticket->getId());
        $ticket->addComment($comment);
        $this->ticketRepository->save($ticket);

        return $comment;
    }
}
