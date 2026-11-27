<?php

declare(strict_types=1);

$tickets = [
    ['id' => 1, 'title' => 'Cannot login', 'priority' => 'HIGH', 'status' => 'OPEN', 'created_at' => '2026-11-20 10:00:00'],
    ['id' => 2, 'title' => 'Email notification error', 'priority' => 'MEDIUM', 'status' => 'IN_PROGRESS', 'created_at' => '2026-11-21 09:00:00'],
    ['id' => 3, 'title' => 'System performance issue', 'priority' => 'LOW', 'status' => 'RESOLVED', 'created_at' => '2026-11-22 11:00:00'],
    ['id' => 4, 'title' => 'System performance issue', 'priority' => 'LOW', 'status' => 'RESOLVED', 'created_at' => '2026-11-22 10:50:00'],
    ['id' => 5, 'title' => 'User authentication issue', 'priority' => 'HIGH', 'status' => 'CLOSED', 'created_at' => '2026-11-23 08:00:00']
];

function printTicketList(array $tickets): void
{
    if (empty($tickets)) {
        echo "Empty list" . PHP_EOL;
        return;
    }

    $divider = str_repeat('-', 85) . PHP_EOL;

    echo $divider;
    printf(
        "%-4s | %-28s | %-10s | %-12s | %-19s\n",
        'ID',
        'TITLE',
        'PRIORITY',
        'STATUS',
        'CREATED AT'
    );
    echo $divider;

    foreach ($tickets as $ticket) {
        printf(
            "%-4s | %-28s | %-10s | %-12s | %-19s\n",
            $ticket['id'],
            $ticket['title'],
            $ticket['priority'],
            $ticket['status'],
            $ticket['created_at']
        );
    }

    echo $divider;
}

function getTicketById(array $tickets, int $id): ?array
{
    foreach ($tickets as $ticket) {
        if ($ticket['id'] === $id) {
            return $ticket;
        }
    }

    return null;
}

function searchTicketByTitle(array $tickets, string $title): ?array
{
    $title = trim($title);
    if ($title === '') {
        return $tickets;
    }

    $results = [];
    foreach ($tickets as $ticket) {
        if (str_contains(strtolower($ticket['title']), strtolower($title))) {
            array_push($results, $ticket);
        }
    }
    return $results;
}

function getStringInput(string $prompt): string
{
    echo $prompt;
    return trim((string)fgets(STDIN));
}

function getIntInput(string $prompt): int
{
    while (true) {
        echo $prompt;
        $line = fgets(STDIN);
        if($line === false) {
            exit(0);
        }
        $input = trim($line);
        if (filter_var($input, FILTER_VALIDATE_INT) !== false) {
            return (int)$input;
        }
        echo "Please enter a valid integer." . PHP_EOL;
    }
}

function filterTickets(array $tickets, ?string $priority = null, ?string $status = null): array
{
    $priority = ($priority !== null && !empty(trim($priority))) ? strtoupper(trim($priority)) : null;
    $status   = ($status !== null && !empty(trim($status))) ? strtoupper(trim($status)) : null;

    $results = [];

    foreach ($tickets as $ticket) {
        if ($priority !== null && $ticket['priority'] !== $priority) {
            continue;
        }

        if ($status !== null && $ticket['status'] !== $status) {
            continue;
        }

        $results[] = $ticket;
    }

    return $results;
}

function getOptionalFilterInput(string $prompt, array $allowedValues): ?string
{
    while (true) {
        $input = getStringInput($prompt);

        if ($input === '') {
            return null;
        }
        $input = strtoupper($input);
        if (in_array($input, $allowedValues, true)) {
            return $input;
        }

        echo "Invalid value! Allowed: " . implode(', ', $allowedValues) . " (or press Enter to skip)." . PHP_EOL;
    }
}

function sortTicketsByCreatedAtDESC(array $tickets): array
{
    usort(
        $tickets,
        fn($a, $b)
        => strtotime($b['created_at']) <=> strtotime($a['created_at'])
    );

    return $tickets;
}

function calculateResolutionRate(array $tickets): float
{
    $totalTickets = count($tickets);
    if ($totalTickets === 0) {
        return 0.0;
    }

    $resolvedCount = countTicketByCondition($tickets, 'status', 'RESOLVED') + countTicketByCondition($tickets, 'status', 'CLOSED');
    return round(($resolvedCount / $totalTickets) * 100, 2);
}

