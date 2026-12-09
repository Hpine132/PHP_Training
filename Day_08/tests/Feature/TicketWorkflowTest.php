<?php

namespace Tests\Feature;

use App\Enums\TicketStatus;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\WorkflowDatabaseTestCase;

class TicketWorkflowTest extends WorkflowDatabaseTestCase
{
    private Department $department;

    private User $creator;

    protected function setUp(): void
    {
        parent::setUp();

        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack(0));

        $this->department = $this->department();
        $this->creator = User::factory()->for($this->department)->create();
    }

    private function payload(): array
    {
        return [
            'title' => ' VPN access ',
            'description' => 'The user cannot connect to the VPN.',
            'priority' => 'HIGH',
            'department_id' => $this->department->id,
        ];
    }

    public function test_login_requires_an_active_account_and_logout_revokes_the_token(): void
    {
        $inactive = User::factory()->inactive()->create();
        $this->getJson('/api/tickets')->assertUnauthorized()->assertJsonPath('error_code', 'UNAUTHENTICATED');
        $this->postJson('/api/login', ['email' => $this->creator->email, 'password' => 'incorrect'])
            ->assertUnauthorized()->assertJsonPath('error_code', 'INVALID_CREDENTIALS');
        $this->postJson('/api/login', ['email' => $inactive->email, 'password' => 'password'])
            ->assertForbidden()->assertJsonPath('error_code', 'USER_INACTIVE')->assertJsonMissingPath('data.token');
        self::assertSame(0, $inactive->tokens()->count());

        $token = $this->postJson('/api/login', ['email' => $this->creator->email, 'password' => 'password'])
            ->assertOk()->json('data.token');
        $this->withToken($token)->getJson('/api/tickets')->assertOk();

        $this->creator->update(['status' => 'inactive']);
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/tickets')->assertForbidden()->assertJsonPath('error_code', 'USER_INACTIVE');
        $this->creator->update(['status' => 'active']);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/logout')->assertOk();
        self::assertSame(0, $this->creator->tokens()->count());
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/tickets')->assertUnauthorized();
    }

    #[DataProvider('validPriorities')]
    public function test_creation_uses_the_authenticated_creator_and_writes_history(string $priority): void
    {
        Sanctum::actingAs($this->creator);
        $other = User::factory()->create();
        $id = $this->postJson('/api/tickets', array_replace($this->payload(), [
            'title' => ' '.str_repeat('a', 200).' ',
            'description' => ' '.str_repeat('b', 20).' ',
            'priority' => strtoupper($priority),
            'creator_id' => $other->id,
            'status' => 'closed',
        ]))->assertCreated()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.priority', $priority)
            ->assertJsonPath('data.creator.id', $this->creator->id)
            ->assertJsonPath('data.title', str_repeat('a', 200))
            ->assertJsonPath('data.description', str_repeat('b', 20))
            ->json('data.id');

        $this->assertDatabaseHas('tickets', ['id' => $id, 'creator_id' => $this->creator->id, 'status' => 'open']);
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $id, 'user_id' => $this->creator->id,
            'action' => 'created', 'field' => 'status', 'old_value' => null, 'new_value' => 'open',
        ]);
    }

    public static function validPriorities(): array
    {
        return [['low'], ['medium'], ['high']];
    }

    #[DataProvider('invalidTicketFields')]
    public function test_invalid_creation_leaves_ticket_and_history_counts_unchanged(string $field, mixed $value): void
    {
        Sanctum::actingAs($this->creator);
        $tickets = Ticket::count();
        $histories = DB::table('ticket_histories')->count();

        $this->postJson('/api/tickets', array_replace($this->payload(), [$field => $value]))
            ->assertUnprocessable()->assertJsonPath('error_code', 'VALIDATION_ERROR')
            ->assertJsonStructure(['errors' => [$field]]);

        self::assertSame($tickets, Ticket::count());
        self::assertSame($histories, DB::table('ticket_histories')->count());
    }

    public static function invalidTicketFields(): array
    {
        return [
            'title missing' => ['title', null],
            'title blank' => ['title', '   '],
            'title too long' => ['title', str_repeat('a', 201)],
            'description missing' => ['description', null],
            'description blank' => ['description', '   '],
            'description too short' => ['description', str_repeat('a', 19)],
            'priority missing' => ['priority', null],
            'priority invalid' => ['priority', 'urgent'],
            'department missing' => ['department_id', null],
            'department unknown' => ['department_id', PHP_INT_MAX],
        ];
    }

    public function test_all_active_roles_can_view_tickets_across_departments(): void
    {
        $own = $this->ticket($this->creator);
        $otherDepartment = $this->department();
        $outsideStaff = User::factory()->staff()->for($otherDepartment)->create();
        $outside = $this->ticket($outsideStaff);
        $unrelatedUser = User::factory()->for($otherDepartment)->create();
        $admin = User::factory()->admin()->create();

        foreach ([$this->creator, $unrelatedUser, $outsideStaff, $admin] as $actor) {
            Sanctum::actingAs($actor);
            $list = $this->getJson('/api/tickets')->assertOk();
            $ids = array_column($list->json('data'), 'id');

            foreach ([$own, $outside] as $ticket) {
                self::assertContains($ticket->id, $ids);
                $this->getJson("/api/tickets/{$ticket->id}")->assertOk()
                    ->assertJsonPath('data.id', $ticket->id)
                    ->assertJsonStructure(['data' => ['comments', 'histories']]);
            }
        }

        Sanctum::actingAs(User::factory()->inactive()->admin()->create());
        $this->getJson('/api/tickets')->assertForbidden()
            ->assertJsonPath('error_code', 'USER_INACTIVE')->assertJsonMissingPath('data');
        $this->getJson("/api/tickets/{$own->id}")->assertForbidden()
            ->assertJsonPath('error_code', 'USER_INACTIVE')->assertJsonMissingPath('data');

        Sanctum::actingAs($this->creator);
        $this->getJson('/api/tickets/dashboard')->assertOk()
            ->assertJsonPath('data.total_tickets', Ticket::count())
            ->assertJsonStructure(['data' => ['by_status', 'by_priority']]);
    }

    public function test_staff_can_create_tickets_only_in_their_department(): void
    {
        $outside = $this->department();
        $outsidePayload = array_replace($this->payload(), ['department_id' => $outside->id]);
        $before = Ticket::count();

        Sanctum::actingAs(User::factory()->staff()->create());
        $this->postJson('/api/tickets', $this->payload())->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');

        Sanctum::actingAs(User::factory()->staff()->for($this->department)->create());
        $this->postJson('/api/tickets', $outsidePayload)->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');
        self::assertSame($before, Ticket::count());
        $this->postJson('/api/tickets', $this->payload())->assertCreated()
            ->assertJsonPath('data.department.id', $this->department->id);

        Sanctum::actingAs(User::factory()->admin()->for($this->department)->create());
        $this->postJson('/api/tickets', $outsidePayload)->assertCreated()
            ->assertJsonPath('data.department.id', $outside->id);
    }

    public function test_outside_staff_can_only_read_and_comment_even_when_assigned_or_creator(): void
    {
        $outsideStaff = User::factory()->staff()->for($this->department())->create();
        $ticket = $this->ticket($this->creator);
        $ticket->update(['assignee_id' => $outsideStaff->id]);
        $legacyTicket = $this->ticket($outsideStaff);
        $legacyTicket->update(['department_id' => $this->department->id]);

        Sanctum::actingAs($outsideStaff);
        foreach ([$ticket, $legacyTicket] as $outsideTicket) {
            $path = "/api/tickets/{$outsideTicket->id}";
            $this->getJson($path)->assertOk();
            $this->postJson("$path/comments", ['content' => 'Additional information'])->assertCreated();
            $this->patchJson("$path/status", ['status' => 'in_progress'])->assertForbidden()
                ->assertJsonPath('error_code', 'FORBIDDEN');
            $this->patchJson("$path/assign", ['assignee_id' => $this->creator->id])->assertForbidden()
                ->assertJsonPath('error_code', 'FORBIDDEN');
            self::assertSame(TicketStatus::OPEN, $outsideTicket->fresh()->status);
            self::assertSame(0, $outsideTicket->histories()->count());
        }

        Sanctum::actingAs(User::factory()->staff()->for($this->department)->create());
        $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])->assertOk()
            ->assertJsonPath('data.status', 'in_progress');
    }

    public function test_staff_and_admin_assign_to_users_in_the_tickets_department(): void
    {
        $ticket = $this->ticket($this->creator);
        $staff = User::factory()->staff()->for($this->department)->create();
        $outsideDepartment = $this->department();
        $admin = User::factory()->admin()->for($outsideDepartment)->create();
        $assignee = User::factory()->for($this->department)->create();
        $replacement = User::factory()->for($this->department)->create();
        $outside = User::factory()->for($outsideDepartment)->create();

        foreach ([[$staff, $assignee, null], [$admin, $replacement, (string) $assignee->id]] as [$actor, $target, $previous]) {
            Sanctum::actingAs($actor);
            $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assignee_id' => $target->id])
                ->assertOk()->assertJsonPath('data.assignee_id', $target->id);
            $this->assertDatabaseHas('ticket_histories', [
                'ticket_id' => $ticket->id, 'user_id' => $actor->id, 'action' => 'assigned',
                'field' => 'assignee_id', 'old_value' => $previous, 'new_value' => (string) $target->id,
            ]);
        }

        Sanctum::actingAs($admin);
        foreach ([$outside, User::factory()->create()] as $invalidAssignee) {
            $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assignee_id' => $invalidAssignee->id])
                ->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN');
        }
        self::assertSame(2, $ticket->histories()->count());
        self::assertSame($replacement->id, $ticket->fresh()->assignee_id);
    }

    public function test_assignment_rejects_unauthorized_actors_and_invalid_assignees(): void
    {
        $ticket = $this->ticket($this->creator);
        $staff = User::factory()->staff()->for($this->department)->create();
        $outsideStaff = User::factory()->staff()->for($this->department())->create();
        $inactive = User::factory()->inactive()->create();
        $path = "/api/tickets/{$ticket->id}/assign";

        foreach ([$this->creator, $outsideStaff] as $actor) {
            Sanctum::actingAs($actor);
            $this->patchJson($path, ['assignee_id' => $staff->id])
                ->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN')->assertJsonMissingPath('data');
        }

        Sanctum::actingAs($staff);
        $this->patchJson($path, ['assignee_id' => $outsideStaff->id])->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');
        $withoutDepartment = User::factory()->create();
        $this->patchJson($path, ['assignee_id' => $withoutDepartment->id])->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN');
        foreach ([null, PHP_INT_MAX, $inactive->id] as $id) {
            $this->patchJson($path, ['assignee_id' => $id])->assertUnprocessable()
                ->assertJsonPath('error_code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['assignee_id']]);
        }

        $ticket->update(['status' => TicketStatus::CLOSED]);
        $this->patchJson($path, ['assignee_id' => $staff->id])->assertUnprocessable()
            ->assertJsonPath('error_code', 'TICKET_CLOSED');

        self::assertNull($ticket->fresh()->assignee_id);
        self::assertSame(0, $ticket->histories()->count());
    }

    public function test_every_allowed_status_change_writes_one_history_and_resolved_at_is_preserved(): void
    {
        Sanctum::actingAs($this->creator);
        $ticket = $this->ticket($this->creator);
        $previous = 'open';
        $resolvedAt = null;

        foreach (['in_progress', 'resolved', 'closed'] as $index => $next) {
            $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => strtoupper($next)])
                ->assertOk()->assertJsonPath('data.status', $next);
            $ticket->refresh();
            self::assertSame($next, $ticket->status->value);
            self::assertSame($index + 1, $ticket->histories()->count());
            $this->assertDatabaseHas('ticket_histories', [
                'ticket_id' => $ticket->id, 'user_id' => $this->creator->id,
                'action' => 'status_changed', 'field' => 'status', 'old_value' => $previous, 'new_value' => $next,
            ]);

            if ($next === 'resolved') {
                $resolvedAt = $ticket->getRawOriginal('resolved_at');
                self::assertNotNull($resolvedAt);
            }

            self::assertSame($resolvedAt, $ticket->getRawOriginal('resolved_at'));
            $previous = $next;
        }
    }

    public function test_all_disallowed_status_pairs_leave_ticket_and_history_unchanged(): void
    {
        Sanctum::actingAs($this->creator);
        $allowed = ['open' => 'in_progress', 'in_progress' => 'resolved', 'resolved' => 'closed'];

        foreach (TicketStatus::cases() as $from) {
            $ticket = $this->ticket($this->creator, $from);
            foreach (TicketStatus::cases() as $to) {
                if (($allowed[$from->value] ?? null) === $to->value) {
                    continue;
                }

                $before = $ticket->fresh()->getRawOriginal();
                $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => $to->value])
                    ->assertUnprocessable()->assertJsonPath('error_code', 'INVALID_STATUS_TRANSITION');
                self::assertSame($before, $ticket->fresh()->getRawOriginal());
                self::assertSame(0, $ticket->histories()->count());
            }
        }
    }

    public function test_regular_assignee_can_change_status_on_the_ticket_assigned_to_them(): void
    {
        $ticket = $this->ticket($this->creator);
        $unassigned = $this->ticket($this->creator);
        $admin = User::factory()->admin()->create();
        $assignee = User::factory()->for($this->department)->create();

        Sanctum::actingAs($admin);
        $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assignee_id' => $assignee->id])->assertOk();

        Sanctum::actingAs($assignee);
        $this->patchJson("/api/tickets/{$ticket->id}/status", ['status' => 'in_progress'])
            ->assertOk()->assertJsonPath('data.status', 'in_progress');
        $this->assertDatabaseHas('ticket_histories', [
            'ticket_id' => $ticket->id, 'user_id' => $assignee->id, 'action' => 'status_changed',
            'old_value' => 'open', 'new_value' => 'in_progress',
        ]);

        $this->patchJson("/api/tickets/{$unassigned->id}/status", ['status' => 'in_progress'])
            ->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN');
        self::assertSame(TicketStatus::OPEN, $unassigned->fresh()->status);
    }

    public function test_status_validation_and_authorization_are_enforced_by_the_api(): void
    {
        $ticket = $this->ticket($this->creator);
        $path = "/api/tickets/{$ticket->id}/status";

        Sanctum::actingAs(User::factory()->create());
        $this->patchJson($path, ['status' => 'in_progress'])->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN')->assertJsonMissingPath('data');

        Sanctum::actingAs($this->creator);
        foreach ([null, 'unknown'] as $status) {
            $this->patchJson($path, ['status' => $status])->assertUnprocessable()
                ->assertJsonPath('error_code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['status']]);
        }
        self::assertSame(TicketStatus::OPEN, $ticket->fresh()->status);
        self::assertSame(0, $ticket->histories()->count());
    }

    public function test_any_active_user_can_comment_with_content_on_a_ticket_that_is_not_closed(): void
    {
        $ticket = $this->ticket($this->creator);
        $path = "/api/tickets/{$ticket->id}/comments";
        $outsider = User::factory()->for($this->department())->create();

        $this->postJson($path, ['content' => 'Guest comment'])->assertUnauthorized()
            ->assertJsonPath('error_code', 'UNAUTHENTICATED');

        Sanctum::actingAs(User::factory()->inactive()->create());
        $this->postJson($path, ['content' => 'Inactive user comment'])->assertForbidden()
            ->assertJsonPath('error_code', 'USER_INACTIVE')->assertJsonMissingPath('data');

        Sanctum::actingAs($outsider);
        $this->postJson($path, ['content' => '   '])->assertUnprocessable()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['content']]);
        self::assertSame(0, $ticket->comments()->count());
        $this->postJson($path, ['content' => '  Added context  '])->assertCreated()
            ->assertJsonPath('data.content', 'Added context');
        $this->assertDatabaseHas('comments', [
            'ticket_id' => $ticket->id, 'user_id' => $outsider->id, 'content' => 'Added context',
        ]);

        $ticket->update(['status' => TicketStatus::CLOSED]);
        $this->postJson($path, ['content' => 'Closed ticket'])->assertUnprocessable()
            ->assertJsonPath('error_code', 'TICKET_CLOSED');
        Sanctum::actingAs(User::factory()->inactive()->create());
        $this->postJson($path, ['content' => '   '])->assertForbidden()->assertJsonPath('error_code', 'USER_INACTIVE');
        self::assertSame(1, $ticket->comments()->count());
    }
}
