<?php

declare(strict_types=1);

namespace App\Validators;

use App\Enums\Priority;
use App\Enums\Status;
use App\Exceptions\InvalidTicketDataException;
use ValueError;

final class TicketValidator
{
    public function validateCreate(array $data): array
    {
        $departmentId = $this->requirePositiveInt($data['department_id'] ?? null, 'department_id');
        $requesterId = $this->requirePositiveInt(
            $data['requester_id'] ?? $data['creator_id'] ?? null,
            'requester_id'
        );

        $title = $this->requireNonEmptyString($data['title'] ?? null, 'title');

        $description = $this->hasValue($data, 'description')
            ? trim((string) $data['description'])
            : null;

        $assigneeId = $this->hasValue($data, 'assignee_id')
            ? $this->requirePositiveInt($data['assignee_id'], 'assignee_id')
            : null;

        $priority = $this->hasValue($data, 'priority')
            ? $this->validatePriority($data['priority'])
            : Priority::MEDIUM;

        return [
            'department_id' => $departmentId,
            'requester_id' => $requesterId,
            'assignee_id' => $assigneeId,
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
        ];
    }

    public function validateUpdate(array $data): array
    {
        $title = array_key_exists('title', $data)
            ? $this->requireNonEmptyString($data['title'], 'title')
            : null;

        $description = array_key_exists('description', $data)
            ? $this->requireNonEmptyString($data['description'], 'description')
            : null;

        $priority = array_key_exists('priority', $data)
            ? $this->validatePriority($data['priority'])
            : null;

        if ($title === null && $description === null && $priority === null) {
            throw new InvalidTicketDataException('At least one field (title, description, priority) must be provided.');
        }

        return [
            'title' => $title,
            'description' => $description,
            'priority' => $priority,
        ];
    }

    public function validateFilters(array $filters): array
    {
        $clean = [];

        if ($this->hasValue($filters, 'status')) {
            $clean['status'] = $this->validateStatus($filters['status'])->value;
        }

        if ($this->hasValue($filters, 'priority')) {
            $clean['priority'] = $this->validatePriority($filters['priority'])->value;
        }

        if ($this->hasValue($filters, 'department_id')) {
            $clean['department_id'] = $this->requirePositiveInt($filters['department_id'], 'department_id');
        }

        if ($this->hasValue($filters, 'assignee_id')) {
            $clean['assignee_id'] = $this->requirePositiveInt($filters['assignee_id'], 'assignee_id');
        }

        if ($this->hasValue($filters, 'search')) {
            $clean['search'] = trim((string) $filters['search']);
        }

        return $clean;
    }

    public function validatePagination(array $query, int $defaultLimit = 20, int $defaultOffset = 0): array
    {
        $limit = $defaultLimit;
        if ($this->hasValue($query, 'limit')) {
            $parsedLimit = filter_var($query['limit'], FILTER_VALIDATE_INT);
            if ($parsedLimit === false || $parsedLimit < 1 || $parsedLimit > 100) {
                throw new InvalidTicketDataException('Invalid limit. Must be an integer between 1 and 100.');
            }
            $limit = $parsedLimit;
        }

        $offset = $defaultOffset;
        if ($this->hasValue($query, 'offset')) {
            $parsedOffset = filter_var($query['offset'], FILTER_VALIDATE_INT);
            if ($parsedOffset === false || $parsedOffset < 0) {
                throw new InvalidTicketDataException('Invalid offset. Must be an integer greater than or equal to 0.');
            }
            $offset = $parsedOffset;
        }

        return [
            'limit' => $limit,
            'offset' => $offset,
        ];
    }

    public function requirePositiveInt(mixed $value, string $field): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);
        if ($int === false || $int <= 0) {
            throw new InvalidTicketDataException("Invalid {$field}. Must be a positive integer.");
        }

        return $int;
    }

    public function validateStatus(mixed $value): Status
    {
        $input = strtolower(trim((string) $value));
        try {
            return Status::from($input);
        } catch (ValueError) {
            $allowed = implode(', ', array_column(Status::cases(), 'value'));
            throw new InvalidTicketDataException("Invalid status '{$input}'. Allowed: {$allowed}.");
        }
    }

    public function validatePriority(mixed $value): Priority
    {
        $input = strtolower(trim((string) $value));
        try {
            return Priority::from($input);
        } catch (ValueError) {
            $allowed = implode(', ', array_column(Priority::cases(), 'value'));
            throw new InvalidTicketDataException("Invalid priority '{$input}'. Allowed: {$allowed}.");
        }
    }

    private function requireNonEmptyString(mixed $value, string $field): string
    {
        $trimmed = trim((string) ($value ?? ''));
        if ($trimmed === '') {
            throw InvalidTicketDataException::emptyField($field);
        }

        return $trimmed;
    }

    private function hasValue(array $data, string $key): bool
    {
        return isset($data[$key]) && trim((string) $data[$key]) !== '';
    }
}
