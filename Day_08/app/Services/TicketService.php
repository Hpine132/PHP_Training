<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Events\TicketAssigned;
use App\Events\TicketCommented;
use App\Events\TicketStatusChanged;
use App\Exceptions\BusinessException;
use App\Exceptions\InvalidTicketTransitionException;
use App\Exceptions\TicketClosedException;
use App\Models\Comment;
use App\Models\Ticket;
use App\Models\TicketHistory;
use App\Models\User;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public function getTickets(User $user, array $filters, int $perPage = 15): Paginator
    {
        return Ticket::query()
            ->accessibleBy($user)
            ->with([
                'creator:id,name',
                'assignee:id,name',
                'department:id,name,code',
            ])
            ->filter($filters)
            ->latest('created_at')
            ->latest('id')
            ->simplePaginate($perPage);
    }

    public function getTicketDetail(Ticket $ticket): Ticket
    {
        return $ticket->load([
            'creator:id,name',
            'assignee:id,name',
            'department:id,name,code',
            'comments' => fn ($query) => $query->with('user:id,name')->latest('id'),
            'histories' => fn ($query) => $query->with('user:id,name')->latest('id'),
        ]);
    }

    /**
     * @param  array{title: string, description: string, priority: string, department_id: int}  $data
     */
    public function createTicket(User $creator, array $data): Ticket
    {
        $ticket = DB::transaction(function () use ($creator, $data): Ticket {
            $ticket = Ticket::query()->create([
                'title' => $data['title'],
                'description' => $data['description'],
                'priority' => $data['priority'],
                'department_id' => $data['department_id'],
                'creator_id' => $creator->id,
                'status' => TicketStatus::OPEN,
            ]);

            TicketHistory::query()->create([
                'ticket_id' => $ticket->id,
                'user_id' => $creator->id,
                'action' => 'created',
                'field' => 'status',
                'old_value' => null,
                'new_value' => TicketStatus::OPEN->value,
            ]);

            return $ticket;
        });

        return $ticket->load([
            'creator:id,name',
            'assignee:id,name',
            'department:id,name,code',
        ]);
    }

    public function assignTicket(Ticket $ticket, User $assignee, User $actor): Ticket
    {
        if (! $assignee->isActive()) {
            throw new BusinessException(
                message: 'The assignee must be an active user.',
                errorCode: 'INACTIVE_ASSIGNEE',
                statusCode: 422,
            );
        }

        $updatedTicket = DB::transaction(function () use ($ticket, $assignee, $actor): Ticket {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->status === TicketStatus::CLOSED) {
                throw new TicketClosedException('assign');
            }

            $oldAssigneeId = $lockedTicket->assignee_id;

            $lockedTicket->update([
                'assignee_id' => $assignee->id,
            ]);

            TicketHistory::query()->create([
                'ticket_id' => $lockedTicket->id,
                'user_id' => $actor->id,
                'action' => 'assigned',
                'field' => 'assignee_id',
                'old_value' => $oldAssigneeId !== null ? (string) $oldAssigneeId : null,
                'new_value' => (string) $assignee->id,
            ]);

            return $lockedTicket;
        });

        $updatedTicket->load([
            'creator:id,name',
            'assignee:id,name',
            'department:id,name,code',
        ]);

        TicketAssigned::dispatch($updatedTicket, $assignee, $actor);

        return $updatedTicket;
    }

    public function changeStatus(Ticket $ticket, TicketStatus $newStatus, User $actor): Ticket
    {
        $result = DB::transaction(function () use ($ticket, $newStatus, $actor): array {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            $oldStatus = $lockedTicket->status;

            if (! $oldStatus->canTransitionTo($newStatus)) {
                throw new InvalidTicketTransitionException($oldStatus, $newStatus);
            }

            $attributes = [
                'status' => $newStatus,
            ];

            if ($newStatus === TicketStatus::RESOLVED) {
                $attributes['resolved_at'] = now();
            }

            $lockedTicket->update($attributes);

            TicketHistory::query()->create([
                'ticket_id' => $lockedTicket->id,
                'user_id' => $actor->id,
                'action' => 'status_changed',
                'field' => 'status',
                'old_value' => $oldStatus->value,
                'new_value' => $newStatus->value,
            ]);

            return [
                'ticket' => $lockedTicket,
                'old_status' => $oldStatus,
            ];
        });

        $updatedTicket = $result['ticket']->load([
            'creator:id,name',
            'assignee:id,name',
            'department:id,name,code',
        ]);

        TicketStatusChanged::dispatch($updatedTicket, $result['old_status'], $newStatus, $actor);

        return $updatedTicket;
    }

    public function addComment(Ticket $ticket, User $author, string $content): Comment
    {
        $trimmedContent = trim($content);

        if ($trimmedContent === '') {
            throw new BusinessException(
                message: 'Comment content must not be empty.',
                errorCode: 'EMPTY_COMMENT',
                statusCode: 422,
            );
        }

        /** @var array{ticket: Ticket, comment: Comment} $result */
        $result = DB::transaction(function () use ($ticket, $author, $trimmedContent): array {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTicket->status === TicketStatus::CLOSED) {
                throw new TicketClosedException('comment on');
            }

            $comment = Comment::query()->create([
                'ticket_id' => $lockedTicket->id,
                'user_id' => $author->id,
                'content' => $trimmedContent,
            ]);

            return [
                'ticket' => $lockedTicket,
                'comment' => $comment,
            ];
        });

        $comment = $result['comment']->load('user:id,name');

        TicketCommented::dispatch($result['ticket'], $comment, $author);

        return $comment;
    }

    public function getDashboardStats(): array
    {
        $byStatus = DB::table('tickets')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->toArray();

        $byPriority = DB::table('tickets')
            ->select('priority', DB::raw('COUNT(*) as total'))
            ->groupBy('priority')
            ->pluck('total', 'priority')
            ->toArray();

        // Chuẩn hóa để đủ mọi case trong Enum (nếu case nào chưa có data vẫn trả về 0)
        $statusStats = [];
        foreach (TicketStatus::cases() as $status) {
            $statusStats[$status->value] = (int) ($byStatus[$status->value] ?? 0);
        }

        $priorityStats = [];
        foreach (TicketPriority::cases() as $priority) {
            $priorityStats[$priority->value] = (int) ($byPriority[$priority->value] ?? 0);
        }

        return [
            'total_tickets' => array_sum($statusStats), // Cộng luôn từ kết quả GROUP BY, đỡ tốn thêm 1 query COUNT(*)
            'by_status' => $statusStats,
            'by_priority' => $priorityStats,
        ];
    }
}
