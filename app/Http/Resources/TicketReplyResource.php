<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketReplyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'body'        => $this->body,
            'is_internal' => (bool) $this->is_internal,
            'author'      => $this->whenLoaded('user', fn () => [
                'id'   => $this->user->id,
                'name' => $this->user->name,
                'role' => $this->user->role->value,
            ]),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($attachment) => [
                'id'            => $attachment->id,
                'original_name' => $attachment->original_name,
                'download_url'  => route('attachments.download', $attachment),
            ])),
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}
