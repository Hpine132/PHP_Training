<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'department_id' => Department::factory(),
            'creator_id' => User::factory(),
            'assignee_id' => null,
            'title' => fake()->sentence(5),
            'description' => fake()->paragraph(2),
            'priority' => fake()->randomElement(Ticket::PRIORITIES),
            'status' => Ticket::STATUS_OPEN,
        ];
    }

    public function status(string $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }

    public function priority(string $priority): static
    {
        return $this->state(fn () => ['priority' => $priority]);
    }

    public function assignedTo(User $assignee): static
    {
        return $this->state(fn () => ['assignee_id' => $assignee->id]);
    }
}
