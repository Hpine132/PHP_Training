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

    public function test_detail_and_list_are_scoped_by_role_and_ticket_relationship(): void
    {
        $own = $this->ticket($this->creator);
        $colleague = User::factory()->for($this->department)->create();
        $assigned = $this->ticket($colleague);
        $assigned->update(['assignee_id' => $this->creator->id]);
        $sameDepartment = $this->ticket($colleague);
        $outsideStaff = User::factory()->staff()->for($this->department())->create();
        $outside = $this->ticket($outsideStaff);
        $staff = User::factory()->staff()->for($this->department)->create();
        $admin = User::factory()->admin()->create();

        foreach ([
            [$this->creator, [$own, $assigned], [$sameDepartment, $outside]],
            [$staff, [$own, $assigned, $sameDepartment], [$outside]],
            [$outsideStaff, [$outside], [$own, $assigned, $sameDepartment]],
            [$admin, [$own, $assigned, $sameDepartment, $outside], []],
        ] as [$actor, $allowed, $denied]) {
            Sanctum::actingAs($actor);
            $list = $this->getJson('/api/tickets')->assertOk();
            $ids = array_column($list->json('data'), 'id');

            foreach ($allowed as $ticket) {
                self::assertContains($ticket->id, $ids);
                $this->getJson("/api/tickets/{$ticket->id}")->assertOk()
                    ->assertJsonPath('data.id', $ticket->id)
                    ->assertJsonStructure(['data' => ['comments', 'histories']]);
            }

            foreach ($denied as $ticket) {
                self::assertNotContains($ticket->id, $ids);
                $this->getJson("/api/tickets/{$ticket->id}")->assertForbidden()
                    ->assertJsonPath('error_code', 'FORBIDDEN')->assertJsonMissingPath('data');
            }
        }

        Sanctum::actingAs($this->creator);
        $this->getJson('/api/tickets/dashboard')->assertOk()
            ->assertJsonPath('data.total_tickets', Ticket::count())
            ->assertJsonStructure(['data' => ['by_status', 'by_priority']]);
    }

    public function test_staff_and_admin_assign_active_users_and_record_old_and_new_assignees(): void
    {
        $ticket = $this->ticket($this->creator);
        $staff = User::factory()->staff()->for($this->department)->create();
        $admin = User::factory()->admin()->create();
        $assignee = User::factory()->create();

        foreach ([[$staff, $assignee, null], [$admin, $staff, (string) $assignee->id]] as [$actor, $target, $previous]) {
            Sanctum::actingAs($actor);
            $this->patchJson("/api/tickets/{$ticket->id}/assign", ['assignee_id' => $target->id])
                ->assertOk()->assertJsonPath('data.assignee_id', $target->id);
            $this->assertDatabaseHas('ticket_histories', [
                'ticket_id' => $ticket->id, 'user_id' => $actor->id, 'action' => 'assigned',
                'field' => 'assignee_id', 'old_value' => $previous, 'new_value' => (string) $target->id,
            ]);
        }

        self::assertSame(2, $ticket->histories()->count());
        self::assertSame($staff->id, $ticket->fresh()->assignee_id);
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

    public function test_comment_requires_content_access_and_an_open_workflow(): void
    {
        $ticket = $this->ticket($this->creator);
        $path = "/api/tickets/{$ticket->id}/comments";
        $outsider = User::factory()->create();

        Sanctum::actingAs($outsider);
        $this->postJson($path, ['content' => 'Unauthorised comment'])->assertForbidden()
            ->assertJsonPath('error_code', 'FORBIDDEN')->assertJsonMissingPath('data');

        Sanctum::actingAs($this->creator);
        $this->postJson($path, ['content' => '   '])->assertUnprocessable()
            ->assertJsonPath('error_code', 'VALIDATION_ERROR')->assertJsonStructure(['errors' => ['content']]);
        self::assertSame(0, $ticket->comments()->count());
        $this->postJson($path, ['content' => '  Added context  '])->assertCreated()
            ->assertJsonPath('data.content', 'Added context');
        $this->assertDatabaseHas('comments', [
            'ticket_id' => $ticket->id, 'user_id' => $this->creator->id, 'content' => 'Added context',
        ]);

        $ticket->update(['status' => TicketStatus::CLOSED]);
        $this->postJson($path, ['content' => 'Closed ticket'])->assertUnprocessable()
            ->assertJsonPath('error_code', 'TICKET_CLOSED');
        Sanctum::actingAs($outsider);
        $this->postJson($path, ['content' => '   '])->assertForbidden()->assertJsonPath('error_code', 'FORBIDDEN');
        self::assertSame(1, $ticket->comments()->count());
    }
}
