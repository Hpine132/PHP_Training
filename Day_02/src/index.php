<?php

declare(strict_types=1);

require_once __DIR__ . '/TicketSearch.php';

$tickets = require __DIR__ . '/../TicketData.php';
$engine = new TicketSearch();

$queryString = "keyword=login&priority=HIGH&status=OPEN&sort_by=created_at&sort_direction=DESC&page=1&limit=20";

parse_str($queryString, $params);
try {
    $result = $engine->search($tickets, $params);
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (InvalidArgumentException $e) {
    echo "Validation error: " . $e->getMessage() . PHP_EOL;
}
