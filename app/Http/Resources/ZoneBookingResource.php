<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ZoneBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'zone' => [
                'id' => $this->zone->id ?? null,
                'name' => $this->zone->name ?? null,
                'location' => $this->zone->location ?? null,
            ],
            'event' => [
                'id' => $this->event->id ?? null,
                'title' => $this->event->title ?? null,
            ],
            'tenant' => [
                'id' => $this->tenant->id ?? null,
                'name' => $this->tenant->name ?? null,
            ],
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'total_price' => $this->total_price,
            'status' => $this->status,
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
