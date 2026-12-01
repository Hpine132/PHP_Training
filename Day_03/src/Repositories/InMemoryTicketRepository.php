<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Interfaces\TicketRepositoryInterface;
use App\Enums\Status;
use App\Models\Ticket;

final class InMemoryTicketRepository implements TicketRepositoryInterface
{

    private array $tickets = [];
    public function save(Ticket $ticket): void
    {
        $this->tickets[$ticket->getId()] = $ticket;
    }

    public function findById(string $id): ?Ticket
    {
        return $this->tickets[$id] ?? null;
    }

    public function findAll(): array
    {
        return array_values($this->tickets);
    }

    public function findByStatus(Status $status): array
    {
        return array_values(array_filter(
            $this->tickets,
            static fn(Ticket $ticket): bool => $ticket->getStatus() === $status
        ));
    }
}
