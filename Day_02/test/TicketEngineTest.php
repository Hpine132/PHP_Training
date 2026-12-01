<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/TicketEngine.php';

$tickets = require __DIR__ . '/../TicketData.php';
$engine = new TicketEngine();

$passed = 0;
$failed = 0;

function runTest(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        echo "[PASS] {$name}" . PHP_EOL;
        $passed++;
    } catch (Throwable $e) {
        echo "[FAIL] {$name}: {$e->getMessage()}" . PHP_EOL;
        $failed++;
    }
}

function assertSameValue(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $exp = json_encode($expected, JSON_UNESCAPED_UNICODE);
        $act = json_encode($actual, JSON_UNESCAPED_UNICODE);
        throw new RuntimeException(($message !== '' ? $message . ' | ' : '') . "Expected {$exp}, got {$act}");
    }
}

function assertThrowsInvalidArgument(callable $fn, string $expectedSubstring = ''): void
{
    try {
        $fn();
    } catch (InvalidArgumentException $e) {
        if ($expectedSubstring !== '' && stripos($e->getMessage(), $expectedSubstring) === false) {
            throw new RuntimeException("Expected error containing '{$expectedSubstring}', got '{$e->getMessage()}'");
        }
        return;
    }
    throw new RuntimeException('Expected InvalidArgumentException, but no exception was thrown.');
}

// 1. Không truyền bất kỳ tham số nào
runTest('1. No parameters passed uses defaults', function () use ($engine, $tickets): void {
    $res = $engine->search($tickets);
    assertSameValue(10, $res['total'], 'total');
    assertSameValue(1, $res['page'], 'page');
    assertSameValue(2, $res['limit'], 'default limit');
    assertSameValue(5, $res['total_pages'], 'total_pages');
    assertSameValue(1, $res['items'][0]['id'], 'first item should be id 1 (default sort_by=id ASC)');
    assertSameValue(
        ['items', 'total', 'page', 'limit', 'total_pages'],
        array_keys($res),
        'response keys'
    );
});

// 2. Tìm kiếm theo keyword (không phân biệt hoa/thường)
runTest('2. Search by keyword in title (case-insensitive)', function () use ($engine, $tickets): void {
    $res = $engine->search($tickets, ['keyword' => 'LoGiN', 'limit' => 20]);
    $ids = array_column($res['items'], 'id');
    assertSameValue(5, $res['total']);
    assertSameValue([1, 2, 5, 8, 10], $ids);
});

// 3. Kết hợp nhiều filter theo AND (keyword + priority + status)
runTest('3. Combined AND filters: keyword + priority + status', function () use ($engine, $tickets): void {
    $res = $engine->search($tickets, [
        'keyword' => 'login',
        'priority' => 'HIGH',
        'status' => 'OPEN',
        'sort_by' => 'created_at',
        'sort_direction' => 'DESC',
        'page' => 1,
        'limit' => 20,
    ]);
    assertSameValue(3, $res['total']);
    assertSameValue([10, 5, 1], array_column($res['items'], 'id'));
});

// 4. Lọc theo priority + status không có keyword
runTest('4. Filter by priority and status without keyword', function () use ($engine, $tickets): void {
    $res = $engine->search($tickets, [
        'priority' => 'MEDIUM',
        'status' => 'OPEN',
        'limit' => 20,
    ]);
    assertSameValue(2, $res['total']);
    assertSameValue([2, 9], array_column($res['items'], 'id'));
});

// 5. Sort ASC và DESC theo priority
runTest('5. Sort by priority ASC and DESC', function () use ($engine, $tickets): void {
    $asc = $engine->search($tickets, ['sort_by' => 'priority', 'sort_direction' => 'ASC', 'limit' => 20]);
    $desc = $engine->search($tickets, ['sort_by' => 'priority', 'sort_direction' => 'DESC', 'limit' => 20]);

    assertSameValue('LOW', $asc['items'][0]['priority'], 'ASC first should be LOW');
    assertSameValue('HIGH', $asc['items'][9]['priority'], 'ASC last should be HIGH');
    assertSameValue('HIGH', $desc['items'][0]['priority'], 'DESC first should be HIGH');
    assertSameValue('LOW', $desc['items'][9]['priority'], 'DESC last should be LOW');
});

