<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignTicketRequest extends FormRequest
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
        $ticket = $this->route('ticket');
        $departmentId = $ticket instanceof Ticket ? $ticket->department_id : null;

        return [
            'assignee_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('status', 'active')
                    ->where('department_id', $departmentId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assignee_id.exists' => 'The assignee must be an active user in the ticket department.',
        ];
    }
}
