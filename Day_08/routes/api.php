<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use App\Models\Ticket;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/tickets/dashboard', [TicketController::class, 'dashboard']);

    Route::get('/tickets', [TicketController::class, 'index'])
        ->can('viewAny', Ticket::class);

    Route::post('/tickets', [TicketController::class, 'store'])
        ->can('create', Ticket::class);

    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])
        ->whereNumber('ticket')
        ->can('view', 'ticket');

    Route::patch('/tickets/{ticket}/assign', [TicketController::class, 'assign'])
        ->whereNumber('ticket')
        ->can('assign', 'ticket');

    Route::patch('/tickets/{ticket}/status', [TicketController::class, 'changeStatus'])
        ->whereNumber('ticket')
        ->can('changeStatus', 'ticket');

    Route::post('/tickets/{ticket}/comments', [TicketController::class, 'storeComment'])
        ->whereNumber('ticket')
        ->can('comment', 'ticket');
});