function isValidTickets(array $tickets): bool
{
    $requiredKeys = ['id', 'title', 'priority', 'status', 'created_at'];
    foreach ($tickets as $ticket) {
        foreach ($requiredKeys as $key) {
            if (!isset($ticket[$key]) || trim((string)$ticket[$key]) === '') {
                return false;
            }
        }
    }

    return true;
}

function countTicketByCondition(array $tickets, string $key, string $type): int
{
    return count(array_filter($tickets, fn($ticket) => $ticket[$key] === strtoupper($type)));
}


if (!isValidTickets($tickets)) {
    echo "Invalid ticket data!" . PHP_EOL;
    exit(1);
}

while (true) {
    echo "========= TICKETS =========" . PHP_EOL;
    echo "1. Ticket List" . PHP_EOL;
    echo "2. Find ticket by ID" . PHP_EOL;
    echo "3. Search ticket by title" . PHP_EOL;
    echo "4. Filter tickets by priority and status" . PHP_EOL;
    echo "5. Sort tickets by created_at DESC" . PHP_EOL;
    echo "6. Calculate resolution rate" . PHP_EOL;
    echo "7. Ticket statistics." . PHP_EOL;
    echo "0. Exit" . PHP_EOL;
    echo "==================================" . PHP_EOL;
    $choice = getIntInput("Enter choice: ");

    switch ($choice) {
        default:
            echo "Input in range 0 - 7!" . PHP_EOL;
            break;
        case 0:
            exit(0);
        case 1:
            printTicketList($tickets);
            break;
        case 2:
            $id = (int)getIntInput("Enter ticket ID: ");

            $ticket = getTicketById($tickets, $id);
            if ($ticket) {
                printTicketList([$ticket]);
            } else {
                echo "Ticket not found!" . PHP_EOL;
            }
            break;
        case 3:
            $title = getStringInput("Enter ticket title: ");
            $results = searchTicketByTitle($tickets, $title);
            if (!empty($results)) {
                printTicketList($results);
            } else {
                echo "No tickets found!" . PHP_EOL;
            }
            break;
        case 4:
            $allowedPriorities = ['LOW', 'MEDIUM', 'HIGH'];
            $allowedStatuses = ['OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED'];

            $priority = getOptionalFilterInput("Enter ticket priority: ", $allowedPriorities);
            $status = getOptionalFilterInput("Enter ticket status: ", $allowedStatuses);
            $results = filterTickets($tickets, $priority, $status);

            if (!empty($results)) {
                printTicketList($results);
            } else {
                echo "No tickets found!" . PHP_EOL;
            }
            break;
        case 5:
            echo "Tickets sorted." . PHP_EOL;
            $tickets = sortTicketsByCreatedAtDESC($tickets);
            printTicketList($tickets);
            break;
        case 6:
            if (empty($tickets)) {
                echo "No tickets available." . PHP_EOL;
                break;
            }
            echo "Resolution Rate: " . calculateResolutionRate($tickets) . "%" . PHP_EOL;
            break;
        case 7:
            if (empty($tickets)) {
                echo "No tickets available." . PHP_EOL;
                break;
            }
            echo "Open Tickets: " . countTicketByCondition($tickets, 'status', 'OPEN') . PHP_EOL;
            echo "In Progress Tickets: " . countTicketByCondition($tickets, 'status', 'IN_PROGRESS') . PHP_EOL;
            echo "Resolved Tickets: " . countTicketByCondition($tickets, 'status', 'RESOLVED') . PHP_EOL;
            echo "Closed Tickets: " . countTicketByCondition($tickets, 'status', 'CLOSED') . PHP_EOL;
            echo "High Priority Tickets: " . countTicketByCondition($tickets, 'priority', 'HIGH') . PHP_EOL;
            echo "Medium Priority Tickets: " . countTicketByCondition($tickets, 'priority', 'MEDIUM') . PHP_EOL;
            echo "Low Priority Tickets: " . countTicketByCondition($tickets, 'priority', 'LOW') . PHP_EOL;
            break;
    }
}
