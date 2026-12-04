<?php

use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\HelpTopicController;
use App\Http\Controllers\Api\V1\OpenApiController;
use App\Http\Controllers\Api\V1\StaffController;
use App\Http\Controllers\Api\V1\TicketCommentController;
use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TicketEventController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Public endpoints used by students on the helpdesk site.
    Route::get('/help-topics', [HelpTopicController::class, 'index'])->name('help-topics.index');
    Route::get('/faqs', [FaqController::class, 'index'])->name('faqs.index');
    Route::get('/openapi.json', [OpenApiController::class, 'show'])->name('openapi');

    Route::post('/tickets', [TicketController::class, 'store'])
        ->middleware('throttle:ticket-submissions')
        ->name('tickets.store');
    Route::get('/tickets/track', [TicketController::class, 'track'])
        ->middleware('throttle:ticket-tracking')
        ->name('tickets.track');
    Route::post('/tickets/follow-ups', [TicketController::class, 'followUp'])
        ->middleware('throttle:ticket-submissions')
        ->name('tickets.follow-ups.store');

    // Admin endpoints: require a logged-in administrator session (cookie + CSRF token).
    Route::middleware(['web', 'auth'])->group(function (): void {
        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/tickets/stats', [TicketController::class, 'stats'])->name('tickets.stats');
        Route::apiResource('tickets', TicketController::class)->except('store');
        Route::apiResource('tickets.comments', TicketCommentController::class)->only(['index', 'store']);
        Route::get('/tickets/{ticket}/events', [TicketEventController::class, 'index'])->name('tickets.events.index');
    });
});
