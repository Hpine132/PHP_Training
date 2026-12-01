<?php

declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';

use App\Enums\Priority;
use App\Enums\Status;
use App\Exceptions\InvalidAssigneeException;
use App\Exceptions\InvalidTicketDataException;
use App\Exceptions\InvalidTicketStatusTransitionException;
use App\Interfaces\NotificationServiceInterface;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Repositories\InMemoryTicketRepository;
use App\Services\TicketService;

// Fake notification service để kiểm tra service có gọi notify đúng không
final class SpyNotificationService implements NotificationServiceInterface
{
    public array $events = [];

    public function notifyTicketCreated(Ticket $ticket): void
    {
        $this->events[] = "created:{$ticket->getId()}";
    }

    public function notifyTicketAssigned(Ticket $ticket, User $assignee): void
    {
        $this->events[] = "assigned:{$ticket->getId()}:{$assignee->getId()}";
    }

    public function notifyStatusChanged(Ticket $ticket, Status $oldStatus, Status $newStatus): void
    {
        $this->events[] = "status:{$ticket->getId()}:{$oldStatus->value}->{$newStatus->value}";
    }
}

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

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($msg !== '' ? "{$msg} | " : '') . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

function assertThrows(string $exceptionClass, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $exceptionClass) {
            return;
        }
        throw new RuntimeException("Expected {$exceptionClass}, got " . get_class($e) . ": {$e->getMessage()}");
    }
    throw new RuntimeException("Expected {$exceptionClass}, but no exception was thrown.");
}

function makeService(): array
{
    $repo = new InMemoryTicketRepository();
    $notifier = new SpyNotificationService();
    $service = new TicketService($repo, $notifier);
    return [$service, $repo, $notifier];
}

// 1. Tạo ticket mới -> lưu vào repo và gửi thông báo
runTest('1. Create ticket saves to repository and notifies', function (): void {
    [$service, $repo, $notifier] = makeService();
    $creator = new User('U1', 'Alice');

    $ticket = $service->createTicket('T1', 'Login bug', 'Cannot login', Priority::HIGH, $creator);

    assertSame(Status::OPEN, $ticket->getStatus());
    assertSame($ticket, $repo->findById('T1'));
    assertSame(['created:T1'], $notifier->events);
});

// 2. Chuyển trạng thái hợp lệ: OPEN -> IN_PROGRESS -> RESOLVED -> CLOSED
runTest('2. Valid transitions: OPEN -> IN_PROGRESS -> RESOLVED -> CLOSED', function (): void {
    [$service, , $notifier] = makeService();
    $ticket = $service->createTicket('T2', 'Bug', 'Desc', Priority::MEDIUM, new User('U1', 'Alice'));

    $service->changeTicketStatus($ticket, Status::IN_PROGRESS);
    assertSame(Status::IN_PROGRESS, $ticket->getStatus());

    $service->changeTicketStatus($ticket, Status::RESOLVED);
    assertSame(Status::RESOLVED, $ticket->getStatus());

    $service->changeTicketStatus($ticket, Status::CLOSED);
    assertSame(Status::CLOSED, $ticket->getStatus());

    assertSame([
        'created:T2',
        'status:T2:OPEN->IN_PROGRESS',
        'status:T2:IN_PROGRESS->RESOLVED',
        'status:T2:RESOLVED->CLOSED',
    ], $notifier->events);
});

// 3. Chuyển trạng thái không hợp lệ: OPEN -> CLOSED
runTest('3. Invalid transition: OPEN -> CLOSED throws exception', function (): void {
    [$service] = makeService();
    $ticket = $service->createTicket('T3', 'Bug', 'Desc', Priority::LOW, new User('U1', 'Alice'));

    assertThrows(
        InvalidTicketStatusTransitionException::class,
        fn() => $service->changeTicketStatus($ticket, Status::CLOSED)
    );
    assertSame(Status::OPEN, $ticket->getStatus(), 'Status must remain OPEN');
});

