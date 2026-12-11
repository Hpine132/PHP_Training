<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTest extends TestCase
{
    use RefreshDatabase;

    private Department $dept;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dept = Department::factory()->create();
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'title' => 'Cannot connect to VPN',
            'description' => 'The VPN client fails to connect since this morning.',
            'priority' => 'high',
            'department_id' => $this->dept->id,
        ], $override);
    }

    public function test_user_can_create_ticket(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->postJson('/api/tickets', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.creator.id', $user->id);

        $this->assertDatabaseHas('tickets', ['title' => 'Cannot connect to VPN', 'creator_id' => $user->id]);
    }

    public function test_create_ticket_validates_input(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/tickets', $this->payload(['title' => '', 'priority' => 'urgent', 'description' => 'short']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title', 'priority', 'description']);
    }

    public function test_create_ticket_with_assignee_records_history(): void
    {
        $user = User::factory()->create();
        $staff = User::factory()->staff($this->dept->id)->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/tickets', $this->payload(['assignee_id' => $staff->id]))
            ->assertCreated();

        $this->assertDatabaseHas('ticket_histories', ['action' => 'assigned', 'new_value' => (string) $staff->id]);
    }

    public function test_staff_cannot_create_ticket_in_other_department(): void
    {
        $staff = User::factory()->staff()->create();

        $this->actingAs($staff, 'sanctum')->postJson('/api/tickets', $this->payload())
            ->assertStatus(403);
    }

    public function test_guest_cannot_access_tickets(): void
    {
        $this->getJson('/api/tickets')->assertStatus(401);
    }

    public function test_list_is_paginated_and_returns_meta(): void
    {
        Ticket::factory()->count(5)->create(['department_id' => $this->dept->id]);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/tickets?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3);
    }

    public function test_list_does_not_run_n_plus_one_queries(): void
    {
        Ticket::factory()->count(10)->create(['department_id' => $this->dept->id]);
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        \DB::enableQueryLog();
        $this->getJson('/api/tickets?per_page=10')->assertOk();
        $queries = count(\DB::getQueryLog());
        \DB::disableQueryLog();

        // auth + policy + count + list + 3 eager loads; must not grow with rows.
        $this->assertLessThanOrEqual(10, $queries);
    }

    public function test_search_by_keyword(): void
    {
        Ticket::factory()->create(['title' => 'Printer jammed', 'department_id' => $this->dept->id]);
        Ticket::factory()->create(['title' => 'VPN down', 'department_id' => $this->dept->id]);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/tickets?keyword=printer')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Printer jammed');
    }

    public function test_filter_by_status_priority_assignee_and_department(): void
    {
        $other = Department::factory()->create();
        $staff = User::factory()->staff($this->dept->id)->create();
        Ticket::factory()->status('in_progress')->priority('high')->assignedTo($staff)
            ->create(['department_id' => $this->dept->id]);
        Ticket::factory()->status('open')->priority('low')->create(['department_id' => $other->id]);
        $user = User::factory()->create();
        $this->actingAs($user, 'sanctum');

        $this->getJson('/api/tickets?status=in_progress')->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?priority=low')->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?assignee_id='.$staff->id)->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?department_id='.$other->id)->assertJsonCount(1, 'data');
        $this->getJson('/api/tickets?status=bogus')->assertStatus(422);
    }

    public function test_show_returns_ticket_with_histories(): void
    {
        $ticket = Ticket::factory()->create(['department_id' => $this->dept->id]);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson("/api/tickets/{$ticket->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $ticket->id)
            ->assertJsonStructure(['data' => ['histories']]);
    }

    public function test_show_unknown_ticket_returns_404(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/tickets/9999')
            ->assertStatus(404)->assertJsonPath('error_code', 'NOT_FOUND');
    }

    public function test_creator_can_update_unassigned_open_ticket(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create(['creator_id' => $user->id, 'department_id' => $this->dept->id]);

        $this->actingAs($user, 'sanctum')->patchJson("/api/tickets/{$ticket->id}", ['title' => 'New title'])
            ->assertOk()->assertJsonPath('data.title', 'New title');
    }

    public function test_unrelated_user_cannot_update_ticket(): void
    {
        $ticket = Ticket::factory()->create(['department_id' => $this->dept->id]);
        $stranger = User::factory()->create();

        $this->actingAs($stranger, 'sanctum')->patchJson("/api/tickets/{$ticket->id}", ['title' => 'Hacked'])
            ->assertStatus(403);

        $this->assertDatabaseMissing('tickets', ['title' => 'Hacked']);
    }

    public function test_closed_ticket_cannot_be_updated(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->status('closed')->create(['department_id' => $this->dept->id]);

        $this->actingAs($admin, 'sanctum')->patchJson("/api/tickets/{$ticket->id}", ['title' => 'x'])
            ->assertStatus(422)->assertJsonPath('error_code', 'TICKET_CLOSED');
    }

    public function test_only_admin_can_delete_open_ticket(): void
    {
        $ticket = Ticket::factory()->create(['department_id' => $this->dept->id]);
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user, 'sanctum')->deleteJson("/api/tickets/{$ticket->id}")->assertStatus(403);
        $this->actingAs($admin, 'sanctum')->deleteJson("/api/tickets/{$ticket->id}")->assertOk();

        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
        $this->assertDatabaseHas('ticket_histories', ['ticket_id' => $ticket->id, 'action' => 'deleted']);
    }

    public function test_cannot_delete_ticket_not_open(): void
    {
        $admin = User::factory()->admin()->create();
        $ticket = Ticket::factory()->status('in_progress')->create(['department_id' => $this->dept->id]);

        $this->actingAs($admin, 'sanctum')->deleteJson("/api/tickets/{$ticket->id}")
            ->assertStatus(422)->assertJsonPath('error_code', 'TICKET_NOT_DELETABLE');
    }

    public function test_dashboard_counts_by_status_and_priority(): void
    {
        Ticket::factory()->count(2)->status('open')->priority('high')->create(['department_id' => $this->dept->id]);
        Ticket::factory()->status('closed')->priority('low')->create(['department_id' => $this->dept->id]);
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')->getJson('/api/dashboard/tickets')
            ->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.by_status.open', 2)
            ->assertJsonPath('data.by_status.closed', 1)
            ->assertJsonPath('data.by_status.resolved', 0)
            ->assertJsonPath('data.by_priority.high', 2)
            ->assertJsonPath('data.by_priority.low', 1);
    }
}
