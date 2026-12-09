<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Requests\AssignTicketRequest;
use App\Http\Requests\ChangeTicketStatusRequest;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\TicketResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ticket;
use App\Models\User;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function __construct(
        private readonly TicketService $ticketService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'assignee' => ['nullable', 'integer', 'min:1'],
            'keyword' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($validated['per_page'] ?? 15);
        $tickets = $this->ticketService->getTickets($validated, $perPage);

        return ApiResponse::paginated(TicketResource::collection($tickets));
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $data = $request->validated();
        Gate::authorize('create', [Ticket::class, (int) $data['department_id']]);

        $ticket = $this->ticketService->createTicket(
            creator: $request->user(),
            data: $data,
        );

        return ApiResponse::created(
            data: new TicketResource($ticket),
            message: 'Ticket created successfully.',
        );
    }

    public function show(Ticket $ticket): JsonResponse
    {
        $ticket = $this->ticketService->getTicketDetail($ticket);

        return ApiResponse::success(new TicketResource($ticket));
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $assignee = User::query()->findOrFail($request->validated('assignee_id'));
        Gate::authorize('assign', [$ticket, $assignee]);

        $updatedTicket = $this->ticketService->assignTicket(
            ticket: $ticket,
            assignee: $assignee,
            actor: $request->user(),
        );

        return ApiResponse::success(
            data: new TicketResource($updatedTicket),
            message: 'Ticket assigned successfully.',
        );
    }

    public function changeStatus(ChangeTicketStatusRequest $request, Ticket $ticket): JsonResponse
    {
        $newStatus = TicketStatus::from($request->validated('status'));

        $updatedTicket = $this->ticketService->changeStatus(
            ticket: $ticket,
            newStatus: $newStatus,
            actor: $request->user(),
        );

        return ApiResponse::success(
            data: new TicketResource($updatedTicket),
            message: 'Ticket status updated successfully.',
        );
    }

    public function storeComment(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $comment = $this->ticketService->addComment(
            ticket: $ticket,
            author: $request->user(),
            content: $request->validated('content'),
        );

        return ApiResponse::created(
            data: new CommentResource($comment),
            message: 'Comment added successfully.',
        );
    }

    public function dashboard(): JsonResponse
    {
        return ApiResponse::success($this->ticketService->getDashboardStats());
    }
}
