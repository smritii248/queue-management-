<?php

use App\Http\Controllers\Staff\AuthController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Staff\QueueController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

// ---- Customer (no login) ----
Route::get('/', [TicketController::class, 'index'])->name('home');

Route::prefix('api')->group(function () {
    Route::post('/tickets', [TicketController::class, 'store'])->middleware('throttle:10,1');
    // Customers look tickets up by an unguessable public_id, not the sequential id.
    Route::get('/tickets/{ticket:public_id}', [TicketController::class, 'show']);
});

// ---- Staff ----
Route::get('/staff/login', [AuthController::class, 'create'])->name('login');
Route::post('/staff/login', [AuthController::class, 'store'])->middleware('throttle:5,1');
Route::post('/staff/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/queue', [QueueController::class, 'index'])->name('queue');
    Route::post('/queue/call-next', [QueueController::class, 'callNext'])->name('call-next');
    Route::post('/tickets/{ticket}/complete', [QueueController::class, 'complete'])->name('complete');
    Route::post('/tickets/{ticket}/skip', [QueueController::class, 'skip'])->name('skip');
});
