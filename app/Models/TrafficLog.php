<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrafficLog extends Model
{
    protected $table = 'traffic_logs';

    protected $fillable = [
        'screen_id',
        'commercial_zone_id',
        'video_id',
        'playlist_item_id',
        'played_at',
        'duration_sec',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'played_at' => 'datetime',
            'duration_sec' => 'integer',
        ];
    }

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class);
    }

    public function commercialZone(): BelongsTo
    {
        return $this->belongsTo(Zone::class, 'commercial_zone_id');
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'video_id');
    }

    public function playlistItem(): BelongsTo
    {
        return $this->belongsTo(PlaylistItem::class);
    }
}
