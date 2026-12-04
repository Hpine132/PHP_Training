<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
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
            'title'           => ['required', 'string', 'max:255'],
            'description'     => ['nullable', 'string'],
            'status'          => ['sometimes', 'required', 'string', Rule::enum(TicketStatus::class)],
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
