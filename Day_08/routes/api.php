<?php

use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::get('/tickets', [TicketController::class, 'index']);
Route::get('/tickets/dashboard', [TicketController::class, 'dashboard']);
