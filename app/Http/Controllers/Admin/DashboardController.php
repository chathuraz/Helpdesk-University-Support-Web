<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the ticket management dashboard. Ticket data is loaded by the browser from the REST API.
     */
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'categories' => TicketCategory::cases(),
            'priorities' => TicketPriority::cases(),
            'statuses' => TicketStatus::cases(),
        ]);
    }
}
