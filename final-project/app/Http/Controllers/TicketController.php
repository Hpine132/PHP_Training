<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignTicketRequest;
use App\Http\Requests\ChangeTicketStatusRequest;
use App\Http\Requests\ListTicketRequest;
use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\CommentResource;
use App\Http\Resources\TicketResource;
use App\Http\Responses\ApiResponse;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketController extends Controller
{
    public function __construct(private readonly TicketService $tickets)
    {
    }

    public function index(ListTicketRequest $request): JsonResponse
    {
        $tickets = $this->tickets->listTickets($request->validated(), $request->perPage());

        return ApiResponse::paginated(TicketResource::collection($tickets));
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $data = $request->validated();

        Gate::authorize('create', [Ticket::class, (int) $data['department_id']]);

        $ticket = $this->tickets->createTicket($request->user(), $data);

        return ApiResponse::created(
            (new TicketResource($ticket))->resolve(),
            'Ticket created successfully.',
        );
    }

    public function show(Ticket $ticket): JsonResponse
    {
        return ApiResponse::success(
            (new TicketResource($this->tickets->getTicketDetail($ticket)))->resolve(),
        );
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $updated = $this->tickets->updateTicket($ticket, $request->validated(), $request->user());

        return ApiResponse::success(
            (new TicketResource($updated))->resolve(),
            'Ticket updated successfully.',
        );
    }

    public function destroy(Request $request, Ticket $ticket): JsonResponse
    {
        $this->tickets->deleteTicket($ticket, $request->user());

        return ApiResponse::success(message: 'Ticket deleted successfully.');
    }

    public function assign(AssignTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $assigned = $this->tickets->assignTicket(
            $ticket,
            (int) $request->validated('assignee_id'),
            $request->user(),
        );

        return ApiResponse::success(
            (new TicketResource($assigned))->resolve(),
            'Ticket assigned successfully.',
        );
    }

    public function changeStatus(ChangeTicketStatusRequest $request, Ticket $ticket): JsonResponse
    {
        $changed = $this->tickets->changeStatus(
            $ticket,
            $request->validated('status'),
            $request->user(),
        );

        return ApiResponse::success(
            (new TicketResource($changed))->resolve(),
            'Ticket status updated successfully.',
        );
    }

    public function comments(Ticket $ticket): JsonResponse
    {
        return ApiResponse::success(
            CommentResource::collection($this->tickets->listComments($ticket))->resolve(),
        );
    }

    public function storeComment(StoreCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $comment = $this->tickets->addComment(
            $ticket,
            $request->user(),
            $request->validated('content'),
        );

        return ApiResponse::created(
            (new CommentResource($comment))->resolve(),
            'Comment added successfully.',
        );
    }

    public function dashboard(): JsonResponse
    {
        return ApiResponse::success($this->tickets->getDashboardStats());
    }
}
