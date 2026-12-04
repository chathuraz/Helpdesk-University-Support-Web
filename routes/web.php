<?php

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('helpdesk', [
        'categories' => TicketCategory::cases(),
        'priorities' => TicketPriority::cases(),
    ]);
})->name('helpdesk');

Route::get('/api/docs', function () {
    return view('api-docs');
})->name('api.docs');

Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/login', [AuthController::class, 'create'])->name('login');
        Route::post('/login', [AuthController::class, 'store'])
            ->middleware('throttle:admin-login')
            ->name('login.store');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');
    });
});
