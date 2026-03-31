<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'tenant_id'  => $this->tenant_id,
            'title'      => $this->title,
            'notes'      => $this->notes,
            'status'     => $this->status->value,
            'status_label' => $this->status->label(),
            'start_at'   => $this->start_at->toIso8601String(),
            'end_at'     => $this->end_at->toIso8601String(),
            'user'       => new UserResource($this->whenLoaded('user')),
            'trainer'    => new UserResource($this->whenLoaded('trainer')),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
