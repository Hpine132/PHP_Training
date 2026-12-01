<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Priority;
use App\Enums\Status;
use App\Exceptions\InvalidTicketStatusTransitionException;
use App\Exceptions\InvalidAssigneeException;
use App\Exceptions\InvalidTicketDataException;
final class Ticket
{

    private const ALLOWED_TRANSITIONS = [
        Status::OPEN->value => [Status::IN_PROGRESS],
        Status::IN_PROGRESS->value => [Status::RESOLVED],
        Status::RESOLVED->value => [Status::CLOSED],
        Status::CLOSED->value => [],
    ];

    private string $id;
    private string $title;
    private string $description;
    private Status $status;
    private Priority $priority;
    private string $creatorId;
    private string $assignedId;
    private array $comments = [];

    public function __construct(string $id, string $title, string $description, Status $status, Priority $priority, string $creatorId, string $assignedId)
    {
        $id = trim($id);
        $title = trim($title);
        $description = trim($description);
        $creatorId = trim($creatorId);
        $assignedId = trim($assignedId);

        if ($id === '') {
            throw InvalidTicketDataException::emptyField('ID');
        }
        if ($title === '') {
            throw InvalidTicketDataException::emptyField('title');
        }
        if ($description === '') {
            throw InvalidTicketDataException::emptyField('description');
        }
        if ($creatorId === '') {
            throw InvalidTicketDataException::emptyField('creatorId');
        }

        $this->id = $id;
        $this->title = $title;
        $this->description = $description;
        $this->status = $status;
        $this->priority = $priority;
        $this->creatorId = $creatorId;
        $this->assignedId = $assignedId;
    }
    public function getId(): string
    {
        return $this->id;
    }
    public function getTitle(): string
    {
        return $this->title;
    }
    public function getDescription(): string
    {
        return $this->description;
    }
    public function getCreatorId(): string
    {
        return $this->creatorId;
    }
    public function getAssignedId(): string
    {
        return $this->assignedId;
    }
    public function getPriority(): Priority
    {
        return $this->priority;
    }
    public function getStatus(): Status
    {
        return $this->status;
    }
    public function changeStatus(Status $status): void
    {
        if (!$this->canTransition($status)) {
            throw InvalidTicketStatusTransitionException::create($this->status, $status);
        }
        $this->status = $status;
    }
    public function canTransition(Status $nextStatus): bool
    {
        $allowedTargets = self::ALLOWED_TRANSITIONS[$this->status->value] ?? [];
        return in_array($nextStatus, $allowedTargets, true);
    }
    public function assignTo(User $assignee): void
    {
        if (trim($assignee->getId()) === '') {
            throw InvalidAssigneeException::emptyId();
        }

        if (trim($assignee->getName()) === '') {
            throw InvalidAssigneeException::emptyName();
        }

        $this->assignedId = $assignee->getId();
    }

    public function addComment(Comment $comment): void
    {
        if ($comment->getTicketId() !== $this->id) {
            throw new InvalidTicketDataException('Comment does not belong to this ticket.');
        }

        $this->comments[] = $comment;
    }

    public function getComments(): array
    {
        return $this->comments;
    }
}
