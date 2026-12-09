<?php

namespace App\Http\Requests;

use App\Enums\TicketPriority;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merged = [];

        if (is_string($this->input('title'))) {
            $merged['title'] = trim($this->input('title'));
        }

        if (is_string($this->input('description'))) {
            $merged['description'] = trim($this->input('description'));
        }

        if (is_string($this->input('priority'))) {
            $merged['priority'] = strtolower(trim($this->input('priority')));
        }

        if ($merged !== []) {
            $this->merge($merged);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'min:20'],
            'priority' => ['required', 'string', Rule::enum(TicketPriority::class)],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
        ];
    }
}
