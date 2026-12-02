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
                fn (): string => $this->author?->name ?? 'Helpdesk staff',
            ),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
