<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketCommentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'body' => $this->body,
            'author_name' => $this->when(
                $this->resource->relationLoaded('author'),
                fn (): string => $this->author?->name ?? ($this->user_id === null ? 'Requester' : 'Helpdesk staff'),
            ),
            'is_requester' => $this->user_id === null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
