<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Events\TicketAssigned;
use App\Events\TicketCommented;
use App\Events\TicketStatusChanged;
use App\Listeners\SendTicketNotification;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use App\Notifications\TicketWorkflowNotification;
use App\Services\TicketService;
use Illuminate\Database\QueryException;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\WorkflowDatabaseTestCase;

class TicketWorkflowTransactionTest extends WorkflowDatabaseTestCase
{
    public function test_failed_history_insert_rolls_back_status_and_resolved_at_without_dispatching(): void
    {
        Queue::fake();
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack(0));
        $creator = User::factory()->for($this->department())->create();
        $ticket = $this->ticket($creator, TicketStatus::IN_PROGRESS);
        $before = $ticket->fresh()->getRawOriginal();
        $historyCount = $ticket->histories()->count();
        $dispatched = 0;
        Event::listen(TicketStatusChanged::class, function () use (&$dispatched): void {
            $dispatched++;
        });

        // Force an actual MySQL foreign key error on the history INSERT.
        TicketHistory::creating(function (TicketHistory $history): void {
            $history->user_id = PHP_INT_MAX;
        });

        try {
            app(TicketService::class)->changeStatus($ticket, TicketStatus::RESOLVED, $creator);
            self::fail('Expected MySQL to reject the history insert.');
        } catch (QueryException $exception) {
            self::assertSame(1452, $exception->errorInfo[1]);
        }

        self::assertSame($before, $ticket->fresh()->getRawOriginal());
        self::assertNull($ticket->fresh()->resolved_at);
        self::assertSame($historyCount, $ticket->histories()->count());
        self::assertSame(0, $dispatched);
        Queue::assertNothingPushed();
    }

    public function test_all_workflow_events_and_jobs_are_released_once_after_outer_commit(): void
    {
        $this->checkOuterTransaction(commit: true);
    }

    public function test_outer_rollback_discards_workflow_writes_events_and_queue_jobs(): void
    {
        $this->checkOuterTransaction(commit: false);
    }

    private function checkOuterTransaction(bool $commit): void
    {
        Queue::fake();
        $seen = [];
        foreach ([TicketAssigned::class, TicketStatusChanged::class, TicketCommented::class] as $event) {
            Event::listen($event, function (object $event) use (&$seen): void {
                $seen[] = $event::class;
            });
        }

        // Keep these fixtures outside the transaction to observe the final persisted state.
        $department = $this->department();
        try {
            $creator = User::factory()->for($department)->create();
            $assignee = User::factory()->staff()->for($department)->create();
            $ticket = $this->ticket($creator, TicketStatus::IN_PROGRESS);
            $service = app(TicketService::class);

            DB::beginTransaction();
            $service->assignTicket($ticket, $assignee, $creator);
            $service->changeStatus($ticket, TicketStatus::RESOLVED, $creator);
            $service->addComment($ticket, $creator, 'Additional details.');

            self::assertSame([], $seen);
            Queue::assertNothingPushed();

            if ($commit) {
                DB::commit();

                self::assertSame([TicketAssigned::class, TicketStatusChanged::class, TicketCommented::class], $seen);
                foreach (['handleTicketAssigned', 'handleTicketStatusChanged', 'handleTicketCommented'] as $method) {
                    Queue::assertPushed(CallQueuedListener::class, $this->notificationJob($method));
                }
                Queue::assertPushed(CallQueuedListener::class, 3);
                self::assertSame(TicketStatus::RESOLVED, $ticket->fresh()->status);
                self::assertNotNull($ticket->fresh()->resolved_at);
                self::assertSame($assignee->id, $ticket->fresh()->assignee_id);
                self::assertSame(2, $ticket->histories()->count());
                self::assertSame(1, $ticket->comments()->count());
            } else {
                DB::rollBack();

                self::assertSame([], $seen);
                Queue::assertNothingPushed();
                self::assertSame(TicketStatus::IN_PROGRESS, $ticket->fresh()->status);
                self::assertNull($ticket->fresh()->resolved_at);
                self::assertNull($ticket->fresh()->assignee_id);
                self::assertSame(0, $ticket->histories()->count());
                self::assertSame(0, $ticket->comments()->count());
            }
        } finally {
            DB::rollBack(0);
            Ticket::where('department_id', $department->id)->delete();
            User::where('department_id', $department->id)->delete();
            $department->delete();
        }
    }

    private function notificationJob(string $method): \Closure
    {
        return fn (CallQueuedListener $job): bool => $job->class === SendTicketNotification::class
            && $job->method === $method;
    }

    public function test_notification_listener_sends_to_active_recipients_other_than_the_actor(): void
    {
        Notification::fake();
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack(0));
        $department = $this->department();
        $creator = User::factory()->for($department)->create();
        $assignee = User::factory()->staff()->for($department)->create();
        $ticket = $this->ticket($creator);
        $ticket->update(['assignee_id' => $assignee->id]);

        $listener = app(SendTicketNotification::class);
        $listener->handleTicketAssigned(new TicketAssigned($ticket, $assignee, $creator));
        Notification::assertSentTo($assignee, TicketWorkflowNotification::class);
        Notification::assertNotSentTo($creator, TicketWorkflowNotification::class);

        Notification::fake();
        $assignee->update(['status' => 'inactive']);
        $comment = $ticket->comments()->create(['user_id' => $creator->id, 'content' => 'Follow up']);
        $listener->handleTicketCommented(new TicketCommented($ticket->fresh(), $comment, $creator));
        Notification::assertNothingSent();
    }
}
