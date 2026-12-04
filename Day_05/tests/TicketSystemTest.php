<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../routes/api.php';

use App\Controllers\TicketController;
use App\Enums\Priority;
use App\Enums\Status;
use App\Exceptions\DatabaseException;
use App\Exceptions\InvalidTicketDataException;
use App\Exceptions\InvalidTicketStatusTransitionException;
use App\Exceptions\TicketNotFoundException;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\PdoTicketRepository;
use App\Repositories\TicketRepositoryInterface;
use App\Services\TicketService;
use App\Validators\TicketValidator;

/**
 * In-memory fake repository implementing TicketRepositoryInterface for isolated unit tests.
 */
final class FakeTicketRepository implements TicketRepositoryInterface
{
    /** @var array<int, Ticket> */
    private array $items = [];
    private int $nextId = 1;

    /** @var array<int, string> */
    private array $departments = [1 => 'IT Support', 2 => 'Engineering'];

    /** @var array<int, string> */
    private array $users = [1 => 'Alice', 2 => 'Bob', 3 => 'Charlie'];

    /** @var array<int, array<string, mixed>> */
    public array $histories = [];

    public function findById(int $id): ?Ticket
    {
        return $this->items[$id] ?? null;
    }

    public function findAll(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        $filtered = array_filter($this->items, static function (Ticket $t) use ($filters): bool {
            if (isset($filters['status']) && $t->getStatus()->value !== $filters['status']) {
                return false;
            }
            if (isset($filters['priority']) && $t->getPriority()->value !== $filters['priority']) {
                return false;
            }
            if (isset($filters['department_id']) && $t->getDepartmentId() !== (int) $filters['department_id']) {
                return false;
            }
            if (isset($filters['assignee_id']) && $t->getAssignedId() !== (int) $filters['assignee_id']) {
                return false;
            }
            if (isset($filters['search'])) {
                $needle = (string) $filters['search'];
                $inTitle = stripos($t->getTitle(), $needle) !== false;
                $inDesc = $t->getDescription() !== null && stripos($t->getDescription(), $needle) !== false;
                if (!$inTitle && !$inDesc) {
                    return false;
                }
            }
            return true;
        });

        return array_slice(array_values($filtered), $offset, $limit);
    }

    public function create(Ticket $ticket): Ticket
    {
        $id = $this->nextId++;
        $stored = new Ticket(
            id: $id,
            departmentId: $ticket->getDepartmentId(),
            title: $ticket->getTitle(),
            description: $ticket->getDescription(),
            status: $ticket->getStatus(),
            priority: $ticket->getPriority(),
            creatorId: $ticket->getCreatorId(),
            assignedId: $ticket->getAssignedId(),
            createdAt: '2026-12-04 10:00:00',
            updatedAt: '2026-12-04 10:00:00'
        );
        $this->attachRelations($stored);
        $this->items[$id] = $stored;

        return $stored;
    }

    public function updateStatus(int $ticketId, Status $oldStatus, Status $newStatus, int $changedBy): Ticket
    {
        $ticket = $this->items[$ticketId] ?? throw TicketNotFoundException::withId($ticketId);
        $this->histories[] = [
            'ticket_id' => $ticketId,
            'changed_by' => $changedBy,
            'field_name' => 'status',
            'old_value' => $oldStatus->value,
            'new_value' => $newStatus->value,
        ];

        return $ticket;
    }

    public function assign(int $ticketId, ?int $oldAssigneeId, int $newAssigneeId, int $changedBy): Ticket
    {
        $ticket = $this->items[$ticketId] ?? throw TicketNotFoundException::withId($ticketId);
        $this->attachRelations($ticket);
        $this->histories[] = [
            'ticket_id' => $ticketId,
            'changed_by' => $changedBy,
            'field_name' => 'assignee_id',
            'old_value' => $oldAssigneeId,
            'new_value' => $newAssigneeId,
        ];

        return $ticket;
    }

    public function updateDetails(Ticket $ticket): Ticket
    {
        $id = (int) $ticket->getId();
        $this->items[$id] = $ticket;

        return $ticket;
    }

    public function departmentExists(int $id): bool
    {
        return isset($this->departments[$id]);
    }

    public function userExists(int $id): bool
    {
        return isset($this->users[$id]);
    }

    private function attachRelations(Ticket $ticket): void
    {
        $dept = new Department((string) $ticket->getDepartmentId(), $this->departments[$ticket->getDepartmentId()] ?? '');
        $creator = new User((string) $ticket->getCreatorId(), $this->users[$ticket->getCreatorId()] ?? '');
        $assignee = $ticket->getAssignedId() !== null
            ? new User((string) $ticket->getAssignedId(), $this->users[$ticket->getAssignedId()] ?? '')
            : null;
        $ticket->setRelations($dept, $creator, $assignee);
    }
}

