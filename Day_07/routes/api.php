<?php

use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

$idPattern = '[1-9][0-9]{0,17}';

Route::get('/tickets', [TicketController::class, 'index']);
Route::get('/tickets/{id}', [TicketController::class, 'show'])->where('id', $idPattern);
Route::post('/tickets', [TicketController::class, 'store']);
Route::put('/tickets/{id}', [TicketController::class, 'update'])->where('id', $idPattern);
Route::delete('/tickets/{id}', [TicketController::class, 'destroy'])->where('id', $idPattern);
