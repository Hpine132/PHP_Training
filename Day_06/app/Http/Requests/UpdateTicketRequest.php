<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title'       => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status'      => [
                'sometimes',
                'required',
                'string',
                Rule::enum(TicketStatus::class),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $nextStatus = TicketStatus::tryFrom($value);

                    if (! $nextStatus) {
                        return;
                    }

                    $ticketId = $this->route('id');
                    $ticket = is_numeric($ticketId) ? Ticket::find((int) $ticketId) : null;

                    if (! $ticket) {
                        return;
                    }

                    $currentStatus = $ticket->status instanceof TicketStatus
                        ? $ticket->status
                        : TicketStatus::from($ticket->status);

                    if (! $currentStatus->canTransitionTo($nextStatus)) {
                        $fail($currentStatus->transitionErrorMessage($nextStatus));
                    }
                },
            ],
            'priority'        => ['sometimes', 'required', 'string', Rule::enum(TicketPriority::class)],
            'requester_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'status.Illuminate\Validation\Rules\Enum'   => 'The selected status is invalid. Allowed values: '.implode(', ', TicketStatus::values()).'.',
            'priority.Illuminate\Validation\Rules\Enum' => 'The selected priority is invalid. Allowed values: '.implode(', ', TicketPriority::values()).'.',
        ];
    }
}
