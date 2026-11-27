<?php

declare(strict_types=1);

require_once __DIR__ . '/TicketEngine.php';

$tickets = require __DIR__ . '/../TicketData.php';
$engine = new TicketEngine();

$queryString = "keyword=login&priority=HIGH&status=OPEN&sort_by=created_at&sort_direction=DESC&page=1&limit=20";

parse_str($queryString, $params);


while (true) {
    echo "========= TICKETS =========" . PHP_EOL;
    echo "1. Search" . PHP_EOL;
    echo "2. Filter" . PHP_EOL;
    echo "0. Exit" . PHP_EOL;
    echo "==================================" . PHP_EOL;
    $choice = $engine->getIntInput("Enter choice: ");

    switch ($choice) {
        case 0:
            exit(0);
        case 1:
            try {
                $result = $engine->search($tickets, $params);
                echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
            } catch (InvalidArgumentException $e) {
                echo "Validation error: " . $e->getMessage() . PHP_EOL;
            }
            break;
        case 2:

            break;
        default:
            echo "Input in range 0 - 2!" . PHP_EOL;
            break;
    }
}
