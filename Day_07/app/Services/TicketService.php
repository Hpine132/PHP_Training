<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function getAllTickets(): Collection
    {
        return Ticket::latest()->get();
    }

    public function getTicketById(int $id): ?Ticket
    {
        return Ticket::find($id);
    }

    public function createTicket(array $data): Ticket
    {
        $data['status'] = $data['status'] ?? TicketStatus::Open->value;
        $data['priority'] = $data['priority'] ?? TicketPriority::Medium->value;

        return Ticket::create($data);
    }

    public function updateTicket(int $id, array $data): ?Ticket
    {
        $ticket = Ticket::find($id);
        if (! $ticket) {
            return null;
        }

        if (array_key_exists('status', $data)) {
            $nextStatus = $data['status'] instanceof TicketStatus
                ? $data['status']
                : (is_string($data['status']) ? TicketStatus::tryFrom($data['status']) : null);

            if (! $nextStatus) {
                throw ValidationException::withMessages([
                    'status' => ['The selected status is invalid. Allowed values: '.implode(', ', TicketStatus::values()).'.'],
                ]);
            }

            $currentStatus = $ticket->status instanceof TicketStatus
                ? $ticket->status
                : TicketStatus::from($ticket->status);

            if (! $currentStatus->canTransitionTo($nextStatus)) {
                throw ValidationException::withMessages([
                    'status' => [$currentStatus->transitionErrorMessage($nextStatus)],
                ]);
            }
        }

        $ticket->update($data);

        return $ticket->refresh();
    }

    public function deleteTicket(int $id): bool
    {
        $ticket = Ticket::find($id);
        if (! $ticket) {
            return false;
        }
        $ticket->delete();

        return true;
    }
}
