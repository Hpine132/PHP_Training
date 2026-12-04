<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\TicketService;
use App\Models\Ticket;

class TicketController
{
    public function __construct(private readonly TicketService $service) {}

    public function index(array $query): array
    {
        $limit = isset($query['limit']) ? (int) $query['limit'] : 20;
        $offset = isset($query['offset']) ? (int) $query['offset'] : 0;

        $tickets = $this->service->listTickets($query, $limit, $offset);

        return [
            'status' => 200,
            'data' => [
                'count' => count($tickets),
                'items' => array_map(static fn(Ticket $ticket): array => $ticket->toArray(), $tickets),
            ],
        ];
    }

    public function show(int $id): array
    {
        return [
            'status' => 200,
            'data' => $this->service->getTicket($id)->toArray(),
        ];
    }

    public function store(array $body): array
    {
        return [
            'status' => 201,
            'data' => $this->service->createTicket($body)->toArray(),
        ];
    }

    public function update(int $id, array $body): array
    {
        return [
            'status' => 200,
            'data' => $this->service->updateTicket($id, $body)->toArray(),
        ];
    }

    public function updateStatus(int $id, array $body): array
    {
        $status = (string) ($body['status'] ?? '');
        $changedBy = isset($body['changed_by']) ? (int) $body['changed_by'] : 0;

        return [
            'status' => 200,
            'data' => $this->service->transitionStatus($id, $status, $changedBy)->toArray(),
        ];
    }

    public function assign(int $id, array $body): array
    {
        $assigneeId = isset($body['assignee_id']) ? (int) $body['assignee_id'] : 0;
        $changedBy = isset($body['changed_by']) ? (int) $body['changed_by'] : 0;

        return [
            'status' => 200,
            'data' => $this->service->assignTicket($id, $assigneeId, $changedBy)->toArray(),
        ];
    }
}
