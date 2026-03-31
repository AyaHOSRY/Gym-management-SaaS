<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GymClassResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'description'     => $this->description,
            'capacity'        => $this->capacity,
            'available_slots' => $this->availableSlots(),
            'is_full'         => $this->isFull(),
            'is_bookable'     => $this->isBookable(),
            'status'          => $this->status->value,
            'status_label'    => $this->status->label(),
            'starts_at'       => $this->starts_at->toIso8601String(),
            'ends_at'         => $this->ends_at->toIso8601String(),
            'trainer'         => new UserResource($this->whenLoaded('trainer')),
            'confirmed_count' => $this->confirmed_count ?? null,
            'created_at'      => $this->created_at->toIso8601String(),
        ];
    }
}