// 4. Chuyển trạng thái không hợp lệ: CLOSED -> IN_PROGRESS
runTest('4. Invalid transition: CLOSED -> IN_PROGRESS throws exception', function (): void {
    [$service] = makeService();
    $ticket = $service->createTicket('T4', 'Bug', 'Desc', Priority::HIGH, new User('U1', 'Alice'));
    $service->changeTicketStatus($ticket, Status::IN_PROGRESS);
    $service->changeTicketStatus($ticket, Status::RESOLVED);
    $service->changeTicketStatus($ticket, Status::CLOSED);

    assertThrows(
        InvalidTicketStatusTransitionException::class,
        fn() => $service->changeTicketStatus($ticket, Status::IN_PROGRESS)
    );
    assertSame(Status::CLOSED, $ticket->getStatus(), 'Status must remain CLOSED');
});

// 5. Phân công hợp lệ
runTest('5. Assign ticket to valid user updates assigneeId and notifies', function (): void {
    [$service, , $notifier] = makeService();
    $ticket = $service->createTicket('T5', 'Bug', 'Desc', Priority::HIGH, new User('U1', 'Alice'));
    $bob = new User('U2', 'Bob');

    $service->assignTicket($ticket, $bob);

    assertSame('U2', $ticket->getAssignedId());
    assertSame(['created:T5', 'assigned:T5:U2'], $notifier->events);
});

// 6. Phân công không hợp lệ (ID rỗng)
runTest('6. Assign ticket to user with empty ID throws InvalidAssigneeException', function (): void {
    [$service] = makeService();
    $ticket = $service->createTicket('T6', 'Bug', 'Desc', Priority::HIGH, new User('U1', 'Alice'));

    assertThrows(
        InvalidAssigneeException::class,
        fn() => $service->assignTicket($ticket, new User('   ', 'Bob'))
    );
});

// 7. Phân công không hợp lệ (Name rỗng)
runTest('7. Assign ticket to user with empty name throws InvalidAssigneeException', function (): void {
    [$service] = makeService();
    $ticket = $service->createTicket('T7', 'Bug', 'Desc', Priority::HIGH, new User('U1', 'Alice'));

    assertThrows(
        InvalidAssigneeException::class,
        fn() => $service->assignTicket($ticket, new User('U3', '   '))
    );
});

// 8. Ticket có sẵn ở trạng thái OPEN với User 1 -> chuyển sang IN_PROGRESS với User 2
runTest('8. Existing OPEN ticket with User 1 transitions to IN_PROGRESS with User 2', function (): void {
    [$service, $repo, $notifier] = makeService();
    $user1 = new User('U1', 'User 1');
    $user2 = new User('U2', 'User 2');

    // Ticket đang có sẵn với status OPEN và User 1
    $ticket = new Ticket('T8', 'Existing ticket', 'Initial description', Status::OPEN, Priority::MEDIUM, $user1->getId(), $user1->getId());
    $repo->save($ticket);

    assertSame(Status::OPEN, $ticket->getStatus());
    assertSame('U1', $ticket->getAssignedId());

    // Phân công sang User 2 và chuyển trạng thái sang IN_PROGRESS
    $service->assignTicket($ticket, $user2);
    $service->changeTicketStatus($ticket, Status::IN_PROGRESS);

    $saved = $repo->findById('T8');
    assertSame('U2', $saved?->getAssignedId(), 'Assignee should be User 2');
    assertSame(Status::IN_PROGRESS, $saved?->getStatus(), 'Status should be IN_PROGRESS');
    assertSame([
        'assigned:T8:U2',
        'status:T8:OPEN->IN_PROGRESS',
    ], $notifier->events);
});

// 9. Ticket có sẵn ở trạng thái CLOSED -> chuyển sang IN_PROGRESS (không hợp lệ)
runTest('9. Existing CLOSED ticket transitioning to IN_PROGRESS throws exception', function (): void {
    [$service, $repo, $notifier] = makeService();
    $user1 = new User('U1', 'User 1');

    $ticket = new Ticket('T9', 'Closed ticket', 'Already closed', Status::CLOSED, Priority::LOW, $user1->getId(), $user1->getId());
    $repo->save($ticket);

    assertThrows(
        InvalidTicketStatusTransitionException::class,
        fn() => $service->changeTicketStatus($ticket, Status::IN_PROGRESS)
    );

    assertSame(Status::CLOSED, $repo->findById('T9')?->getStatus(), 'Status must remain CLOSED');
    assertSame([], $notifier->events, 'No notification should be sent on failed transition');
});

