<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\Status;
use App\Models\Ticket;

interface TicketRepositoryInterface
{
    public function findById(int $id): ?Ticket;

    public function findAll(array $filters = [], int $limit = 20, int $offset = 0): array;

    public function create(Ticket $ticket): Ticket;

    public function updateStatus(int $ticketId, Status $oldStatus, Status $newStatus, int $changedBy): Ticket;

    public function assign(int $ticketId, ?int $oldAssigneeId, int $newAssigneeId, int $changedBy): Ticket;

    public function updateDetails(Ticket $ticket): Ticket;

    public function departmentExists(int $id): bool;

    public function userExists(int $id): bool;
}