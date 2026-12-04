<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Priority;
use App\Enums\Status;
use App\Exceptions\InvalidAssigneeException;
use App\Exceptions\InvalidTicketDataException;
use App\Exceptions\InvalidTicketStatusTransitionException;

final class Ticket
{
    private const ALLOWED_TRANSITIONS = [
        Status::OPEN->value => [Status::IN_PROGRESS],
        Status::IN_PROGRESS->value => [Status::RESOLVED],
        Status::RESOLVED->value => [Status::CLOSED],
        Status::CLOSED->value => [],
    ];

    private ?int $id;
    private int $departmentId;
    private string $title;
    private ?string $description;
    private Status $status;
    private Priority $priority;
    private int $creatorId;
    private ?int $assignedId;
    private ?string $createdAt;
    private ?string $updatedAt;

    private ?Department $department = null;
    private ?User $creator = null;
    private ?User $assignee = null;

    private array $comments = [];

    public function __construct(
        ?int $id,
        int $departmentId,
        string $title,
        ?string $description,
        Status $status,
        Priority $priority,
        int $creatorId,
        ?int $assignedId = null,
        ?string $createdAt = null,
        ?string $updatedAt = null
    ) {
        $title = trim($title);
        $description = $description !== null ? trim($description) : null;

        if ($id !== null && $id <= 0) {
            throw InvalidTicketDataException::emptyField('id');
        }
        if ($departmentId <= 0) {
            throw InvalidTicketDataException::emptyField('departmentId');
        }
        if ($title === '') {
            throw InvalidTicketDataException::emptyField('title');
        }
        if ($description === '') {
            throw InvalidTicketDataException::emptyField('description');
        }
        if ($creatorId <= 0) {
            throw InvalidTicketDataException::emptyField('creatorId');
        }
        if ($assignedId !== null && $assignedId <= 0) {
            throw InvalidAssigneeException::emptyId();
        }

        $this->id = $id;
        $this->departmentId = $departmentId;
        $this->title = $title;
        $this->description = $description;
        $this->status = $status;
        $this->priority = $priority;
        $this->creatorId = $creatorId;
        $this->assignedId = $assignedId;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDepartmentId(): int
    {
        return $this->departmentId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getCreatorId(): int
    {
        return $this->creatorId;
    }

    public function getAssignedId(): ?int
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

    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?string
    {
        return $this->updatedAt;
    }

    public function setRelations(?Department $department, ?User $creator, ?User $assignee): void
    {
        $this->department = $department;
        $this->creator = $creator;
        $this->assignee = $assignee;
    }

    public function getDepartment(): ?Department
    {
        return $this->department;
    }

    public function getCreator(): ?User
    {
        return $this->creator;
    }

    public function getAssignee(): ?User
    {
        return $this->assignee;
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
        $assigneeId = (int) $assignee->getId();
        if ($assigneeId <= 0) {
            throw InvalidAssigneeException::emptyId();
        }

        if (trim($assignee->getName()) === '') {
            throw InvalidAssigneeException::emptyName();
        }

        $this->assignedId = $assigneeId;
        $this->assignee = $assignee;
    }

    public function assignToUserId(int $assigneeId): void
    {
        if ($assigneeId <= 0) {
            throw InvalidAssigneeException::emptyId();
        }

        $this->assignedId = $assigneeId;
    }

    public function updateDetails(?string $title = null, ?string $description = null, ?Priority $priority = null): void
    {
        if ($title !== null) {
            $title = trim($title);
            if ($title === '') {
                throw InvalidTicketDataException::emptyField('title');
            }
            $this->title = $title;
        }

        if ($description !== null) {
            $description = trim($description);
            if ($description === '') {
                throw InvalidTicketDataException::emptyField('description');
            }
            $this->description = $description;
        }

        if ($priority !== null) {
            $this->priority = $priority;
        }
    }

    public function addComment(Comment $comment): void
    {
        if ((int) $comment->getTicketId() !== $this->id) {
            throw new InvalidTicketDataException('Comment does not belong to this ticket.');
        }

        $this->comments[] = $comment;
    }

    public function getComments(): array
    {
        return $this->comments;
    }

    public static function fromArray(array $row): self
    {
        $description = isset($row['description']) && trim((string) $row['description']) !== ''
            ? (string) $row['description']
            : null;

        return new self(
            id: isset($row['id']) ? (int) $row['id'] : null,
            departmentId: (int) $row['department_id'],
            title: (string) $row['title'],
            description: $description,
            status: Status::from(strtolower((string) $row['status'])),
            priority: Priority::from(strtolower((string) $row['priority'])),
            creatorId: (int) $row['requester_id'],
            assignedId: isset($row['assignee_id']) ? (int) $row['assignee_id'] : null,
            createdAt: isset($row['created_at']) ? (string) $row['created_at'] : null,
            updatedAt: isset($row['updated_at']) ? (string) $row['updated_at'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'department_id' => $this->departmentId,
            'department_name' => $this->department?->getName(),
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status->value,
            'priority' => $this->priority->value,
            'requester_id' => $this->creatorId,
            'requester_name' => $this->creator?->getName(),
            'assignee_id' => $this->assignedId,
            'assignee_name' => $this->assignee?->getName(),
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}