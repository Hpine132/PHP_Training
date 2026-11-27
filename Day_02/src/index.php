<?php

declare(strict_types=1);

require_once __DIR__ . '/TicketEngine.php';

$tickets = require __DIR__ . '/../TicketData.php';
$engine = new TicketEngine();

function getStringInput(string $prompt): string
{
    echo $prompt;
    $line = fgets(STDIN);
    if ($line === false) {
        exit(0);
    }

    return trim($line);
}

function getIntInput(string $prompt): int
{
    while (true) {
        $input = getStringInput($prompt);
        $filtered = filter_var($input, FILTER_VALIDATE_INT);
        if ($filtered !== false) {
            return $filtered;
        }
        echo "Please enter a valid integer!" . PHP_EOL;
    }
}

function runSearch(TicketEngine $engine, array $tickets, array $params): void
{
    try {
        $result = $engine->search($tickets, $params);
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    } catch (InvalidArgumentException $e) {
        echo "Validation error: " . $e->getMessage() . PHP_EOL;
    }
}

while (true) {
    echo PHP_EOL;
    echo "========= TICKET SEARCH ENGINE =========" . PHP_EOL;
    echo "1. Search & Filter (enter raw query string)" . PHP_EOL;
    echo "   Example: keyword=login&priority=HIGH&status=OPEN&sort_by=created_at&sort_direction=DESC&page=1&limit=20" . PHP_EOL;
    echo "0. Exit" . PHP_EOL;
    echo "========================================" . PHP_EOL;

    $choice = getIntInput("Enter choice: ");

    switch ($choice) {
        case 0:
            exit(0);
        case 1:
            $queryString = getStringInput("Enter query string: ");
            $params = [];
            if ($queryString !== '') {
                parse_str($queryString, $params);
            }
            runSearch($engine, $tickets, $params);
            break;
        default:
            echo "Please choose between 0 and 1!" . PHP_EOL;
            break;
    }
}
