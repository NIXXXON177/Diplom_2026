<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScreenBookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'screen' => [
                'id' => $this->screen->id ?? null,
                'name' => $this->screen->name ?? null,
                'location' => $this->screen->location ?? null,
            ],
            'media' => [
                'id' => $this->media->id ?? null,
                'filename' => $this->media->original_name ?? $this->media->file_name ?? null,
            ],
            'tenant' => [
                'id' => $this->tenant->id ?? null,
                'name' => $this->tenant->name ?? null,
            ],
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'plays_per_day' => $this->plays_per_day,
            'total_price' => $this->total_price,
            'status' => $this->status,
            'notes' => $this->notes,
            'rejection_reason' => $this->rejection_reason,
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
