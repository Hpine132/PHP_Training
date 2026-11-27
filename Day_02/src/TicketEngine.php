<?php

declare(strict_types=1);

class TicketEngine
{
    private const ALLOWED_SORT_COLUMNS = [
        'id',
        'title',
        'priority',
        'status',
        'created_at',
    ];

    private const ALLOWED_DIRECTIONS = [
        'ASC',
        'DESC',
    ];

    private const ALLOWED_PRIORITIES = [
        'LOW',
        'MEDIUM',
        'HIGH',
    ];

    private const ALLOWED_STATUSES = [
        'OPEN',
        'IN_PROGRESS',
        'CLOSED',
    ];

    private const DEFAULTS = [
        'keyword' => '',
        'priority' => '',
        'status' => '',
        'sort_by' => 'created_at',
        'sort_direction' => 'DESC',
        'page' => 1,
        'limit' => 2,
    ];

    private const MAX_LIMIT = 100;

    private const PRIORITY_WEIGHT = [
        'LOW' => 1,
        'MEDIUM' => 2,
        'HIGH' => 3,
    ];


    private function validatePositiveInt(mixed $value, int $default, string $field): array
    {
        if ($value === null || $value === '') {
            return [$default, null];
        }

        $filtered = filter_var($value, FILTER_VALIDATE_INT);
        if ($filtered === false || $filtered < 1) {
            return [
                $default,
                sprintf('Invalid %s "%s". Must be a positive integer.', $field, (string) $value),
            ];
        }

        return [$filtered, null];
    }

    public function validateParams(array $rawParams): array
    {
        $errors = [];

        $keyword = isset($rawParams['keyword'])
            ? trim((string) $rawParams['keyword'])
            : self::DEFAULTS['keyword'];

        $priority = isset($rawParams['priority'])
            ? strtoupper(trim((string) $rawParams['priority']))
            : self::DEFAULTS['priority'];

        if ($priority !== '' && !in_array($priority, self::ALLOWED_PRIORITIES, true)) {
            $errors[] = sprintf(
                'Invalid priority "%s". Allowed: %s.',
                $priority,
                implode(', ', self::ALLOWED_PRIORITIES)
            );
        }

        $status = isset($rawParams['status'])
            ? strtoupper(trim((string) $rawParams['status']))
            : self::DEFAULTS['status'];

        if ($status !== '' && !in_array($status, self::ALLOWED_STATUSES, true)) {
            $errors[] = sprintf(
                'Invalid status "%s". Allowed: %s.',
                $status,
                implode(', ', self::ALLOWED_STATUSES)
            );
        }

        $rawSortBy = $rawParams['sort_by'] ?? null;
        if (is_array($rawSortBy)) {
            $sortBy = array_values(array_filter(
                array_map(static fn(mixed $col): string => strtolower(trim((string) $col)), $rawSortBy),
                static fn(string $col): bool => $col !== ''
            ));
        } else {
            $sortByStr = trim((string) ($rawSortBy ?? ''));
            $sortBy = $sortByStr !== ''
                ? array_values(array_filter(
                    array_map(static fn(string $col): string => strtolower(trim($col)), explode(',', $sortByStr)),
                    static fn(string $col): bool => $col !== ''
                ))
                : [];
        }

        if ($sortBy === []) {
            $sortBy = [self::DEFAULTS['sort_by']];
        }

        foreach ($sortBy as $column) {
            if (!in_array($column, self::ALLOWED_SORT_COLUMNS, true)) {
                $errors[] = sprintf(
                    'Invalid sort_by "%s". Allowed: %s.',
                    $column,
                    implode(', ', self::ALLOWED_SORT_COLUMNS)
                );
            }
        }

        $sortDirection = isset($rawParams['sort_direction']) && trim((string) $rawParams['sort_direction']) !== ''
            ? strtoupper(trim((string) $rawParams['sort_direction']))
            : self::DEFAULTS['sort_direction'];

        if (!in_array($sortDirection, self::ALLOWED_DIRECTIONS, true)) {
            $errors[] = sprintf(
                'Invalid sort_direction "%s". Allowed: %s.',
                $sortDirection,
                implode(', ', self::ALLOWED_DIRECTIONS)
            );
        }

        [$page, $pageError] = $this->validatePositiveInt($rawParams['page'] ?? null, self::DEFAULTS['page'], 'page');
        if ($pageError !== null) {
            $errors[] = $pageError;
        }

        [$limit, $limitError] = $this->validatePositiveInt($rawParams['limit'] ?? null, self::DEFAULTS['limit'], 'limit');
        if ($limitError !== null) {
            $errors[] = $limitError;
        }

        if ($limit > self::MAX_LIMIT) {
            $errors[] = sprintf('Invalid limit "%d". Maximum allowed is %d.', $limit, self::MAX_LIMIT);
        }

        if ($errors !== []) {
            throw new InvalidArgumentException(implode(' ', $errors));
        }

        return [
            'keyword' => $keyword,
            'priority' => $priority,
            'status' => $status,
            'sort_by' => $sortBy,
            'sort_direction' => $sortDirection,
            'page' => $page,
            'limit' => $limit,
        ];
    }

    public function search(array $tickets, array $rawParams = []): array
    {
        $params = $this->validateParams($rawParams);

        $filtered = $this->filter($tickets, $params);
        $sorted = $this->sort($filtered, $params['sort_by'], $params['sort_direction']);

        $total = count($sorted);
        $totalPages = $total > 0 ? (int) ceil($total / $params['limit']) : 0;
        $offset = ($params['page'] - 1) * $params['limit'];
        $pagedData = array_slice($sorted, $offset, $params['limit']);

        return [
            'items' => $pagedData,
            'total' => $total,
            'page' => $params['page'],
            'limit' => $params['limit'],
            'total_pages' => $totalPages,
        ];
    }

    private function filter(array $tickets, array $params): array
    {
        return array_values(array_filter($tickets, function (array $ticket) use ($params): bool {
            if ($params['keyword'] !== '') {
                $title = (string) ($ticket['title'] ?? '');
                if (stripos($title, $params['keyword']) === false) {
                    return false;
                }
            }

            if ($params['priority'] !== '' && ($ticket['priority'] ?? '') !== $params['priority']) {
                return false;
            }

            if ($params['status'] !== '' && ($ticket['status'] ?? '') !== $params['status']) {
                return false;
            }

            return true;
        }));
    }

    private function sort(array $tickets, array $sortBy, string $sortDirection): array
    {
        $multiplier = ($sortDirection === 'ASC') ? 1 : -1;

        usort(
            $tickets,
            fn(array $a, array $b): int => $this->compareTickets($a, $b, $sortBy, $multiplier)
        );

        return $tickets;
    }

    private function compareTickets(array $a, array $b, array $sortBy, int $multiplier): int
    {
        foreach ($sortBy as $column) {
            $valA = $a[$column] ?? '';
            $valB = $b[$column] ?? '';

            $comparison = match ($column) {
                'id' => (int) $valA <=> (int) $valB,
                'priority' => (self::PRIORITY_WEIGHT[(string) $valA] ?? 0) <=> (self::PRIORITY_WEIGHT[(string) $valB] ?? 0),
                'title' => strcasecmp((string) $valA, (string) $valB),
                default => strcmp((string) $valA, (string) $valB),
            };

            if ($comparison !== 0) {
                return $comparison * $multiplier;
            }
        }

        return ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)) * $multiplier;
    }
}
