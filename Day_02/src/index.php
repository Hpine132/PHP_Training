&sort_by=created_at&sort_direction=ASC&page=1&limit=2';

parse_str($queryString, $params);
try {
    $result = $engine->search($tickets, $params);
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (InvalidArgumentException $e) {
    echo "Validation error: " . $e->getMessage() . PHP_EOL;
}
