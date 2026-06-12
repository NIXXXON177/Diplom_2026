<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Позиция плейлиста (видеозапись + связь со слотом планирования). */
class PlaylistItem extends Model
{
    protected $fillable = [
        'playlist_id',
        'video_id',
        'screen_booking_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function playlist(): BelongsTo
    {
        return $this->belongsTo(Playlist::class);
    }

    public function video(): BelongsTo
    {
        return $this->belongsTo(MediaFile::class, 'video_id');
    }

    public function screenBooking(): BelongsTo
    {
        return $this->belongsTo(ScreenBooking::class);
    }
}