$passed = 0;
$failed = 0;

function test(string $name, callable $fn): void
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

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        $e = json_encode($expected, JSON_UNESCAPED_UNICODE);
        $a = json_encode($actual, JSON_UNESCAPED_UNICODE);
        throw new RuntimeException(($msg !== '' ? "{$msg} | " : '') . "Expected {$e}, got {$a}");
    }
}

function assertThrows(string $class, callable $fn, string $msgContains = ''): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!$e instanceof $class) {
            throw new RuntimeException("Expected {$class}, got " . get_class($e) . ": {$e->getMessage()}");
        }
        if ($msgContains !== '' && stripos($e->getMessage(), $msgContains) === false) {
            throw new RuntimeException("Expected message containing '{$msgContains}', got '{$e->getMessage()}'");
        }
        return;
    }
    throw new RuntimeException("Expected {$class}, but no exception was thrown.");
}

function makeStack(): array
{
    $repo = new FakeTicketRepository();
    $service = new TicketService($repo, new TicketValidator());
    $controller = new TicketController($service);
    return [$service, $controller, $repo];
}

// === TicketValidator Tests ===

test('1. Validator normalizes mixed-case priority & applies default medium', function (): void {
    $v = new TicketValidator();
    $c1 = $v->validateCreate(['department_id' => '1', 'requester_id' => '2', 'title' => ' Bug ', 'priority' => 'HiGH']);
    assertSame(Priority::HIGH, $c1['priority']);
    assertSame('Bug', $c1['title']);

    $c2 = $v->validateCreate(['department_id' => 1, 'requester_id' => 2, 'title' => 'No priority']);
    assertSame(Priority::MEDIUM, $c2['priority']);
});

test('2. Validator rejects invalid create inputs', function (): void {
    $v = new TicketValidator();
    assertThrows(InvalidTicketDataException::class, fn() => $v->validateCreate(['department_id' => 1, 'requester_id' => 1, 'title' => '   ']), 'title');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validateCreate(['department_id' => 0, 'requester_id' => 1, 'title' => 'Ok']), 'department_id');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validateCreate(['department_id' => 1, 'requester_id' => 1, 'title' => 'Ok', 'priority' => 'urgent']), 'priority');
});

test('3. Validator validates pagination strictly (rejects non-int / out-of-range)', function (): void {
    $v = new TicketValidator();
    assertSame(['limit' => 20, 'offset' => 0], $v->validatePagination([]));
    assertSame(['limit' => 50, 'offset' => 0], $v->validatePagination(['limit' => '50', 'offset' => '0']));

    assertThrows(InvalidTicketDataException::class, fn() => $v->validatePagination(['limit' => 'abc']), 'limit');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validatePagination(['limit' => '0']), 'limit');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validatePagination(['limit' => '101']), 'limit');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validatePagination(['offset' => '-1']), 'offset');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validatePagination(['offset' => 'xyz']), 'offset');
});

test('4. Validator handles zero-value filters without silently ignoring them', function (): void {
    $v = new TicketValidator();
    assertSame(['search' => '0'], $v->validateFilters(['search' => '0']));
    assertThrows(InvalidTicketDataException::class, fn() => $v->validateFilters(['department_id' => '0']), 'department_id');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validateFilters(['assignee_id' => '0']), 'assignee_id');
    assertThrows(InvalidTicketDataException::class, fn() => $v->validateFilters(['status' => '0']), 'status');
});

// === TicketService Tests ===

test('5. Service creates ticket with OPEN status and saves via repository', function (): void {
    [$service, , $repo] = makeStack();
    $ticket = $service->createTicket([
        'department_id' => 1,
        'requester_id' => 1,
        'title' => 'Cannot login',
        'description' => '500 error',
        'priority' => 'HIGH',
    ]);

    assertSame(1, $ticket->getId());
    assertSame(Status::OPEN, $ticket->getStatus());
    assertSame(Priority::HIGH, $ticket->getPriority());
    assertSame($ticket, $repo->findById(1));
});

test('6. Service rejects non-existent department_id, requester_id, or assignee_id on create', function (): void {
    [$service] = makeStack();
    assertThrows(InvalidTicketDataException::class, fn() => $service->createTicket(['department_id' => 999, 'requester_id' => 1, 'title' => 'x']), 'department_id');
    assertThrows(InvalidTicketDataException::class, fn() => $service->createTicket(['department_id' => 1, 'requester_id' => 999, 'title' => 'x']), 'requester_id');
    assertThrows(InvalidTicketDataException::class, fn() => $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'assignee_id' => 999, 'title' => 'x']), 'assignee_id');
});

