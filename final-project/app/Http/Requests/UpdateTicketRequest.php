<?php

namespace App\Http\Requests;

use App\Models\Ticket;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends FormRequest
{
    private const EDITABLE_FIELDS = ['title', 'description', 'priority'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['title', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $normalized[$field] = trim($this->input($field));
            }
        }

        if (is_string($this->input('priority'))) {
            $normalized['priority'] = strtolower(trim($this->input('priority')));
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:200'],
            'description' => ['sometimes', 'required', 'string', 'min:20', 'max:5000'],
            'priority' => [
                'sometimes',
                'required',
                'string',
                Rule::in([
                    Ticket::PRIORITY_LOW,
                    Ticket::PRIORITY_MEDIUM,
                    Ticket::PRIORITY_HIGH,
                ]),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $sent = array_keys($this->getInputSource()->all());

                foreach (array_diff($sent, self::EDITABLE_FIELDS) as $field) {
                    $validator->errors()->add($field, "The {$field} field cannot be changed through this endpoint.");
                }

                if (array_intersect($sent, self::EDITABLE_FIELDS) === []) {
                    $validator->errors()->add(
                        'fields',
                        'At least one of title, description or priority is required.',
                    );
                }
            },
        ];
    }
}
