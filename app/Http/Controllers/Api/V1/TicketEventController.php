<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TicketEventResource;
use App\Models\Ticket;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TicketEventController extends Controller
{
    public function index(Ticket $ticket): AnonymousResourceCollection
    {
        $events = $ticket->events()
            ->with('actor')
            ->oldest()
            ->oldest('id')
            ->get();

        return TicketEventResource::collection($events);
    }
}
