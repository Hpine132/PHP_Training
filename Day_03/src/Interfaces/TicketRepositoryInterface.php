<?php

declare(strict_types=1);

namespace App\Interfaces;

use App\Enums\Status;
use App\Models\Ticket;

interface TicketRepositoryInterface
{
    public function save(Ticket $ticket): void;

    public function findById(string $id): ?Ticket;

    public function findAll(): array;

    public function findByStatus(Status $status): array;
}