// 6. Multi-column sort (priority, status)
runTest('6. Multi-column sort by priority and status ASC', function () use ($engine, $tickets): void {
    $res = $engine->search($tickets, [
        'sort_by' => ['priority', 'status'],
        'sort_direction' => 'ASC',
        'limit' => 20,
    ]);
    // LOW tickets: id 4 (CLOSED), id 7 (OPEN) => CLOSED < OPEN
    assertSameValue(4, $res['items'][0]['id']);
    assertSameValue(7, $res['items'][1]['id']);
});

// 7. Phân trang không lặp và không mất bản ghi
runTest('7. Pagination across all pages has no duplicates or missing items', function () use ($engine, $tickets): void {
    $collectedIds = [];
    for ($page = 1; $page <= 4; $page++) {
        $res = $engine->search($tickets, [
            'sort_by' => 'id',
            'sort_direction' => 'ASC',
            'page' => $page,
            'limit' => 3,
        ]);
        assertSameValue(10, $res['total']);
        assertSameValue(4, $res['total_pages']);
        $collectedIds = array_merge($collectedIds, array_column($res['items'], 'id'));
    }

    assertSameValue([1, 2, 3, 4, 5, 6, 7, 8, 9, 10], $collectedIds);
});

// 8. Không có kết quả & keyword rỗng
runTest('8. Empty result and empty keyword handling', function () use ($engine, $tickets): void {
    $noMatch = $engine->search($tickets, ['keyword' => 'nonexistent_xyz']);
    assertSameValue([], $noMatch['items']);
    assertSameValue(0, $noMatch['total']);
    assertSameValue(0, $noMatch['total_pages']);

    $emptyKeyword = $engine->search($tickets, ['keyword' => '', 'limit' => 20]);
    assertSameValue(10, $emptyKeyword['total']);
});

// 9. Tình huống bắt buộc: limit = -1
runTest('9. Invalid limit = -1 throws exception', function () use ($engine, $tickets): void {
    assertThrowsInvalidArgument(
        fn() => $engine->search($tickets, ['limit' => -1]),
        'limit'
    );
});

// 10. Validate limit > 100
runTest('10. Invalid limit = 101 throws exception', function () use ($engine, $tickets): void {
    assertThrowsInvalidArgument(
        fn() => $engine->search($tickets, ['limit' => 101]),
        'limit'
    );
});

// 11. Tình huống bắt buộc: page = 0
runTest('11. Invalid page = 0 throws exception', function () use ($engine, $tickets): void {
    assertThrowsInvalidArgument(
        fn() => $engine->search($tickets, ['page' => 0]),
        'page'
    );
});

// 12. Tình huống bắt buộc: sort_by = unknown_column
runTest('12. Invalid sort_by = unknown_column throws exception', function () use ($engine, $tickets): void {
    assertThrowsInvalidArgument(
        fn() => $engine->search($tickets, ['sort_by' => 'unknown_column']),
        'sort_by'
    );
});

// 13. Tình huống bắt buộc: sort_direction = INVALID
runTest('13. Invalid sort_direction = INVALID throws exception', function () use ($engine, $tickets): void {
    assertThrowsInvalidArgument(
        fn() => $engine->search($tickets, ['sort_direction' => 'INVALID']),
        'sort_direction'
    );
});

// 14. Tình huống bắt buộc: priority = SUPER_HIGH
runTest('14. Invalid priority = SUPER_HIGH throws exception', function () use ($engine, $tickets): void {
    assertThrowsInvalidArgument(
        fn() => $engine->search($tickets, ['priority' => 'SUPER_HIGH']),
        'priority'
    );
});

echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