test('7. Service getTicket returns ticket or throws TicketNotFoundException', function (): void {
    [$service] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'T1']);

    assertSame('T1', $service->getTicket(1)->getTitle());
    assertThrows(TicketNotFoundException::class, fn() => $service->getTicket(999));
    assertThrows(InvalidTicketDataException::class, fn() => $service->getTicket(0));
});

test('8. Service listTickets filters by status, priority, search (mixed-case) and paginates', function (): void {
    [$service] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'Login error', 'priority' => 'high']);
    $service->createTicket(['department_id' => 2, 'requester_id' => 1, 'title' => 'Billing bug', 'priority' => 'low']);
    $service->createTicket(['department_id' => 1, 'requester_id' => 2, 'title' => 'Login slow', 'priority' => 'high']);

    $res = $service->listTickets(['status' => 'OPEN', 'priority' => 'HiGH', 'search' => 'login', 'limit' => '1', 'offset' => '1']);
    assertSame(1, count($res));
    assertSame('Login slow', $res[0]->getTitle());
});

test('9. Service transitionStatus follows step-by-step workflow and logs history', function (): void {
    [$service, , $repo] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'Flow test']);

    $service->transitionStatus(1, 'IN_PROGRESS', 2);
    assertSame(Status::IN_PROGRESS, $service->getTicket(1)->getStatus());

    $service->transitionStatus(1, 'Resolved', 2);
    assertSame(Status::RESOLVED, $service->getTicket(1)->getStatus());

    $service->transitionStatus(1, 'closed', 2);
    assertSame(Status::CLOSED, $service->getTicket(1)->getStatus());
    assertSame(3, count($repo->histories));
});

test('10. Service transitionStatus blocks invalid jumps (open->closed, closed->in_progress)', function (): void {
    [$service, , $repo] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'Invalid jump']);

    assertThrows(InvalidTicketStatusTransitionException::class, fn() => $service->transitionStatus(1, 'closed', 1));
    assertSame(Status::OPEN, $service->getTicket(1)->getStatus());
    assertSame(0, count($repo->histories));

    $service->transitionStatus(1, 'in_progress', 1);
    $service->transitionStatus(1, 'resolved', 1);
    $service->transitionStatus(1, 'closed', 1);

    assertThrows(InvalidTicketStatusTransitionException::class, fn() => $service->transitionStatus(1, 'in_progress', 1));
    assertSame(Status::CLOSED, $service->getTicket(1)->getStatus());
});

test('11. Service transitionStatus rejects non-existent changed_by user', function (): void {
    [$service] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'T']);

    assertThrows(InvalidTicketDataException::class, fn() => $service->transitionStatus(1, 'in_progress', 999), 'changed_by');
});

test('12. Service assignTicket updates assignee & validates referenced users', function (): void {
    [$service, , $repo] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'Assign me']);

    $updated = $service->assignTicket(1, 2, 1);
    assertSame(2, $updated->getAssignedId());
    assertSame(1, count($repo->histories));
    assertSame('assignee_id', $repo->histories[0]['field_name']);

    assertThrows(InvalidTicketDataException::class, fn() => $service->assignTicket(1, 999, 1), 'assignee_id');
    assertThrows(InvalidTicketDataException::class, fn() => $service->assignTicket(1, 2, 999), 'changed_by');
});

test('13. Service updateTicket updates details and rejects empty payload', function (): void {
    [$service] = makeStack();
    $service->createTicket(['department_id' => 1, 'requester_id' => 1, 'title' => 'Old title', 'priority' => 'low']);

    $updated = $service->updateTicket(1, ['title' => 'New title', 'priority' => 'HIGH']);
    assertSame('New title', $updated->getTitle());
    assertSame(Priority::HIGH, $updated->getPriority());

    assertThrows(InvalidTicketDataException::class, fn() => $service->updateTicket(1, []));
});

// === Controller & API Routes Tests ===