// 10. Tạo ticket thiếu title (rỗng)
runTest('10. Create ticket with empty title throws InvalidTicketDataException', function (): void {
    [$service] = makeService();
    assertThrows(
        InvalidTicketDataException::class,
        fn() => $service->createTicket('T10', '   ', 'Valid description', Priority::HIGH, new User('U1', 'Alice'))
    );
});

// 11. Tạo ticket thiếu id hoặc description hoặc creatorId (rỗng)
runTest('11. Create ticket with empty id, description, or creatorId throws InvalidTicketDataException', function (): void {
    [$service] = makeService();

    assertThrows(
        InvalidTicketDataException::class,
        fn() => $service->createTicket('', 'Valid title', 'Valid desc', Priority::HIGH, new User('U1', 'Alice'))
    );

    assertThrows(
        InvalidTicketDataException::class,
        fn() => $service->createTicket('T11', 'Valid title', '   ', Priority::HIGH, new User('U1', 'Alice'))
    );

    assertThrows(
        InvalidTicketDataException::class,
        fn() => $service->createTicket('T11', 'Valid title', 'Valid desc', Priority::HIGH, new User('', 'Alice'))
    );
});

// 12. Khởi tạo Ticket thiếu tham số bắt buộc (thiếu argument)
runTest('12. Construct Ticket with missing arguments throws ArgumentCountError', function (): void {
    assertThrows(
        ArgumentCountError::class,
        fn() => new Ticket('T12', 'Only title')
    );
});

// 13. User có departmentId và viết Comment cho Ticket
runTest('13. User with Department can add Comment to Ticket', function (): void {
    [$service, $repo] = makeService();
    $dept = new Department('D1', 'Engineering');
    $user = new User('U1', 'Alice', $dept->getId());

    assertSame('D1', $user->getDepartmentId());

    $ticket = $service->createTicket('T13', 'API error', '500 on login', Priority::HIGH, $user);
    $comment = $service->addComment($ticket, $user, 'C1', 'Investigating the issue');

    $saved = $repo->findById('T13');
    assertSame(1, count($saved?->getComments() ?? []));
    assertSame('C1', $comment->getId());
    assertSame('U1', $comment->getAuthorId());
    assertSame('T13', $comment->getTicketId());

    assertThrows(
        InvalidTicketDataException::class,
        fn() => $service->addComment($ticket, $user, 'C2', '   ')
    );
});

// 14. Một ticket có nhiều comment từ nhiều user khác nhau (và chặn comment sai ticketId)
runTest('14. Ticket supports multiple comments from different users and rejects wrong ticketId', function (): void {
    [$service, $repo] = makeService();
    $user1 = new User('U1', 'Alice', 'D1');
    $user2 = new User('U2', 'Bob', 'D2');
    $user3 = new User('U3', 'Charlie', 'D3');

    $ticket = $service->createTicket('T14', 'Payment bug', 'Timeout on checkout', Priority::HIGH, $user1);

    $service->addComment($ticket, $user1, 'C1', 'Created ticket');
    $service->addComment($ticket, $user2, 'C2', 'Checking logs');
    $service->addComment($ticket, $user3, 'C3', 'Confirmed root cause');

    $comments = $repo->findById('T14')?->getComments() ?? [];
    assertSame(3, count($comments));
    assertSame('U1', $comments[0]->getAuthorId());
    assertSame('U2', $comments[1]->getAuthorId());
    assertSame('U3', $comments[2]->getAuthorId());

    assertThrows(
        InvalidTicketDataException::class,
        fn() => $ticket->addComment(new \App\Models\Comment('C4', 'Wrong ticket', 'U3', 'T999'))
    );
});

echo PHP_EOL . "Summary: {$passed} passed, {$failed} failed." . PHP_EOL;
exit($failed > 0 ? 1 : 0);
