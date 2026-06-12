<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'filename' => $this->file_name,
            'original_filename' => $this->original_name,
            'file_path' => $this->file_path,
            'file_url' => $this->file_path ? asset('storage/' . $this->file_path) : null,
            'file_size_mb' => $this->file_size_mb,
            'duration_sec' => $this->duration_sec,
            'width_px' => $this->width_px,
            'height_px' => $this->height_px,
            'codec' => $this->codec,
            'fps' => $this->fps,
            'status' => [
                'id' => $this->status->id ?? null,
                'name' => $this->status->name ?? null,
            ],
            'tenant' => [
                'id' => $this->tenant->id ?? null,
                'name' => $this->tenant->name ?? null,
            ],
            'reviewed_by' => $this->reviewed_by,
            'reviewed_at' => $this->reviewed_at?->format('Y-m-d H:i:s'),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
