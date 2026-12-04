<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;

class TicketController extends Controller
{

    public function __construct(private readonly TicketService $ticketService)
    {
    }
    private function successResponse(mixed $data = null, string $message = 'Success', int $status = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ], $status);
    }

    private function errorResponse(string $message = 'Error', int $status = 400): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'data'    => null,
        ], $status);
    }

    // GET /api/tickets
    public function index(): JsonResponse
    {
        $tickets = $this->ticketService->getAllTickets();

        return $this->successResponse($tickets, 'Tickets retrieved successfully');
    }

    // GET /api/tickets/{id}
    public function show(int $id): JsonResponse
    {
        $ticket = $this->ticketService->getTicketById($id);

        if (! $ticket) {
            return $this->errorResponse('Ticket not found', 404);
        }

        return $this->successResponse($ticket, 'Ticket retrieved successfully');
    }

    // POST /api/tickets
    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = $this->ticketService->createTicket($request->validated());

        return $this->successResponse($ticket, 'Ticket created successfully', 201);
    }

    // PUT /api/tickets/{id}
    public function update(UpdateTicketRequest $request, int $id): JsonResponse
    {
        $ticket = $this->ticketService->updateTicket($id, $request->validated());

        if (! $ticket) {
            return $this->errorResponse('Ticket not found', 404);
        }

        return $this->successResponse($ticket, 'Ticket updated successfully');
    }

    // DELETE /api/tickets/{id}
    public function destroy(int $id): JsonResponse
    {
        $deleted = $this->ticketService->deleteTicket($id);
        if (! $deleted) {
            return $this->errorResponse('Ticket not found', 404);
        }

        return $this->successResponse(null, 'Ticket deleted successfully');
    }
}
