<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClassBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'status'       => $this->status->value,
            'status_label' => $this->status->label(),
            'gym_class'    => new GymClassResource($this->whenLoaded('gymClass')),
            'user'         => new UserResource($this->whenLoaded('user')),
            'created_at'   => $this->created_at->toIso8601String(),
        ];
    }
}
