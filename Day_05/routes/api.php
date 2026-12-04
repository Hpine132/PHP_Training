<?php

declare(strict_types=1);

use App\Controllers\TicketController;
use App\Exceptions\TicketNotFoundException;

function handleApiRequest(
    string $method,
    string $path,
    TicketController $controller,
    array $query,
    array $body
): array {
    // Ví dụ: "/tickets/5/status" -> ['tickets', '5', 'status']
    $parts = explode('/', trim($path, '/'));

    $resource = $parts[0] ?? '';
    $id       = $parts[1] ?? null;
    $action   = $parts[2] ?? null;

    if ($resource !== 'tickets') {
        throw new TicketNotFoundException("Route '{$method} {$path}' not found.");
    }

    if ($id === null) {
        return match ($method) {
            'GET'  => $controller->index($query),
            'POST' => $controller->store($body),
            default => throw new TicketNotFoundException("Route '{$method} {$path}' not found."),
        };
    }

    if (!ctype_digit($id)) {
        throw new TicketNotFoundException("Invalid ticket ID '{$id}'.");
    }
    $ticketId = (int) $id;

    // /tickets/{id}
    if ($action === null) {
        return match ($method) {
            'GET'         => $controller->show($ticketId),
            'PATCH', 'PUT' => $controller->update($ticketId, $body),
            default       => throw new TicketNotFoundException("Route '{$method} {$path}' not found."),
        };
    }

    // /tickets/{id}/status  /tickets/{id}/assign
    if (in_array($method, ['PATCH', 'PUT'], true)) {
        return match ($action) {
            'status' => $controller->updateStatus($ticketId, $body),
            'assign' => $controller->assign($ticketId, $body),
            default  => throw new TicketNotFoundException("Route '{$method} {$path}' not found."),
        };
    }

    throw new TicketNotFoundException("Route '{$method} {$path}' not found.");
}