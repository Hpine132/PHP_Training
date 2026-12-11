<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Department $dept;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dept = Department::factory()->create();
        $this->staff = User::factory()->staff($this->dept->id)->create();
    }

    private function ticket(string $status = 'open', ?User $assignee = null): Ticket
    {
        $factory = Ticket::factory()->status($status);
        if ($assignee) {
            $factory = $factory->assignedTo($assignee);
        }

        return $factory->create(['department_id' => $this->dept->id]);
    }

    public function test_staff_can_assign_ticket_and_history_is_recorded(): void
    {
        $ticket = $this->ticket();

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/assignment", ['assignee_id' => $this->staff->id])
            ->assertOk()->assertJsonPath('data.assignee.id', $this->staff->id);

        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id,
            'actor_id' => $this->staff->id,
            'action' => 'assigned',
            'old_value' => null,
            'new_value' => (string) $this->staff->id,
        ]);
    }

    public function test_cannot_assign_user_from_other_department(): void
    {
        $ticket = $this->ticket();
        $outsider = User::factory()->staff()->create();

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/assignment", ['assignee_id' => $outsider->id])
            ->assertStatus(422)->assertJsonValidationErrors('assignee_id');
    }

    public function test_cannot_assign_inactive_user(): void
    {
        $ticket = $this->ticket();
        $inactive = User::factory()->staff($this->dept->id)->inactive()->create();

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/assignment", ['assignee_id' => $inactive->id])
            ->assertStatus(422);
    }

    public function test_plain_user_cannot_assign(): void
    {
        $ticket = $this->ticket();
        $user = User::factory()->create(['department_id' => $this->dept->id]);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/assignment", ['assignee_id' => $this->staff->id])
            ->assertStatus(403);
    }

    public function test_status_follows_full_workflow_and_records_history(): void
    {
        $ticket = $this->ticket('open', $this->staff);
        $this->actingAs($this->staff, 'sanctum');

        foreach (['in_progress', 'resolved', 'closed'] as $status) {
            $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => $status])
                ->assertOk()->assertJsonPath('data.status', $status);
        }

        $this->assertDatabaseCount('ticket_histories', 3);
        $this->assertNotNull($ticket->fresh()->resolved_at);
    }

    public function test_cannot_skip_status(): void
    {
        $ticket = $this->ticket('open', $this->staff);

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'resolved'])
            ->assertStatus(422)->assertJsonPath('error_code', 'INVALID_TRANSITION');

        $this->assertSame('open', $ticket->fresh()->status);
        $this->assertDatabaseCount('ticket_histories', 0);
    }

    public function test_cannot_change_status_of_closed_ticket(): void
    {
        $ticket = $this->ticket('closed', $this->staff);

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'open'])
            ->assertStatus(422)->assertJsonPath('error_code', 'TICKET_CLOSED');
    }

    public function test_cannot_change_status_of_unassigned_ticket(): void
    {
        $ticket = $this->ticket('open');

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])
            ->assertStatus(422)->assertJsonPath('error_code', 'TICKET_NOT_ASSIGNED');
    }

    public function test_unrelated_user_cannot_change_status(): void
    {
        $ticket = $this->ticket('open', $this->staff);
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])
            ->assertStatus(403);
    }

    public function test_status_validation_rejects_unknown_value(): void
    {
        $ticket = $this->ticket('open', $this->staff);

        $this->actingAs($this->staff, 'sanctum')
            ->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'done'])
            ->assertStatus(422)->assertJsonValidationErrors('status');
    }

    public function test_user_can_add_and_list_comments(): void
    {
        $ticket = $this->ticket();
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->postJson("/api/tickets/{$ticket->id}/comments", ['content' => 'Any update?'])
            ->assertCreated()->assertJsonPath('data.content', 'Any update?');

        $this->getJson("/api/tickets/{$ticket->id}/comments")
            ->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_comment_requires_content(): void
    {
        $ticket = $this->ticket();

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/comments", ['content' => '  '])
            ->assertStatus(422)->assertJsonValidationErrors('content');
    }

    public function test_cannot_comment_on_closed_ticket(): void
    {
        $ticket = $this->ticket('closed');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/comments", ['content' => 'late'])
            ->assertStatus(422)->assertJsonPath('error_code', 'TICKET_CLOSED');

        $this->assertSame(0, Comment::query()->count());
    }
}
