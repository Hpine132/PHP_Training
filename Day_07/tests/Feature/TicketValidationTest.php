<?php

namespace Tests\Feature;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class TicketValidationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_store_accepts_valid_status_and_priority_values(): void
    {
        foreach (TicketStatus::values() as $status) {
            foreach (TicketPriority::values() as $priority) {
                $response = $this->postJson('/api/tickets', [
                    'title'    => "Ticket {$status} {$priority}",
                    'status'   => $status,
                    'priority' => $priority,
                ]);

                $response->assertCreated()
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('data.status', $status)
                    ->assertJsonPath('data.priority', $priority);
            }
        }
    }

    public function test_store_uses_default_status_and_priority_when_omitted(): void
    {
        $response = $this->postJson('/api/tickets', [
            'title' => 'Default ticket',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', 'medium');
    }

    #[DataProvider('invalidStatusProvider')]
    public function test_store_rejects_invalid_status(mixed $invalidStatus): void
    {
        $response = $this->postJson('/api/tickets', [
            'title'  => 'Invalid status ticket',
            'status' => $invalidStatus,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    #[DataProvider('invalidPriorityProvider')]
    public function test_store_rejects_invalid_priority(mixed $invalidPriority): void
    {
        $response = $this->postJson('/api/tickets', [
            'title'    => 'Invalid priority ticket',
            'priority' => $invalidPriority,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['priority']);
    }

    #[DataProvider('allowedTransitionProvider')]
    public function test_update_allows_valid_status_transitions(string $from, string $to): void
    {
        $ticket = Ticket::create([
            'title'    => 'Transition test',
            'status'   => $from,
            'priority' => 'medium',
        ]);

        $response = $this->putJson("/api/tickets/{$ticket->id}", [
            'status' => $to,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', $to);

        $this->assertDatabaseHas('tickets', [
            'id'     => $ticket->id,
            'status' => $to,
        ]);
    }

    #[DataProvider('disallowedTransitionProvider')]
    public function test_update_rejects_invalid_status_transitions(string $from, string $to): void
    {
        $ticket = Ticket::create([
            'title'    => 'Invalid transition test',
            'status'   => $from,
            'priority' => 'medium',
        ]);

        $response = $this->putJson("/api/tickets/{$ticket->id}", [
            'status' => $to,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('tickets', [
            'id'     => $ticket->id,
            'status' => $from,
        ]);
    }

    #[DataProvider('invalidPriorityProvider')]
    public function test_update_rejects_invalid_priority(mixed $invalidPriority): void
    {
        $ticket = Ticket::create([
            'title'    => 'Priority update test',
            'status'   => 'open',
            'priority' => 'low',
        ]);

        $response = $this->putJson("/api/tickets/{$ticket->id}", [
            'priority' => $invalidPriority,
        ]);

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['priority']);
    }

    public function test_update_allows_changing_other_fields_without_status(): void
    {
        $ticket = Ticket::create([
            'title'    => 'Original title',
            'status'   => 'closed',
            'priority' => 'low',
        ]);

        $response = $this->putJson("/api/tickets/{$ticket->id}", [
            'title'    => 'Updated title',
            'priority' => 'high',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.title', 'Updated title')
            ->assertJsonPath('data.priority', 'high')
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_update_returns_400_on_malformed_json_payload(): void
    {
        $ticket = Ticket::create([
            'title'    => 'Malformed JSON test',
            'status'   => 'open',
            'priority' => 'medium',
        ]);

        $response = $this->call(
            'PUT',
            "/api/tickets/{$ticket->id}",
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            "{\n  \"status\": \"asd\",\n  \"priority\"\n}"
        );

        $response->assertStatus(400)
            ->assertJsonPath('success', false);
    }

    public function test_validation_error_returns_consistent_json_envelope(): void
    {
        $response = $this->postJson('/api/tickets', [
            'title'  => 'Envelope test',
            'status' => 'invalid_status',
        ]);

        $response->assertUnprocessable()
            ->assertExactJson([
                'success' => false,
                'message' => 'The selected status is invalid. Allowed values: open, in_progress, resolved, closed.',
                'data'    => null,
                'errors'  => [
                    'status' => [
                        'The selected status is invalid. Allowed values: open, in_progress, resolved, closed.',
                    ],
                ],
            ]);
    }

    #[DataProvider('invalidRouteIdProvider')]
    public function test_invalid_route_id_returns_consistent_404_instead_of_500(string $rawId): void
    {
        foreach (['GET', 'PUT', 'DELETE'] as $method) {
            $response = $this->json($method, "/api/tickets/{$rawId}", [
                'status' => 'in_progress',
            ]);

            $response->assertNotFound()
                ->assertJsonPath('success', false)
                ->assertJsonPath('data', null);
        }
    }

    public function test_update_returns_404_when_ticket_not_found(): void
    {
        $response = $this->putJson('/api/tickets/99999', [
            'status' => 'in_progress',
        ]);

        $response->assertNotFound()
            ->assertJsonPath('success', false);
    }

    public function test_service_blocks_invalid_status_transition_when_called_directly(): void
    {
        $ticket = Ticket::create([
            'title'    => 'Service guard test',
            'status'   => 'open',
            'priority' => 'medium',
        ]);

        $service = app(TicketService::class);

        $this->expectException(ValidationException::class);
        $service->updateTicket($ticket->id, ['status' => 'resolved']);
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidStatusProvider(): array
    {
        return [
            'hyphenated in-progress' => ['in-progress'],
            'unknown status'         => ['pending'],
            'empty string'           => [''],
            'null value'             => [null],
        ];
    }

    /**
     * @return array<string, array{0: mixed}>
     */
    public static function invalidPriorityProvider(): array
    {
        return [
            'unknown priority' => ['urgent'],
            'uppercase'        => ['HIGH'],
            'empty string'     => [''],
            'null value'       => [null],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function allowedTransitionProvider(): array
    {
        return [
            'open -> open'               => ['open', 'open'],
            'open -> in_progress'        => ['open', 'in_progress'],
            'in_progress -> in_progress' => ['in_progress', 'in_progress'],
            'in_progress -> resolved'    => ['in_progress', 'resolved'],
            'in_progress -> closed'      => ['in_progress', 'closed'],
            'resolved -> resolved'       => ['resolved', 'resolved'],
            'resolved -> closed'         => ['resolved', 'closed'],
            'closed -> closed'           => ['closed', 'closed'],
        ];
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function disallowedTransitionProvider(): array
    {
        return [
            'open -> resolved'        => ['open', 'resolved'],
            'open -> closed'          => ['open', 'closed'],
            'in_progress -> open'     => ['in_progress', 'open'],
            'resolved -> open'        => ['resolved', 'open'],
            'resolved -> in_progress' => ['resolved', 'in_progress'],
            'closed -> open'          => ['closed', 'open'],
            'closed -> in_progress'   => ['closed', 'in_progress'],
            'closed -> resolved'      => ['closed', 'resolved'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidRouteIdProvider(): array
    {
        return [
            'alphabetic'       => ['abc'],
            'sql injection'    => ['1%27%20OR%20%271%27=%271'],
            'zero'             => ['0'],
            'negative'         => ['-1'],
            'integer overflow' => ['99999999999999999999999999999'],
        ];
    }
}