test('14. API routes handle full CRUD + status + assign lifecycle', function (): void {
    [, $controller] = makeStack();

    $created = handleApiRequest('POST', '/tickets', $controller, [], [
        'department_id' => 1,
        'requester_id' => 1,
        'title' => 'API Ticket',
        'priority' => 'HiGH',
    ]);
    assertSame(201, $created['status']);
    assertSame('high', $created['data']['priority']);

    $list = handleApiRequest('GET', '/tickets', $controller, ['priority' => 'HIGH'], []);
    assertSame(200, $list['status']);
    assertSame(1, $list['data']['count']);

    $shown = handleApiRequest('GET', '/tickets/1', $controller, [], []);
    assertSame(200, $shown['status']);
    assertSame('API Ticket', $shown['data']['title']);

    $patched = handleApiRequest('PATCH', '/tickets/1', $controller, [], ['title' => 'Updated API Ticket']);
    assertSame(200, $patched['status']);
    assertSame('Updated API Ticket', $patched['data']['title']);

    $assigned = handleApiRequest('PATCH', '/tickets/1/assign', $controller, [], ['assignee_id' => 2, 'changed_by' => 1]);
    assertSame(200, $assigned['status']);
    assertSame(2, $assigned['data']['assignee_id']);

    $statusChanged = handleApiRequest('PATCH', '/tickets/1/status', $controller, [], ['status' => 'IN_PROGRESS', 'changed_by' => 2]);
    assertSame(200, $statusChanged['status']);
    assertSame('in_progress', $statusChanged['data']['status']);
});

test('15. API routes reject unknown route or non-numeric ID with TicketNotFoundException', function (): void {
    [, $controller] = makeStack();
    assertThrows(TicketNotFoundException::class, fn() => handleApiRequest('GET', '/unknown', $controller, [], []));
    assertThrows(TicketNotFoundException::class, fn() => handleApiRequest('GET', '/tickets/abc', $controller, [], []));
    assertThrows(TicketNotFoundException::class, fn() => handleApiRequest('DELETE', '/tickets/1', $controller, [], []));
});

// === PdoTicketRepository Tests (Fake PDO) ===

test('16. PdoTicketRepository rolls back and throws on concurrent status race condition', function (): void {
    $state = (object) ['status' => 'open', 'histories' => 0, 'rollbacks' => 0];

    $pdo = new class($state) extends PDO {
        public function __construct(private object $state) {}
        public function prepare(string $query, array $options = []): PDOStatement|false
        {
            return new class($query, $this->state) extends PDOStatement {
                private array $params = [];
                private int $affected = 0;
                public function __construct(private string $sql, private object $state) {}
                public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
                {
                    $this->params[$param] = $value;
                    return true;
                }
                public function execute(?array $params = null): bool
                {
                    if (str_starts_with(trim($this->sql), 'UPDATE tickets SET status')) {
                        if ($this->state->status === $this->params[':old_status']) {
                            $this->state->status = $this->params[':status'];
                            $this->affected = 1;
                        }
                    } elseif (str_starts_with(trim($this->sql), 'INSERT INTO ticket_histories')) {
                        $this->state->histories++;
                    }
                    return true;
                }
                public function rowCount(): int { return $this->affected; }
                public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
                {
                    return [
                        'id' => 1, 'department_id' => 1, 'requester_id' => 1, 'assignee_id' => null,
                        'title' => 'Race', 'description' => null, 'status' => $this->state->status,
                        'priority' => 'medium', 'created_at' => null, 'updated_at' => null,
                        'department_name' => 'IT', 'department_description' => null,
                        'requester_name' => 'Alice', 'requester_department_id' => 1,
                        'assignee_name' => null, 'assignee_department_id' => null,
                    ];
                }
            };
        }
        public function beginTransaction(): bool { return true; }
        public function commit(): bool { return true; }
        public function rollBack(): bool { $this->state->rollbacks++; return true; }
        public function inTransaction(): bool { return false; }
    };

    $repo = new PdoTicketRepository($pdo);
    $repo->updateStatus(1, Status::OPEN, Status::IN_PROGRESS, 1);

    assertThrows(
        InvalidTicketStatusTransitionException::class,
        fn() => $repo->updateStatus(1, Status::OPEN, Status::IN_PROGRESS, 2)
    );
    assertSame(1, $state->histories, 'Only first transition should log history');
    assertSame(1, $state->rollbacks, 'Conflicting transition must roll back');
});

test('17. PdoTicketRepository wraps PDOException into DatabaseException with previous error', function (): void {
    $pdo = new class extends PDO {
        public function __construct() {}
        public function prepare(string $query, array $options = []): PDOStatement|false
        {
            throw new PDOException('SQLSTATE[HY000]: Connection lost');
        }
    };

    $repo = new PdoTicketRepository($pdo);
    try {
        $repo->findById(1);
        throw new RuntimeException('Expected DatabaseException');
    } catch (DatabaseException $e) {
        assertSame(500, $e->getCode());
        assertSame(true, $e->getPrevious() instanceof PDOException);
    }
});

echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
