<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTicketCommentRequest;
use App\Http\Resources\Api\V1\TicketCommentResource;
use App\Models\Ticket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Nested resource: staff replies that belong to a ticket (/api/v1/tickets/{ticket}/comments).
 */
class TicketCommentController extends Controller
{
    public function index(Ticket $ticket): AnonymousResourceCollection
    {
        $comments = $ticket->comments()->with('author')->oldest()->oldest('id')->get();

        return TicketCommentResource::collection($comments);
    }

    public function store(StoreTicketCommentRequest $request, Ticket $ticket): JsonResponse
    {
        $comment = $ticket->comments()->make($request->validated());
        $comment->author()->associate($request->user());
        $comment->save();

        $ticket->events()->create([
            'user_id' => $request->user()?->id,
            'type' => 'staff_reply',
            'description' => 'Staff posted a reply.',
        ]);

        return (new TicketCommentResource($comment->load('author')))
            ->additional(['message' => 'Reply added successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }
}
