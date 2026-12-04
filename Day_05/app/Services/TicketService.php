<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Status;
use App\Exceptions\InvalidTicketDataException;
use App\Exceptions\TicketNotFoundException;
use App\Models\Ticket;
use App\Repositories\TicketRepositoryInterface;
use App\Validators\TicketValidator;

class TicketService
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly TicketValidator $validator = new TicketValidator()
    ) {
    }

    public function createTicket(array $data): Ticket
    {
        $clean = $this->validator->validateCreate($data);

        $ticket = new Ticket(
            id: null,
            departmentId: $clean['department_id'],
            title: $clean['title'],
            description: $clean['description'],
            status: Status::OPEN,
            priority: $clean['priority'],
            creatorId: $clean['requester_id'],
            assignedId: $clean['assignee_id']
        );

        if (!$this->tickets->departmentExists($clean['department_id'])) {
            throw InvalidTicketDataException::referencedRecordNotFound('department_id');
        }
        if (!$this->tickets->userExists($clean['requester_id'])) {
            throw InvalidTicketDataException::referencedRecordNotFound('requester_id');
        }
        if ($clean['assignee_id'] !== null && !$this->tickets->userExists($clean['assignee_id'])) {
            throw InvalidTicketDataException::referencedRecordNotFound('assignee_id');
        }

        return $this->tickets->create($ticket);
    }

    public function getTicket(int $id): Ticket
    {
        $this->validator->requirePositiveInt($id, 'id');

        $ticket = $this->tickets->findById($id);
        if ($ticket === null) {
            throw TicketNotFoundException::withId($id);
        }

        return $ticket;
    }

    public function listTickets(array $filters = [], mixed $limit = null, mixed $offset = null): array
    {
        $cleanFilters = $this->validator->validateFilters($filters);

        $paginationInput = $filters;
        if ($limit !== null) {
            $paginationInput['limit'] = $limit;
        }
        if ($offset !== null) {
            $paginationInput['offset'] = $offset;
        }

        $pagination = $this->validator->validatePagination($paginationInput);

        return $this->tickets->findAll($cleanFilters, $pagination['limit'], $pagination['offset']);
    }

    public function transitionStatus(int $ticketId, string $newStatus, int $changedBy): Ticket
    {
        $this->validator->requirePositiveInt($changedBy, 'changed_by');
        $targetStatus = $this->validator->validateStatus($newStatus);

        $ticket = $this->getTicket($ticketId);
        $oldStatus = $ticket->getStatus();

        $ticket->changeStatus($targetStatus);

        if (!$this->tickets->userExists($changedBy)) {
            throw InvalidTicketDataException::referencedRecordNotFound('changed_by');
        }

        return $this->tickets->updateStatus($ticketId, $oldStatus, $targetStatus, $changedBy);
    }

    public function assignTicket(int $ticketId, int $assigneeId, int $changedBy): Ticket
    {
        $this->validator->requirePositiveInt($assigneeId, 'assignee_id');
        $this->validator->requirePositiveInt($changedBy, 'changed_by');

        $ticket = $this->getTicket($ticketId);
        $oldAssigneeId = $ticket->getAssignedId();

        $ticket->assignToUserId($assigneeId);

        if (!$this->tickets->userExists($assigneeId)) {
            throw InvalidTicketDataException::referencedRecordNotFound('assignee_id');
        }
        if (!$this->tickets->userExists($changedBy)) {
            throw InvalidTicketDataException::referencedRecordNotFound('changed_by');
        }

        return $this->tickets->assign($ticketId, $oldAssigneeId, $assigneeId, $changedBy);
    }

    public function updateTicket(int $ticketId, array $data): Ticket
    {
        $ticket = $this->getTicket($ticketId);
        $clean = $this->validator->validateUpdate($data);

        $ticket->updateDetails($clean['title'], $clean['description'], $clean['priority']);

        return $this->tickets->updateDetails($ticket);
    }
}
