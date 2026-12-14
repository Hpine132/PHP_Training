<?php

namespace Tests\Feature;

use App\Exceptions\InvalidAssigneeException;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use RuntimeException;
use Tests\TestCase;

class ExceptionHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_user_with_existing_token_is_blocked_by_active_middleware(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $user->update(['status' => 'inactive']);

        $this->getJson('/api/me')
            ->assertStatus(403)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'USER_INACTIVE');
    }

    public function test_assign_closed_ticket_returns_ticket_closed_error(): void
    {
        $department = Department::factory()->create();
        $admin = User::factory()->admin()->create();
        $staff = User::factory()->staff($department->id)->create();
        $ticket = Ticket::factory()->status(Ticket::STATUS_CLOSED)->create([
            'department_id' => $department->id,
            'assignee_id' => $staff->id,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/assignment", [
                'assignee_id' => $staff->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'TICKET_CLOSED');
    }

    public function test_service_throws_invalid_assignee_exception_for_other_department(): void
    {
        $it = Department::factory()->create();
        $hr = Department::factory()->create();
        $admin = User::factory()->admin()->create();
        $hrStaff = User::factory()->staff($hr->id)->create();
        $ticket = Ticket::factory()->create(['department_id' => $it->id]);

        $this->expectException(InvalidAssigneeException::class);

        app(TicketService::class)->assignTicket($ticket, $hrStaff->id, $admin);
    }

    public function test_update_ticket_rejects_disallowed_fields_and_empty_payload(): void
    {
        $department = Department::factory()->create();
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->create(['department_id' => $department->id]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}", [
                'status' => Ticket::STATUS_CLOSED,
            ])
            ->assertStatus(422)
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonValidationErrors(['status', 'fields']);
    }

    public function test_soft_deleted_ticket_returns_404_not_found(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->create();
        $ticket->delete();

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/tickets/{$ticket->id}")
            ->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'NOT_FOUND');
    }

    public function test_method_not_allowed_returns_405_json_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/me')
            ->assertStatus(405)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'METHOD_NOT_ALLOWED');
    }

    public function test_login_rate_limit_returns_429_too_many_requests(): void
    {
        $user = User::factory()->create();
        RateLimiter::clear('login');

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])
            ->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'TOO_MANY_REQUESTS');
    }

    public function test_unexpected_exception_returns_500_without_leaking_details(): void
    {
        $user = User::factory()->create();

        $this->mock(TicketService::class, function ($mock): void {
            $mock->shouldReceive('getDashboardStats')
                ->once()
                ->andThrow(new RuntimeException('Database connection password=secret leaked'));
        });

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/dashboard/tickets');

        $response->assertStatus(500)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'SERVER_ERROR')
            ->assertJsonPath('message', 'Server error.');

        $this->assertStringNotContainsString('secret', $response->getContent());
    }
}
