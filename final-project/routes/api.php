<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use App\Models\Ticket;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:login');

Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/dashboard/tickets', [TicketController::class, 'dashboard']);

    Route::get('/tickets', [TicketController::class, 'index'])
        ->can('viewAny', Ticket::class);
    Route::post('/tickets', [TicketController::class, 'store']);

    Route::prefix('/tickets/{ticket}')->whereNumber('ticket')->group(function (): void {
        Route::get('/', [TicketController::class, 'show'])->can('view', 'ticket');
        Route::patch('/', [TicketController::class, 'update'])->can('update', 'ticket');
        Route::delete('/', [TicketController::class, 'destroy'])->can('delete', 'ticket');

        Route::patch('/assignment', [TicketController::class, 'assign'])->can('assign', 'ticket');
        Route::patch('/status', [TicketController::class, 'changeStatus'])->can('changeStatus', 'ticket');

        Route::get('/comments', [TicketController::class, 'comments'])->can('view', 'ticket');
        Route::post('/comments', [TicketController::class, 'storeComment'])->can('comment', 'ticket');
    });
});
