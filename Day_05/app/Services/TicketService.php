<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Priority;
use App\Enums\Status;
use App\Exceptions\InvalidTicketDataException;
use App\Exceptions\TicketNotFoundException;
use App\Models\Ticket;
use App\Repositories\TicketRepositoryInterface;
use ValueError;

class TicketService
{
    public function __construct(private readonly TicketRepositoryInterface $tickets)
    {
    }

    public function createTicket(array $data): Ticket
    {
        $departmentId = isset($data['department_id']) ? (int) $data['department_id'] : 0;
        $creatorId = isset($data['requester_id'])
            ? (int) $data['requester_id']
            : (int) ($data['creator_id'] ?? 0);
        $title = (string) ($data['title'] ?? '');
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? (string) $data['description']
            : null;
        $assigneeId = isset($data['assignee_id']) && $data['assignee_id'] !== ''
            ? (int) $data['assignee_id']
            : null;

        $priorityInput = strtolower(trim((string) ($data['priority'] ?? Priority::MEDIUM->value)));
        try {
            $priority = Priority::from($priorityInput);
        } catch (ValueError) {
            throw new InvalidTicketDataException("Invalid priority '{$priorityInput}'. Allowed: low, medium, high.");
        }

        $ticket = new Ticket(
            id: null,
            departmentId: $departmentId,
            title: $title,
            description: $description,
            status: Status::OPEN,
            priority: $priority,
            creatorId: $creatorId,
            assignedId: $assigneeId
        );

        if (!$this->tickets->departmentExists($departmentId)) {
            throw InvalidTicketDataException::referencedRecordNotFound('department_id');
        }
        if (!$this->tickets->userExists($creatorId)) {
            throw InvalidTicketDataException::referencedRecordNotFound('requester_id');
        }
        if ($assigneeId !== null && !$this->tickets->userExists($assigneeId)) {
            throw InvalidTicketDataException::referencedRecordNotFound('assignee_id');
        }

        return $this->tickets->create($ticket);
    }

    public function getTicket(int $id): Ticket
    {
        if ($id <= 0) {
            throw InvalidTicketDataException::emptyField('id');
        }

        $ticket = $this->tickets->findById($id);
        if ($ticket === null) {
            throw TicketNotFoundException::withId($id);
        }

        return $ticket;
    }

    public function listTickets(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $cleanFilters = [];

        if (!empty($filters['status'])) {
            $statusInput = strtolower(trim((string) $filters['status']));
            try {
                $cleanFilters['status'] = Status::from($statusInput)->value;
            } catch (ValueError) {
                throw new InvalidTicketDataException("Invalid status filter '{$statusInput}'.");
            }
        }

        if (!empty($filters['priority'])) {
            $priorityInput = strtolower(trim((string) $filters['priority']));
            try {
                $cleanFilters['priority'] = Priority::from($priorityInput)->value;
            } catch (ValueError) {
                throw new InvalidTicketDataException("Invalid priority filter '{$priorityInput}'.");
            }
        }

        if (!empty($filters['department_id'])) {
            $cleanFilters['department_id'] = (int) $filters['department_id'];
        }

        if (!empty($filters['assignee_id'])) {
            $cleanFilters['assignee_id'] = (int) $filters['assignee_id'];
        }

        if (!empty($filters['search'])) {
            $cleanFilters['search'] = trim((string) $filters['search']);
        }

        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        return $this->tickets->findAll($cleanFilters, $limit, $offset);
    }

    public function transitionStatus(int $ticketId, string $newStatus, int $changedBy): Ticket
    {
        if ($changedBy <= 0) {
            throw InvalidTicketDataException::emptyField('changed_by');
        }

        $statusInput = strtolower(trim($newStatus));
        try {
            $targetStatus = Status::from($statusInput);
        } catch (ValueError) {
            throw new InvalidTicketDataException("Invalid target status '{$statusInput}'.");
        }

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
        if ($changedBy <= 0) {
            throw InvalidTicketDataException::emptyField('changed_by');
        }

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

        $title = array_key_exists('title', $data) ? (string) $data['title'] : null;
        $description = array_key_exists('description', $data) ? (string) $data['description'] : null;

        $priority = null;
        if (array_key_exists('priority', $data)) {
            $priorityInput = strtolower(trim((string) $data['priority']));
            try {
                $priority = Priority::from($priorityInput);
            } catch (ValueError) {
                throw new InvalidTicketDataException("Invalid priority '{$priorityInput}'.");
            }
        }

        if ($title === null && $description === null && $priority === null) {
            throw new InvalidTicketDataException('At least one field (title, description, priority) must be provided.');
        }

        $ticket->updateDetails($title, $description, $priority);

        return $this->tickets->updateDetails($ticket);
    }
}