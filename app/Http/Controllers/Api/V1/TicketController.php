<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFollowUpRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\TrackTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\Api\V1\TicketCommentResource;
use App\Http\Resources\Api\V1\TicketResource;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class TicketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::enum(TicketStatus::class)],
            'category' => ['nullable', Rule::enum(TicketCategory::class)],
            'priority' => ['nullable', Rule::enum(TicketPriority::class)],
            'sort' => ['nullable', Rule::in(['created_at', 'updated_at', 'subject'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:50'],
        ]);

        $tickets = Ticket::query()
            ->with('assignee')
            ->withCount('comments')
            ->search($validated['search'] ?? null)
            ->when(
                $validated['status'] ?? null,
                function (Builder $query, string $status): void {
                    $query->where('status', $status);
                },
            )
            ->when(
                $validated['category'] ?? null,
                function (Builder $query, string $category): void {
                    $query->where('category', $category);
                },
            )
            ->when(
                $validated['priority'] ?? null,
                function (Builder $query, string $priority): void {
                    $query->where('priority', $priority);
                },
            )
            ->orderBy($validated['sort'] ?? 'created_at', $validated['direction'] ?? 'desc')
            ->orderByDesc('id')
            ->paginate($validated['per_page'] ?? 10)
            ->withQueryString();

        return TicketResource::collection($tickets);
    }

    public function store(StoreTicketRequest $request): JsonResponse
    {
        $ticket = Ticket::query()->create($request->validated());

        $ticket->events()->create([
            'type' => 'created',
            'description' => 'Ticket submitted by requester.',
        ]);

        return (new TicketResource($ticket->load('assignee')))
            ->additional(['message' => 'Ticket created successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * Public lookup: returns a ticket only when both the reference and the requester email match.
     */
    public function track(TrackTicketRequest $request): TicketResource|JsonResponse
    {
        $ticket = Ticket::query()
            ->with([
                'assignee',
                'comments' => fn (HasMany $query) => $query->with('author')->oldest()->oldest('id'),
            ])
            ->whereKey($request->ticketId())
            ->where('requester_email', $request->validated('email'))
            ->first();

        if ($ticket === null) {
            return response()->json([
                'message' => 'No ticket matches that ticket number and email address.',
            ], Response::HTTP_NOT_FOUND);
        }

        return new TicketResource($ticket);
    }

    public function followUp(StoreFollowUpRequest $request): JsonResponse
    {
        $ticket = Ticket::query()
            ->whereKey($request->ticketId())
            ->where('requester_email', $request->validated('email'))
            ->first();

        if ($ticket === null) {
            return response()->json([
                'message' => 'No ticket matches that ticket number and email address.',
            ], Response::HTTP_NOT_FOUND);
        }

        $comment = $ticket->comments()->create([
            'user_id' => null,
            'body' => $request->validated('body'),
        ]);

        $ticket->events()->create([
            'type' => 'requester_reply',
            'description' => 'Requester added a follow-up message.',
        ]);

        return (new TicketCommentResource($comment->load('author')))
            ->additional(['message' => 'Follow-up added successfully.'])
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Ticket $ticket): TicketResource
    {
        return new TicketResource($ticket->load('assignee'));
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $originalStatus = $ticket->status;
        $originalAssignee = $ticket->assigned_to;

        $ticket->update($request->validated());
        $ticket->refresh()->load('assignee');

        if ($originalStatus !== $ticket->status) {
            $ticket->events()->create([
                'user_id' => $request->user()?->id,
                'type' => 'status_changed',
                'description' => "Status changed from {$originalStatus->label()} to {$ticket->status->label()}.",
                'meta' => ['from' => $originalStatus->value, 'to' => $ticket->status->value],
            ]);
        }

        if ($originalAssignee !== $ticket->assigned_to) {
            $assigneeName = $ticket->assignee?->name ?? 'Unassigned';
            $ticket->events()->create([
                'user_id' => $request->user()?->id,
                'type' => 'assigned',
                'description' => $ticket->assignee
                    ? "Assigned to {$assigneeName}."
                    : 'Ticket unassigned.',
                'meta' => ['assigned_to' => $ticket->assigned_to],
            ]);
        }

        return (new TicketResource($ticket))
            ->additional(['message' => 'Ticket updated successfully.'])
            ->response();
    }

    public function destroy(Ticket $ticket): Response
    {
        $ticket->delete();

        return response()->noContent();
    }

    public function stats(): JsonResponse
    {
        $counts = Ticket::query()
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as open_count', [TicketStatus::Open->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as in_progress_count', [TicketStatus::InProgress->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as resolved_count', [TicketStatus::Resolved->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as closed_count', [TicketStatus::Closed->value])
            ->selectRaw(
                'SUM(CASE WHEN priority = ? AND status NOT IN (?, ?) THEN 1 ELSE 0 END) as urgent_open_count',
                [TicketPriority::Urgent->value, TicketStatus::Resolved->value, TicketStatus::Closed->value],
            )
            ->first();

        return response()->json([
            'data' => [
                'total' => (int) ($counts?->total_count ?? 0),
                'open' => (int) ($counts?->open_count ?? 0),
                'in_progress' => (int) ($counts?->in_progress_count ?? 0),
                'resolved' => (int) ($counts?->resolved_count ?? 0),
                'closed' => (int) ($counts?->closed_count ?? 0),
                'urgent_open' => (int) ($counts?->urgent_open_count ?? 0),
            ],
        ]);
    }
}
