<?php

use App\Http\Controllers\Api\V1\TicketCommentController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public endpoints used by students on the helpdesk site.
    Route::post('/tickets', [TicketController::class, 'store'])
        ->middleware('throttle:ticket-submissions')
        ->name('tickets.store');
    Route::get('/tickets/track', [TicketController::class, 'track'])
        ->middleware('throttle:ticket-tracking')
        ->name('tickets.track');

    // Admin endpoints: require a logged-in administrator session (cookie + CSRF token).
    Route::middleware(['web', 'auth'])->group(function (): void {
        Route::get('/tickets/stats', [TicketController::class, 'stats'])->name('tickets.stats');
        Route::apiResource('tickets', TicketController::class)->except('store');
        Route::apiResource('tickets.comments', TicketCommentController::class)->only(['index', 'store']);
    });
});
