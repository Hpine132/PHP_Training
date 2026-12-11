<?php

namespace App\Services;

use App\Exceptions\InvalidAssigneeException;
use App\Exceptions\InvalidTicketTransitionException;
use App\Exceptions\TicketClosedException;
use App\Exceptions\TicketNotAssignedException;
use App\Exceptions\TicketNotDeletableException;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class TicketService
{
    private const LIST_RELATIONS = [
        'creator:id,name',
        'assignee:id,name',
        'department:id,name,code',
    ];

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listTickets(array $filters, int $perPage): LengthAwarePaginator
    {
        return Ticket::query()
            ->with(self::LIST_RELATIONS)
            ->filter($filters)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    public function getTicketDetail(Ticket $ticket): Ticket
    {
        return $ticket->load([
            ...self::LIST_RELATIONS,
            'histories' => fn ($query) => $query->with('actor:id,name')->orderByDesc('id'),
        ]);
    }

    /**
     * @return Collection<int, Comment>
     */
    public function listComments(Ticket $ticket): Collection
    {
        return $ticket->comments()->with('user:id,name')->orderBy('id')->get();
    }

    /**
     * @return array{total: int, by_status: array<string, int>, by_priority: array<string, int>}
     */
    public function getDashboardStats(): array
    {
        $byStatus = Ticket::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $byPriority = Ticket::query()
            ->selectRaw('priority, COUNT(*) as total')
            ->groupBy('priority')
            ->pluck('total', 'priority');

        $statusStats = [];
        foreach (Ticket::STATUSES as $status) {
            $statusStats[$status] = (int) ($byStatus[$status] ?? 0);
        }

        $priorityStats = [];
        foreach (Ticket::PRIORITIES as $priority) {
            $priorityStats[$priority] = (int) ($byPriority[$priority] ?? 0);
        }

        return [
            'total' => array_sum($statusStats),
            'by_status' => $statusStats,
            'by_priority' => $priorityStats,
        ];
    }

    /**
     * @param  array{title: string, description: string, priority: string, department_id: int, assignee_id?: int|null}  $data
     */
    public function createTicket(User $creator, array $data): Ticket
    {
        $departmentId = (int) $data['department_id'];
        $assigneeId = isset($data['assignee_id']) ? (int) $data['assignee_id'] : null;

        $ticket = DB::transaction(function () use ($creator, $data, $departmentId, $assigneeId): Ticket {
            if ($assigneeId !== null) {
                $this->lockAssignee($assigneeId, $departmentId);
            }

            $ticket = Ticket::query()->create([
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'status' => Ticket::STATUS_OPEN,
                'department_id' => $departmentId,
                'creator_id' => $creator->id,
                'assignee_id' => $assigneeId,
            ]);

            if ($assigneeId !== null) {
                $this->recordHistory(
                    $ticket,
                    $creator,
                    TicketHistory::ACTION_ASSIGNED,
                    null,
                    (string) $assigneeId,
                );
            }

            Log::info('Ticket created.', ['ticket_id' => $ticket->id, 'creator_id' => $creator->id]);

            return $ticket;
        });

        return $ticket->load(self::LIST_RELATIONS);
    }

    /**
     * @param  array{title?: string, description?: string, priority?: string}  $data
     */
    public function updateTicket(Ticket $ticket, array $data, User $actor): Ticket
    {
        $updated = DB::transaction(function () use ($ticket, $data, $actor): Ticket {
            $locked = $this->lockTicket($ticket);

            Gate::forUser($actor)->authorize('update', $locked);

            if ($locked->status === Ticket::STATUS_CLOSED) {
                throw new TicketClosedException('update');
            }

            $locked->update(Arr::only($data, ['title', 'description', 'priority']));

            return $locked;
        });

        return $updated->load(self::LIST_RELATIONS);
    }

    public function deleteTicket(Ticket $ticket, User $actor): void
    {
        DB::transaction(function () use ($ticket, $actor): void {
            $locked = $this->lockTicket($ticket);

            Gate::forUser($actor)->authorize('delete', $locked);

            if ($locked->status !== Ticket::STATUS_OPEN) {
                throw new TicketNotDeletableException();
            }

            $this->recordHistory(
                $locked,
                $actor,
                TicketHistory::ACTION_DELETED,
                $locked->status,
                null,
            );

            $locked->delete();

            Log::info('Ticket deleted.', ['ticket_id' => $locked->id, 'actor_id' => $actor->id]);
        });
    }

    public function assignTicket(Ticket $ticket, int $assigneeId, User $actor): Ticket
    {
        $assigned = DB::transaction(function () use ($ticket, $assigneeId, $actor): Ticket {
            $locked = $this->lockTicket($ticket);

            Gate::forUser($actor)->authorize('assign', $locked);

            if ($locked->status === Ticket::STATUS_CLOSED) {
                throw new TicketClosedException('assign');
            }

            if ((int) $locked->assignee_id === $assigneeId) {
                return $locked;
            }

            $this->lockAssignee($assigneeId, (int) $locked->department_id);

            $oldAssigneeId = $locked->assignee_id;

            $locked->update(['assignee_id' => $assigneeId]);

            $this->recordHistory(
                $locked,
                $actor,
                TicketHistory::ACTION_ASSIGNED,
                $oldAssigneeId === null ? null : (string) $oldAssigneeId,
                (string) $assigneeId,
            );

            Log::info('Ticket assigned.', [
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'old_assignee_id' => $oldAssigneeId,
                'new_assignee_id' => $assigneeId,
            ]);

            return $locked;
        });

        return $assigned->load(self::LIST_RELATIONS);
    }

    public function changeStatus(Ticket $ticket, string $newStatus, User $actor): Ticket
    {
        $changed = DB::transaction(function () use ($ticket, $newStatus, $actor): Ticket {
            $locked = $this->lockTicket($ticket);

            Gate::forUser($actor)->authorize('changeStatus', $locked);

            $oldStatus = $locked->status;

            if ($oldStatus === Ticket::STATUS_CLOSED) {
                throw new TicketClosedException('change the status of');
            }

            if (! $locked->canTransitionTo($newStatus)) {
                throw new InvalidTicketTransitionException($oldStatus, $newStatus);
            }

            if ($locked->assignee_id === null) {
                throw new TicketNotAssignedException();
            }

            $attributes = ['status' => $newStatus];

            if ($newStatus === Ticket::STATUS_RESOLVED) {
                $attributes['resolved_at'] = now();
            }

            $locked->update($attributes);

            $this->recordHistory(
                $locked,
                $actor,
                TicketHistory::ACTION_STATUS_CHANGED,
                $oldStatus,
                $newStatus,
            );

            Log::info('Ticket status changed.', [
                'ticket_id' => $locked->id,
                'actor_id' => $actor->id,
                'from' => $oldStatus,
                'to' => $newStatus,
            ]);

            return $locked;
        });

        return $changed->load(self::LIST_RELATIONS);
    }

    public function addComment(Ticket $ticket, User $author, string $content): Comment
    {
        $comment = DB::transaction(function () use ($ticket, $author, $content): Comment {
            $locked = $this->lockTicket($ticket);

            Gate::forUser($author)->authorize('comment', $locked);

            if ($locked->status === Ticket::STATUS_CLOSED) {
                throw new TicketClosedException('comment on');
            }

            return $locked->comments()->create([
                'user_id' => $author->id,
                'content' => trim($content),
            ]);
        });

        return $comment->load('user:id,name');
    }

    private function lockTicket(Ticket $ticket): Ticket
    {
        return Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
    }

    private function lockAssignee(int $assigneeId, int $departmentId): User
    {
        $assignee = User::query()->whereKey($assigneeId)->lockForUpdate()->first();

        if (
            $assignee === null
            || ! $assignee->isActive()
            || (int) $assignee->department_id !== $departmentId
        ) {
            throw new InvalidAssigneeException();
        }

        return $assignee;
    }

    private function recordHistory(
        Ticket $ticket,
        User $actor,
        string $action,
        ?string $oldValue,
        ?string $newValue,
    ): TicketHistory {
        return TicketHistory::query()->create([
            'ticket_id' => $ticket->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'created_at' => now(),
        ]);
    }
}
